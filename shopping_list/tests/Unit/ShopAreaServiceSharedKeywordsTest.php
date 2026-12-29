<?php

declare(strict_types=1);

namespace OCA\Shopping_List\Tests\Unit;

use OCA\Shopping_List\Db\SharedKeywords;
use OCA\Shopping_List\Db\SharedKeywordsMapper;
use OCA\Shopping_List\Db\ShopArea;
use OCA\Shopping_List\Db\ShopAreaMapper;
use OCA\Shopping_List\Db\ShoppingList;
use OCA\Shopping_List\Db\ShoppingListMapper;
use OCA\Shopping_List\Service\ShopAreaService;
use OCP\IDBConnection;
use OCP\IL10N;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/** One collection of keywords used by every list of the owner's that opts in (#72). */
class ShopAreaServiceSharedKeywordsTest extends TestCase {
	private ShopAreaMapper&MockObject $areas;
	private SharedKeywordsMapper&MockObject $shared;
	private ShoppingList $list;
	private ShopAreaService $service;
	/** @var array<string, string[]> what put() was last given, by area key */
	private array $puts = [];

	protected function setUp(): void {
		$this->areas = $this->createMock(ShopAreaMapper::class);
		$this->shared = $this->createMock(SharedKeywordsMapper::class);
		$this->shared->method('put')->willReturnCallback(function (string $user, string $key, array $words): void {
			$this->puts[$key] = $words;
		});

		$this->list = new ShoppingList();
		$this->list->setId(1);
		$this->list->setUserId('owner');
		$this->list->setUseSharedKeywords(true);
		$lists = $this->createMock(ShoppingListMapper::class);
		$lists->method('find')->willReturn($this->list);

		$l = $this->createMock(IL10N::class);
		$l->method('t')->willReturnArgument(0);

		$this->service = new ShopAreaService(
			$this->areas,
			$this->createMock(IDBConnection::class),
			$l,
			$lists,
			$this->shared,
		);
	}

	private function area(int $id, string $name, ?string $nameKey, array $keywords): ShopArea {
		$area = new ShopArea();
		$area->setId($id);
		$area->setListId(1);
		$area->setName($name);
		$area->setNameKey($nameKey);
		$area->setKeywordsArray($keywords);
		return $area;
	}

	/** @param array<string, string[]> $byKey */
	private function pool(array $byKey): void {
		$rows = [];
		foreach ($byKey as $key => $words) {
			$row = new SharedKeywords();
			$row->setUserId('owner');
			$row->setAreaKey($key);
			$row->setKeywordsArray($words);
			$rows[$key] = $row;
		}
		$this->shared->method('findByUser')->with('owner')->willReturn($rows);
	}

	public function testDetectsWithASharedKeywordMatchedByTheDefaultAreasKey(): void {
		$this->areas->method('findByList')->willReturn([
			$this->area(3, 'Obst & Gemüse', 'Produce', []),
			$this->area(4, 'Milchprodukte', 'Dairy', []),
		]);
		$this->pool(['produce' => ['apple'], 'dairy' => ['milk']]);

		self::assertSame(4, $this->service->detectArea(1, 'Oat milk'));
	}

	public function testMatchesACustomAreaByItsFoldedName(): void {
		$this->areas->method('findByList')->willReturn([
			$this->area(7, 'Garden Centre', null, []),
		]);
		$this->pool(['garden centre' => ['compost']]);

		self::assertSame(7, $this->service->detectArea(1, 'Compost'));
	}

	public function testAListThatDoesNotUseThemIgnoresSharedKeywords(): void {
		$this->list->setUseSharedKeywords(null);
		$this->areas->method('findByList')->willReturn([
			$this->area(4, 'Dairy', 'Dairy', []),
		]);
		$this->pool(['dairy' => ['milk']]);

		self::assertNull($this->service->detectArea(1, 'Milk'));
		self::assertSame([], $this->service->findAll(1)[0]->getSharedKeywords());
	}

	public function testTheListsOwnKeywordBeatsASharedOneOfTheSameLength(): void {
		$this->areas->method('findByList')->willReturn([
			$this->area(3, 'Produce', 'Produce', []),
			$this->area(5, 'Baking', null, ['nuts']),
		]);
		$this->pool(['produce' => ['nuts']]);

		self::assertSame(5, $this->service->detectArea(1, 'Nuts'));
	}

	public function testALongerSharedKeywordStillWins(): void {
		$this->areas->method('findByList')->willReturn([
			$this->area(3, 'Meat', 'Meat & Seafood', ['ham']),
			$this->area(8, 'Personal Care', 'Personal Care', []),
		]);
		$this->pool(['personal care' => ['shampoo']]);

		self::assertSame(8, $this->service->detectArea(1, 'Shampoo'));
	}

	public function testAreasCarryTheirSharedKeywords(): void {
		$this->areas->method('findByList')->willReturn([
			$this->area(4, 'Dairy', 'Dairy', ['cream']),
		]);
		$this->pool(['dairy' => ['milk']]);

		$json = $this->service->findAll(1)[0]->jsonSerialize();
		self::assertSame(['cream'], $json['keywords']);
		self::assertSame(['milk'], $json['sharedKeywords']);
	}

	public function testTheOwnerLearnsIntoTheSharedKeywords(): void {
		$dairy = $this->area(4, 'Dairy', 'Dairy', ['oat milk']);
		$this->areas->method('findByList')->willReturn([
			$this->area(3, 'Produce', 'Produce', []),
			$dairy,
		]);
		$this->pool(['produce' => ['oat milk', 'apple']]);
		$this->areas->expects(self::once())->method('update')->with($dairy);

		$this->service->learnKeyword(1, 4, 'Oat Milk', 'owner');

		self::assertSame(['apple'], $this->puts['produce']);
		self::assertSame(['oat milk'], $this->puts['dairy']);
		self::assertSame([], $dairy->getKeywordsArray());
	}

	public function testSomeoneElseLearnsIntoTheList(): void {
		$dairy = $this->area(4, 'Dairy', 'Dairy', []);
		$this->areas->method('findByList')->willReturn([$dairy]);
		$this->pool([]);
		$this->shared->expects(self::never())->method('put');

		$this->service->learnKeyword(1, 4, 'Oat Milk', 'friend');

		self::assertSame(['oat milk'], $dairy->getKeywordsArray());
	}

	public function testMovingToSharedKeepsAKeywordFiledElsewhere(): void {
		$dairy = $this->area(4, 'Dairy', 'Dairy', ['milk', 'butter', 'cream']);
		$this->areas->method('findByList')->willReturn([$dairy]);
		$this->pool(['dairy' => ['milk'], 'baking' => ['butter']]);

		$this->service->moveKeywordsToShared(1);

		// milk was already shared here, cream is new, butter belongs to Baking
		self::assertSame(['butter'], $dairy->getKeywordsArray());
		self::assertSame(['milk', 'cream'], $this->puts['dairy']);
		self::assertArrayNotHasKey('baking', $this->puts);
	}

	public function testSettingSharedKeywordsCleansThem(): void {
		$this->areas->method('find')->willReturn($this->area(4, 'Dairy', 'Dairy', []));
		$this->pool([]);

		$this->service->setSharedKeywords(1, 4, [' Milk ', 'milk', '', 3, 'Cream']);

		self::assertSame(['milk', 'cream'], $this->puts['dairy']);
	}
}
