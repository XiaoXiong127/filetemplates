<?php

declare(strict_types=1);

return [
	'routes' => [
		['name' => 'page#index', 'url' => '/', 'verb' => 'GET'],
		['name' => 'template#permissions', 'url' => '/api/permissions', 'verb' => 'GET'],
		['name' => 'template#index', 'url' => '/api/templates', 'verb' => 'GET'],
		['name' => 'template#upload', 'url' => '/api/templates/upload', 'verb' => 'POST'],
		['name' => 'template#getFolders', 'url' => '/api/folders', 'verb' => 'GET'],
		['name' => 'template#createFolder', 'url' => '/api/folders', 'verb' => 'POST'],
		['name' => 'template#renameFolder', 'url' => '/api/folders/{id}', 'verb' => 'PUT'],
		['name' => 'template#deleteFolder', 'url' => '/api/folders/{id}', 'verb' => 'DELETE'],
		['name' => 'template#create', 'url' => '/api/templates/{id}/create', 'verb' => 'POST'],
		['name' => 'template#preview', 'url' => '/api/templates/{id}/preview', 'verb' => 'GET'],
		['name' => 'template#renameTemplate', 'url' => '/api/templates/{id}', 'verb' => 'PUT'],
		['name' => 'template#deleteTemplate', 'url' => '/api/templates/{id}', 'verb' => 'DELETE'],
	],
];
