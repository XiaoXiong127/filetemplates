<?php

declare(strict_types=1);

namespace OCA\FileTemplates\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;
use OCP\Migration\IReadableSchema;

class Version20240901000001 extends SimpleMigrationStep {

	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ISchemaWrapper {
		$schema = $schemaClosure();

		if (!$schema->hasTable('filetemplates_template')) {
			$table = $schema->createTable('filetemplates_template');
			$table->addColumn('id', 'integer', [
				'autoincrement' => true,
				'notnull' => true,
			]);
			$table->addColumn('name', 'string', [
				'notnull' => true,
				'length' => 255,
			]);
			$table->addColumn('category_id', 'integer', [
				'notnull' => false,
				'default' => null,
			]);
			$table->addColumn('current_version_id', 'integer', [
				'notnull' => false,
				'default' => null,
			]);
			$table->addColumn('status', 'smallint', [
				'notnull' => false,
				'default' => 1,
			]);
			$table->addColumn('created_by', 'string', [
				'notnull' => false,
				'length' => 64,
			]);
			$table->addColumn('created_at', 'datetime', [
				'notnull' => false,
			]);
			$table->setPrimaryKey(['id']);
		}

		if (!$schema->hasTable('filetemplates_version')) {
			$table = $schema->createTable('filetemplates_version');
			$table->addColumn('id', 'integer', [
				'autoincrement' => true,
				'notnull' => true,
			]);
			$table->addColumn('template_id', 'integer', [
				'notnull' => true,
			]);
			$table->addColumn('file_id', 'bigint', [
				'notnull' => true,
			]);
			$table->addColumn('version_code', 'string', [
				'notnull' => false,
				'length' => 32,
			]);
			$table->addColumn('file_name', 'string', [
				'notnull' => false,
				'length' => 255,
			]);
			$table->addColumn('file_ext', 'string', [
				'notnull' => false,
				'length' => 16,
			]);
			$table->addColumn('status', 'smallint', [
				'notnull' => false,
				'default' => 1,
			]);
			$table->addColumn('created_by', 'string', [
				'notnull' => false,
				'length' => 64,
			]);
			$table->addColumn('created_at', 'datetime', [
				'notnull' => false,
			]);
			$table->setPrimaryKey(['id']);
		}

		return $schema;
	}
}
