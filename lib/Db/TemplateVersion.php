<?php

declare(strict_types=1);

namespace OCA\FileTemplates\Db;

use OCP\AppFramework\Db\Entity;

class TemplateVersion extends Entity {
	protected $templateId;
	protected $fileId;
	protected $versionCode;
	protected $fileName;
	protected $fileExt;
	protected $status;
	protected $createdBy;
	protected $createdAt;
}
