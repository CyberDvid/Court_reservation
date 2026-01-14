<?php
// Autoloader for App\ namespace under app/
spl_autoload_register(function ($class) {
	$prefix = 'App\\';
	$baseDir = __DIR__ . DIRECTORY_SEPARATOR;
	$len = strlen($prefix);
	if (strncmp($prefix, $class, $len) !== 0) {
		return;
	}
	$relative = substr($class, $len);
	$file = $baseDir . str_replace('\\', DIRECTORY_SEPARATOR, $relative) . '.php';
	if (file_exists($file)) {
		require_once $file;
	}
});

// Load config for DB constants or environment
if (file_exists(__DIR__ . '/config/config.php')) {
	require_once __DIR__ . '/config/config.php';
}

?>


