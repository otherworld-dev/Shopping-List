<?php

declare(strict_types=1);

namespace OCA\Shopping_List\Service;

use OCA\Shopping_List\Db\SharedKeywords;
use OCA\Shopping_List\Db\SharedKeywordsMapper;
use OCA\Shopping_List\Db\ShopArea;
use OCA\Shopping_List\Db\ShopAreaMapper;
use OCA\Shopping_List\Db\ShoppingListMapper;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\IDBConnection;
use OCP\IL10N;

class ShopAreaService {
	public function __construct(
		private ShopAreaMapper $mapper,
		private IDBConnection $db,
		private IL10N $l,
		private ShoppingListMapper $lists,
		private SharedKeywordsMapper $shared,
	) {
	}

	/**
	 * The key an area has in its owner's shared keywords: the stable English
	 * name of a default area, otherwise its own name, folded so "Dairy" in one
	 * list and "dairy" in another are the same area.
	 */
	public function areaKey(ShopArea $area): string {
		$key = $area->getNameKey();
		return $this->fold($key !== null && $key !== '' ? $key : $area->getName());
	}

	/**
	 * The owner and their shared keywords for a list that uses them, or null
	 * for a list that doesn't (or is gone).
	 *
	 * @return array{string, array<string, SharedKeywords>}|null
	 */
	private function sharedPoolFor(int $listId): ?array {
		try {
			$list = $this->lists->find($listId);
		} catch (DoesNotExistException) {
			return null;
		}
		if ($list->getUseSharedKeywords() !== true) {
			return null;
		}
		return [$list->getUserId(), $this->shared->findByUser($list->getUserId())];
	}

	/**
	 * Translate default-area names and fill in each area's shared keywords,
	 * the shape every endpoint returns areas in.
	 *
	 * @param ShopArea[] $areas
	 * @return ShopArea[]
	 */
	private function decorate(array $areas, int $listId): array {
		return $this->translateNames($this->withShared($areas, $listId));
	}

	/**
	 * Fill in each area's shared keywords, leaving the stored names alone
	 * (matching compares stored names).
	 *
	 * @param ShopArea[] $areas
	 * @return ShopArea[]
	 */
	private function withShared(array $areas, int $listId): array {
		$pool = $this->sharedPoolFor($listId);
		foreach ($areas as $area) {
			$row = $pool !== null ? ($pool[1][$this->areaKey($area)] ?? null) : null;
			$area->setSharedKeywords($row !== null ? $row->getKeywordsArray() : []);
		}
		return $areas;
	}

	// [stable English name, sortOrder, color]. Keyword sets live in
	// resources/keywords/<lang>.json (translatable via Crowdin) and are loaded
	// at seed time by loadKeywordDefaults(), keyed by the English name below.
	private const DEFAULTS = [
		['Produce', 0, '#4CAF50'],
		['Dairy', 1, '#2196F3'],
		['Bakery', 2, '#FF9800'],
		['Meat & Seafood', 3, '#F44336'],
		['Frozen', 4, '#00BCD4'],
		['Beverages', 5, '#9C27B0'],
		['Snacks', 6, '#FF5722'],
		['Household', 7, '#607D8B'],
		['Personal Care', 8, '#E91E63'],
		['General', 9, '#795548'],
		['Pets', 10, '#8D6E63'],
		['Other', 11, '#9E9E9E'],
	];

	/**
	 * Load per-area keyword defaults for a language, keyed by stable English
	 * area name. Each area's value is a comma/newline-joined string (one
	 * free-form list the translator edits in Crowdin). Falls back to English.
	 *
	 * @return array<string, string[]>
	 */
	private function loadKeywordDefaults(string $locale): array {
		// Try the full locale first ("pt_BR"), then the base code ("pt"), then
		// English — so a region can have its own pack or share the base language's,
		// and a missing/malformed pack always degrades gracefully.
		$norm = str_replace('-', '_', $locale);
		$base = strtok($norm, '_');
		$candidates = [];
		if ($norm !== '') {
			$candidates[] = $norm;
		}
		if ($base !== false && $base !== '' && $base !== $norm) {
			$candidates[] = $base;
		}
		$candidates[] = 'en';

		foreach ($candidates as $cand) {
			$parsed = $this->readKeywordFile($cand);
			if ($parsed !== null) {
				return $parsed;
			}
		}
		return [];
	}

