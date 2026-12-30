<?php

declare(strict_types=1);

namespace OCA\Shopping_List\Service;

/** What to ask a model about a photo of a shopping list, and how to read its answer. */
class ScanText {
	public const PROMPT = 'This is a photo of a shopping list, probably handwritten. '
		. 'Write out the items, one per line. If the list is in columns, read each column from top to bottom. '
		. 'An item that runs over several lines is one item. '
		. 'Keep the amounts, the wording and the language as written; do not translate. '
		// Asked to leave these out, a model may leave out others too, unseen. A small one often misses them either way.
		. 'If words are crossed out or scribbled over, still write them, but between double tildes, like ~~milk~~. '
		. 'Write only the items, with no numbering, headings or comments. '
		. 'If there is no list in the photo, write only NONE.';

	/** Longer than any real list: a model stuck in a loop repeats itself until it is cut off. */
	private const MAX_LINES = 200;
	private const MAX_LENGTH = 255;

	/** @return list<string> */
	public static function lines(string $answer): array {
		$lines = [];
		$written = array_map(self::withoutBullet(...), preg_split('/\R/u', $answer) ?: []);
		// Only a number with a dot or bracket is numbering, unless they count up. Any other is the amount.
		$numbering = self::isNumbered($written) ? self::ROW_NUMBER : '/^\d{1,2}[.)]\s+/';
		foreach ($written as $line) {
			$line = trim((string)preg_replace($numbering, '', self::withoutCrossedOut($line)));
			// Full stops and dashes after an item are only marks on the paper.
			$line = (string)preg_replace('/[\s.·–—-]+$/u', '', $line);
			// "Here is your list:" and headings are not items.
			if ($line === '' || str_ends_with($line, ':')) {
				continue;
			}
			// A model that repeats itself would otherwise double the amount.
			$lines[mb_strtolower($line)] ??= mb_substr($line, 0, self::MAX_LENGTH);
			if (count($lines) === self::MAX_LINES) {
				break;
			}
		}
		$lines = array_values($lines);
		return count($lines) === 1 && strtoupper(rtrim($lines[0], '.')) === 'NONE' ? [] : $lines;
	}

	/** A number at the start of a line, or alone on it. Not the 1 of "1.5 l". */
	private const ROW_NUMBER = '/^(\d{1,2})[.)]?(?:\s+|$)/';
	/** Fewer lines than this may be amounts that happen to count up. */
	private const MIN_NUMBERED = 4;

	private static function withoutBullet(string $line): string {
		$line = trim(str_replace(['**', '`'], '', $line));
		return self::withPlainNumbers(trim((string)preg_replace('/^[-*•※★☆?]+\s*/u', '', $line)));
	}

	/**
	 * Whether the numbers at the start of $lines are those of the rows, as on paper with
	 * them printed on it. Those count up, from any number as this may be the second column,
	 * and with a gap where a row was left empty. Amounts hardly ever do.
	 *
	 * @param list<string> $lines
	 */
	private static function isNumbered(array $lines): bool {
		$lines = array_filter(array_map(static fn (string $line): string => trim(str_replace('~~', '', $line)), $lines));
		$numbers = [];
		foreach ($lines as $line) {
			if (preg_match(self::ROW_NUMBER, $line, $match)) {
				$numbers[] = (int)$match[1];
			}
		}
		// An item over several lines has a number on the first alone.
		if (count($numbers) < self::MIN_NUMBERED || count($numbers) * 2 < count($lines)) {
			return false;
		}
		$byOne = 0;
		for ($i = 1; $i < count($numbers); $i++) {
			$step = $numbers[$i] - $numbers[$i - 1];
			if ($step < 1) {
				return false;
			}
			$byOne += $step === 1 ? 1 : 0;
		}
		return $byOne * 2 >= count($numbers) - 1;
	}

	/** The first and last of each run of circled or bracketed numbers in Unicode, and what the first stands for. */
	private const CIRCLED = [
		[0x2460, 0x2473, 1], [0x2474, 0x2487, 1], [0x24EA, 0x24EA, 0], [0x24EB, 0x24F4, 11], [0x24F5, 0x24FE, 1],
		[0x24FF, 0x24FF, 0], [0x2776, 0x277F, 1], [0x2780, 0x2789, 1], [0x278A, 0x2793, 1],
	];

	/** An amount that is circled on the paper may come as "④", "4️⃣" or "(4)", which nothing takes for a number. */
	private static function withPlainNumbers(string $line): string {
		$plain = (string)preg_replace_callback('/[\x{2460}-\x{2487}\x{24EA}-\x{24FF}\x{2776}-\x{2793}]\x{FE0F}?/u', static function (array $match): string {
			$code = mb_ord($match[0], 'UTF-8');
			foreach (self::CIRCLED as [$first, $last, $number]) {
				if ($code >= $first && $code <= $last) {
					return ' ' . ($code - $first + $number) . ' ';
				}
			}
			return $match[0];
		}, $line);
		$plain = (string)preg_replace(['/(\d)\x{FE0F}?\x{20E3}/u', '/^\((\d{1,3})\)/u'], ['$1 ', '$1 '], $plain);
		return $plain === $line ? $line : trim((string)preg_replace('/\s{2,}/u', ' ', $plain));
	}

	/** The line less what the model marked as crossed out: all of it, or a word that was written again. */
	private static function withoutCrossedOut(string $line): string {
		$left = trim((string)preg_replace(['/~~.*?~~/u', '/\s{2,}/u'], [' ', ' '], $line));
		// One marker by itself is from an item that runs on to another line.
		if (str_contains($left, '~~')) {
			return '';
		}
		// A bullet or an amount left over goes with its item.
		return $left !== $line && !preg_match('/\p{L}/u', $left) ? '' : $left;
	}
}
