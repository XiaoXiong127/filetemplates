<?php

declare(strict_types=1);

use OCP\Util;

Util::addScript(OCA\FileTemplates\AppInfo\Application::APP_ID, OCA\FileTemplates\AppInfo\Application::APP_ID . '-main');
Util::addStyle(OCA\FileTemplates\AppInfo\Application::APP_ID, OCA\FileTemplates\AppInfo\Application::APP_ID . '-main');

?>

<div id="filetemplates"></div>