	/**
	 * Read and normalize one keyword pack, or null if missing/unreadable/malformed.
	 *
	 * @return array<string, string[]>|null
	 */
	private function readKeywordFile(string $lang): ?array {
		$file = __DIR__ . '/../../resources/keywords/' . $lang . '.json';
		if (!is_file($file)) {
			return null;
		}
		$raw = file_get_contents($file);
		if ($raw === false) {
			return null;
		}
		$data = json_decode($raw, true);
		if (!is_array($data)) {
			return null;
		}

		$result = [];
		foreach ($data as $areaKey => $joined) {
			if (!is_string($joined)) {
				continue;
			}
			$tokens = preg_split('/[,\n]/', $joined) ?: [];
			$seen = [];
			foreach ($tokens as $token) {
				$kw = mb_strtolower(trim($token));
				if ($kw !== '') {
					$seen[$kw] = true;
				}
			}
			$result[$areaKey] = array_keys($seen);
		}
		return $result;
	}

	/**
	 * Seed default areas for a list. Only creates if list has zero areas.
	 */
	public function seedDefaults(int $listId): void {
		if ($this->mapper->countByList($listId) > 0) {
			return;
		}

		$keywordsByArea = $this->loadKeywordDefaults($this->l->getLanguageCode());

		$translatedNames = [
			'Produce' => $this->l->t('Produce'),
			'Dairy' => $this->l->t('Dairy'),
			'Bakery' => $this->l->t('Bakery'),
			'Meat & Seafood' => $this->l->t('Meat & Seafood'),
			'Frozen' => $this->l->t('Frozen'),
			'Beverages' => $this->l->t('Beverages'),
			'Snacks' => $this->l->t('Snacks'),
			'Household' => $this->l->t('Household'),
			'Personal Care' => $this->l->t('Personal Care'),
			'General' => $this->l->t('General'),
			'Pets' => $this->l->t('Pets'),
			'Other' => $this->l->t('Other'),
		];

		foreach (self::DEFAULTS as [$name, $sortOrder, $color]) {
			$area = new ShopArea();
			$area->setListId($listId);
			$area->setName($translatedNames[$name] ?? $name);
			$area->setNameKey($name);
			$area->setSortOrder($sortOrder);
			$area->setColor($color);
			$area->setKeywordsArray($keywordsByArea[$name] ?? []);
			$this->mapper->insert($area);
		}
	}

	/**
	 * Get all areas for a list, with default-area names translated into the
	 * viewer's language (see translateNames()).
	 *
	 * @return ShopArea[]
	 */
	public function findAll(int $listId): array {
		return $this->decorate($this->mapper->findByList($listId), $listId);
	}

	/**
	 * Translate default-area names into the viewer's language for display.
	 *
	 * Default areas carry a stable English name_key; we resolve it through IL10N
	 * so every viewer of a (possibly shared) list sees the names in their own
	 * language, and existing lists pick up translations added after they were
	 * created. Areas without a key (user-renamed or non-default) keep their
	 * stored name. The name is only overwritten in-memory for serialization —
	 * the stored value (used for keyword matching, move, copy) is untouched.
	 *
	 * @param ShopArea[] $areas
	 * @return ShopArea[]
	 */
	private function translateNames(array $areas): array {
		foreach ($areas as $area) {
			$key = $area->getNameKey();
			if ($key !== null && $key !== '') {
				$area->setName($this->l->t($key));
			}
		}
		return $areas;
	}

	public function find(int $id): ShopArea {
		try {
			return $this->mapper->find($id);
		} catch (\OCP\AppFramework\Db\DoesNotExistException) {
			throw new NotFoundException('Shop area not found');
		}
	}

