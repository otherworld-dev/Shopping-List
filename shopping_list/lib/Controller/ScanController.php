<?php

declare(strict_types=1);

namespace OCA\Shopping_List\Controller;

use OCA\Shopping_List\Service\ImageTooLargeException;
use OCA\Shopping_List\Service\InvalidImageException;
use OCA\Shopping_List\Service\NotFoundException;
use OCA\Shopping_List\Service\ScanService;
use OCA\Shopping_List\Service\ScanUnavailableException;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\UserRateLimit;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\OCSController;
use OCP\IRequest;

/**
 * Reads the items off a photo of a shopping list. Reading can take minutes, so
 * the upload answers at once with an id to ask after. Nothing is added to any
 * list: the client shows the lines to the user and adds what they keep.
 */
class ScanController extends OCSController {
	use UploadedImageTrait;

	public function __construct(
		string $appName,
		IRequest $request,
		private ScanService $service,
		private string $userId,
	) {
		parent::__construct($appName, $request);
	}

	/** Multipart form upload with the photo in the field "image". */
	#[NoAdminRequired]
	// A list in columns comes as one photo for each.
	#[UserRateLimit(limit: 120, period: 3600)]
	public function create(): DataResponse {
		$raw = $this->uploadedImage();
		if ($raw instanceof DataResponse) {
			return $raw;
		}
		try {
			return new DataResponse($this->service->start($raw, $this->userId), Http::STATUS_ACCEPTED);
		} catch (ImageTooLargeException $e) {
			return $this->tooLarge($e->getMessage());
		} catch (InvalidImageException $e) {
			return new DataResponse(['message' => $e->getMessage()], Http::STATUS_UNSUPPORTED_MEDIA_TYPE);
		} catch (ScanUnavailableException $e) {
			return new DataResponse(['message' => $e->getMessage()], Http::STATUS_PRECONDITION_FAILED);
		}
	}

	#[NoAdminRequired]
	public function show(int $id): DataResponse {
		try {
			return new DataResponse($this->service->get($id, $this->userId));
		} catch (NotFoundException $e) {
			return new DataResponse(['message' => $e->getMessage()], Http::STATUS_NOT_FOUND);
		}
	}

	/** Forgets a scan, finished or not. */
	#[NoAdminRequired]
	public function destroy(int $id): DataResponse {
		try {
			$this->service->delete($id, $this->userId);
			return new DataResponse(null);
		} catch (NotFoundException $e) {
			return new DataResponse(['message' => $e->getMessage()], Http::STATUS_NOT_FOUND);
		}
	}
}
