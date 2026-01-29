<?php

declare(strict_types=1);

return [
	'routes' => [
		['name' => 'page#index', 'url' => '/', 'verb' => 'GET'],
		['name' => 'template#index', 'url' => '/api/templates', 'verb' => 'GET'],
		['name' => 'template#upload', 'url' => '/api/templates/upload', 'verb' => 'POST'],
		['name' => 'template#create', 'url' => '/api/templates/{id}/create', 'verb' => 'POST'],
	],
];
