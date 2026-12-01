<?php

declare(strict_types=1);

namespace OCA\Shopping_List\Controller;

use OCA\Shopping_List\Db\Item;
use OCA\Shopping_List\Db\ItemMapper;
use OCA\Shopping_List\Db\ListShare;
use OCA\Shopping_List\Db\ShoppingListMapper;
use OCA\Shopping_List\Service\NoPermissionException;
use OCA\Shopping_List\Service\NotFoundException;
use OCA\Shopping_List\Service\PasswordRequiredException;
use OCA\Shopping_List\Service\ShopAreaService;
use OCA\Shopping_List\Db\ShopAreaMapper;
use OCA\Shopping_List\Service\AddedItemNotifications;
use OCA\Shopping_List\Service\AmountMemory;
use OCA\Shopping_List\Service\GuestName;
use OCA\Shopping_List\Service\ItemImageService;
use OCA\Shopping_List\Service\ItemService;
use OCA\Shopping_List\Service\PublicShareAccess;
use OCA\Shopping_List\Service\ShareService;
use DateTime;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\BruteForceProtection;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\OCSController;
use OCP\IRequest;

class PublicListController extends OCSController {
	public function __construct(
		string $appName,
		IRequest $request,
		private ShareService $shareService,
		private ShoppingListMapper $listMapper,
		private ItemMapper $itemMapper,
		private ShopAreaMapper $areaMapper,
		private ShopAreaService $areaService,
		private PublicShareAccess $access,
		private ItemService $itemService,
		private ItemImageService $images,
		private AmountMemory $amounts,
		private AddedItemNotifications $added,
	) {
		parent::__construct($appName, $request);
	}

	/**
	 * Validate token and check session-based password auth.
	 */
	private function authenticate(string $token): ListShare {
		return $this->access->resolve($token);
	}

	private function assertWrite(ListShare $share): void {
		$this->access->assertWrite($share);
	}

	/**
	 * @throws NotFoundException when the item is gone or belongs to another list
	 */
	private function findItem(ListShare $share, int $id): Item {
		try {
			$item = $this->itemMapper->find($id);
		} catch (DoesNotExistException) {
			throw new NotFoundException('Item not found');
		}
		if ($item->getListId() !== $share->getListId()) {
			throw new NotFoundException('Item not found');
		}
		return $item;
	}

	/**
	 * The name the guest sent, tidied. A link set to require one refuses
	 * a change without it, so every guest's add and tick has a name on it.
	 *
	 * @throws \InvalidArgumentException when the link requires a name and none was given
	 */
	private function guestName(ListShare $share): ?string {
		$name = GuestName::clean($this->request->getParam('guestName'));
		if ($name === null && $share->requiresGuestName()) {
			throw new \InvalidArgumentException('Name required');
		}
		return $name;
	}

	/** A name sent through the link, held to the rules for adding an item. Null when it can't be one. */
	private static function validName(mixed $name): ?string {
		if (!is_string($name)) {
			return null;
		}
		$name = trim($name);
		return $name === '' || mb_strlen($name) > 255 ? null : $name;
	}

	/**
	 * A shop area id sent through the link, which has to be one of the
	 * list's own areas.
	 *
	 * @throws \InvalidArgumentException
	 */
	private function areaFor(ListShare $share, mixed $id): ?int {
		if ($id === null) {
			return null;
		}
		try {
			$area = is_numeric($id) ? $this->areaService->find((int)$id) : null;
		} catch (NotFoundException) {
			$area = null;
		}
		if ($area === null || $area->getListId() !== $share->getListId()) {
			throw new \InvalidArgumentException('Invalid shop area');
		}
		return $area->getId();
	}

