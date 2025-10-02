<?php
// =============== api.php ===============
// This file provides search results for the typeahead feature.

require_once 'language.php'; // Load language settings to get $current_lang
require_once 'db.php';

header('Content-Type: application/json');

$query = isset($_GET['q']) ? trim($_GET['q']) : '';
$results = [];

if (strlen($query) > 2) {
    // Search the translations table for the current language.
    $stmt = $pdo->prepare("
        SELECT cit.title, ci.slug, cit.excerpt
        FROM cms.content_items ci
        JOIN cms.content_item_translations cit ON ci.id = cit.content_item_id
        WHERE ci.status = 'published' 
          AND cit.language_code = :lang
          AND cit.search_vector @@ plainto_tsquery('english', :query)
        ORDER BY ts_rank(cit.search_vector, plainto_tsquery('english', :query)) DESC
        LIMIT 5
    ");
    $stmt->execute([':query' => $query, ':lang' => $current_lang]);
    $results = $stmt->fetchAll();
}

echo json_encode($results);
?>