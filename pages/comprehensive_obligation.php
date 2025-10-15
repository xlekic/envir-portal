<?php
// pages/comprehensive_obligation.php - Unified comprehensive obligation view (Refactored without tabs)

// Include core files
require_once 'language.php';
require_once 'db.php';
require_once 'functions.php';

// Get obligation ID from URL
$obligation_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($obligation_id === 0) {
    echo '<div class="container mt-4"><div class="alert alert-danger">' . t('invalid_obligation_id') . '</div></div>';
    return;
}

// Fetch obligation title for page title
$title_sql = "SELECT ot.name FROM reporting.obligation_translations ot WHERE ot.obligation_id = :id AND ot.language_code = :lang";
$title_stmt = $pdo->prepare($title_sql);
$title_stmt->execute([':id' => $obligation_id, ':lang' => $current_lang]);
$obligation_title = $title_stmt->fetchColumn();

if (!$obligation_title) {
    $title_stmt->execute([':id' => $obligation_id, ':lang' => 'en']);
    $obligation_title = $title_stmt->fetchColumn();
}

if (!$obligation_title) {
    http_response_code(404);
    echo '<div class="container mt-4"><div class="alert alert-danger">' . t('obligation_not_found') . '</div></div>';
    return;
}

// Fetch comprehensive obligation data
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
    $stmt->execute([':id' => $obligation_id, ':lang' => 'en']);
    $obligation = $stmt->fetch(PDO::FETCH_ASSOC);
}

if (!$obligation) {
    http_response_code(404);
    echo '<div class="container mt-4"><div class="alert alert-danger">' . t('obligation_not_found') . '</div></div>';
    return;
}

// Adjust deadline date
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

// Fetch data flow specific details
$eionet_details = null;
$eurostat_details = null;
$convention_details = null;
$eionet_timeline = null;
$eurostat_timeline = null;
$convention_timeline = null;

switch ($obligation['data_flow_slug']) {
    case 'Eionet':
    case 'Eionet WB':
        $eionet_stmt = $pdo->prepare("SELECT * FROM reporting.eionet_dataflows WHERE obligation_id = :id");
        $eionet_stmt->execute([':id' => $obligation_id]);
        $eionet_details = $eionet_stmt->fetch(PDO::FETCH_ASSOC);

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

        $timeline_stmt = $pdo->prepare("SELECT * FROM reporting.convention_dataflows_timeline WHERE obligation_id = :id ORDER BY delivery_date DESC");
        $timeline_stmt->execute([':id' => $obligation_id]);
        $convention_timeline = $timeline_stmt->fetchAll(PDO::FETCH_ASSOC);
        break;
}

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

// Group visualizations by type, allowing multiple entries for each type
$viz_configs = [
    'map' => [],
    'chart' => [],
    'table' => []
];
foreach ($visualizations as $viz) {
    if (isset($viz_configs[$viz['view_type']])) {
        $decoded_config = json_decode($viz['config_json'], true);
        $viz_configs[$viz['view_type']][] = [
            'title' => $viz['title'],
            'description' => $viz['description'],
            'config' => $decoded_config
        ];
    }
}

// Check which visualizations are available
$has_map = !empty($viz_configs['map']);
$has_chart = !empty($viz_configs['chart']);
$has_table = !empty($viz_configs['table']);

// Store the visualization configs in the global page data container for AJAX requests
if (!empty($viz_configs['map']) || !empty($viz_configs['chart']) || !empty($viz_configs['table'])) {
    $GLOBALS['page_data']['vizConfigs'] = $viz_configs;
}

// Fetch stakeholders
$stakeholders_sql = "
    SELECT
        COALESCE(st_lang.name, st_en.name, s.name) AS name,
        s.level,
        s.role_slug,
        s.additional_role_slug,
        s.\"NFP\"
    FROM reporting.obligations_stakeholders os
    JOIN reporting.stakeholders s ON os.stakeholder_id = s.id
    LEFT JOIN reporting.stakeholder_translations st_lang ON s.id = st_lang.stakeholder_id AND st_lang.language_code = :lang
    LEFT JOIN reporting.stakeholder_translations st_en ON s.id = st_en.stakeholder_id AND st_en.language_code = 'en'
    WHERE os.obligation_id = :id
    ORDER BY COALESCE(st_lang.name, st_en.name, s.name)
