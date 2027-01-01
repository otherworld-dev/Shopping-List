<?php

declare(strict_types=1);

namespace OCA\Shopping_List\Controller;

use OCA\Shopping_List\Service\ImageTooLargeException;
use OCA\Shopping_List\Service\InvalidImageException;
use OCA\Shopping_List\Service\ItemImageService;
use OCA\Shopping_List\Service\NoPermissionException;
use OCA\Shopping_List\Service\NotFoundException;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\OCSController;
use OCP\IRequest;

/**
 * Upload and removal of an item's photo, as OCS so the web app and the
 * Android app make the same call. Serving the bytes is ImageController's
 * job: a JPEG does not fit in the OCS envelope.
 */
class ItemImageController extends OCSController {
	use UploadedImageTrait;

	public function __construct(
		string $appName,
		IRequest $request,
		private ItemImageService $service,
		private string $userId,
	) {
		parent::__construct($appName, $request);
	}

	/** Multipart form upload with the photo in the field "image". Answers with the updated item. */
	#[NoAdminRequired]
	public function upload(int $listId, int $id): DataResponse {
		$raw = $this->uploadedImage();
		if ($raw instanceof DataResponse) {
			return $raw;
		}

		try {
			return new DataResponse($this->service->attach($listId, $id, $raw, $this->userId));
		} catch (ImageTooLargeException $e) {
			return $this->tooLarge($e->getMessage());
		} catch (InvalidImageException $e) {
			return new DataResponse(['message' => $e->getMessage()], Http::STATUS_UNSUPPORTED_MEDIA_TYPE);
		} catch (NotFoundException $e) {
			return new DataResponse(['message' => $e->getMessage()], Http::STATUS_NOT_FOUND);
		} catch (NoPermissionException $e) {
			return new DataResponse(['message' => $e->getMessage()], Http::STATUS_FORBIDDEN);
		}
	}

	#[NoAdminRequired]
	public function remove(int $listId, int $id): DataResponse {
		try {
			return new DataResponse($this->service->remove($listId, $id, $this->userId));
		} catch (NotFoundException $e) {
			return new DataResponse(['message' => $e->getMessage()], Http::STATUS_NOT_FOUND);
		} catch (NoPermissionException $e) {
			return new DataResponse(['message' => $e->getMessage()], Http::STATUS_FORBIDDEN);
		}
	}
}
