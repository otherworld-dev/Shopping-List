<?php

declare(strict_types=1);

namespace OCA\Shopping_List;

use OCA\Shopping_List\AppInfo\Application;
use OCA\Shopping_List\Service\ImageProcessor;
use OCA\Shopping_List\Service\IniSize;
use OCA\Shopping_List\Service\ScanService;
use OCP\Capabilities\ICapability;
use OCP\Capabilities\IInitialStateExcludedCapability;

/**
 * Whether this server can read a list from a photo. It depends on the AI the
 * administrator has set up, not on this app's version, so it is not one of the
 * features in Capabilities. Kept apart from those as well because looking it
 * up asks every AI provider, which should not happen on every page load.
 */
class ScanCapability implements ICapability, IInitialStateExcludedCapability {
	public function __construct(
		private ScanService $scans,
	) {
	}

	public function getCapabilities(): array {
		if (!$this->scans->isAvailable()) {
			return [];
		}
		return [
			Application::APP_ID => [
				'listScan' => [
					'maxUploadBytes' => min(ImageProcessor::MAX_UPLOAD_BYTES, IniSize::uploadLimit() ?? PHP_INT_MAX),
					'maxSide' => ScanService::MAX_SIDE,
				],
			],
		];
	}
}