	/**
	 * The list's default area: where a new item goes when the client sent no
	 * area for it, which is what a client does when no keyword matched. Null
	 * for a list with none, and for one that is gone.
	 */
	public function defaultAreaFor(int $listId): ?int {
		try {
			return $this->lists->find($listId)->getDefaultAreaId();
		} catch (DoesNotExistException) {
			return null;
		}
	}

	/**
	 * Pick a shop area in the target list for an item being moved there:
	 * first an area with the same name as the source area, otherwise keyword
	 * detection on the item name (longest match wins), otherwise the target
	 * list's default area, which is null (uncategorized) when it has none.
	 * Mirrors the frontend detectArea() folding.
	 */
	public function findAreaForMove(int $targetListId, ?string $sourceAreaName, string $itemName): ?int {
		$areas = $this->withShared($this->mapper->findByList($targetListId), $targetListId);

		if ($sourceAreaName !== null && $sourceAreaName !== '') {
			$foldedSource = $this->fold($sourceAreaName);
			foreach ($areas as $area) {
				if ($this->fold($area->getName()) === $foldedSource) {
					return $area->getId();
				}
			}
		}

		return $this->keywordArea($areas, $itemName) ?? $this->defaultAreaFor($targetListId);
	}

	/**
	 * The area of a list whose keyword the item's name contains, or null when
	 * none does; the list's default is left to the caller. Mirrors the
	 * frontend detectArea(): the longest keyword wins, then a list's own
	 * keyword over a shared one, then the earlier area.
	 */
	public function detectArea(int $listId, string $itemName): ?int {
		return $this->keywordArea($this->withShared($this->mapper->findByList($listId), $listId), $itemName);
	}

	/**
	 * Scores each match as twice its folded length, plus one for the list's own
	 * keywords, so a tie in length goes to the list's keyword and only a
	 * strictly better score moves the pick to a later area.
	 *
	 * @param ShopArea[] $areas
	 */
	private function keywordArea(array $areas, string $itemName): ?int {
		$needle = $this->fold($itemName);
		$bestId = null;
		$bestScore = 0;
		foreach ($areas as $area) {
			foreach ([[$area->getKeywordsArray(), 1], [$area->getSharedKeywords(), 0]] as [$keywords, $own]) {
				foreach ($keywords as $keyword) {
					$k = $this->fold($keyword);
					$score = mb_strlen($k) * 2 + $own;
					if ($k !== '' && $score > $bestScore && str_contains($needle, $k)) {
						$bestScore = $score;
						$bestId = $area->getId();
					}
				}
			}
		}
		return $bestId;
	}

	/**
	 * Accent- and case-insensitive fold matching the frontend fold():
	 * NFD, strip only the Latin combining-marks block (U+0300–U+036F) so other
	 * scripts (e.g. Japanese kana voicing) are preserved, then lowercase.
	 */
	private function fold(string $s): string {
		if (class_exists('\Normalizer')) {
			$s = \Normalizer::normalize($s, \Normalizer::FORM_D) ?: $s;
		}
		$s = preg_replace('/[\x{0300}-\x{036F}]/u', '', $s) ?? $s;
		return mb_strtolower($s);
	}

	/**
	 * Create an area at the end of the list's order, as copyAreas() does.
	 */
	public function create(int $listId, string $name, ?string $color, ?array $keywords): ShopArea {
		$maxSort = -1;
		foreach ($this->mapper->findByList($listId) as $existing) {
			$maxSort = max($maxSort, $existing->getSortOrder());
		}

		$area = new ShopArea();
		$area->setListId($listId);
		$area->setName($name);
		$area->setColor($color);
		$area->setSortOrder($maxSort + 1);
		if ($keywords !== null) {
			$area->setKeywordsArray($keywords);
		}

		return $this->mapper->insert($area);
	}

