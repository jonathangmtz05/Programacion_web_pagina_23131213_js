<?php
// Stripe configuration - Using environment variables for security
// Load environment variables from .env file
$envFile = __DIR__ . '/../.env';
if (file_exists($envFile)) {
	$lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
	foreach ($lines as $line) {
		if (strpos(trim($line), '#') === 0) continue;
		list($name, $value) = explode('=', $line, 2);
		$name = trim($name);
		$value = trim($value);
		if (!array_key_exists($name, $_ENV)) {
			$_ENV[$name] = $value;
		}
	}
}

if (!defined('STRIPE_PUBLISHABLE')) {
	define('STRIPE_PUBLISHABLE', $_ENV['STRIPE_PUBLISHABLE_KEY'] ?? 'your_publishable_key_here');
}
if (!defined('STRIPE_SECRET')) {
	define('STRIPE_SECRET', $_ENV['STRIPE_SECRET_KEY'] ?? 'your_secret_key_here');
}
if (!defined('SHOP_BASE_URL')) {
	define('SHOP_BASE_URL', $_ENV['SHOP_BASE_URL'] ?? 'http://localhost');
}
?>