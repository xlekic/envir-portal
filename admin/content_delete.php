<?php

// admin/content_delete.php
include 'includes/header.php'; // For session and login check

$id = $_GET['id'] ?? null;

if (!$id) {
    header("Location: content.php");
    exit();
}

$pdo = get_db_connection();
// The database is set up with ON DELETE CASCADE,
// so deleting from content_items will also delete related translations and tags.
$stmt = $pdo->prepare("DELETE FROM content_items WHERE id = ?");

debug_execute($stmt, [$id]);

if (!DEBUG_MODE) {
    header("Location: content.php");
    exit();
} else {
    echo "<p><a href='content.php'>Back to Content List</a></p>";
    include 'includes/footer.php';
    exit();
}
