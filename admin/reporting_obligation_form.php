<?php
require_once 'includes/functions.php';
require_once 'database.php';

$page_title = t('admin_obligation_form');

// Initialize variables
$obligation = null;
$stakeholders = [];
$topics = [];
$visualizations = [];
$error_message = '';
$success_message = '';
$is_edit = false;

// Get obligation ID if editing
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $obligation_id = (int)$_GET['id'];
    $is_edit = true;

    // Get obligation details
    try {
        $pdo = get_db_connection('reporting');

        // Get obligation with translations for all 4 languages
        $stmt = $pdo->prepare("
            SELECT o.*,
                   ot_en.name as name_en, ot_en.description_rod as description_en,
                   ot_bs.name as name_bs, ot_bs.description_rod as description_bs,
                   ot_hr.name as name_hr, ot_hr.description_rod as description_hr,
                   ot_sr.name as name_sr, ot_sr.description_rod as description_sr
            FROM obligations o
            LEFT JOIN obligation_translations ot_en ON o.id = ot_en.obligation_id AND ot_en.language_code = 'en'
            LEFT JOIN obligation_translations ot_bs ON o.id = ot_bs.obligation_id AND ot_bs.language_code = 'bs'
            LEFT JOIN obligation_translations ot_hr ON o.id = ot_hr.obligation_id AND ot_hr.language_code = 'hr'
            LEFT JOIN obligation_translations ot_sr ON o.id = ot_sr.obligation_id AND ot_sr.language_code = 'sr'
            WHERE o.id = ?
        ");
        $stmt->execute([$obligation_id]);
        $obligation = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$obligation) {
            header('Location: reporting_obligations.php?error=' . urlencode(t('admin_obligation_not_found')));
            exit;
        }

        $page_title = t('admin_edit_obligation') . ': ' . ($obligation['name_en'] ?: t('admin_untitled'));

        // Get current stakeholder relationships (multiple)
        $stmt = $pdo->prepare("SELECT stakeholder_id FROM obligations_stakeholders WHERE obligation_id = ?");
        $stmt->execute([$obligation_id]);
        $obligation['stakeholder_ids'] = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // Get current topic relationships (multiple)
        $stmt = $pdo->prepare("SELECT topic_id FROM obligation_topics WHERE obligation_id = ?");
        $stmt->execute([$obligation_id]);
        $obligation['topic_ids'] = $stmt->fetchAll(PDO::FETCH_COLUMN);

    } catch (PDOException $e) {
        $error_message = t('admin_database_error') . ': ' . $e->getMessage();
    }
}

