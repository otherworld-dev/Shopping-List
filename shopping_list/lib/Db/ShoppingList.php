<?php

declare(strict_types=1);

namespace OCA\Shopping_List\Db;

use JsonSerializable;
use OCP\AppFramework\Db\Entity;

/**
 * @method string getUserId()
 * @method void setUserId(string $userId)
 * @method string getTitle()
 * @method void setTitle(string $title)
 * @method \DateTime getCreatedAt()
 * @method void setCreatedAt(\DateTime $createdAt)
 * @method \DateTime getUpdatedAt()
 * @method void setUpdatedAt(\DateTime $updatedAt)
 * @method int|null getDefaultAreaId()
 * @method void setDefaultAreaId(?int $defaultAreaId)
 * @method bool|null getUseSharedKeywords()
 * @method void setUseSharedKeywords(?bool $useSharedKeywords)
 */
class ShoppingList extends Entity implements JsonSerializable {
	protected $userId;
	protected $title;
	protected $createdAt;
	protected $updatedAt;
	/** The shop area a new item goes to when no keyword puts it anywhere, or null for none. */
	protected $defaultAreaId;
	/** Whether the list also matches on its owner's shared keywords; null (never set) means no. */
	protected $useSharedKeywords;

	/** @var int Computed permission level for current user */
	private int $permission = 1;

	/** @var bool Whether the current user owns this list */
	private bool $isOwner = true;

	/** @var bool|null Whether the current user pinned this list, null if they never pinned or unpinned it */
	private ?bool $isPinned = null;

	/** @var int|null The current user's custom position, null if they never placed this list */
	private ?int $position = null;

	/** @var int|null How many items are still unticked, null when it wasn't counted */
	private ?int $uncheckedCount = null;

	public function __construct() {
		$this->addType('id', 'integer');
		$this->addType('createdAt', 'datetime');
		$this->addType('updatedAt', 'datetime');
		$this->addType('defaultAreaId', 'integer');
		$this->addType('useSharedKeywords', 'boolean');
	}

	public function setPermission(int $permission): void {
		$this->permission = $permission;
	}

	public function getPermission(): int {
		return $this->permission;
	}

	public function setIsOwner(bool $isOwner): void {
		$this->isOwner = $isOwner;
	}

	public function getIsOwner(): bool {
		return $this->isOwner;
	}

	public function setIsPinned(?bool $isPinned): void {
		$this->isPinned = $isPinned;
	}

	public function getIsPinned(): ?bool {
		return $this->isPinned;
	}

	public function setPosition(?int $position): void {
		$this->position = $position;
	}

	public function getPosition(): ?int {
		return $this->position;
	}

	public function setUncheckedCount(?int $uncheckedCount): void {
		$this->uncheckedCount = $uncheckedCount;
	}

	public function getUncheckedCount(): ?int {
		return $this->uncheckedCount;
	}

	public function jsonSerialize(): array {
		return [
			'id' => $this->id,
			'userId' => $this->userId,
			'title' => $this->title,
			'permission' => $this->permission,
			'isOwner' => $this->isOwner,
			'isPinned' => $this->isPinned,
			'position' => $this->position,
			'defaultShopAreaId' => $this->defaultAreaId,
			'useSharedKeywords' => $this->useSharedKeywords === true,
			'uncheckedCount' => $this->uncheckedCount,
			'createdAt' => $this->createdAt?->format(\DateTimeInterface::ATOM),
			'updatedAt' => $this->updatedAt?->format(\DateTimeInterface::ATOM),
		];
	}
}
