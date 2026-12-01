<?php

declare(strict_types=1);

namespace OCA\Shopping_List\Db;

use OCP\AppFramework\Db\Entity;

/**
 * One area's keywords in a user's shared collection, used by every list of
 * theirs that has shared keywords switched on. Areas are matched by key: a
 * default area's English name_key, or a custom area's folded name.
 *
 * @method string getUserId()
 * @method void setUserId(string $userId)
 * @method string getAreaKey()
 * @method void setAreaKey(string $areaKey)
 * @method ?string getKeywords()
 * @method void setKeywords(?string $keywords)
 */
class SharedKeywords extends Entity {
	protected $userId;
	protected $areaKey;
	protected $keywords;

	public function __construct() {
		$this->addType('id', 'integer');
	}

	/** @return string[] */
	public function getKeywordsArray(): array {
		if ($this->keywords === null || $this->keywords === '') {
			return [];
		}
		return json_decode($this->keywords, true) ?? [];
	}

	/** @param string[] $keywords */
	public function setKeywordsArray(array $keywords): void {
		$this->setKeywords(json_encode(array_values($keywords)));
	}
}
