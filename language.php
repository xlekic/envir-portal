<?php

// =============== language.php (Corrected and Final Redirect Logic) ===============
// Handles language detection and session management.

// Start the session to store the language preference.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Define the available languages and a default.
$available_langs = ['en', 'bs', 'hr', 'sr'];
$default_lang = 'en';

// Check if a language is set in the URL.
if (isset($_GET['lang']) && in_array($_GET['lang'], $available_langs)) {
    // If the language from the URL is valid, set it in the session.
    $_SESSION['lang'] = $_GET['lang'];

    // This is the corrected logic. It reliably rebuilds the redirect URL.
    $queryParams = $_GET;
    unset($queryParams['lang']); // Remove 'lang' to prevent a redirect loop.

    // Rebuild the query string.
    $queryString = http_build_query($queryParams);

    // Use SCRIPT_NAME to get the base path, making it work in any subdirectory.
    $path = $_SERVER['SCRIPT_NAME'];

    // Prepend the query string with '?' only if it's not empty.
    if (!empty($queryString)) {
        $path .= '?' . $queryString;
    }

    // Perform the redirect and stop the script.
    header("Location: " . $path);
    exit();
}

// Set the current language for the application to use.
$current_lang = isset($_SESSION['lang']) && in_array($_SESSION['lang'], $available_langs) ? $_SESSION['lang'] : $default_lang;

// Load the translation file for the current language.
$lang_file = __DIR__ . '/lang/' . $current_lang . '.php';
$translations = file_exists($lang_file) ? require $lang_file : [];
