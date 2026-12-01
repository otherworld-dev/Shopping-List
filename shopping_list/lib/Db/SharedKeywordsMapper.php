<?php

declare(strict_types=1);

namespace OCA\Shopping_List\Db;

use OCP\AppFramework\Db\QBMapper;
use OCP\IDBConnection;

/**
 * @template-extends QBMapper<SharedKeywords>
 */
class SharedKeywordsMapper extends QBMapper {
	public function __construct(IDBConnection $db) {
		parent::__construct($db, 'shopping_list_shared_kw', SharedKeywords::class);
	}

	/**
	 * @return array<string, SharedKeywords> keyed by area key
	 */
	public function findByUser(string $userId): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('user_id', $qb->createNamedParameter($userId)));

		$rows = [];
		foreach ($this->findEntities($qb) as $row) {
			$rows[$row->getAreaKey()] = $row;
		}
		return $rows;
	}

	/**
	 * Replace one area's shared keywords; an empty list removes the row.
	 *
	 * @param string[] $keywords
	 */
	public function put(string $userId, string $areaKey, array $keywords, ?SharedKeywords $existing = null): void {
		$existing ??= $this->findByUser($userId)[$areaKey] ?? null;
		if ($keywords === []) {
			if ($existing !== null) {
				$this->delete($existing);
			}
			return;
		}
		if ($existing === null) {
			$row = new SharedKeywords();
			$row->setUserId($userId);
			$row->setAreaKey($areaKey);
			$row->setKeywordsArray($keywords);
			$this->insert($row);
			return;
		}
		$existing->setKeywordsArray($keywords);
		$this->update($existing);
	}

	public function deleteByUser(string $userId): void {
		$qb = $this->db->getQueryBuilder();
		$qb->delete($this->getTableName())
			->where($qb->expr()->eq('user_id', $qb->createNamedParameter($userId)))
			->executeStatement();
	}
}