	/**
	 * Shape items for the public: never members' user ids, and not their
	 * names either when the owner turned them off for the link; guests'
	 * names always show.
	 *
	 * @template T of Item|Item[]
	 * @param T $items
	 * @return T
	 */
	private function forLink(ListShare $share, Item|array $items): Item|array {
		foreach (is_array($items) ? $items : [$items] as $item) {
			$item->forPublic($share->showsNames());
		}
		return $items;
	}

	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 30, period: 60)]
	public function show(string $token): DataResponse {
		try {
			$share = $this->authenticate($token);
			$list = $this->listMapper->find($share->getListId());
			return new DataResponse([
				'title' => $list->getTitle(),
				'permission' => $share->getPermission(),
				'requireGuestName' => $share->requiresGuestName(),
			]);
		} catch (PasswordRequiredException) {
			return new DataResponse(['passwordRequired' => true], Http::STATUS_FORBIDDEN);
		} catch (NotFoundException) {
			return new DataResponse(['message' => 'Not found'], Http::STATUS_NOT_FOUND);
		}
	}

	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 5, period: 60)]
	#[BruteForceProtection(action: 'shopping_list_public_auth')]
	public function auth(string $token): DataResponse {
		try {
			$share = $this->shareService->validatePublicAccess($token, $this->request->getParam('password'));
			$this->access->grant($share);
			return new DataResponse([
				'title' => $this->listMapper->find($share->getListId())->getTitle(),
				'permission' => $share->getPermission(),
				'requireGuestName' => $share->requiresGuestName(),
			]);
		} catch (PasswordRequiredException) {
			return new DataResponse(['passwordRequired' => true], Http::STATUS_FORBIDDEN);
		} catch (NoPermissionException) {
			// A wrong password slows down this address's next tries
			$response = new DataResponse(['message' => 'Invalid password'], Http::STATUS_FORBIDDEN);
			$response->throttle(['token' => $token]);
			return $response;
		} catch (NotFoundException) {
			return new DataResponse(['message' => 'Not found'], Http::STATUS_NOT_FOUND);
		}
	}

	/**
	 * Turn an invite code typed into the Android app into the link's token.
	 * It gives nothing the link wouldn't: a protected list still asks for
	 * its password through auth().
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 10, period: 60)]
	#[BruteForceProtection(action: 'shopping_list_public_code')]
	public function resolveCode(string $code): DataResponse {
		try {
			$share = $this->shareService->findShareByCode($code);
			return new DataResponse(['token' => $share->getToken()]);
		} catch (NotFoundException) {
			// A wrong guess slows down this address's next ones; the input is
			// cut short as it goes into the throttle log
			$response = new DataResponse(['message' => 'Not found'], Http::STATUS_NOT_FOUND);
			$response->throttle(['code' => mb_substr($code, 0, 16)]);
			return $response;
		}
	}

	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 30, period: 60)]
	public function items(string $token): DataResponse {
		try {
			$share = $this->authenticate($token);
			return new DataResponse($this->forLink($share, $this->itemMapper->findAllByList($share->getListId())));
		} catch (PasswordRequiredException) {
			return new DataResponse(['passwordRequired' => true], Http::STATUS_FORBIDDEN);
		} catch (NotFoundException) {
			return new DataResponse(['message' => 'Not found'], Http::STATUS_NOT_FOUND);
		}
	}

	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 30, period: 60)]
	public function createItem(string $token): DataResponse {
		try {
			$share = $this->authenticate($token);
			$this->assertWrite($share);

			$name = self::validName($this->request->getParam('name', ''));
			if ($name === null) {
				return new DataResponse(['message' => 'Invalid name'], Http::STATUS_BAD_REQUEST);
			}
			$guestName = $this->guestName($share);

			// The public page sends no area at all, so a guest's item is placed
			// here: by the list's keywords, else in the list's default area.
			$shopAreaId = $this->areaFor($share, $this->request->getParam('shopAreaId'))
				?? $this->areaService->detectArea($share->getListId(), $name)
				?? $this->areaService->defaultAreaFor($share->getListId());
			$quantity = $this->request->getParam('quantity');
			$quantity = $quantity === null ? null : (string)$quantity;
			$item = new Item();
			$item->setListId($share->getListId());
			$item->setName($name);
			// A name added on its own gets the amount it had last time in this list.
			$item->setQuantity($quantity ?? $this->amounts->recall($share->getListId(), $name) ?? '1');
			$item->setUnit($this->request->getParam('unit'));
			$item->setShopAreaId($shopAreaId);
			$item->setChecked(false);
			$item->setSortOrder(0);
			$item->setImageKey($this->images->rememberedKey($share->getListId(), $name));
			$item->setAddedBy(null);
			$item->setAddedByName($guestName);
			$now = new DateTime();
			$item->setCreatedAt($now);
			$item->setUpdatedAt($now);

			$item = $this->itemMapper->insert($item);
			if ($quantity !== null && $this->request->getParam('quantityExplicit')) {
				$this->amounts->remember($share->getListId(), $name, $quantity);
			}
			$this->added->itemAdded($share->getListId(), $name, null, $item->getAddedByName());

			return new DataResponse($this->forLink($share, $item), Http::STATUS_CREATED);
		} catch (\InvalidArgumentException $e) {
			return new DataResponse(['message' => $e->getMessage()], Http::STATUS_BAD_REQUEST);
		} catch (PasswordRequiredException) {
			return new DataResponse(['passwordRequired' => true], Http::STATUS_FORBIDDEN);
		} catch (NoPermissionException $e) {
			return new DataResponse(['message' => $e->getMessage()], Http::STATUS_FORBIDDEN);
		} catch (NotFoundException) {
			return new DataResponse(['message' => 'Not found'], Http::STATUS_NOT_FOUND);
		}
	}

	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 30, period: 60)]
	public function updateItem(string $token, int $id): DataResponse {
		try {
			$share = $this->authenticate($token);
			$this->assertWrite($share);

			$item = $this->findItem($share, $id);

			$params = $this->request->getParams();
			if (isset($params['name'])) {
				$name = self::validName($params['name']);
				if ($name === null) {
					return new DataResponse(['message' => 'Invalid name'], Http::STATUS_BAD_REQUEST);
				}
				$renamed = ItemImageService::nameKey($name) !== ItemImageService::nameKey($item->getName());
				$item->setName($name);
				if ($renamed) {
					$remembered = $this->images->rememberedKey($item->getListId(), $name);
					if ($remembered !== null) {
						$item->setImageKey($remembered);
					}
				}
			}
			if (array_key_exists('quantity', $params)) {
				$item->setQuantity($params['quantity']);
			}
			if (array_key_exists('unit', $params)) {
				$item->setUnit($params['unit']);
			}
			if (array_key_exists('shopAreaId', $params)) {
				$item->setShopAreaId($this->areaFor($share, $params['shopAreaId']));
			}
			$item->setUpdatedAt(new DateTime());
			$item = $this->itemMapper->update($item);

			// Remember an amount the guest typed, not one a duplicate merge added up
			if (!empty($params['quantityExplicit']) && array_key_exists('quantity', $params)) {
				$quantity = $params['quantity'];
				$this->amounts->remember($item->getListId(), $item->getName(), $quantity === null ? null : (string)$quantity);
			}

			return new DataResponse($this->forLink($share, $item));
		} catch (\InvalidArgumentException $e) {
			return new DataResponse(['message' => $e->getMessage()], Http::STATUS_BAD_REQUEST);
		} catch (PasswordRequiredException) {
			return new DataResponse(['passwordRequired' => true], Http::STATUS_FORBIDDEN);
		} catch (NoPermissionException $e) {
			return new DataResponse(['message' => $e->getMessage()], Http::STATUS_FORBIDDEN);
		} catch (NotFoundException) {
			return new DataResponse(['message' => 'Not found'], Http::STATUS_NOT_FOUND);
		}
	}

	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 30, period: 60)]
	public function checkItem(string $token, int $id, bool $checked): DataResponse {
		try {
			$share = $this->authenticate($token);
			$this->assertWrite($share);

			$item = $this->findItem($share, $id);
			// Unticking clears the name, so it needs none
			$guestName = $checked ? $this->guestName($share) : null;

			$item->setChecked($checked);
			$item->setCheckedBy(null);
			$item->setCheckedByName($guestName);
			$item->setCheckedVia(null);
			$item->setUpdatedAt(new DateTime());

			return new DataResponse($this->forLink($share, $this->itemMapper->update($item)));
		} catch (\InvalidArgumentException $e) {
			return new DataResponse(['message' => $e->getMessage()], Http::STATUS_BAD_REQUEST);
		} catch (PasswordRequiredException) {
			return new DataResponse(['passwordRequired' => true], Http::STATUS_FORBIDDEN);
		} catch (NoPermissionException $e) {
			return new DataResponse(['message' => $e->getMessage()], Http::STATUS_FORBIDDEN);
		} catch (NotFoundException) {
			return new DataResponse(['message' => 'Not found'], Http::STATUS_NOT_FOUND);
		}
	}

	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 30, period: 60)]
	public function deleteItem(string $token, int $id): DataResponse {
		try {
			$share = $this->authenticate($token);
			$this->assertWrite($share);

			$item = $this->findItem($share, $id);

			$this->itemService->deleteEntity($item, '');
			return new DataResponse(null, Http::STATUS_NO_CONTENT);
		} catch (PasswordRequiredException) {
			return new DataResponse(['passwordRequired' => true], Http::STATUS_FORBIDDEN);
		} catch (NoPermissionException $e) {
			return new DataResponse(['message' => $e->getMessage()], Http::STATUS_FORBIDDEN);
		} catch (NotFoundException) {
			return new DataResponse(['message' => 'Not found'], Http::STATUS_NOT_FOUND);
		}
	}

	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 30, period: 60)]
	public function reorder(string $token, array $sortedIds): DataResponse {
		try {
			$share = $this->authenticate($token);
			$this->assertWrite($share);
			$listId = $share->getListId();

			// Validate all IDs belong to this list
			$listItems = $this->itemMapper->findAllByList($listId);
			$validIds = array_map(fn($i) => $i->getId(), $listItems);
			foreach ($sortedIds as $id) {
				if (!in_array((int)$id, $validIds, true)) {
					throw new NotFoundException('Item not found');
				}
			}

			foreach ($sortedIds as $index => $id) {
				$this->itemMapper->updateSortOrder((int)$id, $index);
			}
			return new DataResponse(null);
		} catch (PasswordRequiredException) {
			return new DataResponse(['passwordRequired' => true], Http::STATUS_FORBIDDEN);
		} catch (NoPermissionException $e) {
			return new DataResponse(['message' => $e->getMessage()], Http::STATUS_FORBIDDEN);
		} catch (NotFoundException) {
			return new DataResponse(['message' => 'Not found'], Http::STATUS_NOT_FOUND);
		}
	}

	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 30, period: 60)]
	public function areas(string $token): DataResponse {
		try {
			$share = $this->authenticate($token);
			return new DataResponse($this->areaService->findAll($share->getListId()));
		} catch (PasswordRequiredException) {
			return new DataResponse(['passwordRequired' => true], Http::STATUS_FORBIDDEN);
		} catch (NotFoundException) {
			return new DataResponse(['message' => 'Not found'], Http::STATUS_NOT_FOUND);
		}
	}
}
