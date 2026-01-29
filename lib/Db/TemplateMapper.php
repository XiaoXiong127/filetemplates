<?php

declare(strict_types=1);

namespace OCA\FileTemplates\Db;

use OCP\AppFramework\Db\QBMapper;
use OCP\IDBConnection;

class TemplateMapper extends QBMapper {
	public function __construct(IDBConnection $db) {
		parent::__construct($db, 'filetemplates_template', Template::class);
	}

	public function findAllEnabled(): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
		   ->from($this->tableName)
		   ->where(
			   $qb->expr()->eq('status', $qb->createNamedParameter(1))
		   );
		return $this->findEntities($qb);
	}
}
