<?php

// session_start(); // Debugging: Enable session to carry error messages between requests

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

// ── Handle sync requests BEFORE any output ───────────────────────────────────
// Sync must happen before header.php is included, otherwise header() redirect fails.
if ('comprehensive_obligation' === $page && isset($_GET['sync']) && '1' === $_GET['sync'] && isset($_GET['id'])) {
    $sync_obligation_id = (int) $_GET['id'];
    if ($sync_obligation_id > 0) {
        // Run ReportNet sync
        exec('cd '.escapeshellarg(__DIR__.'/api').' && php '.escapeshellarg(__DIR__.'/api/reportnet_sync.php').' BA 2>&1', $rn_out, $rn_code);
        // Run CDR sync
        exec('cd '.escapeshellarg(__DIR__.'/api').' && php '.escapeshellarg(__DIR__.'/api/cdr/cdr_sync.php').' BA 4 2>&1', $cdr_out, $cdr_code);

        // --- DEBUGGING: Capture sync errors in session for display on redirect ---
        /*
        if ($rn_code !== 0 || $cdr_code !== 0) {
            $error_parts = [];
            if ($rn_code !== 0) {
                $error_parts[] = "ReportNet (Code $rn_code): " . implode(" | ", $rn_out);
            }
            if ($cdr_code !== 0) {
                $error_parts[] = "CDR (Code $cdr_code): " . implode(" | ", $cdr_out);
            }
            $_SESSION['sync_error'] = implode(" | ", $error_parts);
        }
        */

        // Redirect to page without sync param
        header('Location: ?page=comprehensive_obligation&id='.$sync_obligation_id);
        exit;
    }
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
        case 'matrix':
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
        case 'home':
        default: // Default to home if something unexpected happens
            include 'pages/home.php';
            break;
        case 'page':
            include 'pages/page.php';
            break;
    }

    return ob_get_clean();
}

// Check if the request is an AJAX request.
$is_ajax_request = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 'xmlhttprequest' == strtolower($_SERVER['HTTP_X_REQUESTED_WITH']);

if ($is_ajax_request) {
    // For AJAX requests, prepare a JSON response.
    // Initialize a global container for page-specific data, like visualization configs
    $GLOBALS['page_data'] = [];

    // Render the page content, which may populate the global data container
    $html_content = render_page_content($page, $slug, $pdo, $current_lang);

    // Prepare the JSON response
    $response_data = [
        'html' => $html_content,
        'page_data' => $GLOBALS['page_data'], // Send back any data the page generated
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
