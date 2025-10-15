<?php
// pages/obligation.php

// 1. Get Obligation ID and Language from session, which is managed by language.php
$obligation_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// The $pdo object and $current_lang are available globally in this scope
// because this file is included within index.php.

if ($obligation_id === 0) {
    echo '<div class="container mt-4"><div class="alert alert-danger">'.t('invalid_obligation_id').'</div></div>';
    return;
}

// 2. Fetch Obligation Name for the Title
$title_sql = "SELECT ot.name
              FROM reporting.obligation_translations ot
              WHERE ot.obligation_id = :id AND ot.language_code = :lang";
$title_stmt = $pdo->prepare($title_sql);
$title_stmt->execute([':id' => $obligation_id, ':lang' => $current_lang]);
$obligation_title = $title_stmt->fetchColumn();

if (!$obligation_title) {
    // Fallback to default language if no translation is found
    $title_stmt->execute([':id' => $obligation_id, ':lang' => 'en']);
    $obligation_title = $title_stmt->fetchColumn();
}

if (!$obligation_title) {
    http_response_code(404);
    echo '<div class="container mt-4"><div class="alert alert-danger">'.t('obligation_not_found').'</div></div>';
    return;
}

// 3. Fetch all obligation data
$sql = "
    SELECT
        o.id, o.url_rod, o.deadline, o.priority, o.status, o.scoring, o.comments, o.data_flow_type_id, o.id_rod,
        dft.slug as data_flow_slug,
        ot.name, ot.description_rod, ot.legal_instrument_rod,
        (SELECT name FROM reporting.frequency_translations WHERE frequency_id = o.frequency_id AND language_code = :lang) as frequency,
        (SELECT name FROM reporting.frequency_translations WHERE frequency_id = o.frequency_id AND language_code = 'en') as frequency_en,
        (SELECT name FROM reporting.data_flow_type_translations WHERE data_flow_type_id = o.data_flow_type_id AND language_code = :lang) as data_flow_type,
        (SELECT rb.url FROM reporting.reporting_bodies rb WHERE rb.id = o.reporting_body_id) as reporting_body_url,
        (SELECT name FROM reporting.reporting_body_translations WHERE reporting_body_id = o.reporting_body_id AND language_code = :lang) as reporting_body,
        (SELECT STRING_AGG(tt.name, ', ')
         FROM reporting.obligation_topics obt
         JOIN reporting.topic_translations tt ON obt.topic_id = tt.topic_id
         WHERE obt.obligation_id = o.id AND tt.language_code = :lang
        ) AS topics_list
    FROM reporting.obligations o
    JOIN reporting.obligation_translations ot ON o.id = ot.obligation_id
    JOIN reporting.data_flow_types dft ON o.data_flow_type_id = dft.id
    WHERE o.id = :id AND ot.language_code = :lang
";

