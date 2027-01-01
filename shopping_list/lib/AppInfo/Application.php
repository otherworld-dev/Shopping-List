<?php

declare(strict_types=1);

namespace OCA\Shopping_List\AppInfo;

use OCA\Shopping_List\Capabilities;
use OCA\Shopping_List\Dashboard\ListItemsWidget;
use OCA\Shopping_List\Dashboard\ListsWidget;
use OCA\Shopping_List\Listener\MissingColumnsListener;
use OCA\Shopping_List\Listener\ScanFinishedListener;
use OCA\Shopping_List\Listener\UserDeletedListener;
use OCA\Shopping_List\Notification\Notifier;
use OCA\Shopping_List\ScanCapability;
use OCA\Shopping_List\UserMigration\ShoppingListMigrator;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\DB\Events\AddMissingColumnsEvent;
use OCP\TaskProcessing\Events\TaskFailedEvent;
use OCP\TaskProcessing\Events\TaskSuccessfulEvent;
use OCP\User\Events\UserDeletedEvent;

class Application extends App implements IBootstrap {
	public const APP_ID = 'shopping_list';

	public function __construct() {
		parent::__construct(self::APP_ID);
	}

	public function register(IRegistrationContext $context): void {
		$context->registerNotifierService(Notifier::class);
		$context->registerUserMigrator(ShoppingListMigrator::class);
		$context->registerCapability(Capabilities::class);
		$context->registerCapability(ScanCapability::class);
		$context->registerDashboardWidget(ListsWidget::class);
		$context->registerDashboardWidget(ListItemsWidget::class);
		$context->registerEventListener(UserDeletedEvent::class, UserDeletedListener::class);
		$context->registerEventListener(AddMissingColumnsEvent::class, MissingColumnsListener::class);
		$context->registerEventListener(TaskSuccessfulEvent::class, ScanFinishedListener::class);
		$context->registerEventListener(TaskFailedEvent::class, ScanFinishedListener::class);
	}

	public function boot(IBootContext $context): void {
	}
}
