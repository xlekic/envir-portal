<?php

// admin/menu_update_order.php
require_once '../db.php';
require_once __DIR__ . '/includes/functions.php';

// Clear any previous output and set headers
ob_clean();
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => t('admin_method_not_allowed')]);
    exit();
}

$pdo = getDbConnection();
$menu_id = $_POST['menu_id'] ?? null;

// Debug: Log the POST data
error_log('POST data received: ' . print_r($_POST, true));

// Parse the items array from the POST data
$items = [];
if (isset($_POST['items'])) {
    // Check if items is a JSON string (from jQuery serialization)
    if (is_string($_POST['items'])) {
        $decoded = json_decode($_POST['items'], true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            $items = $decoded;
            error_log('Decoded items from JSON string: ' . print_r($items, true));
        } else {
            error_log('Failed to decode items JSON: ' . json_last_error_msg());
        }
    }
    // Check if items is already an array (direct POST)
    elseif (is_array($_POST['items'])) {
        $items = $_POST['items'];
        error_log('Items is already an array: ' . print_r($items, true));
    }
}

// Fallback: try parsing individual keys if items array is still empty
if (empty($items) && isset($_POST) && is_array($_POST)) {
    foreach ($_POST as $key => $value) {
        // Debug: Log each key
        error_log('Processing key: ' . $key . ' = ' . (is_array($value) ? 'ARRAY' : $value));

        if (preg_match('/^items\[(\d+)\]\[(\w+)\]$/', $key, $matches)) {
            $index = $matches[1];
            $field = $matches[2];
            error_log('Matched key: ' . $key . ' -> index: ' . $index . ', field: ' . $field);
            if (!isset($items[$index])) {
                $items[$index] = [];
            }
            $items[$index][$field] = $value;
        }
    }
}

// Debug: Log parsed items
error_log('Parsed items: ' . print_r($items, true));

if (!$menu_id || empty($items)) {
    http_response_code(400);
    echo json_encode([
        'error' => t('admin_invalid_request_data'),
        'debug' => [
            'menu_id' => $menu_id,
            'post_keys' => array_keys($_POST),
            'post_data' => $_POST,
            'items_count' => count($items)
        ]
    ]);
    exit();
}

try {
    $pdo->beginTransaction();

    $updated_count = 0;
    foreach ($items as $item) {
        $id = $item['id'] ?? null;
        $order = $item['order'] ?? 0;
        $parent_id = $item['parent_id'] ?? null;

        if ($id && is_numeric($id)) {
            // Update the item order and parent
            $sql = "UPDATE cms.menu_items SET item_order = ?, parent_id = ? WHERE id = ? AND menu_id = ?";
            $stmt = $pdo->prepare($sql);
            $result = debug_execute($stmt, [$order, $parent_id ?: null, $id, $menu_id]);
            if ($result) {
                $updated_count++;
            }
        }
    }

    debug_commit($pdo);
    echo json_encode([
        'success' => true,
        'message' => t('admin_menu_order_updated'),
        'updated_count' => $updated_count,
        'total_items' => count($items)
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode([
        'error' => t('admin_database_error') . $e->getMessage(),
        'line' => $e->getLine(),
        'file' => basename($e->getFile())
    ]);
}