$stmt = $pdo->prepare($sql);
$stmt->execute([':id' => $obligation_id, ':lang' => $current_lang]);
$obligation = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$obligation && $current_lang !== 'en') {
    // Fallback to English if the chosen language does not exist for this obligation
    $stmt->execute([':id' => $obligation_id, ':lang' => 'en']);
    $obligation = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Final check if obligation exists after fallback
if (!$obligation) {
    http_response_code(404);
    echo '<div class="container mt-4"><div class="alert alert-danger">'.t('obligation_not_found').'</div></div>';
    return;
}

// --- Adjust Deadline Date Based on Current Date ---
if (!empty($obligation['deadline'])) {
    $today = new DateTime();
    $today->setTime(0, 0, 0);

    $deadlineDate = DateTime::createFromFormat('d-m-y', $obligation['deadline']);

    if ($deadlineDate !== false) {
        $deadlineDate->setTime(0, 0, 0);
        if ($deadlineDate->format('Y') == $today->format('Y') &&
            $deadlineDate < $today &&
            isset($obligation['frequency_en']) && $obligation['frequency_en'] === 'Annually') {
            $deadlineDate->modify('+1 year');
        }
        $obligation['deadline'] = $deadlineDate->format('d-m-y');
    }
}

// --- Fetch Data Flow Specific Details ---
$eionet_details = null;
$eurostat_details = null;
$convention_details = null;

switch ($obligation['data_flow_slug']) {
    case 'Eionet':
    case 'Eionet WB':
        $eionet_stmt = $pdo->prepare("SELECT * FROM reporting.eionet_dataflows WHERE obligation_id = :id");
        $eionet_stmt->execute([':id' => $obligation_id]);
        $eionet_details = $eionet_stmt->fetch(PDO::FETCH_ASSOC);
        break;
    case 'Eurostat':
        $eurostat_stmt = $pdo->prepare("SELECT * FROM reporting.eurostat_dataflows WHERE obligation_id = :id");
        $eurostat_stmt->execute([':id' => $obligation_id]);
        $eurostat_details = $eurostat_stmt->fetch(PDO::FETCH_ASSOC);
        break;
    case 'Convention':
        $convention_stmt = $pdo->prepare("SELECT * FROM reporting.convention_dataflows WHERE obligation_id = :id");
        $convention_stmt->execute([':id' => $obligation_id]);
        $convention_details = $convention_stmt->fetch(PDO::FETCH_ASSOC);
        break;
}

?>

<div class="container mt-4">
    <div class="card shadow-sm">
        <div class="card-header bg-light sticky-header">
            <h1 class="h4 mb-0"><?php echo safe_htmlspecialchars($obligation_title); ?></h1>
        </div>
        <div class="card-body has-sticky-header">
            <!-- Tab navigation -->
            <ul class="nav nav-tabs" id="obligationTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="details-tab" data-bs-toggle="tab" data-bs-target="#details-content" type="button" role="tab" aria-controls="details-content" aria-selected="true"><?php echo t('details'); ?></button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="eionet-metadata-tab" data-bs-toggle="tab" data-bs-target="#eionet-metadata-content" type="button" role="tab" aria-controls="eionet-metadata-content" aria-selected="false"><?php echo t('eionet_metadata'); ?></button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="delivery-history-tab" data-bs-toggle="tab" data-bs-target="#delivery-history-content" type="button" role="tab" aria-controls="delivery-history-content" aria-selected="false"><?php echo t('delivery_history'); ?></button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="spatial-tab" data-bs-toggle="tab" data-bs-target="#spatial-content" type="button" role="tab" aria-controls="spatial-content" aria-selected="false"><?php echo t('spatial_representation'); ?></button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="chart-tab" data-bs-toggle="tab" data-bs-target="#chart-content" type="button" role="tab" aria-controls="chart-content" aria-selected="false"><?php echo t('chart'); ?></button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="templates-instructions-tab" data-bs-toggle="tab" data-bs-target="#templates-instructions-content" type="button" role="tab" aria-controls="templates-instructions-content" aria-selected="false"><?php echo t('templates_instructions'); ?></button>
                </li>
            </ul>

            <!-- Tab content -->
            <div class="tab-content p-3 border border-top-0" id="obligationTabContent">
                <div class="tab-pane fade show active" id="details-content" role="tabpanel" aria-labelledby="details-tab">
                    <?php include 'templates/obligation/details.php'; ?>
                </div>
                <div class="tab-pane fade" id="eionet-metadata-content" role="tabpanel" aria-labelledby="eionet-metadata-tab">
                    <?php include 'templates/obligation/eionet_metadata.php'; ?>
                </div>
                <div class="tab-pane fade" id="delivery-history-content" role="tabpanel" aria-labelledby="delivery-history-tab">
                    <?php include 'templates/obligation/delivery_history.php'; ?>
                </div>
                <div class="tab-pane fade" id="spatial-content" role="tabpanel" aria-labelledby="spatial-tab">
                    <?php include 'templates/obligation/map.php'; ?>
                </div>
                <div class="tab-pane fade" id="chart-content" role="tabpanel" aria-labelledby="chart-tab">
                    <?php include 'templates/obligation/chart.php'; ?>
                </div>
                <div class="tab-pane fade" id="templates-instructions-content" role="tabpanel" aria-labelledby="templates-instructions-tab">
                    <?php include 'templates/obligation/files.php'; ?>
                </div>
            </div>
        </div>
    </div>
</div>
