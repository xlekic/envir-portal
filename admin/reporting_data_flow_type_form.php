<?php
require_once 'includes/header.php';
$page_title = t('admin_data_flow_type_form');

// Initialize variables
$data_flow_type = [];
$is_edit = false;
$error_message = '';
$success_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = get_db_connection('reporting');
        $pdo->beginTransaction();

        // Get form data
        $slug = trim($_POST['slug']);
        $name_en = trim($_POST['name_en']);
        $name_hr = trim($_POST['name_hr']);
        $name_bs = trim($_POST['name_bs']);
        $name_sr = trim($_POST['name_sr']);
        $data_flow_type_id = isset($_POST['data_flow_type_id']) ? (int)$_POST['data_flow_type_id'] : null;

        // Validate required fields
        if (empty($slug) || empty($name_en) || empty($name_hr) || empty($name_bs) || empty($name_sr)) {
            throw new Exception(t('admin_slug_and_all_translations_required'));
        }

        // Validate slug format (alphanumeric, hyphens, underscores, spaces)
        if (!preg_match('/^[a-zA-Z0-9_\s-]+$/', $slug)) {
            throw new Exception(t('admin_slug_format_spaces_allowed'));
        }

        if ($data_flow_type_id) {
            // Update existing data flow type

            // Check if slug is unique (excluding current record)
            $stmt = $pdo->prepare("SELECT id FROM data_flow_types WHERE slug = ? AND id != ?");
            $stmt->execute([$slug, $data_flow_type_id]);
            if ($stmt->fetch()) {
                throw new Exception(t('admin_slug_already_exists'));
            }

            // Update data flow type
            $stmt = $pdo->prepare("UPDATE data_flow_types SET slug = ? WHERE id = ?");
            debug_execute($stmt, [$slug, $data_flow_type_id]);

            // Update translations
            if (!empty($name_en)) {
                $stmt = $pdo->prepare("
                    INSERT INTO data_flow_type_translations (data_flow_type_id, language_code, name)
                    VALUES (?, 'en', ?)
                    ON CONFLICT (data_flow_type_id, language_code)
                    DO UPDATE SET name = EXCLUDED.name
                ");
                debug_execute($stmt, [$data_flow_type_id, $name_en]);
            }

            if (!empty($name_hr)) {
                $stmt = $pdo->prepare("
                    INSERT INTO data_flow_type_translations (data_flow_type_id, language_code, name)
                    VALUES (?, 'hr', ?)
                    ON CONFLICT (data_flow_type_id, language_code)
                    DO UPDATE SET name = EXCLUDED.name
                ");
                debug_execute($stmt, [$data_flow_type_id, $name_hr]);
            }

            if (!empty($name_bs)) {
                $stmt = $pdo->prepare("
                    INSERT INTO data_flow_type_translations (data_flow_type_id, language_code, name)
                    VALUES (?, 'bs', ?)
                    ON CONFLICT (data_flow_type_id, language_code)
                    DO UPDATE SET name = EXCLUDED.name
                ");
                debug_execute($stmt, [$data_flow_type_id, $name_bs]);
            }

            if (!empty($name_sr)) {
                $stmt = $pdo->prepare("
                    INSERT INTO data_flow_type_translations (data_flow_type_id, language_code, name)
                    VALUES (?, 'sr', ?)
                    ON CONFLICT (data_flow_type_id, language_code)
                    DO UPDATE SET name = EXCLUDED.name
                ");
                debug_execute($stmt, [$data_flow_type_id, $name_sr]);
            }

            debug_commit($pdo);
            if (!DEBUG_MODE) {
                header('Location: reporting_data_flow_types.php?success=' . urlencode(t('admin_data_flow_type_updated_successfully')));
                exit;
            }

        } else {
            // Create new data flow type

            // Check if slug is unique
            $stmt = $pdo->prepare("SELECT id FROM data_flow_types WHERE slug = ?");
            $stmt->execute([$slug]);
            if ($stmt->fetch()) {
                throw new Exception(t('admin_slug_already_exists'));
            }

            // Insert data flow type
            $stmt = $pdo->prepare("INSERT INTO data_flow_types (slug) VALUES (?) RETURNING id");
            debug_execute($stmt, [$slug]);
            if (!DEBUG_MODE) {
                $data_flow_type_id = $stmt->fetchColumn();
            }

            // Insert translations
            if (!empty($name_en)) {
                $stmt = $pdo->prepare("INSERT INTO data_flow_type_translations (data_flow_type_id, language_code, name) VALUES (?, 'en', ?)");
                debug_execute($stmt, [$data_flow_type_id, $name_en]);
            }

            if (!empty($name_hr)) {
                $stmt = $pdo->prepare("INSERT INTO data_flow_type_translations (data_flow_type_id, language_code, name) VALUES (?, 'hr', ?)");
                debug_execute($stmt, [$data_flow_type_id, $name_hr]);
            }

            if (!empty($name_bs)) {
                $stmt = $pdo->prepare("INSERT INTO data_flow_type_translations (data_flow_type_id, language_code, name) VALUES (?, 'bs', ?)");
                debug_execute($stmt, [$data_flow_type_id, $name_bs]);
            }

            if (!empty($name_sr)) {
                $stmt = $pdo->prepare("INSERT INTO data_flow_type_translations (data_flow_type_id, language_code, name) VALUES (?, 'sr', ?)");
                debug_execute($stmt, [$data_flow_type_id, $name_sr]);
            }

            debug_commit($pdo);
            if (!DEBUG_MODE) {
                header('Location: reporting_data_flow_types.php?success=' . urlencode(t('admin_data_flow_type_created_successfully')));
                exit;
            }
        }

    } catch (Exception $e) {
        $pdo->rollBack();
        $error_message = $e->getMessage();
    }
}

// Load existing data flow type for editing
if (isset($_GET['id'])) {
    $data_flow_type_id = (int)$_GET['id'];
    $is_edit = true;
    $page_title = t('admin_edit_data_flow_type');

    try {
        $pdo = get_db_connection('reporting');

        // Get data flow type data with translations
        $stmt = $pdo->prepare("
            SELECT dft.id, dft.slug,
                   dftt_en.name as name_en,
                   dftt_hr.name as name_hr,
                   dftt_ba.name as name_bs,
                   dftt_sr.name as name_sr,
                   COUNT(o.id) as obligation_count
            FROM data_flow_types dft
            LEFT JOIN data_flow_type_translations dftt_en ON dft.id = dftt_en.data_flow_type_id AND dftt_en.language_code = 'en'
            LEFT JOIN data_flow_type_translations dftt_hr ON dft.id = dftt_hr.data_flow_type_id AND dftt_hr.language_code = 'hr'
            LEFT JOIN data_flow_type_translations dftt_ba ON dft.id = dftt_ba.data_flow_type_id AND dftt_ba.language_code = 'bs'
            LEFT JOIN data_flow_type_translations dftt_sr ON dft.id = dftt_sr.data_flow_type_id AND dftt_sr.language_code = 'sr'
            LEFT JOIN obligations o ON dft.id = o.data_flow_type_id
            WHERE dft.id = ?
            GROUP BY dft.id, dft.slug, dftt_en.name, dftt_hr.name, dftt_ba.name, dftt_sr.name
        ");
        $stmt->execute([$data_flow_type_id]);
        $data_flow_type = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$data_flow_type) {
            header('Location: reporting_data_flow_types.php?error=' . urlencode(t('admin_data_flow_type_not_found')));
            exit;
        }

    } catch (PDOException $e) {
        header('Location: reporting_data_flow_types.php?error=' . urlencode(t('admin_database_error', [$e->getMessage()])));
        exit;
    }
} else {
    $page_title = t('admin_add_data_flow_type');
}

?>

<div class="container-fluid">
	<div class="row">
		<div class="col-12">
			<div class="d-flex justify-content-between align-items-center mb-4">
				<h1 class="h3">
					<?php echo safe_htmlspecialchars($page_title); ?>
				</h1>
				<a href="reporting_data_flow_types.php" class="btn btn-secondary">
					<i class="bi bi-arrow-left"></i>
					<?php echo t('admin_back_to_data_flow_types'); ?>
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

			<!-- Form -->
			<div class="card">
				<div class="card-header">
					<h5 class="mb-0">
						<i
							class="bi bi-<?php echo $is_edit ? 'pencil' : 'plus-circle'; ?>"></i>
						<?php echo $is_edit ? t('admin_edit') : t('admin_add'); ?>
						<?php echo t('admin_data_flow_type'); ?>
					</h5>
				</div>
				<div class="card-body">
					<?php if ($is_edit && $data_flow_type['obligation_count'] > 0): ?>
					<div class="alert alert-info" role="alert">
						<i class="bi bi-info-circle"></i>
						<?php echo t('admin_data_flow_type_in_use', ['count' => $data_flow_type['obligation_count']]); ?>
					</div>
					<?php endif; ?>

					<form method="POST" id="dataFlowTypeForm">
						<?php if ($is_edit): ?>
						<input type="hidden" name="data_flow_type_id"
							value="<?php echo $data_flow_type['id']; ?>">
						<?php endif; ?>

						<div class="row">
							<!-- Left Column -->
							<div class="col-md-6">
								<h5 class="card-title mb-3">
									<?php echo t('admin_basic_information'); ?>
								</h5>

								<div class="mb-3">
									<label for="slug"
										class="form-label"><?php echo t('admin_slug'); ?>
										<span class="text-danger">*</span></label>
									<input type="text" class="form-control" id="slug" name="slug" required
										value="<?php echo safe_htmlspecialchars($data_flow_type['slug'] ?? ''); ?>"
										pattern="[a-zA-Z0-9_\s-]+"
										title="<?php echo t('admin_slug_format_spaces_allowed'); ?>">
									<div class="form-text">
										<?php echo t('admin_slug_help_text'); ?>
									</div>
								</div>

								<?php if ($is_edit): ?>
								<div class="mb-3">
									<label
										class="form-label"><?php echo t('admin_current_usage'); ?></label>
									<div class="form-control-plaintext">
										<?php if ($data_flow_type['obligation_count'] > 0): ?>
										<span
											class="badge bg-success"><?php echo $data_flow_type['obligation_count']; ?>
											<?php echo t('admin_obligations'); ?></span>
										<?php else: ?>
										<span
											class="badge bg-secondary"><?php echo t('admin_not_used'); ?></span>
										<?php endif; ?>
									</div>
								</div>
								<?php endif; ?>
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
										<span class="text-danger">*</span>
									</h6>
									<div class="mb-3">
										<label for="name_en"
											class="form-label"><?php echo t('admin_name'); ?>
											<span class="text-danger">*</span></label>
										<input type="text" class="form-control" id="name_en" name="name_en" required
											value="<?php echo safe_htmlspecialchars($data_flow_type['name_en'] ?? ''); ?>"
											placeholder="<?php echo t('admin_data_flow_type_placeholder_en'); ?>">
									</div>
								</div>

								<!-- Croatian Translation -->
								<div class="mb-4">
									<h6 class="text-warning">
										<?php echo t('admin_croatian'); ?>
										<span class="text-danger">*</span>
									</h6>
									<div class="mb-3">
										<label for="name_hr"
											class="form-label"><?php echo t('admin_name_hr'); ?>
											<span class="text-danger">*</span></label>
										<input type="text" class="form-control" id="name_hr" name="name_hr" required
											value="<?php echo safe_htmlspecialchars($data_flow_type['name_hr'] ?? ''); ?>"
											placeholder="<?php echo t('admin_data_flow_type_placeholder_hr'); ?>">
									</div>
								</div>

								<!-- Bosnian Translation -->
								<div class="mb-4">
									<h6 class="text-success">
										<?php echo t('admin_bosnian'); ?>
										<span class="text-danger">*</span>
									</h6>
									<div class="mb-3">
										<label for="name_bs"
											class="form-label"><?php echo t('admin_name_bs'); ?>
											<span class="text-danger">*</span></label>
										<input type="text" class="form-control" id="name_bs" name="name_bs" required
											value="<?php echo safe_htmlspecialchars($data_flow_type['name_bs'] ?? ''); ?>"
											placeholder="<?php echo t('admin_data_flow_type_placeholder_bs'); ?>">
									</div>
								</div>

								<!-- Serbian Translation -->
								<div class="mb-4">
									<h6 class="text-info">
										<?php echo t('admin_serbian_cyrillic'); ?>
										<span class="text-danger">*</span>
									</h6>
									<div class="mb-3">
										<label for="name_sr"
											class="form-label"><?php echo t('admin_name_sr'); ?>
											<span class="text-danger">*</span></label>
										<input type="text" class="form-control" id="name_sr" name="name_sr" required
											value="<?php echo safe_htmlspecialchars($data_flow_type['name_sr'] ?? ''); ?>"
											placeholder="<?php echo t('admin_data_flow_type_placeholder_sr'); ?>"
											style="font-family: 'Times New Roman', serif;">
										<div class="form-text">
											<?php echo t('admin_serbian_cyrillic_help'); ?>
										</div>
									</div>
								</div>
							</div>
						</div>

						<hr>

						<div class="d-flex justify-content-end gap-2">
							<a href="reporting_data_flow_types.php"
								class="btn btn-secondary"><?php echo t('admin_cancel'); ?></a>
							<button type="submit" class="btn btn-primary">
								<i class="bi bi-save"></i>
								<?php echo $is_edit ? t('admin_update') : t('admin_create'); ?>
								<?php echo t('admin_data_flow_type'); ?>
							</button>
						</div>
					</form>
				</div>
			</div>
		</div>
	</div>
</div>

<script>
	document.addEventListener('DOMContentLoaded', function() {
		// Auto-generate slug from English name
		const nameEnInput = document.getElementById('name_en');
		const slugInput = document.getElementById('slug');
		const
			isEditing = <?php echo $is_edit ? 'true' : 'false'; ?> ;

		if (!isEditing) {
			nameEnInput.addEventListener('input', function() {
				if (!slugInput.dataset.manuallyEdited) {
					const slug = this.value
						.toLowerCase()
						.replace(/[^a-zA-Z0-9\s-]/g, '')
						.replace(/\s+/g, ' ')
						.trim();
					slugInput.value = slug;
				}
			});

			slugInput.addEventListener('input', function() {
				slugInput.dataset.manuallyEdited = 'true';
			});
		}

		// Form validation
		document.getElementById('dataFlowTypeForm').addEventListener('submit', function(e) {
			const requiredFields = ['slug', 'name_en', 'name_hr', 'name_bs', 'name_sr'];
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

			// Validate slug pattern
			const slugElement = document.getElementById('slug');
			const slugPattern = /^[a-zA-Z0-9_\s-]+$/;
			if (slugElement.value && !slugPattern.test(slugElement.value)) {
				slugElement.classList.add('is-invalid');
				hasErrors = true;
				alert(
					'<?php echo t('admin_slug_format_spaces_allowed'); ?>'
					);
			}

			if (hasErrors) {
				e.preventDefault();
				alert(
					'<?php echo t('admin_all_required_fields'); ?>'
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