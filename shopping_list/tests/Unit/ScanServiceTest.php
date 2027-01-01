<?php

declare(strict_types=1);

namespace OCA\Shopping_List\Tests\Unit;

use OCA\Shopping_List\BackgroundJob\ForgetScan;
use OCA\Shopping_List\Service\ImageProcessor;
use OCA\Shopping_List\Service\NotFoundException;
use OCA\Shopping_List\Service\ProcessedImage;
use OCA\Shopping_List\Service\ScanService;
use OCA\Shopping_List\Service\ScanStorage;
use OCA\Shopping_List\Service\ScanUnavailableException;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\IJobList;
use OCP\TaskProcessing\Exception\NotFoundException as TaskNotFoundException;
use OCP\TaskProcessing\IManager;
use OCP\TaskProcessing\Task;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class ScanServiceTest extends TestCase {
	private IManager&MockObject $tasks;
	private ImageProcessor&MockObject $images;
	private ScanStorage&MockObject $storage;
	private IJobList&MockObject $jobs;
	private ScanService $service;
	/** @var list<array{string, int}> */
	private array $deleted = [];

	protected function setUp(): void {
		$this->tasks = $this->createMock(IManager::class);
		$this->images = $this->createMock(ImageProcessor::class);
		$this->images->method('process')->willReturn(new ProcessedImage('full', 'thumb', 10, 10));
		$this->storage = $this->createMock(ScanStorage::class);
		$this->storage->method('store')->with('alice', 'full')->willReturn(71);
		$this->storage->method('delete')->willReturnCallback(function (string $user, int $id): void {
			$this->deleted[] = [$user, $id];
		});
		$this->jobs = $this->createMock(IJobList::class);
		$time = $this->createMock(ITimeFactory::class);
		$time->method('getTime')->willReturn(1000);
		$this->service = new ScanService($this->tasks, $this->images, $this->storage, $this->jobs, $time, $this->createMock(LoggerInterface::class));
	}

	private function available(): void {
		$this->tasks->method('getAvailableTaskTypes')->willReturn([ScanService::TASK_TYPE => []]);
	}

	private function task(int $status, string $appId = 'shopping_list', ?array $output = null): Task {
		$task = new Task(ScanService::TASK_TYPE, ['images' => [71], 'input' => 'x'], $appId, 'alice');
		$task->setId(5);
		$task->setStatus($status);
		$task->setOutput($output);
		return $task;
	}

	public function testStartHandsThePhotoToTheAiAndPlansTheCleanUp(): void {
		$this->available();
		$this->tasks->expects(self::once())->method('scheduleTask')->willReturnCallback(static function (Task $task): void {
			self::assertSame([71], $task->getInput()['images']);
			self::assertSame('alice', $task->getUserId());
			$task->setId(5);
		});
		$this->jobs->expects(self::once())->method('scheduleAfter')
			->with(ForgetScan::class, 1000 + 86400, ['id' => 5, 'userId' => 'alice', 'fileId' => 71]);

		self::assertSame(['id' => 5, 'status' => 'waiting'], $this->service->start('raw', 'alice'));
		self::assertSame([], $this->deleted);
	}

	public function testWithoutAnAiNothingIsStored(): void {
		$this->tasks->method('getAvailableTaskTypes')->willReturn([]);
		$this->storage->expects(self::never())->method('store');
		$this->expectException(ScanUnavailableException::class);
		$this->service->start('raw', 'alice');
	}

	public function testAPhotoTheAiWillNotTakeIsDeleted(): void {
		$this->available();
		$this->tasks->method('scheduleTask')->willThrowException(new \RuntimeException('no'));
		try {
			$this->service->start('raw', 'alice');
			self::fail('It should not have started');
		} catch (ScanUnavailableException) {
			self::assertSame([['alice', 71]], $this->deleted);
		}
	}

	public function testABrokenProviderMeansUnavailable(): void {
		$this->tasks->method('getAvailableTaskTypes')->willThrowException(new \Error('broken'));
		self::assertFalse($this->service->isAvailable());
	}

	public function testGetReportsWhereTheScanIsUpTo(): void {
		$this->tasks->method('getUserTask')->willReturnOnConsecutiveCalls(
			$this->task(Task::STATUS_RUNNING),
			$this->task(Task::STATUS_FAILED),
			$this->task(Task::STATUS_SUCCESSFUL, output: ['output' => "* Milk\n* Eggs"]),
		);
		self::assertSame(['id' => 5, 'status' => 'waiting'], $this->service->get(5, 'alice'));
		self::assertSame(['id' => 5, 'status' => 'failed'], $this->service->get(5, 'alice'));
		self::assertSame(['id' => 5, 'status' => 'done', 'lines' => ['Milk', 'Eggs']], $this->service->get(5, 'alice'));
	}

	public function testNoAnswerIsAFailureButNoListIsNot(): void {
		$this->tasks->method('getUserTask')->willReturnOnConsecutiveCalls(
			$this->task(Task::STATUS_SUCCESSFUL, output: ['output' => ' ']),
			$this->task(Task::STATUS_SUCCESSFUL, output: ['output' => 'NONE']),
		);
		self::assertSame(['id' => 5, 'status' => 'failed'], $this->service->get(5, 'alice'));
		self::assertSame(['id' => 5, 'status' => 'done', 'lines' => []], $this->service->get(5, 'alice'));
	}

	/** Task ids are server-wide, so one from the user's other apps must not be readable here. */
	public function testAnotherAppsTaskIsNotAScan(): void {
		$this->tasks->method('getUserTask')->willReturn($this->task(Task::STATUS_SUCCESSFUL, 'assistant', ['output' => 'private']));
		$this->expectException(NotFoundException::class);
		$this->service->get(5, 'alice');
	}

	public function testOnlyThisAppsPhotosAreDeleted(): void {
		$this->service->deletePhoto($this->task(Task::STATUS_SUCCESSFUL, 'assistant'));
		self::assertSame([], $this->deleted);
		$this->service->deletePhoto($this->task(Task::STATUS_SUCCESSFUL));
		self::assertSame([['alice', 71]], $this->deleted);
	}

	public function testForgetDeletesThePhotoEvenWhenTheTaskIsGone(): void {
		$this->tasks->method('getUserTask')->willThrowException(new TaskNotFoundException());
		$this->service->forget(5, 'alice', 71);
		self::assertSame([['alice', 71]], $this->deleted);
	}
}
