<?php

declare(strict_types=1);

namespace OCA\Shopping_List\Service;

use OCA\Shopping_List\AppInfo\Application;
use OCA\Shopping_List\BackgroundJob\ForgetScan;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\IJobList;
use OCP\TaskProcessing\Exception\Exception as TaskException;
use OCP\TaskProcessing\Exception\NotFoundException as TaskNotFoundException;
use OCP\TaskProcessing\IManager;
use OCP\TaskProcessing\Task;
use Psr\Log\LoggerInterface;

/**
 * Has a photo of a shopping list read by whichever AI the administrator has
 * set up in Nextcloud. A scan is a Nextcloud AI task and nothing more, so the
 * task's id is the scan's id. The photo goes as soon as the task ends, and
 * whatever is left of the scan after KEEP_SECONDS.
 */
class ScanService {
	/** OCP\TaskProcessing\TaskTypes\AnalyzeImages::ID, a class that Nextcloud 30 and 31 do not have. */
	public const TASK_TYPE = 'core:analyze-images';
	/** Handwriting needs more detail than the photo of an item does. */
	public const MAX_SIDE = 1600;
	private const KEEP_SECONDS = 24 * 60 * 60;

	public const WAITING = 'waiting';
	public const DONE = 'done';
	public const FAILED = 'failed';

	public function __construct(
		private IManager $tasks,
		private ImageProcessor $images,
		private ScanStorage $storage,
		private IJobList $jobs,
		private ITimeFactory $time,
		private LoggerInterface $logger,
	) {
	}

	/** Whether the signed-in user can have a photo read. */
	public function isAvailable(): bool {
		try {
			return isset($this->tasks->getAvailableTaskTypes()[self::TASK_TYPE]);
		} catch (\Throwable $e) {
			// Another app's broken AI provider must not take this one down with it.
			$this->logger->warning('Could not look up the AI tasks', ['app' => Application::APP_ID, 'exception' => $e]);
			return false;
		}
	}

	/**
	 * @return array{id: int, status: string}
	 * @throws ImageTooLargeException
	 * @throws InvalidImageException
	 * @throws ScanUnavailableException
	 */
	public function start(string $raw, string $userId): array {
		if (!$this->isAvailable()) {
			throw new ScanUnavailableException('This server has no AI that can read photos');
		}
		$fileId = $this->storage->store($userId, $this->images->process($raw, self::MAX_SIDE)->full);
		$task = new Task(self::TASK_TYPE, ['images' => [$fileId], 'input' => ScanText::PROMPT], Application::APP_ID, $userId);
		try {
			$this->tasks->scheduleTask($task);
		} catch (\Throwable $e) {
			$this->storage->delete($userId, $fileId);
			$this->logger->error('Could not start reading a list photo', ['app' => Application::APP_ID, 'exception' => $e]);
			throw new ScanUnavailableException('The photo could not be handed to the AI');
		}
		$id = (int)$task->getId();
		$this->jobs->scheduleAfter(ForgetScan::class, $this->time->getTime() + self::KEEP_SECONDS, [
			'id' => $id, 'userId' => $userId, 'fileId' => $fileId,
		]);
		return ['id' => $id, 'status' => self::WAITING];
	}

	/**
	 * @return array{id: int, status: string, lines?: list<string>}
	 * @throws NotFoundException
	 */
	public function get(int $id, string $userId): array {
		$task = $this->find($id, $userId);
		return match ($task->getStatus()) {
			Task::STATUS_SUCCESSFUL => $this->result($id, trim((string)($task->getOutput()['output'] ?? ''))),
			Task::STATUS_FAILED, Task::STATUS_CANCELLED => ['id' => $id, 'status' => self::FAILED],
			default => ['id' => $id, 'status' => self::WAITING],
		};
	}

	/** @return array{id: int, status: string, lines?: list<string>} */
	private function result(int $id, string $answer): array {
		if ($answer === '') {
			// Not "no list in the photo", which it was asked to say. A model that
			// thinks first can use up its whole allowance before it answers.
			$this->logger->warning('The AI gave no answer about a list photo. Its limit on output tokens may be too low.', ['app' => Application::APP_ID]);
			return ['id' => $id, 'status' => self::FAILED];
		}
		return ['id' => $id, 'status' => self::DONE, 'lines' => ScanText::lines($answer)];
	}

	/** @throws NotFoundException */
	public function delete(int $id, string $userId): void {
		$task = $this->find($id, $userId);
		$this->deletePhoto($task);
		try {
			$this->tasks->deleteTask($task);
		} catch (TaskException $e) {
			$this->logger->warning('Could not delete a finished scan', ['app' => Application::APP_ID, 'exception' => $e]);
		}
	}

	/** Deletes the photo of a task that has ended. Tasks of other apps are left alone. */
	public function deletePhoto(Task $task): void {
		$userId = $task->getUserId();
		if ($task->getAppId() !== Application::APP_ID || $task->getTaskTypeId() !== self::TASK_TYPE || $userId === null) {
			return;
		}
		foreach ((array)($task->getInput()['images'] ?? []) as $fileId) {
			$this->storage->delete($userId, (int)$fileId);
		}
	}

	/** The last resort for a scan nobody came back for, or whose task never ran. */
	public function forget(int $id, string $userId, int $fileId): void {
		try {
			$this->delete($id, $userId);
		} catch (NotFoundException) {
			// The client has deleted it, as it should. The photo may still be there.
			$this->storage->delete($userId, $fileId);
		}
	}

	private function find(int $id, string $userId): Task {
		try {
			$task = $this->tasks->getUserTask($id, $userId);
		} catch (TaskNotFoundException) {
			throw new NotFoundException('Scan not found');
		}
		// Task ids are shared with every other app the user has AI tasks from.
		if ($task->getAppId() !== Application::APP_ID || $task->getTaskTypeId() !== self::TASK_TYPE) {
			throw new NotFoundException('Scan not found');
		}
		return $task;
	}
}
