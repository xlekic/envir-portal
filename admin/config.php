<?php

// admin/config.php

// -- DATABASE SETTINGS --
// Replace with your actual database credentials
define('DB_HOST', 'localhost');
define('DB_PORT', '5432');
define('DB_NAME', 'envir');
define('DB_USER', 'envir_user');
define('DB_PASS', 'jasam');
define('DB_SCHEMA', 'cms');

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
