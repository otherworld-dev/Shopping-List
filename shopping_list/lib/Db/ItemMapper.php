<?php

declare(strict_types=1);

namespace OCA\Shopping_List\Db;

use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\MultipleObjectsReturnedException;
use OCP\AppFramework\Db\QBMapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/**
 * @template-extends QBMapper<Item>
 */
class ItemMapper extends QBMapper {
	public function __construct(IDBConnection $db) {
		parent::__construct($db, 'shopping_list_items', Item::class);
	}

	/**
	 * @throws DoesNotExistException
	 * @throws MultipleObjectsReturnedException
	 */
	public function find(int $id): Item {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)));
		return $this->findEntity($qb);
	}

	/**
	 * @return Item[]
	 */
	public function findAllByList(int $listId): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('list_id', $qb->createNamedParameter($listId, IQueryBuilder::PARAM_INT)))
			->orderBy('checked', 'ASC')
			->addOrderBy('sort_order', 'ASC')
			->addOrderBy('created_at', 'DESC');
		return $this->findEntities($qb);
	}

	/** Whether any item, in any list, still shows the photo with this key. */
	public function hasImageKey(string $imageKey): bool {
		$qb = $this->db->getQueryBuilder();
		$qb->select('id')
			->from($this->getTableName())
			->where($qb->expr()->eq('image_key', $qb->createNamedParameter($imageKey)))
			->setMaxResults(1);
		$result = $qb->executeQuery();
		$found = $result->fetch() !== false;
		$result->closeCursor();
		return $found;
	}

	/** Forget who ticked items off, for a user that no longer exists. */
	public function clearCheckedBy(string $userId): void {
		$qb = $this->db->getQueryBuilder();
		$qb->update($this->getTableName())
			->set('checked_by', $qb->createNamedParameter(null))
			->set('checked_by_name', $qb->createNamedParameter(null))
			->where($qb->expr()->eq('checked_by', $qb->createNamedParameter($userId)))
			->executeStatement();
	}

	/** Forget who added items, for a user that no longer exists. */
	public function clearAddedBy(string $userId): void {
		$qb = $this->db->getQueryBuilder();
		$qb->update($this->getTableName())
			->set('added_by', $qb->createNamedParameter(null))
			->set('added_by_name', $qb->createNamedParameter(null))
			->where($qb->expr()->eq('added_by', $qb->createNamedParameter($userId)))
			->executeStatement();
	}

	public function uncheckAll(int $listId): void {
		$qb = $this->db->getQueryBuilder();
		$qb->update($this->getTableName())
			->set('checked', $qb->createNamedParameter(false, IQueryBuilder::PARAM_BOOL))
			->set('checked_by', $qb->createNamedParameter(null))
			->set('checked_by_name', $qb->createNamedParameter(null))
			->set('checked_via', $qb->createNamedParameter(null))
			->where($qb->expr()->eq('list_id', $qb->createNamedParameter($listId, IQueryBuilder::PARAM_INT)))
			->executeStatement();
	}

	/**
	 * Delete all checked items for a list.
	 *
	 * @return int[] IDs of deleted items (for item_tag cleanup)
	 */
	public function deleteChecked(int $listId): array {
		// First get the IDs of checked items
		$qb = $this->db->getQueryBuilder();
		$qb->select('id')
			->from($this->getTableName())
			->where($qb->expr()->eq('list_id', $qb->createNamedParameter($listId, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->eq('checked', $qb->createNamedParameter(true, IQueryBuilder::PARAM_BOOL)));
		$result = $qb->executeQuery();
		$ids = [];
		while ($row = $result->fetch()) {
			$ids[] = (int)$row['id'];
		}
		$result->closeCursor();

		if (!empty($ids)) {
			$qb = $this->db->getQueryBuilder();
			$qb->delete($this->getTableName())
				->where($qb->expr()->in('id', $qb->createNamedParameter($ids, IQueryBuilder::PARAM_INT_ARRAY)))
				->executeStatement();
		}

		return $ids;
	}

	/**
	 * How many unticked items each of these lists has. Lists with none are left out.
	 *
	 * @param int[] $listIds
	 * @return array<int, int> list id => count
	 */
	public function countUncheckedByLists(array $listIds): array {
		$counts = [];
		// Some databases cap how many values an IN list can hold.
		foreach (array_chunk($listIds, 1000) as $chunk) {
			$qb = $this->db->getQueryBuilder();
			$qb->select('list_id')
				->selectAlias($qb->func()->count('id'), 'unchecked')
				->from($this->getTableName())
				->where($qb->expr()->in('list_id', $qb->createNamedParameter($chunk, IQueryBuilder::PARAM_INT_ARRAY)))
				->andWhere($qb->expr()->eq('checked', $qb->createNamedParameter(false, IQueryBuilder::PARAM_BOOL)))
				->groupBy('list_id');
			$result = $qb->executeQuery();
			while ($row = $result->fetch()) {
				$counts[(int)$row['list_id']] = (int)$row['unchecked'];
			}
			$result->closeCursor();
		}
		return $counts;
	}

	/**
	 * The names of a list's first few unticked items, in list order.
	 *
	 * @return string[]
	 */
	public function findUncheckedNames(int $listId, int $limit): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('name')
			->from($this->getTableName())
			->where($qb->expr()->eq('list_id', $qb->createNamedParameter($listId, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->eq('checked', $qb->createNamedParameter(false, IQueryBuilder::PARAM_BOOL)))
			->orderBy('sort_order', 'ASC')
			->addOrderBy('created_at', 'DESC')
			->setMaxResults($limit);
		$result = $qb->executeQuery();
		$names = [];
		while ($row = $result->fetch()) {
			$names[] = (string)$row['name'];
		}
		$result->closeCursor();
		return $names;
	}

	/** Only touches the row if the item is in the given list. */
	public function updateSortOrder(int $listId, int $id, int $sortOrder): void {
		$qb = $this->db->getQueryBuilder();
		$qb->update($this->getTableName())
			->set('sort_order', $qb->createNamedParameter($sortOrder, IQueryBuilder::PARAM_INT))
			->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->eq('list_id', $qb->createNamedParameter($listId, IQueryBuilder::PARAM_INT)))
			->executeStatement();
	}
}
