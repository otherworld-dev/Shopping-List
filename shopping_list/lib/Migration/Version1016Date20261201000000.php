<?php

declare(strict_types=1);

namespace OCA\Shopping_List\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * A per-link choice of making guests give a name before they add or tick
 * off items. Null (never set) means the name stays optional.
 */
class Version1016Date20261201000000 extends SimpleMigrationStep {
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var ISchemaWrapper $schema */
		$schema = $schemaClosure();

		$shares = $schema->getTable('shopping_list_shares');
		if (!$shares->hasColumn('require_guest_name')) {
			$shares->addColumn('require_guest_name', Types::BOOLEAN, [
				'notnull' => false,
				'default' => null,
			]);
			return $schema;
		}

		return null;
	}
}
