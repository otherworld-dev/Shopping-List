<?php

declare(strict_types=1);

return [
	'routes' => [
		['name' => 'page#index', 'url' => '/', 'verb' => 'GET'],
		['name' => 'public_page#index', 'url' => '/s/{token}', 'verb' => 'GET'],
		['name' => 'backup#download', 'url' => '/backup/download', 'verb' => 'GET'],
		['name' => 'backup#restore', 'url' => '/backup/restore', 'verb' => 'POST'],

		// Item photos. Binary, so outside the OCS envelope. {key} is the item's
		// current imageKey; it changes on every replace, so these cache for good.
		['name' => 'image#show', 'url' => '/lists/{listId}/items/{id}/image/{key}', 'verb' => 'GET',
			'requirements' => ['listId' => '\d+', 'id' => '\d+', 'key' => '[a-f0-9]{16}']],
		['name' => 'image#thumbnail', 'url' => '/lists/{listId}/items/{id}/thumbnail/{key}', 'verb' => 'GET',
			'requirements' => ['listId' => '\d+', 'id' => '\d+', 'key' => '[a-f0-9]{16}']],
		['name' => 'public_image#show', 'url' => '/s/{token}/items/{id}/image/{key}', 'verb' => 'GET',
			'requirements' => ['id' => '\d+', 'key' => '[a-f0-9]{16}']],
		['name' => 'public_image#thumbnail', 'url' => '/s/{token}/items/{id}/thumbnail/{key}', 'verb' => 'GET',
			'requirements' => ['id' => '\d+', 'key' => '[a-f0-9]{16}']],
	],
	'ocs' => [
		// Lists
		['name' => 'list#index', 'url' => '/api/v1/lists', 'verb' => 'GET'],
		['name' => 'list#reorder', 'url' => '/api/v1/lists/reorder', 'verb' => 'POST'],
		['name' => 'list#show', 'url' => '/api/v1/lists/{id}', 'verb' => 'GET'],
		['name' => 'list#create', 'url' => '/api/v1/lists', 'verb' => 'POST'],
		['name' => 'list#update', 'url' => '/api/v1/lists/{id}', 'verb' => 'PUT'],
		['name' => 'list#destroy', 'url' => '/api/v1/lists/{id}', 'verb' => 'DELETE'],
		['name' => 'preferences#update', 'url' => '/api/v1/lists/{id}/preferences', 'verb' => 'PATCH'],
		['name' => 'list#setDefaultArea', 'url' => '/api/v1/lists/{id}/default-area', 'verb' => 'PUT'],
		['name' => 'list#setSharedKeywords', 'url' => '/api/v1/lists/{id}/shared-keywords', 'verb' => 'PUT'],

		// The user's own settings (not per list)
		['name' => 'settings#index', 'url' => '/api/v1/settings', 'verb' => 'GET'],
		['name' => 'settings#update', 'url' => '/api/v1/settings', 'verb' => 'PATCH'],

		// Items — static routes before parameterized ones
		['name' => 'item#index', 'url' => '/api/v1/lists/{listId}/items', 'verb' => 'GET'],
		['name' => 'item#create', 'url' => '/api/v1/lists/{listId}/items', 'verb' => 'POST'],
		['name' => 'item#reorder', 'url' => '/api/v1/lists/{listId}/items/reorder', 'verb' => 'POST'],
		['name' => 'item#clearChecked', 'url' => '/api/v1/lists/{listId}/items/checked', 'verb' => 'DELETE'],
		['name' => 'item#uncheckAll', 'url' => '/api/v1/lists/{listId}/items/uncheck-all', 'verb' => 'POST'],
		['name' => 'item#update', 'url' => '/api/v1/lists/{listId}/items/{id}', 'verb' => 'PUT'],
		['name' => 'item#check', 'url' => '/api/v1/lists/{listId}/items/{id}/check', 'verb' => 'PUT'],
		['name' => 'item#move', 'url' => '/api/v1/lists/{listId}/items/{id}/move', 'verb' => 'POST'],
		['name' => 'item#copy', 'url' => '/api/v1/lists/{listId}/items/{id}/copy', 'verb' => 'POST'],
		['name' => 'item#destroy', 'url' => '/api/v1/lists/{listId}/items/{id}', 'verb' => 'DELETE'],

		// Item photos (upload and removal; the bytes are served by the plain routes above)
		['name' => 'item_image#upload', 'url' => '/api/v1/lists/{listId}/items/{id}/image', 'verb' => 'POST'],
		['name' => 'item_image#remove', 'url' => '/api/v1/lists/{listId}/items/{id}/image', 'verb' => 'DELETE'],

		// Reading a list from a photo, with the server's own AI
		['name' => 'scan#create', 'url' => '/api/v1/scans', 'verb' => 'POST'],
		['name' => 'scan#show', 'url' => '/api/v1/scans/{id}', 'verb' => 'GET'],
		['name' => 'scan#destroy', 'url' => '/api/v1/scans/{id}', 'verb' => 'DELETE'],

		// Shares
		['name' => 'share#index', 'url' => '/api/v1/lists/{listId}/shares', 'verb' => 'GET'],
		['name' => 'share#create', 'url' => '/api/v1/lists/{listId}/shares', 'verb' => 'POST'],
		['name' => 'share#update', 'url' => '/api/v1/shares/{id}', 'verb' => 'PUT'],
		['name' => 'share#destroy', 'url' => '/api/v1/shares/{id}', 'verb' => 'DELETE'],

		// Link shares (authenticated, for owners)
		['name' => 'share#createLink', 'url' => '/api/v1/lists/{listId}/shares/link', 'verb' => 'POST'],
		['name' => 'share#updateLink', 'url' => '/api/v1/shares/{id}/link', 'verb' => 'PUT'],
		['name' => 'share#destroyLink', 'url' => '/api/v1/shares/{id}/link', 'verb' => 'DELETE'],

		// Public API (unauthenticated, token-based)
		['name' => 'public_list#resolveCode', 'url' => '/api/v1/public/code/{code}', 'verb' => 'GET'],
		['name' => 'public_list#show', 'url' => '/api/v1/public/{token}', 'verb' => 'GET'],
		['name' => 'public_list#auth', 'url' => '/api/v1/public/{token}/auth', 'verb' => 'POST'],
		['name' => 'public_list#items', 'url' => '/api/v1/public/{token}/items', 'verb' => 'GET'],
		['name' => 'public_list#createItem', 'url' => '/api/v1/public/{token}/items', 'verb' => 'POST'],
		['name' => 'public_list#reorder', 'url' => '/api/v1/public/{token}/items/reorder', 'verb' => 'POST'],
		['name' => 'public_list#updateItem', 'url' => '/api/v1/public/{token}/items/{id}', 'verb' => 'PUT'],
		['name' => 'public_list#checkItem', 'url' => '/api/v1/public/{token}/items/{id}/check', 'verb' => 'PUT'],
		['name' => 'public_list#deleteItem', 'url' => '/api/v1/public/{token}/items/{id}', 'verb' => 'DELETE'],
		['name' => 'public_list#areas', 'url' => '/api/v1/public/{token}/areas', 'verb' => 'GET'],

		// Shop Areas (list-scoped)
		['name' => 'shop_area#index', 'url' => '/api/v1/lists/{listId}/areas', 'verb' => 'GET'],
		['name' => 'shop_area#create', 'url' => '/api/v1/lists/{listId}/areas', 'verb' => 'POST'],
		['name' => 'shop_area#copy', 'url' => '/api/v1/lists/{listId}/areas/copy', 'verb' => 'POST'],
		['name' => 'shop_area#applyKeywords', 'url' => '/api/v1/lists/{listId}/areas/apply-keywords', 'verb' => 'POST'],
		['name' => 'shop_area#moveToShared', 'url' => '/api/v1/lists/{listId}/areas/move-to-shared', 'verb' => 'POST'],
		['name' => 'shop_area#update', 'url' => '/api/v1/lists/{listId}/areas/{id}', 'verb' => 'PUT'],
		['name' => 'shop_area#setShared', 'url' => '/api/v1/lists/{listId}/areas/{id}/shared-keywords', 'verb' => 'PUT'],
		['name' => 'shop_area#destroy', 'url' => '/api/v1/lists/{listId}/areas/{id}', 'verb' => 'DELETE'],

		// Tags
		['name' => 'tag#index', 'url' => '/api/v1/tags', 'verb' => 'GET'],
		['name' => 'tag#create', 'url' => '/api/v1/tags', 'verb' => 'POST'],
		['name' => 'tag#destroy', 'url' => '/api/v1/tags/{id}', 'verb' => 'DELETE'],
	],
];