";
$stakeholders_stmt = $pdo->prepare($stakeholders_sql);
$stakeholders_stmt->execute([':id' => $obligation_id, ':lang' => $current_lang]);
$obligation_stakeholders = $stakeholders_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch reporters for this obligation
$reporters_sql = "
    SELECT DISTINCT
        s.level,
        en.name AS nrc_name,
        COALESCE(st_lang.name, st_en.name) AS stakeholder_name
    FROM reporting.eionet_nrcs_obligation_reporters enor
    JOIN reporting.eionet_nrcs en ON enor.eionet_nrc_id = en.id_nrc
    JOIN reporting.eionet_nrcs_stakeholders ens ON en.id_nrc = ens.eionet_nrc_id
    JOIN reporting.stakeholders s ON ens.stakeholder_id = s.id
    LEFT JOIN reporting.stakeholder_translations st_lang ON s.id = st_lang.stakeholder_id AND st_lang.language_code = :lang
    LEFT JOIN reporting.stakeholder_translations st_en ON s.id = st_en.stakeholder_id AND st_en.language_code = 'en'
    JOIN reporting.eionet_nrcs_eionet_groups eneg ON en.id_nrc = eneg.eionet_nrc_id
    JOIN reporting.eionet_groups eg ON eneg.eionet_group_id = eg.id_group
    WHERE enor.obligations_id = :obligation_id AND eg.group_type = 'Reporter' AND s.level IN ('FBiH', 'RS', 'BD')
    ORDER BY s.level, en.name
";
$reporters_stmt = $pdo->prepare($reporters_sql);
$reporters_stmt->execute([':obligation_id' => $obligation_id, ':lang' => $current_lang]);
$obligation_reporters = $reporters_stmt->fetchAll(PDO::FETCH_ASSOC);

// Group reporters by level
$reporters_by_level = [];
foreach ($obligation_reporters as $reporter) {
    $reporters_by_level[$reporter['level']][] = $reporter;
}

?>

<!-- Page Header with Navigation -->
<div class="container page-comprehensive-obligation mt-4">
	<div class="card shadow-sm">
		<div class="card-header bg-white py-3 sticky-header">

			<div class="d-flex justify-content-between align-items-center">
				<div class="col-lg-9">
					<div class="d-flex align-items-center mb-1">
						<div>
							<h1 class="h3 mb-0">
								<?php echo safe_htmlspecialchars($obligation_title); ?>
							</h1>
							<p class="mb-0 opacity-75 small">
								<?php echo t('comprehensive_obligation_title'); ?>
							</p>
						</div>
					</div>

				</div>
				<div class="col-lg-3 text-lg-end mt-2 mt-lg-0">
					<div class="btn-group btn-group-sm" role="group">
						<button type="button" class="btn btn-outline-secondary bg-white text-dark"
							onclick="window.print()">
							<i
								class="bi bi-printer me-1"></i><?php echo t('print_button'); ?>
						</button>
						<button type="button" class="btn btn-outline-secondary bg-white text-dark"
							onclick="shareObligation()">
							<i
								class="bi bi-share me-1"></i><?php echo t('share_button'); ?>
						</button>
					</div>
				</div>
			</div>
		</div>

		<div class="card-body">




			<div class="container">
				<div class="row">
					<!-- Navigation Sidebar -->
					<div class="col-lg-3 mb-4">
						<div class="card sticky-top">
							<div class="card-header bg-light">
								<h5 class="mb-0">
									<i
										class="bi bi-list-ul me-2"></i><?php echo t('navigation'); ?>
								</h5>
							</div>
							<div class="card-body p-0">
								<nav class="nav nav-pills flex-column p-2" id="section-nav">
									<a class="nav-link active" href="#data-flow" data-bs-toggle="scrollspy">
										<i
											class="bi bi-body-text me-2"></i></i><?php echo t('data_flow_details'); ?>
									</a>
									<?php if ($eionet_timeline || $eurostat_timeline || $convention_timeline): ?>
									<a class="nav-link" href="#delivery-history" data-bs-toggle="scrollspy">
										<i
											class="bi bi-clock-history me-2"></i><?php echo t('delivery_history'); ?>
									</a>
									<?php endif; ?>
									<?php if ($has_map || $has_chart || $has_table): ?>
									<a class="nav-link" href="#visualizations" data-bs-toggle="scrollspy">
										<i
											class="bi bi-graph-up me-2"></i><?php echo t('visualizations'); ?>
									</a>
									<?php endif; ?>
									<a class="nav-link" href="#templates" data-bs-toggle="scrollspy">
										<i
											class="bi bi-file-earmark-text me-2"></i><?php echo t('templates_instructions'); ?>
									</a>
									<?php if (!empty($obligation_stakeholders) || !empty($reporters_by_level)): ?>

									<div class="text-center m-2 border-bottom border-top">
										<small class="text-muted fw-bold">BiH</small>
									</div>

									<?php endif; ?>
									<?php if (!empty($obligation_stakeholders)): ?>
									<a class="nav-link" href="#stakeholders" data-bs-toggle="scrollspy">
										<i
											class="bi bi-people me-2"></i><?php echo t('stakeholders_section'); ?>
									</a>
									<?php endif; ?>
									<?php if (!empty($reporters_by_level)): ?>
									<a class="nav-link" href="#reporters" data-bs-toggle="scrollspy">
										<i
											class="bi bi-person-badge me-2"></i><?php echo t('reporters_section'); ?>
									</a>
									<?php endif; ?>
								</nav>
							</div>
						</div>
					</div>

					<!-- Main Content -->
					<div class="col-lg-9" data-bs-spy="scroll" data-bs-target="#section-nav"
						data-bs-smooth-scroll="true" tabindex="0">

						<!-- Section: Data Flow Details -->
						<div id="data-flow" class="card shadow-sm mb-4" data-section-type="data-flow">
							<div class="card-header">
								<h4 class="h5 mb-0">
									<i
										class="bi bi-body-text me-2"></i><?php echo t('data_flow_details'); ?>
								</h4>
							</div>
							<div class="card-body">
								<div class="row">
									<!-- Basic Details Column -->
									<div class="col-lg-6 mb-4 mb-lg-0">
										<div class="card h-100">
											<div class="card-body">
												<h6 class="card-subtitle mb-3 text-muted">
													<?php echo t('details'); ?>
												</h6>
												<ul class="list-group list-group-flush">
													<li
														class="list-group-item d-flex justify-content-between align-items-center">
														<?php echo t('priority'); ?>
														<span>
															<?php
                                        $priorityClass = 'text-bg-secondary';