	/**
	 * Copy shop areas from one list into another. A target area with the same
	 * name has the source's keywords merged into it (union, keeping the target's
	 * color/order); otherwise the area is created and appended after the target's
	 * existing areas. Only category definitions are copied — items are untouched.
	 *
	 * @return ShopArea[] the target list's areas after the copy
	 */
	public function copyAreas(int $sourceListId, int $targetListId): array {
		if ($sourceListId === $targetListId) {
			return $this->mapper->findByList($targetListId);
		}

		$sourceAreas = $this->mapper->findByList($sourceListId);
		$targetAreas = $this->mapper->findByList($targetListId);

		// Match by folded name (accent/case-insensitive) like the rest of the app
		$byName = [];
		$maxSort = -1;
		foreach ($targetAreas as $area) {
			$byName[$this->fold($area->getName())] = $area;
			$maxSort = max($maxSort, $area->getSortOrder());
		}

		// All-or-nothing: a mid-loop failure must not leave a half-copied list
		$this->db->beginTransaction();
		try {
			foreach ($sourceAreas as $src) {
				$existing = $byName[$this->fold($src->getName())] ?? null;
				if ($existing !== null) {
					$keywords = $existing->getKeywordsArray();
					$seen = array_fill_keys($keywords, true);
					$changed = false;
					foreach ($src->getKeywordsArray() as $kw) {
						if (!isset($seen[$kw])) {
							$keywords[] = $kw;
							$seen[$kw] = true;
							$changed = true;
						}
					}
					if ($changed) {
						$existing->setKeywordsArray($keywords);
						$this->mapper->update($existing);
					}
				} else {
					$area = new ShopArea();
					$area->setListId($targetListId);
					$area->setName($src->getName());
					$area->setNameKey($src->getNameKey());
					$area->setColor($src->getColor());
					$area->setSortOrder(++$maxSort);
					$area->setKeywordsArray($src->getKeywordsArray());
					$this->mapper->insert($area);
				}
			}
			$this->db->commit();
		} catch (\Throwable $e) {
			$this->db->rollBack();
			throw $e;
		}

		return $this->decorate($this->mapper->findByList($targetListId), $targetListId);
	}

	/**
	 * Merge the viewer's language keyword pack into this list's default areas
	 * (matched by name_key). Additive union — existing and learned keywords are
	 * kept, the pack's words are added on top. Lets an existing list (seeded in
	 * another language) pick up a newly-translated keyword set without recreating
	 * it. Areas without a default key (custom areas) are left untouched.
	 *
	 * @return ShopArea[] the list's areas after the merge
	 */
	public function applyLanguageKeywords(int $listId): array {
		$keywordsByArea = $this->loadKeywordDefaults($this->l->getLanguageCode());
		if ($keywordsByArea === []) {
			return $this->decorate($this->mapper->findByList($listId), $listId);
		}

		$areas = $this->mapper->findByList($listId);
		$this->db->beginTransaction();
		try {
			foreach ($areas as $area) {
				$key = $area->getNameKey();
				if ($key === null || $key === '' || !isset($keywordsByArea[$key])) {
					continue;
				}
				$keywords = $area->getKeywordsArray();
				$seen = array_fill_keys($keywords, true);
				$changed = false;
				foreach ($keywordsByArea[$key] as $kw) {
					if (!isset($seen[$kw])) {
						$keywords[] = $kw;
						$seen[$kw] = true;
						$changed = true;
					}
				}
				if ($changed) {
					$area->setKeywordsArray($keywords);
					$this->mapper->update($area);
				}
			}
			$this->db->commit();
		} catch (\Throwable $e) {
			$this->db->rollBack();
			throw $e;
		}

		return $this->decorate($this->mapper->findByList($listId), $listId);
	}

	public function update(int $id, int $listId, ?string $name, ?string $color, ?int $sortOrder, ?array $keywords): ShopArea {
		try {
			$area = $this->mapper->find($id);
		} catch (\OCP\AppFramework\Db\DoesNotExistException) {
			throw new NotFoundException('Shop area not found');
		}

		if ($area->getListId() !== $listId) {
			throw new NoPermissionException('Area does not belong to this list');
		}

		if ($name !== null) {
			// An explicit rename makes the name custom — drop the default key so it
			// is no longer re-translated and the user's wording is kept verbatim.
			$area->setName($name);
			$area->setNameKey(null);
		}
		if ($color !== null) {
			$area->setColor($color);
		}
		if ($sortOrder !== null) {
			$area->setSortOrder($sortOrder);
		}
		if ($keywords !== null) {
			$area->setKeywordsArray($keywords);
		}

		return $this->decorate([$this->mapper->update($area)], $listId)[0];
	}

