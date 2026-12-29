<?php

declare(strict_types=1);

namespace OCA\Shopping_List\Dashboard;

use OCA\Shopping_List\AppInfo\Application;
use OCP\Dashboard\IIconWidget;
use OCP\Dashboard\IWidget;
use OCP\IL10N;
use OCP\IURLGenerator;
use OCP\Util;

/**
 * One list on the Nextcloud dashboard, to tick items off and add to. Drawn by
 * src/dashboard.ts, which talks to the same API as the app itself.
 */
class ListItemsWidget implements IWidget, IIconWidget {
	/** src/dashboard.ts registers under the same id */
	public const ID = 'shopping_list_items';

	public function __construct(
		private IL10N $l,
		private IURLGenerator $urlGenerator,
	) {
	}

	public function getId(): string {
		return self::ID;
	}

	public function getTitle(): string {
		return $this->l->t('Shopping items');
	}

	public function getOrder(): int {
		return 31;
	}

	public function getIconClass(): string {
		return 'icon-shopping-list-dashboard';
	}

	public function getIconUrl(): string {
		return $this->urlGenerator->getAbsoluteURL($this->urlGenerator->imagePath(Application::APP_ID, 'app-dark.svg'));
	}

	public function getUrl(): ?string {
		return $this->urlGenerator->linkToRouteAbsolute('shopping_list.page.index');
	}

	public function load(): void {
		Util::addStyle(Application::APP_ID, 'dashboard-icon');
		Util::addStyle(Application::APP_ID, 'shopping_list-dashboard');
		Util::addScript(Application::APP_ID, 'shopping_list-dashboard');
	}
}
