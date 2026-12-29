<?php

declare(strict_types=1);

namespace OCA\Shopping_List\Tests\Unit;

use OCA\Shopping_List\Controller\PublicListController;
use OCA\Shopping_List\Db\Item;
use OCA\Shopping_List\Db\ItemMapper;
use OCA\Shopping_List\Db\ListShare;
use OCA\Shopping_List\Db\ShoppingListMapper;
use OCA\Shopping_List\Db\ShopAreaMapper;
use OCA\Shopping_List\Service\AddedItemNotifications;
use OCA\Shopping_List\Service\AmountMemory;
use OCA\Shopping_List\Service\ItemImageCleanup;
use OCA\Shopping_List\Service\ItemImageService;
use OCA\Shopping_List\Service\ItemService;
use OCA\Shopping_List\Service\ListService;
use OCA\Shopping_List\Service\NoPermissionException;
use OCA\Shopping_List\Service\PublicShareAccess;
use OCA\Shopping_List\Service\PushService;
use OCA\Shopping_List\Service\ShareService;
use OCA\Shopping_List\Service\ShopAreaService;
use OCP\AppFramework\Http;
use OCP\DB\QueryBuilder\IExpressionBuilder;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;
use OCP\IRequest;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/** A reorder only ever writes the order of items in the list it was sent for (#79). */
class ItemServiceReorderTest extends TestCase {
	private ItemMapper&MockObject $mapper;
	private ListService&MockObject $listService;
	private PushService&MockObject $push;
	private ItemService $service;
	/** @var list<array{int, int, int}> listId, item id, sort order */
	private array $written = [];

	protected function setUp(): void {
		$this->mapper = $this->createMock(ItemMapper::class);
		$this->listService = $this->createMock(ListService::class);
		$this->push = $this->createMock(PushService::class);
		$this->service = new ItemService(
			$this->mapper,
			$this->listService,
			$this->createMock(ShopAreaService::class),
			$this->push,
			$this->createMock(IDBConnection::class),
			$this->createMock(ItemImageCleanup::class),
			$this->createMock(ItemImageService::class),
			$this->createMock(\OCP\IUserManager::class),
			$this->createMock(AmountMemory::class),
			$this->createMock(\OCP\IL10N::class),
		);
		// List 5 holds items 1, 2 and 3. Item 900 is in someone else's list.
		$this->mapper->method('findAllByList')->willReturnCallback(
			fn (int $listId) => $listId === 5 ? [$this->item(1), $this->item(2), $this->item(3)] : [],
		);
		$this->mapper->method('updateSortOrder')->willReturnCallback(function (int $listId, int $id, int $order) {
			$this->written[] = [$listId, $id, $order];
		});
	}

	private function item(int $id): Item {
		$item = new Item();
		$item->setId($id);
		$item->setListId(5);
		return $item;
	}

	public function testSavesTheOrderGivenAndTellsTheOthers(): void {
		$this->listService->expects(self::once())->method('assertWriteAccess')->with(5, 'alice');
		$this->push->expects(self::once())->method('notifyItemUpdate')->with(5, 0, 'reordered', 'alice');

		$this->service->reorder(5, [3, '1', 2], 'alice');

		self::assertSame([[5, 3, 0], [5, 1, 1], [5, 2, 2]], $this->written);
	}

	public function testAnIdFromAnotherListIsNeverWritten(): void {
		$this->service->reorder(5, [900, 2, 1], 'alice');

		self::assertSame([[5, 2, 1], [5, 1, 2]], $this->written);
	}

	public function testADeletedIdIsSkippedAndTheRestStillSave(): void {
		$this->service->reorder(5, [2, 4, 1, 3], 'alice');

		self::assertSame([[5, 2, 0], [5, 1, 2], [5, 3, 3]], $this->written);
	}

	public function testJunkIdsAreSkipped(): void {
		$this->service->reorder(5, ['abc', null, [1], 1], 'alice');

		self::assertSame([[5, 1, 3]], $this->written);
	}

	public function testNoWriteAccessSavesNothing(): void {
		$this->listService->method('assertWriteAccess')->willThrowException(new NoPermissionException('No write access'));
		$this->push->expects(self::never())->method('notifyItemUpdate');

		try {
			$this->service->reorder(5, [1, 2, 3], 'mallory');
			self::fail('Expected NoPermissionException');
		} catch (NoPermissionException) {
		}
		self::assertSame([], $this->written);
	}

	/** The share link route goes through the same filter instead of refusing the whole order. */
	public function testTheShareLinkSkipsADeletedIdInsteadOfRefusing(): void {
		$share = new ListShare();
		$share->setListId(5);
		$access = $this->createMock(PublicShareAccess::class);
		$access->method('resolve')->willReturn($share);
		$controller = new PublicListController(
			'shopping_list',
			$this->createMock(IRequest::class),
			$this->createMock(ShareService::class),
			$this->createMock(ShoppingListMapper::class),
			$this->mapper,
			$this->createMock(ShopAreaMapper::class),
			$this->createMock(ShopAreaService::class),
			$access,
			$this->service,
			$this->createMock(ItemImageService::class),
			$this->createMock(AmountMemory::class),
			$this->createMock(AddedItemNotifications::class),
		);

		$response = $controller->reorder('token', [2, 900, 1]);

		self::assertSame(Http::STATUS_OK, $response->getStatus());
		self::assertSame([[5, 2, 0], [5, 1, 2]], $this->written);
	}

	/** The update itself is scoped to the list as well, in case a caller skips the filter. */
	public function testTheMapperUpdateIsScopedToTheList(): void {
		$where = [];
		$expr = $this->createMock(IExpressionBuilder::class);
		$expr->method('eq')->willReturnCallback(fn (string $column, $value) => "$column = $value");
		$qb = $this->createMock(IQueryBuilder::class);
		$qb->method('expr')->willReturn($expr);
		$qb->method('createNamedParameter')->willReturnCallback(fn ($v) => (string)$v);
		$qb->method('update')->willReturnSelf();
		$qb->method('set')->willReturnSelf();
		$qb->method('where')->willReturnCallback(function ($e) use (&$where, $qb) {
			$where[] = $e;
			return $qb;
		});
		$qb->method('andWhere')->willReturnCallback(function ($e) use (&$where, $qb) {
			$where[] = $e;
			return $qb;
		});
		$qb->method('executeStatement')->willReturn(0);
		$db = $this->createMock(IDBConnection::class);
		$db->method('getQueryBuilder')->willReturn($qb);

		(new ItemMapper($db))->updateSortOrder(5, 900, 0);

		self::assertSame(['id = 900', 'list_id = 5'], $where);
	}
}
