<?php

// admin/user_delete.php
include 'includes/header.php';
check_role('admin');

$id = $_GET['id'] ?? null;

// Prevent users from deleting themselves
if (!$id || $id == $_SESSION['user_id']) {
    header("Location: users.php");
    exit();
}

$pdo = get_db_connection();
$stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");

debug_execute($stmt, [$id]);

if (!DEBUG_MODE) {
    header("Location: users.php");
    exit();
}
