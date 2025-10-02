<?php

require_once 'includes/header.php';

// Check if ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: reporting_reporting_bodies.php?error=' . urlencode('Invalid reporting body ID.'));
    exit;
}

$reporting_body_id = (int)$_GET['id'];

try {
    $pdo = get_db_connection('reporting');

    // Get reporting body info with usage count
    $stmt = $pdo->prepare("
        SELECT rb.id, rb.slug,
               rbt_en.name as name_en,
               rbt_ba.name as name_ba,
               COUNT(o.id) as obligation_count
        FROM reporting_bodies rb
        LEFT JOIN reporting_body_translations rbt_en ON rb.id = rbt_en.reporting_body_id AND rbt_en.language_code = 'en'
        LEFT JOIN reporting_body_translations rbt_ba ON rb.id = rbt_ba.reporting_body_id AND rbt_ba.language_code = 'ba'
        LEFT JOIN obligations o ON rb.id = o.reporting_body_id
        WHERE rb.id = ?
        GROUP BY rb.id, rb.slug, rbt_en.name, rbt_ba.name
    ");
    $stmt->execute([$reporting_body_id]);
    $reporting_body = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$reporting_body) {
        header('Location: reporting_reporting_bodies.php?error=' . urlencode('Reporting body not found.'));
        exit;
    }

    // Check if reporting body is being used in obligations
    if ($reporting_body['obligation_count'] > 0) {
        header('Location: reporting_reporting_bodies.php?error=' . urlencode('Cannot delete reporting body: it is used in ' . $reporting_body['obligation_count'] . ' obligation(s).'));
        exit;
    }

    $pdo->beginTransaction();

    // Delete translations first (due to foreign key constraints)
    $stmt1 = $pdo->prepare("DELETE FROM reporting_body_translations WHERE reporting_body_id = ?");
    debug_execute($stmt1, [$reporting_body_id]);

    // Delete the reporting body
    $stmt2 = $pdo->prepare("DELETE FROM reporting_bodies WHERE id = ?");
    debug_execute($stmt2, [$reporting_body_id]);

    debug_commit($pdo);

    $body_name = $reporting_body['name_en'] ?: $reporting_body['slug'];
    if (!DEBUG_MODE) {
        header('Location: reporting_reporting_bodies.php?success=' . urlencode('Reporting body "' . $body_name . '" deleted successfully.'));
        exit;
    }

} catch (PDOException $e) {
    if (isset($pdo)) {
        $pdo->rollBack();
    }
    header('Location: reporting_reporting_bodies.php?error=' . urlencode('Database error: ' . $e->getMessage()));
    exit;
} catch (Exception $e) {
    if (isset($pdo)) {
        $pdo->rollBack();
    }
    header('Location: reporting_reporting_bodies.php?error=' . urlencode('Error: ' . $e->getMessage()));
    exit;
}
