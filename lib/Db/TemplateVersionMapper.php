<?php

declare(strict_types=1);

namespace OCA\FileTemplates\Db;

use OCP\AppFramework\Db\QBMapper;
use OCP\IDBConnection;

class TemplateVersionMapper extends QBMapper {
	public function __construct(IDBConnection $db) {
		parent::__construct($db, 'filetemplates_version', TemplateVersion::class);
	}

	public function findCurrentByTemplate(int $templateId): ?TemplateVersion {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
		   ->from($this->tableName)
		   ->where(
			   $qb->expr()->eq('template_id', $qb->createNamedParameter($templateId))
		   )
		   ->andWhere(
			   $qb->expr()->eq('status', $qb->createNamedParameter(1))
		   );
		return $this->findEntity($qb);
	}
}
