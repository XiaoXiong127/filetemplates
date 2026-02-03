<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

if (!interface_exists('OC\\Hooks\\Emitter', false)) {
	eval('namespace OC\\Hooks; interface Emitter {}');
}

if (!class_exists('OC\\User\\NoUserException', false)) {
	eval('namespace OC\\User; class NoUserException extends \\Exception {}');
}

spl_autoload_register(static function (string $class): void {
	$baseDir = dirname(__DIR__) . '/vendor/nextcloud/ocp/';

	if (str_starts_with($class, 'OCP\\')) {
		$path = $baseDir . str_replace('\\', '/', $class) . '.php';
		if (file_exists($path)) {
			require_once $path;
		}
		return;
	}

	if (str_starts_with($class, 'NCU\\')) {
		$path = $baseDir . str_replace('\\', '/', $class) . '.php';
		if (file_exists($path)) {
			require_once $path;
		}
	}
});
