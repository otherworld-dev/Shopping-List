<?php

declare(strict_types=1);

namespace OCA\Shopping_List\Listener;

use OCA\Shopping_List\Service\ScanService;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\TaskProcessing\Events\AbstractTaskProcessingEvent;

/**
 * Deletes the photo of a list as soon as it has been read, or could not be.
 *
 * @template-implements IEventListener<AbstractTaskProcessingEvent>
 */
class ScanFinishedListener implements IEventListener {
	public function __construct(
		private ScanService $scans,
	) {
	}

	public function handle(Event $event): void {
		if ($event instanceof AbstractTaskProcessingEvent) {
			$this->scans->deletePhoto($event->getTask());
		}
	}
}
