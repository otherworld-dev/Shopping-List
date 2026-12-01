<?php

declare(strict_types=1);

namespace OCA\Shopping_List\Service;

use DateTime;
use OCA\Shopping_List\Db\ItemMapper;
use OCA\Shopping_List\Db\ShoppingList;
use OCA\Shopping_List\Db\ShoppingListMapper;
use OCA\Shopping_List\Db\UserListPreference;
use OCA\Shopping_List\Db\UserListPreferenceMapper;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\IDBConnection;
use OCP\IGroupManager;
use OCP\IUserManager;
use OCA\Shopping_List\Service\ShopAreaService;

class ListService {
	public function __construct(
		private ShoppingListMapper $mapper,
		private ShopAreaService $shopAreaService,
		private IGroupManager $groupManager,
		private IUserManager $userManager,
		private IDBConnection $db,
		private PushService $pushService,
		private UserListPreferenceMapper $preferenceMapper,
		private ItemImageCleanup $imageCleanup,
		private UserSettingsService $settings,
		private ItemMapper $itemMapper,
	) {
	}

	/**
	 * @return ShoppingList[]
	 */
	public function findAll(string $userId): array {
		$ownedLists = $this->mapper->findAllByUser($userId);
		foreach ($ownedLists as $list) {
			$list->setIsOwner(true);
			$list->setPermission(1);
		}

		$userShares = $this->mapper->findSharedWithUser($userId);

		$user = $this->userManager->get($userId);
		$userGroups = $user ? $this->groupManager->getUserGroupIds($user) : [];
		$groupShares = $this->mapper->findSharedWithGroups($userGroups);

		$sharedListPermissions = [];
		foreach ($groupShares as $listId => $perm) {
			$sharedListPermissions[$listId] = $perm;
		}
		foreach ($userShares as $listId => $perm) {
			if (!isset($sharedListPermissions[$listId]) || $perm > $sharedListPermissions[$listId]) {
				$sharedListPermissions[$listId] = $perm;
			}
		}

		$ownedIds = array_map(fn(ShoppingList $l) => $l->getId(), $ownedLists);
		$sharedListPermissions = array_diff_key($sharedListPermissions, array_flip($ownedIds));

		$sharedLists = $this->mapper->findByIds(array_keys($sharedListPermissions));
		foreach ($sharedLists as $list) {
			$list->setIsOwner(false);
			$list->setPermission($sharedListPermissions[$list->getId()] ?? 0);
		}

		$lists = array_merge($ownedLists, $sharedLists);
		$preferences = $this->preferenceMapper->findAllByUser($userId);
		$counts = $lists === [] ? [] : $this->itemMapper->countUncheckedByLists(array_map(fn (ShoppingList $l) => $l->getId(), $lists));
		foreach ($lists as $list) {
			$this->applyPreference($list, $preferences[$list->getId()] ?? null);
			$list->setUncheckedCount($counts[$list->getId()] ?? 0);
		}

		return ListOrder::sort($lists, $this->settings->listSort($userId));
	}

	/**
	 * @throws NotFoundException
	 */
	public function find(int $id, string $userId): ShoppingList {
		$this->assertAccess($id, $userId);
		$list = $this->mapper->find($id);
		$list->setIsOwner($list->getUserId() === $userId);
		if ($list->getIsOwner()) {
			$list->setPermission(1);
		} else {
			$list->setPermission($this->getPermission($id, $userId));
		}
		$this->applyPreference($list, $this->findPreference($id, $userId));
		return $list;
	}

	public function create(string $title, string $userId): ShoppingList {
		$list = new ShoppingList();
		$list->setUserId($userId);
		$list->setTitle($title);
		// New lists use the owner's shared keywords; older ones keep their own
		// matching until the owner switches it on.
		$list->setUseSharedKeywords(true);
		$now = new DateTime();
		$list->setCreatedAt($now);
		$list->setUpdatedAt($now);
		$list = $this->mapper->insert($list);
		$list->setIsOwner(true);
		$list->setPermission(1);

		// Seed default areas for this new list
		$this->shopAreaService->seedDefaults($list->getId());

		return $list;
	}

