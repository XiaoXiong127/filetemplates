<?php

declare(strict_types=1);

namespace OCA\FileTemplates\Db;

use OCP\AppFramework\Db\Entity;

class Template extends Entity {
	protected $name;
	protected $categoryId;
	protected $currentVersionId;
	protected $status;
	protected $createdBy;
	protected $createdAt;
}