// Get dropdown data
try {
    $pdo = get_db_connection('reporting');

    // Get stakeholders
    $stmt = $pdo->query("SELECT id, name FROM stakeholders ORDER BY name");
    $stakeholders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get topics with translations
    $lang = get_current_admin_language();
    $stmt = $pdo->prepare("
        SELECT t.id, COALESCE(tt.name, t.slug) as name
        FROM topics t
        LEFT JOIN topic_translations tt ON t.id = tt.topic_id AND tt.language_code = ?
        ORDER BY COALESCE(tt.name, t.slug)
    ");
    $stmt->execute([$lang]);
    $topics = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Visualizations not used in this form - table doesn't exist in current schema
    $visualizations = [];

    // Get frequencies with English translations
    $stmt = $pdo->query("
        SELECT f.id, f.slug, 
               COALESCE(ft.name, f.slug) as name
        FROM frequencies f
        LEFT JOIN frequency_translations ft ON f.id = ft.frequency_id AND ft.language_code = 'en'
        ORDER BY ft.name ASC NULLS LAST, f.slug ASC
    ");
    $frequencies = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get reporting bodies with English translations
    $stmt = $pdo->query("
        SELECT rb.id, rb.slug, 
               COALESCE(rbt.name, rb.slug) as name
        FROM reporting_bodies rb
        LEFT JOIN reporting_body_translations rbt ON rb.id = rbt.reporting_body_id AND rbt.language_code = 'en'
        ORDER BY rbt.name ASC NULLS LAST, rb.slug ASC
    ");
    $reporting_bodies = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get data flow types with current language translations
    $stmt = $pdo->prepare("
        SELECT dft.id, dft.slug,
               COALESCE(dftt_current.name, dftt_en.name, dft.slug) as name
        FROM data_flow_types dft
        LEFT JOIN data_flow_type_translations dftt_current ON dft.id = dftt_current.data_flow_type_id AND dftt_current.language_code = ?
        LEFT JOIN data_flow_type_translations dftt_en ON dft.id = dftt_en.data_flow_type_id AND dftt_en.language_code = 'en'
        ORDER BY COALESCE(dftt_current.name, dftt_en.name, dft.slug) ASC
    ");
    $stmt->execute([$lang]);
    $data_flow_types = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error_message = t('admin_database_error_loading_form_data') . ': ' . $e->getMessage();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $pdo = get_db_connection('reporting');
        $pdo->beginTransaction();

        // Validate required fields
        $required_fields = ['name_en', 'description_en', 'data_flow_type', 'status', 'priority'];
        $missing_fields = [];

        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                $missing_fields[] = $field;
            }
        }

        if (!empty($missing_fields)) {
            throw new Exception(t('admin_missing_required_fields') . ': ' . implode(', ', $missing_fields));
        }

        // Prepare data
        $data_flow_type = $_POST['data_flow_type'];
        $status = $_POST['status'];
        $priority = (int)$_POST['priority'];
        $stakeholder_ids = !empty($_POST['stakeholder_ids']) ? $_POST['stakeholder_ids'] : [];
        $topic_ids = !empty($_POST['topic_ids']) ? $_POST['topic_ids'] : [];
        // Convert deadline from YYYY-MM-DD to dd-mm-yy format for database storage
        $deadline = !empty($_POST['deadline']) ? date('d-m-y', strtotime($_POST['deadline'])) : null;
        $frequency_id = !empty($_POST['frequency_id']) ? (int)$_POST['frequency_id'] : null;
        $reporting_body_id = !empty($_POST['reporting_body_id']) ? (int)$_POST['reporting_body_id'] : null;

        if ($is_edit) {
            // Update existing obligation (only basic fields)
            $stmt = $pdo->prepare("
                UPDATE obligations
                SET data_flow_type_id = ?, status = ?, priority = ?, deadline = ?, frequency_id = ?, reporting_body_id = ?
                WHERE id = ?
            ");
            debug_execute($stmt, [$data_flow_type, $status, $priority, $deadline, $frequency_id, $reporting_body_id, $obligation_id]);

        } else {
            // Create new obligation (only basic fields)
            $stmt = $pdo->prepare("
                INSERT INTO obligations (data_flow_type_id, status, priority, deadline, frequency_id, reporting_body_id)
                VALUES (?, ?, ?, ?, ?, ?)
                RETURNING id
            ");
            debug_execute($stmt, [$data_flow_type, $status, $priority, $deadline, $frequency_id, $reporting_body_id]);
            if (!DEBUG_MODE) {
                $obligation_id = $stmt->fetchColumn();
            } else {
                $obligation_id = 999999;
            }
        }

        // Handle stakeholder relationships (many-to-many)
        // Remove existing stakeholder relationships
        $delete_stakeholders_stmt = $pdo->prepare("DELETE FROM obligations_stakeholders WHERE obligation_id = ?");
        debug_execute($delete_stakeholders_stmt, [$obligation_id]);

        // Add new stakeholder relationships
        if (!empty($stakeholder_ids)) {
            $insert_stakeholder_stmt = $pdo->prepare("INSERT INTO obligations_stakeholders (obligation_id, stakeholder_id) VALUES (?, ?)");
            foreach ($stakeholder_ids as $stakeholder_id) {
                debug_execute($insert_stakeholder_stmt, [$obligation_id, (int)$stakeholder_id]);
            }
        }

        // Handle topic relationships (many-to-many)
        // Remove existing topic relationships
        $delete_topics_stmt = $pdo->prepare("DELETE FROM obligation_topics WHERE obligation_id = ?");
        debug_execute($delete_topics_stmt, [$obligation_id]);

        // Add new topic relationships
        if (!empty($topic_ids)) {
            $insert_topic_stmt = $pdo->prepare("INSERT INTO obligation_topics (obligation_id, topic_id) VALUES (?, ?)");
            foreach ($topic_ids as $topic_id) {
                debug_execute($insert_topic_stmt, [$obligation_id, (int)$topic_id]);
            }
        }

        // Handle translations for all 4 languages
        $languages = ['en', 'bs', 'hr', 'sr'];
        foreach ($languages as $lang) {
            $name = $_POST["name_$lang"] ?? '';
            $description = $_POST["description_$lang"] ?? '';

            if (!empty($name) || !empty($description)) {
                // Check if translation exists
                $check_stmt = $pdo->prepare("SELECT id FROM obligation_translations WHERE obligation_id = ? AND language_code = ?");
                debug_execute($check_stmt, [$obligation_id, $lang]);
                $translation_exists = !DEBUG_MODE ? $check_stmt->fetchColumn() : false;

                if ($translation_exists) {
                    // Update translation
                    $update_stmt = $pdo->prepare("UPDATE obligation_translations SET name = ?, description_rod = ? WHERE obligation_id = ? AND language_code = ?");
                    debug_execute($update_stmt, [$name, $description, $obligation_id, $lang]);
                } else {
                    // Insert new translation
                    $insert_stmt = $pdo->prepare("INSERT INTO obligation_translations (obligation_id, language_code, name, description_rod) VALUES (?, ?, ?, ?)");
                    debug_execute($insert_stmt, [$obligation_id, $lang, $name, $description]);
                }
            }
        }

        debug_commit($pdo);
        $success_message = $is_edit ? t('admin_obligation_updated_successfully') : t('admin_obligation_created_successfully');

        // Redirect after successful creation
        if (!$is_edit && !DEBUG_MODE) {
            header('Location: reporting_obligations.php?success=' . urlencode($success_message));
            exit;
        }

    } catch (Exception $e) {
        $pdo->rollBack();
        $error_message = t('admin_error_saving_obligation') . ': ' . $e->getMessage();
    }
}

include 'includes/header.php';
?>

<div class="container-fluid">
	<div class="row">
		<div class="col-12">
			<div class="d-flex justify-content-between align-items-center mb-4">
				<h1 class="h3">
					<?php echo safe_htmlspecialchars($page_title); ?>
				</h1>
				<a href="reporting_obligations.php" class="btn btn-secondary">
					<i class="bi bi-arrow-left"></i>
						<?php echo t('admin_back_to_obligations'); ?>
				</a>
			</div>

			<?php if ($error_message): ?>
			<div class="alert alert-danger alert-dismissible fade show" role="alert">
				<?php echo safe_htmlspecialchars($error_message); ?>
				<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
			</div>
			<?php endif; ?>

			<?php if ($success_message): ?>
			<div class="alert alert-success alert-dismissible fade show" role="alert">
				<?php echo safe_htmlspecialchars($success_message); ?>
				<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
			</div>
			<?php endif; ?>

			<div class="card">
				<div class="card-body">
					<form method="POST" id="obligationForm">
						<div class="row">
							<!-- Left Column -->
							<div class="col-md-6">
								<h5 class="card-title mb-3">
									<?php echo t('admin_basic_information'); ?>
								</h5>

								<div class="mb-3">
									<label for="data_flow_type"
										class="form-label"><?php echo t('admin_data_flow_type'); ?>
										<span class="text-danger">*</span></label>
									<select class="form-select" id="data_flow_type" name="data_flow_type" required>
										<option value="">
											<?php echo t('admin_select_data_flow_type'); ?>
										</option>
										<?php foreach ($data_flow_types as $data_flow_type): ?>
										<option
											value="<?php echo $data_flow_type['id']; ?>"
											<?php echo ($obligation['data_flow_type_id'] ?? '') == $data_flow_type['id'] ? 'selected' : ''; ?>>
											<?php echo safe_htmlspecialchars($data_flow_type['name']); ?>
										</option>
										<?php endforeach; ?>
									</select>
									<div class="form-text">
										<a href="reporting_data_flow_types.php" target="_blank"
											class="text-decoration-none">
											<i class="bi bi-box-arrow-up-right"></i>
											<?php echo t('admin_manage_data_flow_types'); ?>
										</a>
									</div>
								</div>

								<div class="mb-3">
									<label for="status"
										class="form-label"><?php echo t('admin_status'); ?>
										<span class="text-danger">*</span></label>
									<select class="form-select" id="status" name="status" required>
										<option value="">
											<?php echo t('admin_select_status'); ?>
										</option>
										<option value="Active" <?php echo ($obligation['status'] ?? '') == 'Active' ? 'selected' : ''; ?>><?php echo t('admin_active'); ?>
										</option>
										<option value="Pending" <?php echo ($obligation['status'] ?? '') == 'Pending' ? 'selected' : ''; ?>><?php echo t('admin_pending'); ?>
										</option>
										<option value="Obsolete" <?php echo ($obligation['status'] ?? '') == 'Obsolete' ? 'selected' : ''; ?>><?php echo t('admin_obsolete'); ?>
										</option>
									</select>
								</div>

								<div class="mb-3">
									<label for="priority"
										class="form-label"><?php echo t('admin_priority'); ?>
										<span class="text-danger">*</span></label>
									<select class="form-select" id="priority" name="priority" required>
										<option value="">
											<?php echo t('admin_select_priority'); ?>
										</option>
										<option value="High" <?php echo ($obligation['priority'] ?? '') == 'High' ? 'selected' : ''; ?>><?php echo t('admin_high'); ?>
										</option>
										<option value="Medium" <?php echo ($obligation['priority'] ?? '') == 'Medium' ? 'selected' : ''; ?>><?php echo t('admin_medium'); ?>
										</option>
										<option value="Low" <?php echo ($obligation['priority'] ?? '') == 'Low' ? 'selected' : ''; ?>><?php echo t('admin_low'); ?>
										</option>
									</select>
								</div>

								<div class="mb-3">
									<label for="stakeholder_ids"
										class="form-label"><?php echo t('admin_stakeholders'); ?></label>
									<select class="form-select" id="stakeholder_ids" name="stakeholder_ids[]" multiple
										size="4">
										<?php foreach ($stakeholders as $stakeholder): ?>
										<option
											value="<?php echo $stakeholder['id']; ?>"
											<?php echo (isset($obligation['stakeholder_ids']) && in_array($stakeholder['id'], $obligation['stakeholder_ids'])) ? 'selected' : ''; ?>>
											<?php echo safe_htmlspecialchars($stakeholder['name']); ?>
										</option>
										<?php endforeach; ?>
									</select>
									<div class="form-text">
										<?php echo t('admin_select_multiple_stakeholders'); ?>
										<a href="reporting_stakeholders.php" target="_blank"
											class="text-decoration-none ms-2">
											<i class="bi bi-box-arrow-up-right"></i>
											<?php echo t('admin_manage_stakeholders'); ?>
										</a>
									</div>
								</div>

								<div class="mb-3">
									<label for="topic_ids"
										class="form-label"><?php echo t('admin_topics'); ?></label>
									<select class="form-select" id="topic_ids" name="topic_ids[]" multiple size="4">
										<?php foreach ($topics as $topic): ?>
										<option
											value="<?php echo $topic['id']; ?>"
											<?php echo (isset($obligation['topic_ids']) && in_array($topic['id'], $obligation['topic_ids'])) ? 'selected' : ''; ?>>
											<?php echo safe_htmlspecialchars($topic['name']); ?>
										</option>
										<?php endforeach; ?>
									</select>
									<div class="form-text">
										<?php echo t('admin_select_multiple_topics'); ?>
										<a href="reporting_topics.php" target="_blank"
											class="text-decoration-none ms-2">
											<i class="bi bi-box-arrow-up-right"></i>
											<?php echo t('admin_manage_topics'); ?>
										</a>
									</div>
								</div>

								<div class="mb-3">
									<label for="deadline"
										class="form-label"><?php echo t('admin_deadline'); ?></label>
								<?php 
								$deadline_date = '';
								if (!empty($obligation['deadline'])) {
								    $dt = DateTime::createFromFormat('d-m-y', $obligation['deadline']);
								    if ($dt !== false) {
								        $deadline_date = $dt->format('Y-m-d');
								    }
								}
								?>
									<input type="date" class="form-control" id="deadline" name="deadline"
									value="<?php echo safe_htmlspecialchars($deadline_date); ?>">
								</div>

								<div class="mb-3">
									<label for="frequency_id"
										class="form-label"><?php echo t('admin_frequency'); ?></label>
									<select class="form-select" id="frequency_id" name="frequency_id">
										<option value="">
											<?php echo t('admin_select_frequency'); ?>
										</option>
										<?php foreach ($frequencies as $frequency): ?>
										<option
											value="<?php echo $frequency['id']; ?>"
											<?php echo ($obligation['frequency_id'] ?? '') == $frequency['id'] ? 'selected' : ''; ?>>
											<?php echo safe_htmlspecialchars($frequency['name']); ?>
										</option>
										<?php endforeach; ?>
									</select>
									<div class="form-text">
										<a href="reporting_frequencies.php" target="_blank"
											class="text-decoration-none">
											<i class="bi bi-box-arrow-up-right"></i>
											<?php echo t('admin_manage_frequencies'); ?>
										</a>
									</div>
								</div>

								<div class="mb-3">
									<label for="reporting_body_id"
										class="form-label"><?php echo t('admin_reporting_body'); ?></label>
									<select class="form-select" id="reporting_body_id" name="reporting_body_id">
										<option value="">
											<?php echo t('admin_select_reporting_body'); ?>
										</option>
										<?php foreach ($reporting_bodies as $reporting_body): ?>
										<option
											value="<?php echo $reporting_body['id']; ?>"
											<?php echo ($obligation['reporting_body_id'] ?? '') == $reporting_body['id'] ? 'selected' : ''; ?>>
											<?php echo safe_htmlspecialchars($reporting_body['name']); ?>
										</option>
										<?php endforeach; ?>
									</select>
									<div class="form-text">
										<a href="reporting_reporting_bodies.php" target="_blank"
											class="text-decoration-none">
											<i class="bi bi-box-arrow-up-right"></i>
											<?php echo t('admin_manage_reporting_bodies'); ?>
										</a>
									</div>
								</div>
							</div>

							<!-- Right Column -->
							<div class="col-md-6">
								<h5 class="card-title mb-3">
									<?php echo t('admin_translations'); ?>
								</h5>

								<!-- English Translation -->
								<div class="mb-4">
									<h6 class="text-primary">
										<?php echo t('admin_english'); ?>
									</h6>
									<div class="mb-3">
										<label for="name_en"
											class="form-label"><?php echo t('admin_title'); ?>
											<span class="text-danger">*</span></label>
										<input type="text" class="form-control" id="name_en" name="name_en" required
											value="<?php echo safe_htmlspecialchars($obligation['name_en'] ?? ''); ?>">
									</div>
									<div class="mb-3">
										<label for="description_en"
											class="form-label"><?php echo t('admin_description'); ?>
											<span class="text-danger">*</span></label>
										<textarea class="form-control" id="description_en" name="description_en"
											rows="4"
											required><?php echo safe_htmlspecialchars($obligation['description_en'] ?? ''); ?></textarea>
									</div>
								</div>

								<!-- Bosnian Translation -->
								<div class="mb-4">
									<h6 class="text-success">
										<?php echo t('admin_bosnian'); ?>
									</h6>
									<div class="mb-3">
										<label for="name_bs"
											class="form-label"><?php echo t('admin_title'); ?></label>
										<input type="text" class="form-control" id="name_bs" name="name_bs"
											value="<?php echo safe_htmlspecialchars($obligation['name_bs'] ?? ''); ?>">
									</div>
									<div class="mb-3">
										<label for="description_bs"
											class="form-label"><?php echo t('admin_description'); ?></label>
										<textarea class="form-control" id="description_bs" name="description_bs"
											rows="4"><?php echo safe_htmlspecialchars($obligation['description_bs'] ?? ''); ?></textarea>
									</div>
								</div>

								<!-- Croatian Translation -->
								<div class="mb-4">
									<h6 class="text-info">
										<?php echo t('admin_croatian'); ?>
									</h6>
									<div class="mb-3">
										<label for="name_hr"
											class="form-label"><?php echo t('admin_title'); ?></label>
										<input type="text" class="form-control" id="name_hr" name="name_hr"
											value="<?php echo safe_htmlspecialchars($obligation['name_hr'] ?? ''); ?>">
									</div>
									<div class="mb-3">
										<label for="description_hr"
											class="form-label"><?php echo t('admin_description'); ?></label>
										<textarea class="form-control" id="description_hr" name="description_hr"
											rows="4"><?php echo safe_htmlspecialchars($obligation['description_hr'] ?? ''); ?></textarea>
									</div>
								</div>

								<!-- Serbian Translation -->
								<div class="mb-4">
									<h6 class="text-warning">
										<?php echo t('admin_serbian'); ?>
									</h6>
									<div class="mb-3">
										<label for="name_sr"
											class="form-label"><?php echo t('admin_title'); ?></label>
										<input type="text" class="form-control" id="name_sr" name="name_sr"
											value="<?php echo safe_htmlspecialchars($obligation['name_sr'] ?? ''); ?>">
									</div>
									<div class="mb-3">
										<label for="description_sr"
											class="form-label"><?php echo t('admin_description'); ?></label>
										<textarea class="form-control" id="description_sr" name="description_sr"
											rows="4"><?php echo safe_htmlspecialchars($obligation['description_sr'] ?? ''); ?></textarea>
									</div>
								</div>
							</div>
						</div>

						<div class="row">
							<div class="col-12">
								<hr>
								<div class="d-flex justify-content-end gap-2">
									<a href="reporting_obligations.php"
										class="btn btn-secondary"><?php echo t('admin_cancel'); ?></a>
									<button type="submit" class="btn btn-primary">
										<i class="bi bi-floppy"></i>
										<?php echo $is_edit ? t('admin_update') : t('admin_create'); ?>
										<?php echo t('admin_obligation'); ?>
									</button>
								</div>
							</div>
						</div>
					</form>
				</div>
			</div>
		</div>
	</div>
</div>

<?php if ($is_edit && $obligation): ?>
<!-- Visualizations Section -->
<div class="card mt-4">
	<div class="card-header d-flex justify-content-between align-items-center">
		<h5 class="mb-0">
			<i
				class="bi bi-bar-chart me-2"></i><?php echo t('admin_visualizations'); ?>
		</h5>
		<a href="reporting_visualization_form.php?obligation_id=<?php echo $obligation['id']; ?>"
			class="btn btn-primary btn-sm">
			<i
				class="bi bi-plus-circle me-1"></i><?php echo t('admin_add_new_visualization'); ?>
		</a>
	</div>
	<div class="card-body">
		<?php
        // Get visualizations for this obligation
        $visualizations = [];
    try {
        $stmt = $pdo->prepare("
				SELECT ov.*, o.url_rod, o.deadline
				FROM obligation_visualizations ov
				LEFT JOIN obligations o ON ov.obligation_id = o.id
				WHERE ov.obligation_id = ? AND ov.is_active = true
				ORDER BY ov.sort_order, ov.title
			");
        $stmt->execute([$obligation_id]);
        $visualizations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Handle error silently
    }

    if (!empty($visualizations)):
        ?>
		<div class="table-responsive">
			<table class="table table-hover" id="obligationVisualizationsTable">
				<thead class="table-light">
					<tr>
						<th><?php echo t('admin_title'); ?>
						</th>
						<th><?php echo t('admin_view_type'); ?>
						</th>
						<th><?php echo t('admin_description'); ?>
						</th>
						<th><?php echo t('admin_config'); ?>
						</th>
						<th><?php echo t('admin_sort_order'); ?>
						</th>
						<th><?php echo t('admin_actions'); ?>
						</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($visualizations as $viz): ?>
					<tr>
						<td>
							<strong><?php echo safe_htmlspecialchars($viz['title']); ?></strong>
						</td>
						<td>
							<?php if (!empty($viz['view_type'])): ?>
							<span class="badge bg-primary">
								<i class="bi bi-<?php
                                            echo $viz['view_type'] == 'chart' ? 'graph-up' :
                                                ($viz['view_type'] == 'map' ? 'geo' :
                                                ($viz['view_type'] == 'table' ? 'table' : 'bar-chart'));
							    ?>"></i>
								<?php echo safe_htmlspecialchars(ucfirst($viz['view_type'])); ?>
							</span>
							<?php else: ?>
							<span class="text-muted">-</span>
							<?php endif; ?>
						</td>
						<td>
							<?php if (!empty($viz['description'])): ?>
							<?php
                                    $description = safe_htmlspecialchars($viz['description']);
							    echo strlen($description) > 80 ? substr($description, 0, 80) . '...' : $description;
							    ?>
							<?php else: ?>
							<span class="text-muted">-</span>
							<?php endif; ?>
						</td>
						<td>
							<?php if (!empty($viz['config_json'])): ?>
							<i class="bi bi-check text-success"
								title="<?php echo t('admin_has_configuration'); ?>"></i>
							<?php else: ?>
							<i class="bi bi-x text-muted"
								title="<?php echo t('admin_no_configuration'); ?>"></i>
							<?php endif; ?>
						</td>
						<td>
							<span class="badge bg-secondary">
								<?php echo safe_htmlspecialchars($viz['sort_order'] ?? 0); ?>
							</span>
						</td>
						<td>
							<div class="btn-group btn-group-sm" role="group">
								<a href="reporting_visualization_form.php?id=<?php echo $viz['id']; ?>"
									class="btn btn-outline-primary"
									title="<?php echo t('admin_edit'); ?>">
									<i class="bi bi-pencil"></i>
								</a>
								<a href="reporting_visualization_delete.php?id=<?php echo $viz['id']; ?>"
									class="btn btn-outline-danger"
									title="<?php echo t('admin_delete'); ?>"
									onclick="return confirm('<?php echo t('admin_confirm_delete_visualization'); ?>');">
									<i class="bi bi-trash"></i>
								</a>
							</div>
						</td>
					</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php else: ?>
		<div class="text-center py-4">
			<i class="bi bi-bar-chart text-muted" style="font-size: 3rem;"></i>
			<h6 class="mt-3 text-muted">
				<?php echo t('admin_no_visualizations_for_obligation'); ?>
			</h6>
			<p class="text-muted mb-3">
				<?php echo t('admin_add_visualization_to_obligation'); ?>
			</p>
			<a href="reporting_visualization_form.php?obligation_id=<?php echo $obligation['id']; ?>"
				class="btn btn-primary">
				<i
					class="bi bi-plus-circle me-1"></i><?php echo t('admin_add_first_visualization'); ?>
			</a>
		</div>
		<?php endif; ?>
	</div>
</div>
<?php endif; ?>

<!-- Related Files Section -->
<?php if ($is_edit && $obligation): ?>
<div class="card mt-4">
	<div class="card-header d-flex justify-content-between align-items-center">
		<h5 class="mb-0">
			<i
				class="bi bi-file-earmark me-2"></i><?php echo t('admin_related_files'); ?>
		</h5>
		<a href="reporting_files_details_management.php?id=<?php echo $obligation['id']; ?>"
			class="btn btn-primary btn-sm">
			<i
				class="bi bi-plus-circle me-1"></i><?php echo t('admin_manage_files'); ?>
		</a>
	</div>
	<div class="card-body">
		<?php
        // Get related files for this obligation
        $related_files = [];
    try {
        // Get file details
        $stmt = $pdo->prepare("
				SELECT fd.id, fd.file_name, fd.file_type, fd.file_size, fd.file_path,
					   fo.folder_name, fo.path
				FROM files_details fd
				JOIN files_obligations fo ON fd.obligation_id = fo.id
				WHERE fo.id_rod = CAST(? AS VARCHAR)
				ORDER BY fd.id DESC
			");
        $stmt->execute([$obligation['id_rod']]);
        $file_details = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get content extractions
        $stmt = $pdo->prepare("
				SELECT fc.id, fc.language_code, fc.extracted_text, 
					   fo.folder_name, fo.path
				FROM files_content fc
				JOIN files_obligations fo ON fc.obligation_id = fo.id
				WHERE fo.id_rod = CAST(? AS VARCHAR)
				ORDER BY fc.id DESC
			");
        $stmt->execute([$obligation['id_rod']]);
        $content_extractions = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get web links
        $stmt = $pdo->prepare("
				SELECT fwl.id, fwl.url, fwl.title, fwl.description, 
					   fo.folder_name, fo.path
				FROM files_web_links fwl
				JOIN files_obligations fo ON fwl.obligation_id = fo.id
				WHERE fo.id_rod = CAST(? AS VARCHAR)
				ORDER BY fwl.id DESC
			");
        $stmt->execute([$obligation['id_rod']]);
        $web_links = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        // Handle error silently
    }

    if (!empty($file_details) || !empty($content_extractions) || !empty($web_links)):
        ?>

		<!-- File Details Subsection -->
		<?php if (!empty($file_details)): ?>
		<div class="mb-4">
			<h6 class="text-info mb-3">
				<i
					class="bi bi-file-earmark-text me-2"></i><?php echo t('admin_file_details'); ?>
				<span
					class="badge bg-info ms-2"><?php echo count($file_details); ?></span>
			</h6>
			<div class="table-responsive">
				<table class="table table-sm">
					<thead>
						<tr>
							<th><?php echo t('admin_file_name'); ?>
							</th>
							<th><?php echo t('admin_type'); ?>
							</th>
							<th><?php echo t('admin_size'); ?>
							</th>
							<th><?php echo t('admin_folder'); ?>
							</th>
							
							<th><?php echo t('admin_actions'); ?>
							</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($file_details as $file): ?>
						<tr>
							<td>
								<strong><?php echo safe_htmlspecialchars($file['file_name']); ?></strong>
							</td>
							<td>
								<?php if ($file['file_type']): ?>
								<span
									class="badge bg-secondary"><?php echo strtoupper($file['file_type']); ?></span>
								<?php else: ?>
								<span class="text-muted">-</span>
								<?php endif; ?>
							</td>
							<td>
								<?php if ($file['file_size']): ?>
								<small><?php echo number_format($file['file_size']); ?>
									bytes</small>
								<?php else: ?>
								<span class="text-muted">-</span>
								<?php endif; ?>
							</td>
							<td>
								<code><?php echo safe_htmlspecialchars($file['folder_name']); ?></code>
							</td>
							
							<td>
								<div class="btn-group btn-group-sm">
									<?php
                                        // Determine the file path to use
                                        $file_path = null;
						    if (!empty($file['file_path']) && trim($file['file_path']) !== '') {
						        // Use the stored file_path if available
						        $file_path = $file['file_path'];
						    } elseif (!empty($file['folder_name']) && !empty($file['file_name'])) {
						        // Construct path from Data Flows parent folder, folder and file name if file_path is NULL
						        $file_path = 'Data Flows/' . $file['folder_name'] . '/' . $file['file_name'];
						    }

						    if ($file_path): ?>
									<a href="<?php echo safe_htmlspecialchars($file_path); ?>"
										target="_blank" class="btn btn-outline-primary"
										title="<?php echo t('admin_open_file'); ?>">
										<i class="bi bi-eye"></i>
									</a>
									<?php else: ?>
									<span class="text-muted"
										title="<?php echo t('admin_no_file_path_available'); ?>">
										<i class="bi bi-eye-slash"></i>
									</span>
									<?php endif; ?>
								</div>
							</td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php endif; ?>

		<!-- Content Extractions Subsection -->
		<?php if (!empty($content_extractions)): ?>
		<div class="mb-4">
			<h6 class="text-success mb-3">
				<i
					class="bi bi-card-text me-2"></i><?php echo t('admin_content_extractions'); ?>
				<span
					class="badge bg-success ms-2"><?php echo count($content_extractions); ?></span>
			</h6>
			<div class="table-responsive">
				<table class="table table-sm">
					<thead>
						<tr>
							<th><?php echo t('admin_language'); ?>
							</th>
							<th><?php echo t('admin_content_preview'); ?>
							</th>
							<th><?php echo t('admin_folder'); ?>
							</th>
							
							<th><?php echo t('admin_actions'); ?>
							</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($content_extractions as $content): ?>
						<tr>
							<td>
								<span
									class="badge bg-primary"><?php echo strtoupper($content['language_code']); ?></span>
							</td>
							<td>
								<?php
                                    $preview = safe_htmlspecialchars(substr($content['extracted_text'], 0, 100));
						    echo strlen($content['extracted_text']) > 100 ? $preview . '...' : $preview;
						    ?>
							</td>
							<td>
								<code><?php echo safe_htmlspecialchars($content['folder_name']); ?></code>
							</td>
							
							<td>
								<div class="btn-group btn-group-sm">
									<a href="reporting_files_content.php" class="btn btn-outline-success"
										title="<?php echo t('admin_view_content'); ?>">
										<i class="bi bi-eye"></i>
									</a>
								</div>
							</td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php endif; ?>

		<!-- Web Links Subsection -->
		<?php if (!empty($web_links)): ?>
		<div class="mb-4">
			<h6 class="text-warning mb-3">
				<i
					class="bi bi-link-45deg me-2"></i><?php echo t('admin_web_links'); ?>
				<span
					class="badge bg-warning text-dark ms-2"><?php echo count($web_links); ?></span>
			</h6>
			<div class="table-responsive">
				<table class="table table-sm">
					<thead>
						<tr>
							<th><?php echo t('admin_title'); ?>
							</th>
							<th><?php echo t('admin_url'); ?>
							</th>
							<th><?php echo t('admin_description'); ?>
							</th>
							<th><?php echo t('admin_folder'); ?>
							</th>
							
							<th><?php echo t('admin_actions'); ?>
							</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($web_links as $link): ?>
						<tr>
							<td>
								<strong><?php echo safe_htmlspecialchars($link['title'] ?: 'Untitled'); ?></strong>
							</td>
							<td>
								<a href="<?php echo safe_htmlspecialchars($link['url']); ?>"
									target="_blank" class="text-truncate d-inline-block" style="max-width: 200px;">
									<?php echo safe_htmlspecialchars($link['url']); ?>
								</a>
							</td>
							<td>
								<?php if ($link['description']): ?>
								<small><?php echo safe_htmlspecialchars(substr($link['description'], 0, 80)); ?><?php echo strlen($link['description']) > 80 ? '...' : ''; ?></small>
								<?php else: ?>
								<span class="text-muted">-</span>
								<?php endif; ?>
							</td>
							<td>
								<code><?php echo safe_htmlspecialchars($link['folder_name']); ?></code>
							</td>
							
							<td>
								<div class="btn-group btn-group-sm">
									<a href="<?php echo safe_htmlspecialchars($link['url']); ?>"
										target="_blank" class="btn btn-outline-warning"
										title="<?php echo t('admin_open_link'); ?>">
										<i class="bi bi-eye"></i>
									</a>
								</div>
							</td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php endif; ?>

		<?php else: ?>
		<div class="text-center py-4">
			<i class="bi bi-file-earmark text-muted" style="font-size: 3rem;"></i>
			<h6 class="mt-3 text-muted">
				<?php echo t('admin_no_related_files'); ?>
			</h6>
			<p class="text-muted mb-3">
				<?php echo t('admin_add_files_to_obligation'); ?>
			</p>
			<a href="reporting_files.php" class="btn btn-primary">
				<i
					class="bi bi-plus-circle me-1"></i><?php echo t('admin_manage_files'); ?>
			</a>
		</div>
		<?php endif; ?>
	</div>
</div>
<?php endif; ?>

<script>
	document.addEventListener('DOMContentLoaded', function() {
		// Form validation
		document.getElementById('obligationForm').addEventListener('submit', function(e) {
			const requiredFields = ['name_en', 'description_en', 'data_flow_type', 'status', 'priority'];
			let hasErrors = false;

			requiredFields.forEach(function(field) {
				const element = document.getElementById(field);
				if (!element.value.trim()) {
					element.classList.add('is-invalid');
					hasErrors = true;
				} else {
					element.classList.remove('is-invalid');
				}
			});

			if (hasErrors) {
				e.preventDefault();
				alert(
					'<?php echo t('admin_please_fill_required_fields'); ?>'
				);
			}
		});

		// Remove validation styling on input
		document.querySelectorAll('input, select, textarea').forEach(function(element) {
			element.addEventListener('input', function() {
				this.classList.remove('is-invalid');
			});
		});

		// Initialize DataTable for visualizations if they exist
		<?php if ($is_edit && $obligation && !empty($visualizations)): ?>
		$('#obligationVisualizationsTable').DataTable({
			responsive: true,
			pageLength: 10,
			order: [
				[4, 'asc']
			], // Sort by sort_order
			columnDefs: [{
					targets: [5],
					orderable: false
				}, // Actions column
				{
					targets: [0],
					width: '25%'
				}, // Title column
				{
					targets: [1],
					width: '15%'
				}, // View Type column
				{
					targets: [5],
					width: '15%'
				} // Actions column
			],
			language: {
				search: "<?php echo t('admin_search_visualizations'); ?>:",
				lengthMenu: "<?php echo t('admin_show_entries_per_page'); ?>",
				info: "<?php echo t('admin_showing_entries'); ?>",
				infoEmpty: "<?php echo t('admin_no_visualizations_found'); ?>",
				infoFiltered: "<?php echo t('admin_filtered_from_total'); ?>"
			}
		});
		<?php endif; ?>
	});
</script>

<?php include 'includes/footer.php'; ?>
