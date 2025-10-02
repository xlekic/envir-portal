<?php

// =============== index.php (Refactored for AJAX with Simplified Routing) ===============

// Include core files
require_once 'language.php';
require_once 'db.php';
require_once 'functions.php';

// Determine the requested page from the URL query
$page = isset($_GET['page']) ? $_GET['page'] : 'home';
$slug = isset($_GET['slug']) ? $_GET['slug'] : null;

// --- NEW SIMPLIFIED ROUTING LOGIC ---
// Define the pages that have their own dedicated PHP script.
$special_pages = ['home', 'obligations', 'stakeholders', 'contributions', 'matrix', 'obligation', 'comprehensive_obligation', 'eionet_groups', 'data_portals', 'topics', 'reporters'];

// If the requested page is NOT one of the special cases,
// we treat its name as a 'slug' for the generic content page handler.
if (!in_array($page, $special_pages)) {
    $slug = $page;
    $page = 'page';
}

/**
 * Renders the content for a specific page by capturing the output of the included file.
 */
function render_page_content($page, $slug, $pdo, $current_lang)
{
    ob_start();

    // The routing logic is now simplified according to the new rules.
    switch ($page) {
        case 'obligations':
            include 'pages/obligations.php';
            break;
        case 'contributions':
            include 'pages/contributions.php';
            break;
        case 'matrix': // <-- Add this new case
            include 'pages/matrix.php';
            break;
        case 'reporters':
            include 'pages/reporters.php';
            break;
        case 'stakeholders':
            include 'pages/stakeholders.php';
            break;
        case 'obligation':
            include 'pages/comprehensive_obligation.php';
            break;
        case 'comprehensive_obligation':
            include 'pages/comprehensive_obligation.php';
            break;
        case 'eionet_groups':
            include 'pages/eionet_groups.php';
            break;
        case 'data_portals':
            include 'pages/data_portals.php';
            break;
        case 'topics':
            include 'pages/topics.php';
            break;
        case 'page':
            include 'pages/page.php';
            break;
        case 'home':
        default: // Default to home if something unexpected happens
            include 'pages/home.php';
            break;
    }

    return ob_get_clean();
}

// Check if the request is an AJAX request.
$is_ajax_request = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

if ($is_ajax_request) {
    // For AJAX requests, prepare a JSON response.

    // Initialize a global container for page-specific data, like visualization configs
    $GLOBALS['page_data'] = [];

    // Render the page content, which may populate the global data container
    $html_content = render_page_content($page, $slug, $pdo, $current_lang);

    // Prepare the JSON response
    $response_data = [
        'html' => $html_content,
        'page_data' => $GLOBALS['page_data'] // Send back any data the page generated
    ];

    // Send the JSON response
    header('Content-Type: application/json');
    echo json_encode($response_data);
    exit; // Terminate script after sending JSON response
} else {
    // For a normal, full page load, include the entire site structure.
    include 'templates/header.php';

    // This is the main container where all dynamic content will be loaded.
    echo '<main id="main-content-container">';
    echo render_page_content($page, $slug, $pdo, $current_lang);
    echo '</main>';

    include 'templates/footer.php';
}