	/**
	 * Learn a keyword from an explicit user area assignment.
	 * Adds the normalized item name to the target area and removes it from other areas in the same list.
	 *
	 * On a list that uses shared keywords, the owner's choice is learned into
	 * their shared keywords instead (and taken out of this list's own, so the
	 * shared one decides). Anyone else's choice stays with this list, where it
	 * beats a shared keyword of the same length.
	 */
	public function learnKeyword(int $listId, int $areaId, string $itemName, ?string $userId = null): void {
		$keyword = mb_strtolower(trim($itemName));
		if ($keyword === '') {
			return;
		}

		$areas = $this->mapper->findByList($listId);
		$pool = $this->sharedPoolFor($listId);
		if ($pool !== null && $userId !== null && $pool[0] === $userId) {
			$this->learnShared($areas, $areaId, $keyword, $pool[0], $pool[1]);
			return;
		}

		foreach ($areas as $area) {
			$keywords = $area->getKeywordsArray();
			if ($area->getId() === $areaId) {
				// Add to target area if not already present
				if (!in_array($keyword, $keywords, true)) {
					$keywords[] = $keyword;
					$area->setKeywordsArray($keywords);
					$this->mapper->update($area);
				}
			} else {
				// Remove from other areas
				$filtered = array_filter($keywords, fn($k) => $k !== $keyword);
				if (count($filtered) !== count($keywords)) {
					$area->setKeywordsArray(array_values($filtered));
					$this->mapper->update($area);
				}
			}
		}
	}

	/**
	 * @param ShopArea[] $areas the list's areas
	 * @param array<string, SharedKeywords> $rows the owner's shared keywords by area key
	 */
	private function learnShared(array $areas, int $areaId, string $keyword, string $ownerId, array $rows): void {
		$target = null;
		foreach ($areas as $area) {
			if ($area->getId() === $areaId) {
				$target = $area;
			}
		}
		if ($target === null) {
			return;
		}
		$targetKey = $this->areaKey($target);

		$this->db->beginTransaction();
		try {
			foreach ($rows as $key => $row) {
				if ($key === $targetKey) {
					continue;
				}
				$keywords = $row->getKeywordsArray();
				$filtered = array_values(array_filter($keywords, fn ($k) => $k !== $keyword));
				if (count($filtered) !== count($keywords)) {
					$this->shared->put($ownerId, $key, $filtered, $row);
				}
			}
			$current = isset($rows[$targetKey]) ? $rows[$targetKey]->getKeywordsArray() : [];
			if (!in_array($keyword, $current, true)) {
				$current[] = $keyword;
				$this->shared->put($ownerId, $targetKey, $current, $rows[$targetKey] ?? null);
			}
			foreach ($areas as $area) {
				$keywords = $area->getKeywordsArray();
				$filtered = array_values(array_filter($keywords, fn ($k) => $k !== $keyword));
				if (count($filtered) !== count($keywords)) {
					$area->setKeywordsArray($filtered);
					$this->mapper->update($area);
				}
			}
			$this->db->commit();
		} catch (\Throwable $e) {
			$this->db->rollBack();
			throw $e;
		}
	}

	/**
	 * Replace the owner's shared keywords for this area's key. Every list of
	 * theirs that uses shared keywords sees the change. The caller checks the
	 * user owns the list.
	 *
	 * @param string[] $keywords
	 * @throws NotFoundException
	 * @throws NoPermissionException when the area is not this list's
	 */
	public function setSharedKeywords(int $listId, int $areaId, array $keywords): ShopArea {
		$area = $this->find($areaId);
		if ($area->getListId() !== $listId) {
			throw new NoPermissionException('Area does not belong to this list');
		}
		try {
			$ownerId = $this->lists->find($listId)->getUserId();
		} catch (DoesNotExistException) {
			throw new NotFoundException('List not found');
		}
		$this->shared->put($ownerId, $this->areaKey($area), $this->cleanKeywords($keywords));
		return $this->decorate([$area], $listId)[0];
	}

