<?php

declare(strict_types=1);

namespace OCA\Shopping_List\Service;

use OCA\Shopping_List\AppInfo\Application;
use OCP\Files\Folder;
use OCP\Files\IRootFolder;
use OCP\Files\NotFoundException;
use Psr\Log\LoggerInterface;

/**
 * Photos of lists while they wait to be read. Nextcloud only lets an AI task
 * use a file the user has access to, which rules out the appdata folder the
 * item photos live in. So they go in the user's own storage, in a folder
 * beside "files" rather than in it: it does not show in Files and does not
 * sync to their devices.
 */
class ScanStorage {
	private const FOLDER = 'shopping_list_scans';

	public function __construct(
		private IRootFolder $root,
		private LoggerInterface $logger,
	) {
	}

	/** @return int the file's id */
	public function store(string $userId, string $jpeg): int {
		$folder = $this->folder($userId) ?? $this->home($userId)->newFolder(self::FOLDER);
		return $folder->newFile(bin2hex(random_bytes(8)) . '.jpg', $jpeg)->getId();
	}

	/** Deletes a photo. One that is gone already is fine; any other failure is logged. */
	public function delete(string $userId, int $fileId): void {
		try {
			foreach ($this->folder($userId)?->getById($fileId) ?? [] as $file) {
				$file->delete();
			}
		} catch (NotFoundException) {
			// Deleted by a parallel request. Nothing left to do.
		} catch (\Exception $e) {
			$this->logger->warning('Could not delete a scanned list photo', [
				'app' => Application::APP_ID,
				'exception' => $e,
			]);
		}
	}

	private function folder(string $userId): ?Folder {
		$home = $this->home($userId);
		if (!$home->nodeExists(self::FOLDER)) {
			return null;
		}
		$folder = $home->get(self::FOLDER);
		return $folder instanceof Folder ? $folder : null;
	}

	private function home(string $userId): Folder {
		$home = $this->root->getUserFolder($userId)->getParent();
		if (!$home instanceof Folder) {
			throw new NotFoundException('The user has no home folder');
		}
		return $home;
	}
}