$priorityText = '';
switch ($obligation['priority']) {
    case 'High': $priorityClass = 'text-bg-danger';
        $priorityText = t('priority_high');
        break;
    case 'Medium': $priorityClass = 'text-bg-warning';
        $priorityText = t('priority_medium');
        break;
    case 'Low': $priorityClass = 'text-bg-success';
        $priorityText = t('priority_low');
        break;
    default: $priorityText = safe_htmlspecialchars($obligation['priority']);
        break;
}
?>
															<span
																class="badge <?php echo $priorityClass; ?>"><?php echo $priorityText; ?></span>
														</span>
													</li>
													<li
														class="list-group-item d-flex justify-content-between align-items-center">
														<?php echo t('status'); ?>
														<span>
															<?php switch ($obligation['status']) {
															    case 'Pending': echo t('status_pending');
															        break;
															    case 'Active': echo t('status_active');
															        break;
															    case 'Obsolete': echo t('status_obsolete');
															        break;
															    default: echo safe_htmlspecialchars($obligation['status']);
															        break;
															} ?>
														</span>
													</li>
													<li
														class="list-group-item d-flex justify-content-between align-items-center">
														<?php echo t('scoring'); ?>
														<span>
															<?php switch ($obligation['scoring']) {
															    case 'YES': echo t('scoring_yes');
															        break;
															    case 'NO': echo t('scoring_no');
															        break;
															    case 'YES if available': echo t('scoring_yes_if_available');
															        break;
															    case 'YES (prerequisite)': echo t('scoring_yes_prerequisite');
															        break;
															    default: echo safe_htmlspecialchars($obligation['scoring']);
															        break;
															} ?>
														</span>
													</li>
													<li
														class="list-group-item d-flex justify-content-between align-items-center">
														<?php echo t('frequency'); ?>
														<span><?php echo safe_htmlspecialchars($obligation['frequency']); ?></span>
													</li>
													<li
														class="list-group-item d-flex justify-content-between align-items-center">
														<?php echo t('deadline'); ?>
														<span><?php echo safe_htmlspecialchars($obligation['deadline']); ?></span>
													</li>
													<li
														class="list-group-item d-flex justify-content-between align-items-center">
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
											</div>
										</div>
									</div>

									<!-- Data Flow Information Column -->
									<div class="col-lg-6">
										<div class="card h-100">
											<div class="card-body">
												<?php if ($obligation['id_rod']): ?>
												<h6 class="card-subtitle mb-2 text-muted">
													<?php echo t('data_flow'); ?>
												</h6>
												<p class="card-text small">
													<a href="https://rod.eionet.europa.eu/obligations/<?php echo safe_htmlspecialchars($obligation['id_rod']); ?>"
														target="_blank" rel="noopener noreferrer">
														<?php echo t('view_dataflow_in_rod'); ?>
														<i class="bi bi-box-arrow-up-right"></i>
													</a>
												</p>
												<hr class="my-2">
												<?php endif; ?>

												<h6 class="card-subtitle mb-2 text-muted">
													<?php echo t('legal_instrument'); ?>
												</h6>
												<div class="card-text small">
													<?php
                                $legal_instrument_text = $obligation['legal_instrument_rod'];