	/**
	 * @throws NotFoundException
	 * @throws NoPermissionException
	 */
	public function update(int $id, string $title, string $userId): ShoppingList {
		$this->assertWriteAccess($id, $userId);
		$list = $this->mapper->find($id);
		$list->setTitle($title);
		$list->setUpdatedAt(new DateTime());
		$list = $this->mapper->update($list);
		$list->setIsOwner($list->getUserId() === $userId);
		$list->setPermission($list->getIsOwner() ? 1 : $this->getPermission($id, $userId));
		$this->applyPreference($list, $this->findPreference($id, $userId));
		$this->pushService->notifyListUpdate($id, $userId);
		return $list;
	}

	/**
	 * Choose the area this list's new items go to when no keyword places
	 * them, or null for none. It is the list's own setting, the same for
	 * everyone on it, so anyone who can edit the list may change it.
	 *
	 * @throws NotFoundException
	 * @throws NoPermissionException
	 * @throws \InvalidArgumentException when the area is not one of this list's
	 */
	public function setDefaultArea(int $id, ?int $areaId, string $userId): ShoppingList {
		$this->assertWriteAccess($id, $userId);
		if ($areaId !== null) {
			try {
				$area = $this->shopAreaService->find($areaId);
			} catch (NotFoundException) {
				$area = null;
			}
			if ($area === null || $area->getListId() !== $id) {
				throw new \InvalidArgumentException('Invalid shop area');
			}
		}
		$list = $this->mapper->find($id);
		$list->setDefaultAreaId($areaId);
		$list->setUpdatedAt(new DateTime());
		$list = $this->mapper->update($list);
		$list->setIsOwner($list->getUserId() === $userId);
		$list->setPermission($list->getIsOwner() ? 1 : $this->getPermission($id, $userId));
		$this->applyPreference($list, $this->findPreference($id, $userId));
		$this->pushService->notifyListUpdate($id, $userId);
		return $list;
	}

	/**
	 * Switch the list's use of its owner's shared keywords on or off. Only the
	 * owner may, as the shared keywords are theirs.
	 *
	 * @throws NotFoundException
	 * @throws NoPermissionException
	 */
	public function setUseSharedKeywords(int $id, bool $enabled, string $userId): ShoppingList {
		$this->assertOwner($id, $userId);
		$list = $this->mapper->find($id);
		$list->setUseSharedKeywords($enabled);
		$list->setUpdatedAt(new DateTime());
		$list = $this->mapper->update($list);
		$list->setIsOwner(true);
		$list->setPermission(1);
		$this->applyPreference($list, $this->findPreference($id, $userId));
		$this->pushService->notifyListUpdate($id, $userId);
		return $list;
	}

	/**
	 * Pin or unpin a list for this user only. Anyone who can see the list may
	 * pin it; the others sharing it are not affected.
	 *
	 * @throws NotFoundException
	 */
	public function setPinned(int $id, bool $isPinned, string $userId): UserListPreference {
		$this->assertAccess($id, $userId);
		return $this->preferenceMapper->setPinned($userId, $id, $isPinned);
	}

	/**
	 * Save this user's own order for some of their lists (one section's
	 * worth). Every list must be one they can see, or nothing is saved.
	 *
	 * @param array<int|string> $listIds in the order wanted
	 * @return int[] the ids saved
	 * @throws NotFoundException
	 */
	public function reorder(array $listIds, string $userId): array {
		$ids = array_values(array_unique(array_map('intval', $listIds)));
		foreach ($ids as $id) {
			$this->assertAccess($id, $userId);
		}
		$this->preferenceMapper->setPositions($userId, $ids);
		return $ids;
	}

	private function findPreference(int $listId, string $userId): ?UserListPreference {
		try {
			return $this->preferenceMapper->find($userId, $listId);
		} catch (DoesNotExistException) {
			return null;
		}
	}

	private function applyPreference(ShoppingList $list, ?UserListPreference $pref): void {
		$list->setIsPinned($pref?->getIsPinned());
		$list->setPosition($pref?->getPosition());
	}

