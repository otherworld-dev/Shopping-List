<?php

declare(strict_types=1);

namespace OCA\Shopping_List\Dashboard;

use OCA\Shopping_List\AppInfo\Application;
use OCA\Shopping_List\Db\ItemMapper;
use OCA\Shopping_List\Db\ShoppingList;
use OCA\Shopping_List\Service\ListService;
use OCP\Dashboard\IAPIWidget;
use OCP\Dashboard\IButtonWidget;
use OCP\Dashboard\IIconWidget;
use OCP\Dashboard\IOptionWidget;
use OCP\Dashboard\IReloadableWidget;
use OCP\Dashboard\Model\WidgetButton;
use OCP\Dashboard\Model\WidgetItem;
use OCP\Dashboard\Model\WidgetItems;
use OCP\Dashboard\Model\WidgetOptions;
use OCP\IL10N;
use OCP\IURLGenerator;
use OCP\Util;

/**
 * The user's lists that still have something to buy, on the Nextcloud
 * dashboard. Nextcloud draws it from the items given here, so it needs no
 * script of its own; the older item API is there for clients that only know
 * that one.
 */
class ListsWidget implements IAPIWidget, IReloadableWidget, IButtonWidget, IIconWidget, IOptionWidget {
	public const ID = 'shopping_list_lists';

	/** How many item names a list shows before the "…" */
	private const NAMES = 4;

	public function __construct(
		private IL10N $l,
		private IURLGenerator $urlGenerator,
		private ListService $listService,
		private ItemMapper $itemMapper,
	) {
	}

	public function getId(): string {
		return self::ID;
	}

	public function getTitle(): string {
		return $this->l->t('Shopping lists');
	}

	public function getOrder(): int {
		return 30;
	}

	public function getIconClass(): string {
		return 'icon-shopping-list-dashboard';
	}

	public function getIconUrl(): string {
		// The dashboard inverts it on a dark theme, so it has to be the dark one
		return $this->image('app-dark.svg');
	}

	public function getUrl(): ?string {
		return $this->urlGenerator->linkToRouteAbsolute('shopping_list.page.index');
	}

	public function load(): void {
		Util::addStyle(Application::APP_ID, 'dashboard-icon');
	}

	public function getReloadInterval(): int {
		return 60;
	}

	public function getWidgetOptions(): WidgetOptions {
		return new WidgetOptions(false);
	}

	/** @return list<WidgetButton> */
	public function getWidgetButtons(string $userId): array {
		return [
			new WidgetButton(WidgetButton::TYPE_MORE, (string)$this->getUrl(), $this->l->t('Open Shopping List')),
		];
	}

	/** @return list<WidgetItem> */
	public function getItems(string $userId, ?string $since = null, int $limit = 7): array {
		$lists = array_filter(
			$this->listService->findAll($userId),
			fn (ShoppingList $list): bool => (int)$list->getUncheckedCount() > 0,
		);
		return array_map(
			fn (ShoppingList $list): WidgetItem => $this->item($list),
			array_slice(array_values($lists), 0, max(0, $limit)),
		);
	}

	public function getItemsV2(string $userId, ?string $since = null, int $limit = 7): WidgetItems {
		return new WidgetItems($this->getItems($userId, $since, $limit), $this->l->t('Nothing to buy'));
	}

	private function item(ShoppingList $list): WidgetItem {
		$count = (int)$list->getUncheckedCount();
		$names = $this->itemMapper->findUncheckedNames($list->getId(), self::NAMES);
		$preview = implode(', ', $names) . ($count > count($names) ? '…' : '');
		return new WidgetItem(
			(string)$list->getTitle(),
			$this->l->n('%n left: %s', '%n left: %s', $count, [$preview]),
			$this->urlGenerator->linkToRouteAbsolute('shopping_list.page.index', ['list' => $list->getId()]),
			$this->image('dashboard-list.svg'),
		);
	}

	private function image(string $file): string {
		return $this->urlGenerator->getAbsoluteURL($this->urlGenerator->imagePath(Application::APP_ID, $file));
	}
}
