<?php
// api/select2_search.php

header('Content-Type: application/json');

require_once '../db.php';
require_once '../functions.php';
require_once '../language.php'; // To get $current_lang

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$lang = isset($_GET['lang']) ? $_GET['lang'] : $current_lang;

if (empty($q)) {
    echo json_encode(['results' => []]);
    exit;
}

$results = [
    'results' => []
];
$params = [
    ':q' => '%' . $q . '%',
    ':lang' => $lang
];

try {
    // --- 1. Search Obligations ---
    $sql_obligations = "
        SELECT
            o.id,
            ot.name,
            dftt.name as group_name,
        'obligation' as item_type
        FROM reporting.obligations o
        JOIN reporting.obligation_translations ot ON o.id = ot.obligation_id
        JOIN reporting.data_flow_types dft ON o.data_flow_type_id = dft.id
        JOIN reporting.data_flow_type_translations dftt ON dft.id = dftt.data_flow_type_id
        WHERE ot.language_code = :lang
          AND dftt.language_code = :lang
          AND ot.name ILIKE :q
        ORDER BY dftt.name, ot.name
    ";
    $stmt_obligations = $pdo->prepare($sql_obligations);
    $stmt_obligations->execute($params);
    $obligations = $stmt_obligations->fetchAll(PDO::FETCH_ASSOC);

    // --- 2. Search Stakeholders ---
    $sql_stakeholders = "
        SELECT
            s.id,
            st.name,
            s.level as group_name,
        'stakeholder' as item_type
        FROM reporting.stakeholders s
        JOIN reporting.stakeholder_translations st ON s.id = st.stakeholder_id
        WHERE st.language_code = :lang AND st.name ILIKE :q
        ORDER BY s.level, st.name
    ";
    $stmt_stakeholders = $pdo->prepare($sql_stakeholders);
    $stmt_stakeholders->execute($params);
    $stakeholders = $stmt_stakeholders->fetchAll(PDO::FETCH_ASSOC);

    // --- 3. Search Topics ---
    $sql_topics = "
        SELECT
            t.id,
            tt.name,
            'topic' as group_name,
            'topic' as item_type
        FROM reporting.topics t
        JOIN reporting.topic_translations tt ON t.id = tt.topic_id
        WHERE tt.language_code = :lang AND tt.name ILIKE :q
        ORDER BY tt.name
    ";
    $stmt_topics = $pdo->prepare($sql_topics);
    $stmt_topics->execute($params);
    $topics = $stmt_topics->fetchAll(PDO::FETCH_ASSOC);

    // --- Process and Group Results for Select2 ---
    $grouped_results = [];

    // Group Obligations
    foreach ($obligations as $item) {
        $group = t($item['group_name']);
        if (!isset($grouped_results[$group])) {
            $grouped_results[$group] = ['text' => $group, 'children' => []];
        }
        $grouped_results[$group]['children'][] = [
            'id' => 'obligation-' . $item['id'], // Keep composite ID for Select2 to distinguish items
            'text' => $item['name'],
            'item_type' => 'obligation',
            'item_id' => $item['id']
        ];
    }

    // Group Stakeholders
    foreach ($stakeholders as $item) {
        $group = t('stakeholders'); // Main group for all stakeholders
        if (!isset($grouped_results[$group])) {
            $grouped_results[$group] = ['text' => $group, 'children' => []];
        }
        // Sub-group by level
        $sub_group_name = $item['group_name'];
        $grouped_results[$group]['children'][] = [
            'id' => 'stakeholder-' . $item['id'],
            'text' => $item['name'] . ' (' . $sub_group_name . ')',
            'item_type' => 'stakeholder',
            'item_id' => $item['id'],
            'url' => 'index.php?page=stakeholders'
        ];
    }

    // Group Topics
    if (!empty($topics)) {
        $group = t('topic');
        if (!isset($grouped_results[$group])) {
            $grouped_results[$group] = ['text' => $group, 'children' => []];
        }
        foreach ($topics as $item) {
            $grouped_results[$group]['children'][] = [
                'id' => 'topic-' . $item['id'],
                'text' => $item['name'],
                'item_type' => 'topic',
                'item_id' => $item['id']
            ];
        }
    }

    $results['results'] = array_values($grouped_results);

} catch (PDOException $e) {
    // In a real app, log this error instead of echoing it
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    exit;
}

echo json_encode($results);
?>
