<?php

require_once 'includes/header.php';

// Check if ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: reporting_data_flow_types.php?error=' . urlencode('Invalid data flow type ID.'));
    exit;
}

$data_flow_type_id = (int)$_GET['id'];

try {
    $pdo = get_db_connection('reporting');

    // Get data flow type info with usage count
    $stmt = $pdo->prepare("
        SELECT dft.id, dft.slug,
               dftt_en.name as name_en,
               dftt_ba.name as name_ba,
               COUNT(o.id) as obligation_count
        FROM data_flow_types dft
        LEFT JOIN data_flow_type_translations dftt_en ON dft.id = dftt_en.data_flow_type_id AND dftt_en.language_code = 'en'
        LEFT JOIN data_flow_type_translations dftt_ba ON dft.id = dftt_ba.data_flow_type_id AND dftt_ba.language_code = 'ba'
        LEFT JOIN obligations o ON dft.id = o.data_flow_type_id
        WHERE dft.id = ?
        GROUP BY dft.id, dft.slug, dftt_en.name, dftt_ba.name
    ");
    $stmt->execute([$data_flow_type_id]);
    $data_flow_type = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$data_flow_type) {
        header('Location: reporting_data_flow_types.php?error=' . urlencode('Data flow type not found.'));
        exit;
    }

    // Check if data flow type is being used in obligations
    if ($data_flow_type['obligation_count'] > 0) {
        header('Location: reporting_data_flow_types.php?error=' . urlencode('Cannot delete data flow type: it is used in ' . $data_flow_type['obligation_count'] . ' obligation(s).'));
        exit;
    }

    $pdo->beginTransaction();

    // Delete translations first (due to foreign key constraints)
    $stmt1 = $pdo->prepare("DELETE FROM data_flow_type_translations WHERE data_flow_type_id = ?");
    debug_execute($stmt1, [$data_flow_type_id]);

    // Delete the data flow type
    $stmt2 = $pdo->prepare("DELETE FROM data_flow_types WHERE id = ?");
    debug_execute($stmt2, [$data_flow_type_id]);

    debug_commit($pdo);

    $type_name = $data_flow_type['name_en'] ?: $data_flow_type['slug'];
    if (!DEBUG_MODE) {
        header('Location: reporting_data_flow_types.php?success=' . urlencode('Data flow type "' . $type_name . '" deleted successfully.'));
        exit;
    }

} catch (PDOException $e) {
    if (isset($pdo)) {
        $pdo->rollBack();
    }
    header('Location: reporting_data_flow_types.php?error=' . urlencode('Database error: ' . $e->getMessage()));
    exit;
} catch (Exception $e) {
    if (isset($pdo)) {
        $pdo->rollBack();
    }
    header('Location: reporting_data_flow_types.php?error=' . urlencode('Error: ' . $e->getMessage()));
    exit;
}
