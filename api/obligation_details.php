<?php
// =============== api/obligation_details.php (Updated with ROD Dataflow Link) ===============

// Include core files
require_once '../language.php';
require_once '../db.php';
require_once '../functions.php';

// Ensure an ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    http_response_code(400);
    echo t('error_invalid_obligation_id');
    exit;
}

$obligation_id = (int)$_GET['id'];

// --- Get Base Obligation Details ---
$sql = "
    SELECT 
        o.id, o.url_rod, o.deadline, o.priority, o.status, o.scoring, o.comments, o.data_flow_type_id, o.id_rod,
        dft.slug as data_flow_slug,
        ot.name, ot.description_rod, ot.legal_instrument_rod,
        (SELECT name FROM reporting.frequency_translations WHERE frequency_id = o.frequency_id AND language_code = :lang) as frequency,
        /* -- NEW: Fetch the English frequency name for logical checks -- */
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

if (!$obligation) {
    http_response_code(404);
    echo t('error_obligation_not_found');
    exit;
}
// --- Adjust Deadline Date Based on Current Date ---
if (!empty($obligation['deadline'])) {
    $today = new DateTime();
    $today->setTime(0, 0, 0);

    $deadlineDate = DateTime::createFromFormat('d-m-y', $obligation['deadline']);

    if ($deadlineDate !== false) {
        $deadlineDate->setTime(0, 0, 0);

        /* -- UPDATED: Added check for 'Annually' frequency -- */
        if ($deadlineDate->format('Y') == $today->format('Y') &&
            $deadlineDate < $today &&
            isset($obligation['frequency_en']) && $obligation['frequency_en'] === 'Annually') {

            // Add one year to the deadline
            $deadlineDate->modify('+1 year');
        }

        // Update the obligation array with the new, formatted date
        $obligation['deadline'] = $deadlineDate->format('d-m-y');
    }
}

$files_exist = false;
if (!empty($obligation['id_rod'])) {
    $stmt_files = $pdo->prepare("SELECT 1 FROM reporting.files_obligations WHERE id_rod = :id_rod LIMIT 1");
    $stmt_files->execute([':id_rod' => $obligation['id_rod']]);
    if ($stmt_files->fetch()) {
        $files_exist = true;
    }
}

// --- Fetch Data Flow Specific Details ---
$eionet_details = null;
$eionet_timeline = null;
$eurostat_details = null;
$eurostat_timeline = null;
$convention_details = null;
$convention_timeline = null;
$rod_dataflow_link = null; // Variable for the new link

switch ($obligation['data_flow_slug']) {
    case 'Eionet':
    case 'Eionet WB':
        $eionet_stmt = $pdo->prepare("SELECT * FROM reporting.eionet_dataflows WHERE obligation_id = :id");
        $eionet_stmt->execute([':id' => $obligation_id]);
        $eionet_details = $eionet_stmt->fetch(PDO::FETCH_ASSOC);
        if ($eionet_details && !empty($eionet_details['id_rod'])) {
            $rod_dataflow_link = 'https://rod.eionet.europa.eu/obligations/' . $eionet_details['id_rod'];
        }
        $timeline_stmt = $pdo->prepare("SELECT * FROM reporting.eionet_dataflows_timeline WHERE obligation_id = :id ORDER BY delivery_cicle DESC");
        $timeline_stmt->execute([':id' => $obligation_id]);
        $eionet_timeline = $timeline_stmt->fetchAll(PDO::FETCH_ASSOC);
        break;
    case 'Eurostat':
        $eurostat_stmt = $pdo->prepare("SELECT * FROM reporting.eurostat_dataflows WHERE obligation_id = :id");
        $eurostat_stmt->execute([':id' => $obligation_id]);
        $eurostat_details = $eurostat_stmt->fetch(PDO::FETCH_ASSOC);
        $timeline_stmt = $pdo->prepare("SELECT * FROM reporting.eurostat_dataflows_timeline WHERE obligation_id = :id ORDER BY delivery_year DESC");
        $timeline_stmt->execute([':id' => $obligation_id]);
        $eurostat_timeline = $timeline_stmt->fetchAll(PDO::FETCH_ASSOC);
        break;
    case 'Convention':
        $convention_stmt = $pdo->prepare("SELECT * FROM reporting.convention_dataflows WHERE obligation_id = :id");
        $convention_stmt->execute([':id' => $obligation_id]);
        $convention_details = $convention_stmt->fetch(PDO::FETCH_ASSOC);
        if ($convention_details && !empty($convention_details['id_rod'])) {
            $rod_dataflow_link = 'https://rod.eionet.europa.eu/obligations/' . $convention_details['id_rod'];
        }
        $timeline_stmt = $pdo->prepare("SELECT * FROM reporting.convention_dataflows_timeline WHERE obligation_id = :id ORDER BY delivery_date DESC");
        $timeline_stmt->execute([':id' => $obligation_id]);
        $convention_timeline = $timeline_stmt->fetchAll(PDO::FETCH_ASSOC);
        break;
}
if ($obligation['id_rod']) {
    $rod_link = 'https://rod.eionet.europa.eu/obligations/' . $obligation['id_rod'];
}
// --- Generate and Output the HTML ---
?>
<div class="card obligation-details-card">
    <div class="card-header bg-light d-flex justify-content-between align-items-center">
        <h5 class="mb-0">
            <?php echo safe_htmlspecialchars($obligation['name']); ?>
        </h5>
        <div>
            <span class="badge bg-secondary me-2"><?php echo safe_htmlspecialchars($obligation['data_flow_type']); ?></span>
            <a href="index.php?page=comprehensive_obligation&id=<?php echo $obligation_id; ?>" class="btn btn-outline-primary btn-sm no-spa" title="<?php echo t('go_to_obligation_page'); ?>">
                <i class="bi bi-arrows-fullscreen"></i>
            </a>
        </div>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-lg-5">
                <div class="card h-100">
                    <div class="card-body">
                        <h6 class="card-subtitle mb-2 text-muted">
                            <?php echo t('details'); ?>
                        </h6>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <?php echo t('priority'); ?>
                                <span>
                                    <?php
                                    $priorityClass = 'text-bg-secondary';
