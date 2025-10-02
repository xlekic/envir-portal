<?php

// admin/menu_item_delete.php
require_once 'includes/functions.php'; // For require_login()
require_once 'database.php';

require_login();

$item_id = $_GET['item_id'] ?? null;
$menu_id = $_GET['menu_id'] ?? null; // For redirecting back

if (!$item_id || !$menu_id) {
    header("Location: menus.php");
    exit();
}

$pdo = get_db_connection();

// The database schema has ON DELETE CASCADE for menu items,
// so all children and translations will be deleted automatically.
$stmt = $pdo->prepare("DELETE FROM menu_items WHERE id = ?");

debug_execute($stmt, [$item_id]);

if (!DEBUG_MODE) {
    header("Location: menu_editor.php?menu_id=" . $menu_id);
    exit();
}