$legal_instrument_link = $obligation['url_rod'];
if ($eionet_details && !empty($eionet_details['eu_link_to_legal_instrument'])) {
    $legal_instrument_link = $eionet_details['eu_link_to_legal_instrument'];
} elseif ($convention_details && !empty($convention_details['link_to_convention'])) {
    $legal_instrument_link = $convention_details['link_to_convention'];
} elseif ($eurostat_details && !empty($eurostat_details['eu_regulation_link'])) {
    $legal_instrument_link = $eurostat_details['eu_regulation_link'];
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

								<!-- Data Flow Specific Details Section -->
								<?php if ($eionet_details || $eurostat_details || $convention_details): ?>
								<hr class="my-4">
								<h6 class="mb-3 text-muted">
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
								<?php if ($eionet_details): ?>
								<div class="row">
									<div class="col-md-6">
										<p><strong><?php echo t('obligation_type'); ?>:</strong>
											<?php echo safe_htmlspecialchars($eionet_details['obligation_type']); ?>
										</p>
									</div>
									<div class="col-md-6">
										<p><strong><?php echo t('reporting_platform'); ?>:</strong>
											<?php echo safe_htmlspecialchars($eionet_details['reporting_platform']); ?>
										</p>
									</div>
									<div class="col-md-12">
										<p><strong><?php echo t('eu_legal_instrument'); ?>:</strong>
											<?php echo safe_htmlspecialchars($eionet_details['eu_legal_instrument']); ?>
										</p>
									</div>
								</div>
								<?php elseif ($eurostat_details): ?>
								<div class="row">
									<div class="col-md-6">
										<p><strong><?php echo t('year_start'); ?>:</strong>
											<?php echo safe_htmlspecialchars($eurostat_details['year_start']); ?>
										</p>
									</div>
									<div class="col-md-6">
										<p><strong><?php echo t('year_end'); ?>:</strong>
											<?php echo safe_htmlspecialchars($eurostat_details['year_end']); ?>
										</p>
									</div>
									<?php if (!empty($eurostat_details['eurostat_link'])): ?>
									<div class="col-md-6">
										<p><strong><?php echo t('eurostat_dataset'); ?>:</strong>
											<a href="<?php echo safe_htmlspecialchars($eurostat_details['eurostat_link']); ?>"
												target="_blank"
												rel="noopener noreferrer"><?php echo t('view_dataset'); ?>
												<i class="bi bi-box-arrow-up-right"></i></a>
										</p>
									</div>
									<?php endif; ?>
									<?php if (!empty($eurostat_details['eurostat_metadata_link'])): ?>
									<div class="col-md-6">
										<p><strong><?php echo t('metadata'); ?>:</strong>
											<a href="<?php echo safe_htmlspecialchars($eurostat_details['eurostat_metadata_link']); ?>"
												target="_blank"
												rel="noopener noreferrer"><?php echo t('view_metadata'); ?>
												<i class="bi bi-box-arrow-up-right"></i></a>
										</p>
									</div>
									<?php endif; ?>

									<div class="col-md-4">
										<p>
											<strong><?php echo t('bih_data'); ?>:</strong>
											<input type="checkbox" <?php
            $non_eu_data = isset($eurostat_details['bih_data']) ? $eurostat_details['bih_data'] : false;
// Treat 't' or '1' or true as checked
echo in_array($non_eu_data, ['t', '1', 'true', true], true) ? 'checked' : '';
?>
											disabled>
										</p>
									</div>
									<div class="col-md-4">
										<p>
											<strong><?php echo t('bih_row'); ?>:</strong>
											<input type="checkbox" <?php
            $non_eu_data = isset($eurostat_details['bih_row']) ? $eurostat_details['bih_row'] : false;
// Treat 't' or '1' or true as checked
echo in_array($non_eu_data, ['t', '1', 'true', true], true) ? 'checked' : '';
?>
											disabled>
										</p>
									</div>
									<div class="col-md-4">
										<p>
											<strong><?php echo t('non_eu_data'); ?>:</strong>
											<input type="checkbox" <?php
            $non_eu_data = isset($eurostat_details['non_eu_data']) ? $eurostat_details['non_eu_data'] : false;
// Treat 't' or '1' or true as checked
echo in_array($non_eu_data, ['t', '1', 'true', true], true) ? 'checked' : '';
?>
											disabled>
										</p>
									</div>
								</div>
								<?php elseif ($convention_details): ?>
								<p><strong><?php echo t('responsible_body'); ?>:</strong>
									<?php echo safe_htmlspecialchars($convention_details['responsible_body']); ?>
								</p>
								<p><strong><?php echo t('ratification_status'); ?>:</strong>
									<?php echo $convention_details['ratification_status'] ? t('ratified') : t('not_ratified'); ?>
								</p>
								<?php endif; ?>
								<?php endif; ?>
							</div>
						</div>

						<!-- Section: Delivery History -->
						<?php if ($eionet_timeline || $eurostat_timeline || $convention_timeline): ?>
						<div id="delivery-history" class="card shadow-sm mb-4" data-section-type="delivery-history">
							<div class="card-header">
								<h4 class="h5 mb-0">
									<i
										class="bi bi-clock-history me-2"></i><?php echo t('delivery_history'); ?>
								</h4>
							</div>
							<div class="card-body">
								<div class="table-responsive">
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
										<tbody>
											<?php foreach ($eionet_timeline as $item): ?>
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
											</tr>
											<?php endforeach; ?>
										</tbody>
										<?php elseif ($eurostat_timeline): ?>
										<thead class="table-light">
											<tr>
												<th><?php echo t('delivery_year'); ?>
												</th>
											</tr>
										</thead>
										<tbody>
											<?php foreach ($eurostat_timeline as $item): ?>
											<tr>
												<td><?php echo safe_htmlspecialchars($item['delivery_year']); ?>
												</td>
											</tr>
											<?php endforeach; ?>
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
										<tbody>
											<?php foreach ($convention_timeline as $item): ?>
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
											</tr>
											<?php endforeach; ?>
										</tbody>
										<?php endif; ?>
									</table>
								</div>
							</div>
						</div>
						<?php endif; ?>

						<!-- Section: Visualizations -->
						<?php if ($has_map || $has_chart || $has_table): ?>
						<div id="visualizations" class="card shadow-sm mb-4" data-section-type="visualizations">
							<div class="card-header">
								<h4 class="h5 mb-0">
									<i
										class="bi bi-graph-up me-2"></i><?php echo t('visualizations'); ?>
								</h4>
							</div>
							<div class="card-body">
								<!-- Section: Spatial Representation (Maps) -->
								<?php if ($has_map): ?>
								<?php foreach ($viz_configs['map'] as $index => $map_viz): ?>
								<div class="mb-4">
									<h5 class="h6 mb-3">
										<i
											class="bi bi-geo-alt-fill text-primary me-2"></i><?php echo safe_htmlspecialchars($map_viz['title'] ?? t('spatial_representation')); ?>
									</h5>
									<?php if (!empty($map_viz['description'])): ?>
									<p class="text-muted small mb-3">
										<?php echo safe_htmlspecialchars($map_viz['description']); ?>
									</p>
									<?php endif; ?>
									<div id="map_<?php echo $index; ?>"
										class="map-container" style="height: 500px; width: 100%;"></div>
								</div>
								<hr>
								<?php endforeach; ?>

								<?php endif; ?>

								<!-- Charts -->
								<?php if ($has_chart): ?>
								<?php foreach ($viz_configs['chart'] as $index => $chart_viz): ?>
								<div class="mb-4">
									<h5 class="h6 mb-3">
										<i
											class="bi bi-bar-chart-line text-success me-2"></i><?php echo safe_htmlspecialchars($chart_viz['title'] ?? t('chart')); ?>
									</h5>
									<?php if (!empty($chart_viz['description'])): ?>
									<p class="text-muted small mb-3">
										<?php echo safe_htmlspecialchars($chart_viz['description']); ?>
									</p>
									<?php endif; ?>
									<div style="width: 100%; max-width: 800px; margin: auto;">
										<canvas
											id="chart_<?php echo $index; ?>"
											class="chart-canvas"></canvas>
									</div>
								</div>
								<hr>
								<?php endforeach; ?>
								<?php endif; ?>

								<!-- Data Tables -->
								<?php if ($has_table): ?>
								<?php foreach ($viz_configs['table'] as $index => $table_viz): ?>
								<div class="mb-4">
									<h5 class="h6 mb-3">
										<i
											class="bi bi-table text-warning me-2"></i><?php echo safe_htmlspecialchars($table_viz['title'] ?? t('data_table')); ?>
									</h5>
									<?php if (!empty($table_viz['description'])): ?>
									<p class="text-muted small mb-3">
										<?php echo safe_htmlspecialchars($table_viz['description']); ?>
									</p>
									<?php endif; ?>
									<div class="table-responsive">
										<table
											id="table_<?php echo $index; ?>"
											class="table data-table-container table-striped table-bordered"
											style="width:100%">
											<thead></thead>
											<tbody></tbody>
										</table>
									</div>
								</div>
								<hr>
								<?php endforeach; ?>
								<?php endif; ?>
							</div>
						</div>
						<?php endif; ?>



						<!-- Section: Templates & Instructions -->
						<div id="templates" class="card shadow-sm mb-4" data-section-type="templates">
							<div class="card-header">
								<h4 class="h5 mb-0">
									<i
										class="bi bi-file-earmark-text me-2"></i><?php echo t('templates_instructions'); ?>
								</h4>
							</div>
							<div class="card-body">
								<?php
if (!isset($obligation['id_rod']) || empty($obligation['id_rod'])) {
    echo '<p class="text-muted small">' . t('no_files_found') . '</p>';
} else {
    $id_rod = $obligation['id_rod'];
    $stmt_links = $pdo->prepare("SELECT fwl.link_title, fwl.link_url FROM reporting.files_web_links fwl JOIN reporting.files_obligations fo ON fwl.obligation_id = fo.id WHERE fo.id_rod = :id_rod ORDER BY fwl.id");
    $stmt_links->execute([':id_rod' => $id_rod]);
    $web_links = $stmt_links->fetchAll(PDO::FETCH_ASSOC);

    $stmt_content = $pdo->prepare("SELECT fc.content FROM reporting.files_content fc JOIN reporting.files_obligations fo ON fc.obligation_id = fo.id JOIN reporting.files_details fd ON fc.file_id = fd.id WHERE fo.id_rod = :id_rod AND fd.file_name = 'General information.docx' LIMIT 1");
    $stmt_content->execute([':id_rod' => $id_rod]);
    $general_content = $stmt_content->fetchColumn();

    $stmt_folders = $pdo->prepare("SELECT fd.subfolder, fd.file_name, fd.file_path, fd.file_size FROM reporting.files_obligations fo JOIN reporting.files_details fd ON fo.id = fd.obligation_id WHERE fo.id_rod = :id_rod AND (fd.subfolder ILIKE '%Example%' OR fd.subfolder ILIKE '%Template%' OR fd.subfolder ILIKE '%Schema%') ORDER BY fd.subfolder, fd.file_name");
    $stmt_folders->execute([':id_rod' => $id_rod]);
    $folder_files = $stmt_folders->fetchAll(PDO::FETCH_ASSOC);
    $grouped_folders = [];
    foreach ($folder_files as $file) {
        $grouped_folders[$file['subfolder']][] = $file;
    }

    if (empty($web_links) && empty($general_content) && empty($grouped_folders)) {
        echo '<p class="text-muted small">' . t('no_files_found') . '</p>';
    } else {
        if (!empty($web_links)) {
            echo '<h6 class="text-muted border-bottom pb-2 mb-2">' . t('relevant_links') . '</h6><ul class="list-unstyled">';
            foreach ($web_links as $link) {
                echo '<li><i class="bi bi-link-45deg text-secondary"></i> <a href="' . safe_htmlspecialchars($link['link_url']) . '" target="_blank" rel="noopener noreferrer">' . safe_htmlspecialchars($link['link_title']) . '</a></li>';
            }
            echo '</ul>';
        }
        if (!empty($grouped_folders)) {
            echo '<h6 class="text-muted border-bottom pb-2 mt-4 mb-2">' . t('document_library') . '</h6><div class="d-grid gap-3">';
            foreach ($grouped_folders as $folder_name => $files) {
                echo '<div class="card"><div class="card-header bg-light"><i class="bi bi-folder-fill text-primary"></i> <strong>' . safe_htmlspecialchars($folder_name) . '</strong></div><ul class="list-group list-group-flush">';
                foreach ($files as $file) {
                    echo '<li class="list-group-item d-flex justify-content-between align-items-center"><a href="' . safe_htmlspecialchars($file['file_path']) . '" target="_blank"><i class="bi bi-file-earmark-text"></i> ' . safe_htmlspecialchars($file['file_name']) . '</a> <span class="badge text-bg-secondary rounded-pill">' . round($file['file_size'] / 1024, 1) . ' ' . t('file_size_kb') . '</span></li>';
                }
                echo '</ul></div>';
            }
            echo '</div>';
        }
        if (!empty($general_content)) {
            // Detect and convert URLs in $general_content to clickable links
            $processed_content = preg_replace_callback(
                '/((https?:\/\/|www\.)[^\s<]+)/i',
                function ($matches) {
                    $url = $matches[1];
                    // Add http if missing
                    $href = (strpos($url, 'http') === 0) ? $url : 'http://' . $url;
                    return '<a href="' . safe_htmlspecialchars($href) . '" target="_blank" rel="noopener noreferrer">' . safe_htmlspecialchars($url) . '</a>';
                },
                $general_content
            );
            echo '<h6 class="text-muted border-bottom pb-2 mt-4 mb-2">' . t('general_information') . '</h6><div class="small bg-light p-3 rounded">' . strip_tags($processed_content, '<p><ul><li><ol><b><i><u><br><a>') . '</div>';
        }
    }
}
?>
							</div>
						</div>

						<!-- Section: Stakeholders -->
						<?php if (!empty($obligation_stakeholders)): ?>
						<div id="stakeholders" class="card shadow-sm mb-4" data-section-type="stakeholders">
							<div class="card-header">
								<h4 class="h5 mb-0">
									<i
										class="bi bi-people me-2"></i><?php echo t('stakeholders_section'); ?>
								</h4>
							</div>
							<div class="card-body">
								<div class="row">
									<?php
                                    // Group stakeholders by level
                                    $stakeholders_by_level = [];
						    foreach ($obligation_stakeholders as $stakeholder) {
						        $stakeholders_by_level[$stakeholder['level']][] = $stakeholder;
						    }

						    $level_order = ['FBiH' => t('level_fbih'), 'RS' => t('level_rs'), 'BD' => t('level_bd')];
						    foreach ($level_order as $level_key => $level_name):
						        if (!empty($stakeholders_by_level[$level_key])):
						            ?>
									<div class="col-md-4 mb-4">
										<div class="card h-100">
											<div class="card-header bg-light">
												<h6 class="mb-0">
													<?php echo safe_htmlspecialchars($level_name); ?>
												</h6>
											</div>
											<div class="card-body">
												<div class="d-flex flex-column gap-3">
													<?php foreach ($stakeholders_by_level[$level_key] as $stakeholder): ?>
													<div class="stakeholder-card border rounded p-3 bg-light">
														<div class="stakeholder-name fw-bold text-primary mb-2">
															<?php echo safe_htmlspecialchars($stakeholder['name']); ?>
														</div>
														<div class="stakeholder-meta">
															<?php if ($stakeholder['NFP']): ?>
															<span
																class="badge bg-danger me-1"><?php echo t('nfp_badge'); ?></span>
															<?php endif; ?>
															<?php if (!empty($stakeholder['role_slug'])): ?>
															<span
																class="badge bg-info me-1"><?php echo safe_htmlspecialchars(t($stakeholder['role_slug'])); ?></span>
															<?php endif; ?>
															<?php if (!empty($stakeholder['additional_role_slug'])): ?>
															<span
																class="badge bg-light text-dark"><?php echo safe_htmlspecialchars(t($stakeholder['additional_role_slug'])); ?></span>
															<?php endif; ?>
														</div>
													</div>
													<?php endforeach; ?>
												</div>
											</div>
										</div>
									</div>
									<?php
						        endif;
						    endforeach;
						    ?>
								</div>
							</div>
						</div>
						<?php endif; ?>

						<!-- Section: Reporters -->
						<?php if (!empty($reporters_by_level)): ?>
						<div id="reporters" class="card shadow-sm mb-4" data-section-type="reporters">
							<div class="card-header">
								<h4 class="h5 mb-0">
									<i
										class="bi bi-person-badge me-2"></i><?php echo t('reporters_section'); ?>
								</h4>
							</div>
							<div class="card-body">
								<div class="row">
									<?php
						    $level_order = ['FBiH' => t('level_fbih'), 'RS' => t('level_rs'), 'BD' => t('level_bd')];
						    foreach ($level_order as $level_key => $level_name):
						        if (!empty($reporters_by_level[$level_key])):
						            ?>
									<div class="col-md-4 mb-4">
										<div class="card h-100">
											<div class="card-header bg-light">
												<h6 class="mb-0">
													<?php echo safe_htmlspecialchars($level_name); ?>
												</h6>
											</div>
											<div class="card-body">
												<div class="d-flex flex-column gap-3">
													<?php foreach ($reporters_by_level[$level_key] as $reporter): ?>
													<div class="reporter-card border rounded p-3 bg-light">
														<div class="reporter-name fw-bold text-primary mb-1">
															<?php echo safe_htmlspecialchars(bosnianToSerbianCyrillic($reporter['nrc_name'], $current_lang)); ?>
														</div>
														<div class="reporter-stakeholder small text-muted">
															<?php echo safe_htmlspecialchars($reporter['stakeholder_name']); ?>
														</div>
													</div>
													<?php endforeach; ?>
												</div>
											</div>
										</div>
									</div>
									<?php
						        endif;
						    endforeach;
						    ?>
								</div>
							</div>
						</div>
						<?php endif; ?>

					</div>
				</div>
				<!-- Mark this page for detection by main script -->
				<div id="comprehensive-obligation-page" style="display: none;"></div>

				<!-- Navigation and Scrollspy JavaScript -->
				<script>
					// Visualization configs for direct page loads. This must be available globally.
					window.vizConfigs = <?php echo json_encode($viz_configs); ?> ;

					/**
					 * Initializes the in-page navigation, including smooth scrolling,
					 * scrollspy, and active state management.
					 */
					function initializeComprehensiveObligationNavigation() {
						const navContainer = document.getElementById('section-nav');
						const mainContent = document.querySelector('[data-bs-spy="scroll"]');
						const stickyHeader = document.querySelector('.sticky-header');
						const stickySidebar = document.querySelector('.page-comprehensive-obligation .col-lg-3 .card.sticky-top');

						let initialGap = null; // To be calculated once

						// --- 1. Dynamic Sidebar Positioning ---
						function adjustSidebarPosition() {
							if (stickyHeader && stickySidebar) {
								if (window.innerWidth < 992) {
									stickySidebar.style.top = '';
									return;
								}

								// Calculate the initial gap only once on the first run
								if (initialGap === null) {
									// Use requestAnimationFrame to ensure DOM is fully updated
									requestAnimationFrame(() => {
										const headerRect = stickyHeader.getBoundingClientRect();
										const sidebarRect = stickySidebar.getBoundingClientRect();
										initialGap = sidebarRect.top - headerRect.bottom;

										// Now apply the positioning
										const headerHeight = stickyHeader.offsetHeight;
										stickySidebar.style.top = (headerHeight + initialGap) + 'px';
										stickySidebar.style.zIndex = '1020';
									});
									return; // Exit early, positioning will happen in rAF callback
								}

								const headerHeight = stickyHeader.offsetHeight;
								// The top position is the header's height plus the initial visual gap
								stickySidebar.style.top = (headerHeight + initialGap) + 'px';
								stickySidebar.style.zIndex = '1020';
							}
						}

						// --- 2. Smooth Scrolling for Nav Links ---
						if (navContainer) {
							navContainer.addEventListener('click', function(e) {
								const link = e.target.closest('.nav-link');
								if (link && link.getAttribute('href').startsWith('#')) {
									e.preventDefault();
									e.stopPropagation();

									const targetId = link.getAttribute('href');
									const targetElement = document.querySelector(targetId);

									if (targetElement) {
										const headerHeight = stickyHeader?.offsetHeight || 0;
										// Use the calculated initial gap for a more accurate offset
										const offset = headerHeight + (initialGap || 0) + 20; // 20px padding

										const elementPosition = targetElement.getBoundingClientRect().top;
										const offsetPosition = elementPosition + window.pageYOffset - offset;

										window.scrollTo({
											top: offsetPosition,
											behavior: 'smooth'
										});

										navContainer.querySelectorAll('.nav-link').forEach(nav => nav.classList.remove(
											'active'));
										link.classList.add('active');
									}
								}
							});
						}

						// --- 3. Initialize Bootstrap Scrollspy ---
						function initializeScrollspy() {
							if (mainContent && typeof bootstrap !== 'undefined' && bootstrap.ScrollSpy) {
								try {
									const existingScrollSpy = bootstrap.ScrollSpy.getInstance(mainContent);
									if (existingScrollSpy) {
										existingScrollSpy.dispose();
									}
									const headerHeight = stickyHeader?.offsetHeight || 0;
									const offset = headerHeight + (initialGap || 0) + 20; // Match scroll logic

									new bootstrap.ScrollSpy(mainContent, {
										target: '#section-nav',
										offset: offset
									});
								} catch (error) {
									console.warn('Bootstrap ScrollSpy initialization failed:', error);
								}
							}
						}

						// --- 4. Active State Update on Scroll ---
						function updateActiveNavOnScroll() {
							const sections = document.querySelectorAll('.card[data-section-type]');
							const navLinks = document.querySelectorAll('#section-nav .nav-link');
							const headerHeight = stickyHeader?.offsetHeight || 0;
							const offset = headerHeight + (initialGap || 0) + 20;
							const scrollPosition = window.scrollY + offset;

							let currentSectionId = '';
							sections.forEach(section => {
								if (section.offsetTop <= scrollPosition && (section.offsetTop + section.offsetHeight) >
									scrollPosition) {
									currentSectionId = '#' + section.id;
								}
							});

							navLinks.forEach(link => {
								link.classList.remove('active');
								if (link.getAttribute('href') === currentSectionId) {
									link.classList.add('active');
								}
							});
							if (!currentSectionId && navLinks.length > 0 && sections.length > 0) {
								if (window.scrollY < sections[0].offsetTop) {
									navLinks[0].classList.add('active');
								}
							}
						}

						// --- 5. Event Listeners ---
						let scrollTimeout;
						window.addEventListener('scroll', () => {
							clearTimeout(scrollTimeout);
							scrollTimeout = setTimeout(updateActiveNavOnScroll, 50);
						});

						let resizeTimeout;
						window.addEventListener('resize', () => {
							clearTimeout(resizeTimeout);
							resizeTimeout = setTimeout(() => {
								// On resize, we need to recalculate the gap and re-init scrollspy
								initialGap = null;
								adjustSidebarPosition();
								initializeScrollspy();
							}, 50);
						});

						// --- 6. Initial Calls ---
						// A brief timeout allows the browser to render everything first, ensuring accurate measurements
						setTimeout(() => {
							adjustSidebarPosition();
							initializeScrollspy();
							updateActiveNavOnScroll();
						}, 100);
					}
				</script>
				</script>
				</script>