$priorityText = '';
switch ($obligation['priority']) {
    case 'High':
        $priorityClass = 'text-bg-danger';
        $priorityText = t('priority_high');
        break;
    case 'Medium':
        $priorityClass = 'text-bg-warning';
        $priorityText = t('priority_medium');
        break;
    case 'Low':
        $priorityClass = 'text-bg-success';
        $priorityText = t('priority_low');
        break;
    default:
        $priorityText = safe_htmlspecialchars($obligation['priority']);
        break;
}
?>
                                    <span
                                        class="badge <?php echo $priorityClass; ?>"><?php echo $priorityText; ?></span>
                                </span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <?php echo t('status'); ?>
                                <span>
                                    <?php switch ($obligation['status']) {
                                        case 'Pending':
                                            echo t('status_pending');
                                            break;
                                        case 'Active':
                                            echo t('status_active');
                                            break;
                                        case 'Obsolete':
                                            echo t('status_obsolete');
                                            break;
                                        default:
                                            echo safe_htmlspecialchars($obligation['status']);
                                            break;
                                    } ?>
                                </span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <?php echo t('scoring'); ?>
                                <span>
                                    <?php switch ($obligation['scoring']) {
                                        case 'YES':
                                            echo t('scoring_yes');
                                            break;
                                        case 'NO':
                                            echo t('scoring_no');
                                            break;
                                        case 'YES if available':
                                            echo t('scoring_yes_if_available');
                                            break;
                                        case 'YES (prerequisite)':
                                            echo t('scoring_yes_prerequisite');
                                            break;
                                        default:
                                            echo safe_htmlspecialchars($obligation['scoring']);
                                            break;
                                    } ?>
                                </span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <?php echo t('frequency'); ?>
                                <span>
                                    <?php echo safe_htmlspecialchars($obligation['frequency']); ?>
                                </span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <?php echo t('deadline'); ?>
                                <span>
                                    <?php echo safe_htmlspecialchars($obligation['deadline']); ?>
                                </span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <?php echo t('reporting_body'); ?>
                                <span>
                                    <?php if (!empty($obligation['reporting_body_url'])): ?>
                                    <a href="<?php echo safe_htmlspecialchars($obligation['reporting_body_url']); ?>"
                                        target="_blank" rel="noopener noreferrer">
                                        <?php echo safe_htmlspecialchars($obligation['reporting_body']); ?>
                                        <i class="bi bi-box-arrow-up-right"></i>
                                    </a>
                                    <?php else: ?>
                                    <?php echo safe_htmlspecialchars($obligation['reporting_body']); ?>
                                    <?php endif; ?>
                                </span>
                            </li>

                        </ul>
                        <!-- Linking with the external files -->
                        <?php if ($files_exist): ?>
                        <div class="text-center mt-3">
                            <a href="index.php?page=comprehensive_obligation&id=<?php echo $obligation_id; ?>#templates-instructions-content"
                                class="btn btn-sm btn-outline-primary no-spa">
                                <i class="bi bi-folder2-open"></i>
                                <?php echo t('view_documents'); ?>
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="card h-100">
                    <div class="card-body">
                        <?php if ($obligation['id_rod']): ?>
                        <h6 class="card-subtitle mb-2 text-muted">
                            <?php echo t('data_flow'); ?>
                        </h6>
                        <p class="card-text small">
                            <a href="<?php echo safe_htmlspecialchars($rod_link); ?>"
                                target="_blank"
                                rel="noopener noreferrer"><?php echo t('view_dataflow_in_rod'); ?>
                                <i class="bi bi-box-arrow-up-right"></i></a>
                        </p>
                        <hr class="my-2">
                        <?php endif; ?>

                        <h6 class="card-subtitle mb-2 text-muted">
                            <?php echo t('legal_instrument'); ?>
                        </h6>
                        <!-- <div class="card-text small"><?php echo renderExpandableText($obligation['legal_instrument_rod']); ?>
                    </div> -->
                    <div class="card-text small">
                        <?php
                            $legal_instrument_text = $obligation['legal_instrument_rod'];
