<?php

// admin/config.php

// -- DATABASE SETTINGS --

$requiredVars = [
    'DB_HOST' => 'Database host',
    'DB_PORT' => 'Database port',
    'DB_DATABASE' => 'Database name',
    'DB_USERNAME' => 'Database username',
    'DB_PASSWORD' => 'Database password',
];

// Load .env file as fallback
$envFile = __DIR__.'/../.env';
if (file_exists($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (false !== strpos($line, '=')) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value, " '\"");
            $_ENV[$key] = $value;
            putenv("$key=$value");
        }
    }
}

foreach ($requiredVars as $key => $description) {
    $value = $_SERVER[$key] ?? ($_ENV[$key] ?? getenv($key));
    if (false === $value || '' === $value) {
        error_log("Missing environment variable: $description ($key)");
        exit("Could not connect to the database. Missing configuration: $description.");
    }
    $_SERVER[$key] = $value;
}

define('DB_HOST', $_SERVER['DB_HOST']);
define('DB_PORT', $_SERVER['DB_PORT']);
define('DB_NAME', $_SERVER['DB_DATABASE']);
define('DB_USER', $_SERVER['DB_USERNAME']);
define('DB_PASS', $_SERVER['DB_PASSWORD']);
$schema = $_SERVER['DB_SCHEMA'] ?? ($_ENV['DB_SCHEMA'] ?? getenv('DB_SCHEMA'));
define('DB_SCHEMA', $schema ?: 'cms');

// In admin/config.php

// -- GENERAL SETTINGS --
// The name of your website
define('SITE_NAME', 'Envir');

// Default language for the admin panel listings
define('DEFAULT_LANGUAGE', 'en');

// **NEW: DYNAMIC SITE URL**
// This automatically builds the correct base URL for your site,
// whether it's on localhost or a live server.
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https" : "http";
$host = $_SERVER['HTTP_HOST'];
$script_path = str_replace('admin', '', dirname($_SERVER['PHP_SELF']));
$base_url = rtrim($protocol . "://" . $host . $script_path, '/');

define('SITE_URL', $base_url);