	/**
	 * @throws NotFoundException
	 * @throws NoPermissionException
	 */
	public function delete(int $id, string $userId): void {
		$this->assertOwner($id, $userId);
		$this->pushService->notifyListUpdate($id, $userId);
		$list = $this->mapper->find($id);

		$this->cascadeDelete($id);

		$this->mapper->delete($list);
	}

	public function assertAccess(int $listId, string $userId): void {
		try {
			$list = $this->mapper->find($listId);
		} catch (DoesNotExistException) {
			throw new NotFoundException('List not found');
		}

		if ($list->getUserId() === $userId) {
			return;
		}

		if ($this->getPermission($listId, $userId) >= 0) {
			return;
		}

		throw new NotFoundException('List not found');
	}

	public function assertWriteAccess(int $listId, string $userId): void {
		try {
			$list = $this->mapper->find($listId);
		} catch (DoesNotExistException) {
			throw new NotFoundException('List not found');
		}

		if ($list->getUserId() === $userId) {
			return;
		}

		if ($this->getPermission($listId, $userId) >= 1) {
			return;
		}

		throw new NoPermissionException('No write access');
	}

	public function assertOwner(int $listId, string $userId): void {
		try {
			$list = $this->mapper->find($listId);
		} catch (DoesNotExistException) {
			throw new NotFoundException('List not found');
		}

		if ($list->getUserId() !== $userId) {
			throw new NoPermissionException('Owner access required');
		}
	}

	private function getPermission(int $listId, string $userId): int {
		$userShares = $this->mapper->findSharedWithUser($userId);
		if (isset($userShares[$listId])) {
			return $userShares[$listId];
		}

		$user = $this->userManager->get($userId);
		$userGroups = $user ? $this->groupManager->getUserGroupIds($user) : [];
		$groupShares = $this->mapper->findSharedWithGroups($userGroups);
		if (isset($groupShares[$listId])) {
			return $groupShares[$listId];
		}

		return -1;
	}

	private function cascadeDelete(int $listId): void {
		// Collect item IDs first, then delete their tags
		$qb = $this->db->getQueryBuilder();
		$qb->select('id', 'image_key')
			->from('shopping_list_items')
			->where($qb->expr()->eq('list_id', $qb->createNamedParameter($listId)));
		$result = $qb->executeQuery();
		$rows = $result->fetchAll();
		$result->closeCursor();
		$itemIds = array_column($rows, 'id');
		$imageKeys = array_values(array_filter(array_column($rows, 'image_key')));

		if (!empty($itemIds)) {
			$qb = $this->db->getQueryBuilder();
			$qb->delete('shopping_list_itags')
				->where($qb->expr()->in('item_id', $qb->createNamedParameter($itemIds, \OCP\DB\QueryBuilder\IQueryBuilder::PARAM_INT_ARRAY)))
				->executeStatement();
		}

		// Delete items
		$qb = $this->db->getQueryBuilder();
		$qb->delete('shopping_list_items')
			->where($qb->expr()->eq('list_id', $qb->createNamedParameter($listId)))
			->executeStatement();

		// The photos stay remembered for their names; only files nothing uses go
		$this->imageCleanup->release($imageKeys);

		// Forget the amounts remembered for the list's item names
		$qb = $this->db->getQueryBuilder();
		$qb->delete('shopping_list_amounts')
			->where($qb->expr()->eq('list_id', $qb->createNamedParameter($listId)))
			->executeStatement();

		// Delete shares
		$qb = $this->db->getQueryBuilder();
		$qb->delete('shopping_list_shares')
			->where($qb->expr()->eq('list_id', $qb->createNamedParameter($listId)))
			->executeStatement();

		// Drop adds still waiting to be notified; the notifications already
		// sent go when they are next shown, as the list is gone
		$qb = $this->db->getQueryBuilder();
		$qb->delete('shopping_list_added')
			->where($qb->expr()->eq('list_id', $qb->createNamedParameter($listId)))
			->executeStatement();

		// Delete every user's preferences for the list
		$this->preferenceMapper->deleteByList($listId);

		// Delete areas
		$qb = $this->db->getQueryBuilder();
		$qb->delete('shopping_list_areas')
			->where($qb->expr()->eq('list_id', $qb->createNamedParameter($listId)))
			->executeStatement();
	}
}