$legal_instrument_link = $obligation['url_rod']; // Default link
if ($eionet_details && !empty($eionet_details['eu_link_to_legal_instrument'])) {
    $legal_instrument_link = $eionet_details['eu_link_to_legal_instrument'];
} elseif ($convention_details && !empty($convention_details['link_to_convention'])) {
    $legal_instrument_link = $convention_details['link_to_convention'];
}

if (!empty($legal_instrument_link)) {
    echo '<a href="' . safe_htmlspecialchars($legal_instrument_link) . '" target="_blank" rel="noopener noreferrer">' . safe_htmlspecialchars($legal_instrument_text) . ' <i class="bi bi-box-arrow-up-right"></i></a>';
} else {
    echo safe_htmlspecialchars($legal_instrument_text);
}
?>
                    </div>
                    <hr class="my-2">
                    <h6 class="card-subtitle mt-3 mb-2 text-muted">
                        <?php echo t('description'); ?>
                    </h6>
                    <div class="card-text small">
                        <?php echo renderExpandableText($obligation['description_rod']); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Data Flow Specific Section -->
    <?php if ($eionet_details || $eurostat_details || $convention_details): ?>
    <hr class="my-3">
    <h6 class="card-subtitle mb-3 text-muted">
        <?php
                if ($eionet_details) {
                    echo t('eionet_details');
                } elseif ($eurostat_details) {
                    echo t('eurostat_details');
                } elseif ($convention_details) {
                    echo t('convention_details');
                }
