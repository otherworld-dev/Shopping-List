<?php

declare(strict_types=1);

namespace OCA\Shopping_List\Controller;

use OCA\Shopping_List\Service\ImageProcessor;
use OCA\Shopping_List\Service\IniSize;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\DataResponse;

/** Reading a photo sent as a multipart form upload in the field "image". */
trait UploadedImageTrait {
	/** The photo's bytes, or the response that says why there are none. */
	private function uploadedImage(): string|DataResponse {
		$file = $this->request->getUploadedFile('image');
		if (!is_array($file)) {
			// Once post_max_size is exceeded PHP drops the whole body, so nothing
			// reaches $_FILES. The Content-Length header still says why.
			$limit = IniSize::uploadLimit();
			if ($limit !== null && (int)$this->request->getHeader('Content-Length') > $limit) {
				return $this->tooLarge('Upload exceeds the server limit of ' . IniSize::human($limit));
			}
			return new DataResponse(['message' => 'No image uploaded'], Http::STATUS_BAD_REQUEST);
		}
		if (is_array($file['name'] ?? null)) {
			return new DataResponse(['message' => 'One image at a time'], Http::STATUS_BAD_REQUEST);
		}
		$error = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
		if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
			return $this->tooLarge('Upload exceeds the server limit of ' . (string)ini_get('upload_max_filesize'));
		}
		if ($error !== UPLOAD_ERR_OK) {
			return new DataResponse(['message' => 'Upload failed'], Http::STATUS_BAD_REQUEST);
		}
		if ((int)($file['size'] ?? 0) > ImageProcessor::MAX_UPLOAD_BYTES) {
			return $this->tooLarge('Image is larger than ' . IniSize::human(ImageProcessor::MAX_UPLOAD_BYTES));
		}
		$raw = @file_get_contents((string)($file['tmp_name'] ?? ''));
		if ($raw === false) {
			return new DataResponse(['message' => 'Upload failed'], Http::STATUS_BAD_REQUEST);
		}
		return $raw;
	}

	private function tooLarge(string $message): DataResponse {
		return new DataResponse(['message' => $message], Http::STATUS_REQUEST_ENTITY_TOO_LARGE);
	}
}
