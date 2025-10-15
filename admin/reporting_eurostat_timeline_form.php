<?php
require_once 'includes/functions.php';
require_once 'database.php';

$page_title = t('admin_eurostat_timeline_form');

$timeline_entry = null;
$error_message = '';
$success_message = '';
$is_edit = false;

// Get timeline entry ID if editing
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $timeline_id = (int)$_GET['id'];
    $is_edit = true;

    // Get timeline entry details
    try {
        $pdo = get_db_connection('reporting');

        $stmt = $pdo->prepare("
            SELECT et.*,
                   ot.name as obligation_title
            FROM eurostat_dataflows_timeline et
            LEFT JOIN obligations o ON et.obligation_id = o.id
            LEFT JOIN obligation_translations ot ON o.id = ot.obligation_id AND ot.language_code = '" . get_current_admin_language() . "'
            WHERE et.id = ?
        ");
        $stmt->execute([$timeline_id]);
        $timeline_entry = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$timeline_entry) {
            header('Location: reporting_eurostat_timeline.php?error=' . urlencode(t('admin_timeline_entry_not_found')));
            exit;
        }

        $page_title = t('admin_edit_eurostat_timeline') . ': ' . ($timeline_entry['delivery_year'] ?: t('admin_untitled'));

    } catch (PDOException $e) {
        $error_message = t('admin_database_error') . ': ' . $e->getMessage();
    }
}

// Get dropdown data
try {
    $pdo = get_db_connection('reporting');

    // Get obligations with current language translations
    $stmt = $pdo->query("
        SELECT o.id,
               COALESCE(ot_current.name, ot_en.name, 'Obligation ' || o.id) as name
        FROM obligations o
        LEFT JOIN obligation_translations ot_current ON o.id = ot_current.obligation_id AND ot_current.language_code = '" . get_current_admin_language() . "'
        LEFT JOIN obligation_translations ot_en ON o.id = ot_en.obligation_id AND ot_en.language_code = 'en'
        ORDER BY COALESCE(ot_current.name, ot_en.name, 'Obligation ' || o.id) ASC
    ");
    $obligations = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error_message = t('admin_database_error_loading_form_data') . ': ' . $e->getMessage();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $pdo = get_db_connection('reporting');
        $pdo->beginTransaction();

        // Validate required fields
        $required_fields = ['obligation_id', 'delivery_year'];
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
        $obligation_id = (int)$_POST['obligation_id'];
        $delivery_year = (int)$_POST['delivery_year'];
        $comment = trim($_POST['comment'] ?? '');

        if ($is_edit) {
            // Update existing timeline entry
            $stmt = $pdo->prepare("
                UPDATE eurostat_dataflows_timeline
                SET obligation_id = ?, delivery_year = ?, comment = ?
                WHERE id = ?
            ");
            debug_execute($stmt, [
                $obligation_id, $delivery_year, $comment, $timeline_id
            ]);

        } else {
            // Create new timeline entry
            $stmt = $pdo->prepare("
                INSERT INTO eurostat_dataflows_timeline (
                    obligation_id, delivery_year, comment
                ) VALUES (?, ?, ?)
                RETURNING id
            ");
            debug_execute($stmt, [
                $obligation_id, $delivery_year, $comment
            ]);
            if (!DEBUG_MODE) {
                $timeline_id = $stmt->fetchColumn();
            }
        }

        debug_commit($pdo);
        $success_message = $is_edit ? t('admin_timeline_entry_updated_successfully') : t('admin_timeline_entry_created_successfully');

        // Redirect after successful creation
        if (!$is_edit && !DEBUG_MODE) {
            header('Location: reporting_eurostat_timeline.php?success=' . urlencode($success_message));
            exit;
        }

    } catch (Exception $e) {
        $pdo->rollBack();
        $error_message = t('admin_error_saving_timeline_entry') . ': ' . $e->getMessage();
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
				<a href="reporting_timelines.php" class="btn btn-secondary">
					<i class="bi bi-arrow-left"></i>
					<?php echo t('admin_back_to_timelines'); ?>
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
					<form method="POST" id="eurostatTimelineForm">
						<div class="row">
							<!-- Left Column -->
							<div class="col-md-6">
								<h5 class="card-title mb-3">
									<?php echo t('admin_basic_information'); ?>
								</h5>

								<div class="mb-3">
									<label for="obligation_id"
										class="form-label"><?php echo t('admin_obligation'); ?>
										<span class="text-danger">*</span></label>
									<select class="form-select" id="obligation_id" name="obligation_id" required>
										<option value="">
											<?php echo t('admin_select_obligation'); ?>
										</option>
										<?php foreach ($obligations as $obligation): ?>
										<option
											value="<?php echo $obligation['id']; ?>"
											<?php echo ($timeline_entry['obligation_id'] ?? '') == $obligation['id'] ? 'selected' : ''; ?>>
											<?php echo safe_htmlspecialchars($obligation['name']); ?>
										</option>
										<?php endforeach; ?>
									</select>
									<div class="form-text">
										<a href="reporting_obligations.php" target="_blank"
											class="text-decoration-none">
											<i class="bi bi-box-arrow-up-right"></i>
											<?php echo t('admin_manage_obligations'); ?>
										</a>
									</div>
								</div>

								<div class="mb-3">
									<label for="delivery_year"
										class="form-label"><?php echo t('admin_delivery_year'); ?>
										<span class="text-danger">*</span></label>
									<select class="form-select" id="delivery_year" name="delivery_year" required>
										<option value="">
											<?php echo t('admin_select_year'); ?>
										</option>
										<?php
										$current_year = date('Y');
										for ($year = $current_year + 5; $year >= $current_year - 10; $year--):
										?>
										<option
											value="<?php echo $year; ?>"
											<?php echo ($timeline_entry['delivery_year'] ?? '') == $year ? 'selected' : ''; ?>>
											<?php echo $year; ?>
										</option>
										<?php endfor; ?>
									</select>
								</div>


							</div>

							<!-- Right Column -->
							<div class="col-md-6">
								<h5 class="card-title mb-3">
									<?php echo t('admin_additional_information'); ?>
								</h5>

								<div class="mb-3">
									<label for="comment"
										class="form-label"><?php echo t('admin_comment'); ?></label>
									<textarea class="form-control" id="comment" name="comment"
										rows="10"><?php echo safe_htmlspecialchars($timeline_entry['comment'] ?? ''); ?></textarea>
									<div class="form-text">
										<?php echo t('admin_optional_additional_comments'); ?>
									</div>
								</div>
							</div>
						</div>

						<div class="row">
							<div class="col-12">
								<hr>
								<div class="d-flex justify-content-end gap-2">
									<a href="reporting_timelines.php"
										class="btn btn-secondary"><?php echo t('admin_cancel'); ?></a>
									<button type="submit" class="btn btn-primary">
										<i class="bi bi-floppy"></i>
										<?php echo $is_edit ? t('admin_update') : t('admin_create'); ?>
										<?php echo t('admin_eurostat_timeline_entry'); ?>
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

<script>
	document.addEventListener('DOMContentLoaded', function() {
		// Form validation
		document.getElementById('eurostatTimelineForm').addEventListener('submit', function(e) {
			const requiredFields = ['obligation_id', 'delivery_year'];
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
	});
</script>

<?php include 'includes/footer.php'; ?>
