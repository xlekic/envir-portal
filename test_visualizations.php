<?php
// test_visualizations.php - Test script to verify database data retrieval
require_once 'language.php';
require_once 'db.php';

// Test obligation ID
$obligation_id = 1;

echo "<h1>Testing Visualization Data Retrieval for Obligation ID: {$obligation_id}</h1>";

// Fetch visualizations for this obligation
$visualizations_sql = "
    SELECT
        view_type, title, description, config_json
    FROM reporting.obligation_visualizations
    WHERE obligation_id = :obligation_id
    AND is_active = true
    ORDER BY sort_order, view_type
";

$visualizations_stmt = $pdo->prepare($visualizations_sql);
$visualizations_stmt->execute([':obligation_id' => $obligation_id]);
$visualizations = $visualizations_stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h2>Raw Database Results:</h2>";
echo "<pre>";
print_r($visualizations);
echo "</pre>";

// Group visualizations by type
$viz_configs = [];
foreach ($visualizations as $viz) {
    $viz_configs[$viz['view_type']] = [
        'title' => $viz['title'],
        'description' => $viz['description'],
        'config' => json_decode($viz['config_json'], true)
    ];
}

echo "<h2>Processed Configuration Array:</h2>";
echo "<pre>";
print_r($viz_configs);
echo "</pre>";

// Check which visualizations are available
$has_map = isset($viz_configs['map']);
$has_chart = isset($viz_configs['chart']);
$has_table = isset($viz_configs['table']);

echo "<h2>Visualization Availability:</h2>";
echo "<ul>";
echo "<li>Map: " . ($has_map ? "✅ Available" : "❌ Not Available") . "</li>";
echo "<li>Chart: " . ($has_chart ? "✅ Available" : "❌ Not Available") . "</li>";
echo "<li>Table: " . ($has_table ? "✅ Available" : "❌ Not Available") . "</li>";
echo "</ul>";

// Show detailed configuration for each type
if ($has_map) {
    echo "<h3>Map Configuration:</h3>";
    echo "<pre>";
    print_r($viz_configs['map']);
    echo "</pre>";
}

if ($has_chart) {
    echo "<h3>Chart Configuration:</h3>";
    echo "<pre>";
    print_r($viz_configs['chart']);
    echo "</pre>";
}

if ($has_table) {
    echo "<h3>Table Configuration:</h3>";
    echo "<pre>";
    print_r($viz_configs['table']);
    echo "</pre>";
}

echo "<h2>Test Complete</h2>";
echo "<p>If you see data above, the database retrieval is working correctly.</p>";
echo "<p>You can now test the comprehensive obligation page at: <a href='index.php?page=comprehensive_obligation&id=1'>index.php?page=comprehensive_obligation&id=1</a></p>";
?>
