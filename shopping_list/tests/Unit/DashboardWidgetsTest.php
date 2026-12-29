<?php

declare(strict_types=1);

namespace OCA\Shopping_List\Tests\Unit;

use OCA\Shopping_List\Dashboard\ListItemsWidget;
use OCA\Shopping_List\Dashboard\ListsWidget;
use OCA\Shopping_List\Db\ItemMapper;
use OCA\Shopping_List\Db\ShoppingList;
use OCA\Shopping_List\Service\ListService;
use OCP\IL10N;
use OCP\IURLGenerator;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/** What the two widgets hand the Nextcloud dashboard. */
class DashboardWidgetsTest extends TestCase {
	private ListService&MockObject $lists;
	private ItemMapper&MockObject $items;
	private ListsWidget $widget;

	protected function setUp(): void {
		$this->lists = $this->createMock(ListService::class);
		$this->items = $this->createMock(ItemMapper::class);
		$this->widget = new ListsWidget($this->l10n(), $this->urls(), $this->lists, $this->items);
	}

	private function l10n(): IL10N {
		$l = $this->createMock(IL10N::class);
		$l->method('t')->willReturnCallback(fn (string $text, array $p = []) => vsprintf($text, $p));
		$l->method('n')->willReturnCallback(
			fn (string $one, string $many, int $count, array $p = []) => vsprintf(str_replace('%n', (string)$count, $count === 1 ? $one : $many), $p),
		);
		return $l;
	}

	private function urls(): IURLGenerator {
		$urls = $this->createMock(IURLGenerator::class);
		$urls->method('linkToRouteAbsolute')->willReturnCallback(
			fn (string $route, array $args = []) => 'https://cloud.example/apps/shopping_list/?' . http_build_query($args),
		);
		$urls->method('imagePath')->willReturnCallback(fn (string $app, string $file) => "/apps/$app/img/$file");
		$urls->method('getAbsoluteURL')->willReturnCallback(fn (string $path) => 'https://cloud.example' . $path);
		return $urls;
	}

	private function list(int $id, string $title, int $unchecked): ShoppingList {
		$list = new ShoppingList();
		$list->setId($id);
		$list->setTitle($title);
		$list->setUncheckedCount($unchecked);
		return $list;
	}

	public function testListsWithSomethingToBuyInTheUsersOrder(): void {
		$this->lists->method('findAll')->with('adam')->willReturn([
			$this->list(5, 'Weekly shop', 6),
			$this->list(3, 'Done already', 0),
			$this->list(9, 'DIY 100%', 2),
		]);
		$this->items->method('findUncheckedNames')->willReturnMap([
			[5, 4, ['Milk', 'Bread', 'Eggs', 'Tea']],
			[9, 4, ['Screws', '50% off paint']],
		]);

		$items = $this->widget->getItemsV2('adam')->getItems();

		self::assertCount(2, $items);
		self::assertSame('Weekly shop', $items[0]->getTitle());
		self::assertSame('6 left: Milk, Bread, Eggs, Tea…', $items[0]->getSubtitle());
		self::assertSame('https://cloud.example/apps/shopping_list/?list=5', $items[0]->getLink());
		self::assertSame('DIY 100%', $items[1]->getTitle());
		self::assertSame('2 left: Screws, 50% off paint', $items[1]->getSubtitle());
	}

	public function testNoMoreListsThanAskedFor(): void {
		$this->lists->method('findAll')->willReturn(array_map(fn (int $id) => $this->list($id, "List $id", 1), range(1, 5)));
		// Lists that are not shown are not looked up either
		$this->items->expects(self::exactly(3))->method('findUncheckedNames')->willReturn(['Milk']);

		self::assertCount(3, $this->widget->getItems('adam', null, 3));
	}

	public function testSaysSoWhenThereIsNothingToBuy(): void {
		$this->lists->method('findAll')->willReturn([$this->list(3, 'Done already', 0)]);

		$result = $this->widget->getItemsV2('adam');

		self::assertSame([], $result->getItems());
		self::assertSame('Nothing to buy', $result->getEmptyContentMessage());
	}

	/** The dashboard only draws a widget whose script registers the very same id. */
	public function testTheScriptRegistersTheItemsWidget(): void {
		$script = (string)file_get_contents(__DIR__ . '/../../src/dashboard.ts');

		self::assertStringContainsString("WIDGET_ID = '" . ListItemsWidget::ID . "'", $script);
		self::assertNotSame(ListsWidget::ID, (new ListItemsWidget($this->l10n(), $this->urls()))->getId());
	}
}
