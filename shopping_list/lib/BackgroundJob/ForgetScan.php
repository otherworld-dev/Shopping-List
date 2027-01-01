<?php

declare(strict_types=1);

namespace OCA\Shopping_List\BackgroundJob;

use OCA\Shopping_List\Service\ScanService;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\QueuedJob;

/** Runs a day after a list photo was sent, and deletes what is left of the scan. */
class ForgetScan extends QueuedJob {
	public function __construct(
		ITimeFactory $time,
		private ScanService $scans,
	) {
		parent::__construct($time);
	}

	protected function run($argument): void {
		$this->scans->forget((int)$argument['id'], (string)$argument['userId'], (int)$argument['fileId']);
	}
}
