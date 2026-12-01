<?php

declare(strict_types=1);

namespace OCA\Shopping_List\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Shared keywords: one collection per user, one row per area key, used by
 * every list of theirs that has use_shared_keywords switched on. Null on a
 * list means off, so existing lists keep matching exactly as before.
 */
class Version1017Date20261201120000 extends SimpleMigrationStep {
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var ISchemaWrapper $schema */
		$schema = $schemaClosure();
		$changed = false;

		if (!$schema->hasTable('shopping_list_shared_kw')) {
			$table = $schema->createTable('shopping_list_shared_kw');
			$table->addColumn('id', Types::BIGINT, [
				'autoincrement' => true,
				'notnull' => true,
				'unsigned' => true,
			]);
			$table->addColumn('user_id', Types::STRING, [
				'notnull' => true,
				'length' => 64,
			]);
			// The default area's English key, or a custom area's folded name
			$table->addColumn('area_key', Types::STRING, [
				'notnull' => true,
				'length' => 255,
			]);
			$table->addColumn('keywords', Types::TEXT, [
				'notnull' => false,
			]);
			$table->setPrimaryKey(['id']);
			$table->addUniqueIndex(['user_id', 'area_key'], 'sl_shared_kw_user_key_uq');
			$changed = true;
		}

		$lists = $schema->getTable('shopping_list_lists');
		if (!$lists->hasColumn('use_shared_keywords')) {
			$lists->addColumn('use_shared_keywords', Types::BOOLEAN, [
				'notnull' => false,
				'default' => null,
			]);
			$changed = true;
		}

		return $changed ? $schema : null;
	}
}