?>
    </h6>

    <!-- Eionet Details -->
    <?php if ($eionet_details): ?>
    <div class="row">
        <div class="col-md-6">
            <p><strong><?php echo t('obligation_type'); ?>:</strong>
                <?php
        // **FIX**: Implement translation for obligation_type
        $obligation_type_text = '';
        switch ($eionet_details['obligation_type']) {
            case 'Core Data Flow':
                $obligation_type_text = t('obligation_type_core_data_flow');
                break;
            case 'New Data Flow Cooperating Country':
                $obligation_type_text = t('obligation_type_new_cooperating');
                break;
            case 'EU/EEA Member State & Cooperating Country Data Flow':
                $obligation_type_text = t('obligation_type_eu_member_cooperating');
                break;
            case 'EU/EEA Member Data Flow':
                $obligation_type_text = t('obligation_type_eu_member');
                break;
            default:
                // Fallback to the original text if no match is found
                $obligation_type_text = safe_htmlspecialchars($eionet_details['obligation_type']);
                break;
        }
        echo $obligation_type_text;
        ?>
            </p>
            <p><strong><?php echo t('reporting_platform'); ?>:</strong>
                <?php echo safe_htmlspecialchars($eionet_details['reporting_platform']); ?>
            </p>
        </div>
        <div class="col-md-6">
            <p><strong><?php echo t('eu_legal_instrument'); ?>:</strong>
                <?php echo safe_htmlspecialchars($eionet_details['eu_legal_instrument']); ?>
            </p>
        </div>
    </div>
    <?php endif; ?>

    <!-- Eurostat Details -->
    <?php if ($eurostat_details): ?>
    <div class="row">
        <div class="col-md-6">
            <p><strong><?php echo t('year_start'); ?>:</strong>
                <?php echo safe_htmlspecialchars($eurostat_details['year_start']); ?>
            </p>
            <p><strong><?php echo t('year_end'); ?>:</strong>
                <?php echo safe_htmlspecialchars($eurostat_details['year_end']); ?>
            </p>
        </div>
        <div class="col-md-6">
            <?php if (!empty($eurostat_details['eurostat_metadata_link'])): ?>
            <p><strong><?php echo t('metadata'); ?>:</strong>
                <a href="<?php echo safe_htmlspecialchars($eurostat_details['eurostat_metadata_link']); ?>"
                    target="_blank"
                    rel="noopener noreferrer"><?php echo t('view_metadata'); ?>
                    <i class="bi bi-box-arrow-up-right"></i></a></p>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Convention Details -->
    <?php if ($convention_details): ?>
    <p><strong><?php echo t('responsible_body'); ?>:</strong>
        <?php echo safe_htmlspecialchars($convention_details['responsible_body']); ?>
    </p>
    <p><strong><?php echo t('ratification_status'); ?>:</strong>
        <?php echo $convention_details['ratification_status'] ? t('ratified') : t('not_ratified'); ?>
    </p>
    <?php endif; ?>

    <!-- Delivery History Section -->
    <?php if ($eionet_timeline || $eurostat_timeline || $convention_timeline): ?>
    <h6 class="card-subtitle mt-3 mb-2 text-muted">
        <?php echo t('delivery_history'); ?></h6>
    <div class="table-responsive delivery-history-table-container">
        <table class="table table-sm table-bordered">
            <?php if ($eionet_timeline): ?>
            <thead class="table-light">
                <tr>
                    <th><?php echo t('cycle'); ?>
                    </th>
                    <th><?php echo t('scope'); ?>
                    </th>
                    <th><?php echo t('score'); ?>
                    </th>
                    <th><?php echo t('link'); ?>
                    </th>
                </tr>
            </thead>
            <tbody><?php foreach ($eionet_timeline as $item): ?>
                <tr>
                    <td><?php echo safe_htmlspecialchars($item['delivery_cicle']); ?>
                    </td>
                    <td><?php echo safe_htmlspecialchars($item['period_scope']); ?>
                    </td>
                    <td><?php echo safe_htmlspecialchars($item['eionet_score_new']); ?>
                    </td>
                    <td><?php if (!empty($item['link_to_delivery'])): ?><a
                            href="<?php echo safe_htmlspecialchars($item['link_to_delivery']); ?>"
                            target="_blank"
                            rel="noopener noreferrer"><?php echo t('view_delivery'); ?>
                            <i
                                class="bi bi-box-arrow-up-right"></i></a><?php endif; ?>
                    </td>
                </tr><?php endforeach; ?>
            </tbody>
            <?php elseif ($eurostat_timeline): ?>
            <thead class="table-light">
                <tr>
                    <th><?php echo t('delivery_year'); ?>
                    </th>
                </tr>
            </thead>
            <tbody><?php foreach ($eurostat_timeline as $item): ?>
                <tr>
                    <td><?php echo safe_htmlspecialchars($item['delivery_year']); ?>
                    </td>
                </tr><?php endforeach; ?>
            </tbody>
            <?php elseif ($convention_timeline): ?>
            <thead class="table-light">
                <tr>
                    <th><?php echo t('delivery_date'); ?>
                    </th>
                    <th><?php echo t('document_title'); ?>
                    </th>
                    <th><?php echo t('link'); ?>
                    </th>
                </tr>
            </thead>
            <tbody><?php foreach ($convention_timeline as $item): ?>
                <tr>
                    <td><?php echo safe_htmlspecialchars($item['delivery_date']); ?>
                    </td>
                    <td><?php echo safe_htmlspecialchars($item['document_title']); ?>
                    </td>
                    <td><?php if (!empty($item['link_to_delivery'])): ?><a
                            href="<?php echo safe_htmlspecialchars($item['link_to_delivery']); ?>"
                            target="_blank"
                            rel="noopener noreferrer"><?php echo t('view_delivery'); ?>
                            <i
                                class="bi bi-box-arrow-up-right"></i></a><?php endif; ?>
                    </td>
                </tr><?php endforeach; ?>
            </tbody>
            <?php endif; ?>
        </table>
    </div>
    <?php endif; ?>
    <?php endif; ?>

</div>
</div>