	/**
	 * Move this list's own keywords into its owner's shared keywords, area by
	 * area. A keyword the shared keywords already file under a different area
	 * stays with this list, so neither this list nor the owner's other lists
	 * start sorting it differently. The caller checks the user owns the list.
	 *
	 * @return ShopArea[] the list's areas afterwards
	 * @throws NotFoundException
	 */
	public function moveKeywordsToShared(int $listId): array {
		try {
			$ownerId = $this->lists->find($listId)->getUserId();
		} catch (DoesNotExistException) {
			throw new NotFoundException('List not found');
		}
		$rows = $this->shared->findByUser($ownerId);
		$keyOf = [];
		foreach ($rows as $key => $row) {
			foreach ($row->getKeywordsArray() as $kw) {
				$keyOf[$kw] ??= $key;
			}
		}

		$areas = $this->mapper->findByList($listId);
		$this->db->beginTransaction();
		try {
			$added = [];
			foreach ($areas as $area) {
				$key = $this->areaKey($area);
				$kept = [];
				foreach ($area->getKeywordsArray() as $kw) {
					$owner = $keyOf[$kw] ?? null;
					if ($owner !== null && $owner !== $key) {
						$kept[] = $kw;
						continue;
					}
					if ($owner === null) {
						$keyOf[$kw] = $key;
						$added[$key][] = $kw;
					}
				}
				if (count($kept) !== count($area->getKeywordsArray())) {
					$area->setKeywordsArray($kept);
					$this->mapper->update($area);
				}
			}
			foreach ($added as $key => $words) {
				$current = isset($rows[$key]) ? $rows[$key]->getKeywordsArray() : [];
				$this->shared->put($ownerId, (string)$key, array_merge($current, $words), $rows[$key] ?? null);
			}
			$this->db->commit();
		} catch (\Throwable $e) {
			$this->db->rollBack();
			throw $e;
		}

		return $this->decorate($this->mapper->findByList($listId), $listId);
	}

	/**
	 * Trimmed, lower-cased, de-duplicated and non-empty, as learned keywords are.
	 *
	 * @param mixed[] $keywords
	 * @return string[]
	 */
	private function cleanKeywords(array $keywords): array {
		$seen = [];
		foreach ($keywords as $kw) {
			if (!is_string($kw)) {
				continue;
			}
			$k = mb_strtolower(trim($kw));
			if ($k !== '') {
				$seen[$k] = true;
			}
		}
		return array_map('strval', array_keys($seen));
	}

	public function delete(int $id, int $listId): void {
		try {
			$area = $this->mapper->find($id);
		} catch (\OCP\AppFramework\Db\DoesNotExistException) {
			throw new NotFoundException('Shop area not found');
		}

		if ($area->getListId() !== $listId) {
			throw new NoPermissionException('Area does not belong to this list');
		}

		// Nullify shop_area_id on affected items within this list
		$qb = $this->db->getQueryBuilder();
		$qb->update('shopping_list_items')
			->set('shop_area_id', $qb->createNamedParameter(null, \OCP\DB\QueryBuilder\IQueryBuilder::PARAM_NULL))
			->where($qb->expr()->eq('shop_area_id', $qb->createNamedParameter($id, \OCP\DB\QueryBuilder\IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->eq('list_id', $qb->createNamedParameter($listId, \OCP\DB\QueryBuilder\IQueryBuilder::PARAM_INT)))
			->executeStatement();

		// The list can't go on sending new items to an area that is gone.
		try {
			$list = $this->lists->find($listId);
			if ($list->getDefaultAreaId() === $id) {
				$list->setDefaultAreaId(null);
				$this->lists->update($list);
			}
		} catch (DoesNotExistException) {
			// no list, so no default to clear
		}

		$this->mapper->delete($area);
	}
}
