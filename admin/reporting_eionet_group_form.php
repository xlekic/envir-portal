<?php
// Include necessary files for AJAX requests
require_once 'database.php';
require_once 'includes/functions.php';

// Handle AJAX requests for reporter management BEFORE any HTML output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    try {
        $pdo = get_db_connection('reporting');

        if ($_POST['action'] === 'add_reporter') {
            $group_id = (int)$_POST['group_id'];
            $reporter_id = (int)$_POST['reporter_id'];

            // Check if association already exists
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM eionet_nrcs_eionet_groups WHERE eionet_nrc_id = ? AND eionet_group_id = ?");
            $stmt->execute([$reporter_id, $group_id]);
            $count = $stmt->fetchColumn();

            if ($count > 0) {
                echo json_encode(['success' => false, 'message' => 'Reporter is already associated with this group.']);
                exit;
            }

            // Add association
            $stmt = $pdo->prepare("INSERT INTO eionet_nrcs_eionet_groups (eionet_nrc_id, eionet_group_id) VALUES (?, ?)");
            $stmt->execute([$reporter_id, $group_id]);

            echo json_encode(['success' => true, 'message' => 'Reporter added successfully.']);
            exit;

        } elseif ($_POST['action'] === 'remove_reporter') {
            $group_id = (int)$_POST['group_id'];
            $reporter_id = (int)$_POST['reporter_id'];

            // Remove association
            $stmt = $pdo->prepare("DELETE FROM eionet_nrcs_eionet_groups WHERE eionet_nrc_id = ? AND eionet_group_id = ?");
            $stmt->execute([$reporter_id, $group_id]);

            echo json_encode(['success' => true, 'message' => 'Reporter removed successfully.']);
            exit;
        }

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
        exit;
    }
}

$page_title = 'EIONET Group Form';
require_once 'includes/header.php';

// Initialize variables
$eionet_group = [];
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
        $group_type = trim($_POST['group_type']);
        $reportnet2_acronym = trim($_POST['reportnet2_acronym']);
        $reportnet3_acronym = trim($_POST['reportnet3_acronym']);
        $name_en = trim($_POST['name_en']);
        $name_hr = trim($_POST['name_hr']);
        $name_bs = trim($_POST['name_bs']);
        $name_sr = trim($_POST['name_sr']);
        $eionet_group_id = isset($_POST['eionet_group_id']) ? (int)$_POST['eionet_group_id'] : null;

        // Validate required fields
        if (empty($slug) || empty($name_en) || empty($name_hr) || empty($name_bs) || empty($name_sr)) {
            throw new Exception('Slug and all four translations (English, Croatian, Bosnian, Serbian) are required.');
        }

        // Validate slug format (alphanumeric, hyphens, underscores, spaces)
        if (!preg_match('/^[a-zA-Z0-9_\s-]+$/', $slug)) {
            throw new Exception('Slug can only contain letters, numbers, hyphens, underscores, and spaces.');
        }

        if ($eionet_group_id) {
            // Update existing EIONET group

            // Check if slug is unique (excluding current record)
            $stmt = $pdo->prepare("SELECT id_group FROM eionet_groups WHERE slug = ? AND id_group != ?");
            $stmt->execute([$slug, $eionet_group_id]);
            if ($stmt->fetch()) {
                throw new Exception('Slug already exists. Please choose a different slug.');
            }

            // Update EIONET group
            $stmt = $pdo->prepare("UPDATE eionet_groups SET slug = ?, group_type = ?, reportnet2_acronym = ?, reportnet3_acronym = ? WHERE id_group = ?");
            debug_execute($stmt, [$slug, $group_type, $reportnet2_acronym, $reportnet3_acronym, $eionet_group_id]);

            // Update translations
            if (!empty($name_en)) {
                $stmt = $pdo->prepare("
                    INSERT INTO eionet_groups_translations (eionet_group_id, language_code, group_name)
                    VALUES (?, 'en', ?)
                    ON CONFLICT (eionet_group_id, language_code)
                    DO UPDATE SET group_name = EXCLUDED.group_name
                ");
                debug_execute($stmt, [$eionet_group_id, $name_en]);
            }

            if (!empty($name_hr)) {
                $stmt = $pdo->prepare("
                    INSERT INTO eionet_groups_translations (eionet_group_id, language_code, group_name)
                    VALUES (?, 'hr', ?)
                    ON CONFLICT (eionet_group_id, language_code)
                    DO UPDATE SET group_name = EXCLUDED.group_name
                ");
                debug_execute($stmt, [$eionet_group_id, $name_hr]);
            }

            if (!empty($name_bs)) {
                $stmt = $pdo->prepare("
                    INSERT INTO eionet_groups_translations (eionet_group_id, language_code, group_name)
                    VALUES (?, 'bs', ?)
                    ON CONFLICT (eionet_group_id, language_code)
                    DO UPDATE SET group_name = EXCLUDED.group_name
                ");
                debug_execute($stmt, [$eionet_group_id, $name_bs]);
            }

            if (!empty($name_sr)) {
                $stmt = $pdo->prepare("
                    INSERT INTO eionet_groups_translations (eionet_group_id, language_code, group_name)
                    VALUES (?, 'sr', ?)
                    ON CONFLICT (eionet_group_id, language_code)
                    DO UPDATE SET group_name = EXCLUDED.group_name
                ");
                debug_execute($stmt, [$eionet_group_id, $name_sr]);
            }

            debug_commit($pdo);
            if (!DEBUG_MODE) {
                header('Location: reporting_eionet_groups.php?success=' . urlencode('EIONET group updated successfully.'));
                exit;
            }

        } else {
            // Create new EIONET group

            // Check if slug is unique
            $stmt = $pdo->prepare("SELECT id_group FROM eionet_groups WHERE slug = ?");
            $stmt->execute([$slug]);
            if ($stmt->fetch()) {
                throw new Exception('Slug already exists. Please choose a different slug.');
            }

            // Insert EIONET group
            $stmt = $pdo->prepare("INSERT INTO eionet_groups (slug, group_type, reportnet2_acronym, reportnet3_acronym) VALUES (?, ?, ?, ?) RETURNING id_group");
            debug_execute($stmt, [$slug, $group_type, $reportnet2_acronym, $reportnet3_acronym]);
            if (!DEBUG_MODE) {
                $eionet_group_id = $stmt->fetchColumn();
            }

            // Insert translations
            if (!empty($name_en)) {
                $stmt = $pdo->prepare("INSERT INTO eionet_groups_translations (eionet_group_id, language_code, group_name) VALUES (?, 'en', ?)");
                debug_execute($stmt, [$eionet_group_id, $name_en]);
            }

            if (!empty($name_hr)) {
                $stmt = $pdo->prepare("INSERT INTO eionet_groups_translations (eionet_group_id, language_code, group_name) VALUES (?, 'hr', ?)");
                debug_execute($stmt, [$eionet_group_id, $name_hr]);
            }

            if (!empty($name_bs)) {
                $stmt = $pdo->prepare("INSERT INTO eionet_groups_translations (eionet_group_id, language_code, group_name) VALUES (?, 'bs', ?)");
                debug_execute($stmt, [$eionet_group_id, $name_bs]);
            }

            if (!empty($name_sr)) {
                $stmt = $pdo->prepare("INSERT INTO eionet_groups_translations (eionet_group_id, language_code, group_name) VALUES (?, 'sr', ?)");
                debug_execute($stmt, [$eionet_group_id, $name_sr]);
            }

            debug_commit($pdo);
            if (!DEBUG_MODE) {
                header('Location: reporting_eionet_groups.php?success=' . urlencode('EIONET group created successfully.'));
                exit;
            }
        }

    } catch (Exception $e) {
        $pdo->rollBack();
        $error_message = $e->getMessage();
    }
}

// Load existing EIONET group for editing
if (isset($_GET['id'])) {
    $eionet_group_id = (int)$_GET['id'];
    $is_edit = true;
    $page_title = 'Edit EIONET Group';

    try {
        $pdo = get_db_connection('reporting');

        // Get EIONET group data with translations
        $stmt = $pdo->prepare("
            SELECT eg.id_group, eg.slug, eg.group_type, eg.reportnet2_acronym, eg.reportnet3_acronym,
                   egt_en.group_name as name_en,
                   egt_hr.group_name as name_hr,
                   egt_bs.group_name as name_bs,
                   egt_sr.group_name as name_sr,
                   COUNT(engeg.eionet_nrc_id) as nrc_count
            FROM eionet_groups eg
            LEFT JOIN eionet_groups_translations egt_en ON eg.id_group = egt_en.eionet_group_id AND egt_en.language_code = 'en'
            LEFT JOIN eionet_groups_translations egt_hr ON eg.id_group = egt_hr.eionet_group_id AND egt_hr.language_code = 'hr'
            LEFT JOIN eionet_groups_translations egt_bs ON eg.id_group = egt_bs.eionet_group_id AND egt_bs.language_code = 'bs'
            LEFT JOIN eionet_groups_translations egt_sr ON eg.id_group = egt_sr.eionet_group_id AND egt_sr.language_code = 'sr'
            LEFT JOIN eionet_nrcs_eionet_groups engeg ON eg.id_group = engeg.eionet_group_id
            WHERE eg.id_group = ?
            GROUP BY eg.id_group, eg.slug, eg.group_type, eg.reportnet2_acronym, eg.reportnet3_acronym,
                     egt_en.group_name, egt_hr.group_name, egt_bs.group_name, egt_sr.group_name
        ");
        $stmt->execute([$eionet_group_id]);
        $eionet_group = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$eionet_group) {
            header('Location: reporting_eionet_groups.php?error=' . urlencode('EIONET group not found.'));
            exit;
        }

    } catch (PDOException $e) {
        header('Location: reporting_eionet_groups.php?error=' . urlencode('Database error: ' . $e->getMessage()));
        exit;
    }
} else {
    $page_title = 'Add EIONET Group';
}

// Get unique group types for dropdown
try {
    $pdo = get_db_connection('reporting');
    $stmt = $pdo->query("SELECT DISTINCT group_type FROM eionet_groups WHERE group_type IS NOT NULL ORDER BY group_type");
    $group_types = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $group_types = [];
}

// Get associated reporters for this group (if it's a Reporter group)
$associated_reporters = [];
$available_reporters = [];
if ($is_edit && isset($eionet_group['group_type']) && $eionet_group['group_type'] === 'Reporter') {
    try {
        $pdo = get_db_connection('reporting');

        // Get currently associated reporters
        $stmt = $pdo->prepare("
            SELECT en.id_nrc, en.name, en.email
            FROM eionet_nrcs en
            JOIN eionet_nrcs_eionet_groups eneg ON en.id_nrc = eneg.eionet_nrc_id
            WHERE eneg.eionet_group_id = ?
            ORDER BY en.name
        ");
        $stmt->execute([$eionet_group_id]);
        $associated_reporters = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get available reporters (belong to Reporter groups but not already associated with this group)
        $stmt = $pdo->prepare("
            SELECT DISTINCT en.id_nrc, en.name, en.email
            FROM eionet_nrcs en
            JOIN eionet_nrcs_eionet_groups eneg ON en.id_nrc = eneg.eionet_nrc_id
            JOIN eionet_groups eg ON eneg.eionet_group_id = eg.id_group
            WHERE eg.group_type = 'Reporter'
            AND en.id_nrc NOT IN (
                SELECT eneg2.eionet_nrc_id
                FROM eionet_nrcs_eionet_groups eneg2
                WHERE eneg2.eionet_group_id = ?
            )
            ORDER BY en.name
        ");
        $stmt->execute([$eionet_group_id]);
        $available_reporters = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        $associated_reporters = [];
        $available_reporters = [];
    }
}

?>

<div class="container-fluid">
	<div class="row">
		<div class="col-12">
			<div class="d-flex justify-content-between align-items-center mb-4">
				<h1 class="h3">
					<?php echo safe_htmlspecialchars($page_title); ?>
				</h1>
				<a href="reporting_eionet_groups.php" class="btn btn-secondary">
					<i class="bi bi-arrow-left"></i> Back to EIONET Groups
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
						<?php echo $is_edit ? 'Edit' : 'Add'; ?>
						EIONET Group
					</h5>
				</div>
				<div class="card-body">
					<?php if ($is_edit && $eionet_group['nrc_count'] > 0): ?>
					<div class="alert alert-info" role="alert">
						<i class="bi bi-info-circle"></i>
						This EIONET group is currently associated with
						<strong><?php echo $eionet_group['nrc_count']; ?>
							NRC(s)</strong>.
						Changes will affect existing associations.
					</div>
					<?php endif; ?>

					<form method="POST" id="eionetGroupForm">
						<?php if ($is_edit): ?>
						<input type="hidden" name="eionet_group_id"
							value="<?php echo $eionet_group['id_group']; ?>">
						<?php endif; ?>

						<div class="row">
							<!-- Left Column -->
							<div class="col-md-6">
								<h5 class="card-title mb-3">Basic Information</h5>

								<div class="mb-3">
									<label for="slug" class="form-label">Slug <span class="text-danger">*</span></label>
									<input type="text" class="form-control" id="slug" name="slug" required
										value="<?php echo safe_htmlspecialchars($eionet_group['slug'] ?? ''); ?>"
										pattern="[a-zA-Z0-9_\s-]+"
										title="Only letters, numbers, hyphens, underscores, and spaces are allowed">
									<div class="form-text">
										Unique identifier for the EIONET group. Use letters, numbers, hyphens,
										underscores, and spaces.
									</div>
								</div>

								<div class="mb-3">
									<label for="group_type" class="form-label">Group Type</label>
									<select class="form-select" id="group_type" name="group_type">
										<option value="">Select group type...</option>
										<?php foreach ($group_types as $type): ?>
										<option
											value="<?php echo safe_htmlspecialchars($type); ?>"
											<?php echo ($eionet_group['group_type'] ?? '') == $type ? 'selected' : ''; ?>>
											<?php echo safe_htmlspecialchars(ucfirst($type)); ?>
										</option>
										<?php endforeach; ?>
									</select>
									<div class="form-text">
										Optional: Categorize this EIONET group (e.g., Working Group, Expert Group).
									</div>
								</div>

								<div class="row">
									<div class="col-md-6">
										<div class="mb-3">
											<label for="reportnet2_acronym" class="form-label">Reportnet 2
												Acronym</label>
											<input type="text" class="form-control" id="reportnet2_acronym"
												name="reportnet2_acronym"
												value="<?php echo safe_htmlspecialchars($eionet_group['reportnet2_acronym'] ?? ''); ?>"
												placeholder="RN2 acronym">
											<div class="form-text">Reportnet 2 system acronym</div>
										</div>
									</div>
									<div class="col-md-6">
										<div class="mb-3">
											<label for="reportnet3_acronym" class="form-label">Reportnet 3
												Acronym</label>
											<input type="text" class="form-control" id="reportnet3_acronym"
												name="reportnet3_acronym"
												value="<?php echo safe_htmlspecialchars($eionet_group['reportnet3_acronym'] ?? ''); ?>"
												placeholder="RN3 acronym">
											<div class="form-text">Reportnet 3 system acronym</div>
										</div>
									</div>
								</div>

								<?php if ($is_edit): ?>
								<div class="mb-3">
									<label class="form-label">Current Usage</label>
									<div class="form-control-plaintext">
										<?php if ($eionet_group['nrc_count'] > 0): ?>
										<span
											class="badge bg-success"><?php echo $eionet_group['nrc_count']; ?>
											NRC(s)</span>
										<?php else: ?>
										<span class="badge bg-secondary">Not used</span>
										<?php endif; ?>
									</div>
								</div>
								<?php endif; ?>
							</div>

							<!-- Right Column -->
							<div class="col-md-6">
								<h5 class="card-title mb-3">Translations</h5>

								<!-- English Translation -->
								<div class="mb-4">
									<h6 class="text-primary">English <span class="text-danger">*</span></h6>
									<div class="mb-3">
										<label for="name_en" class="form-label">Group Name <span
												class="text-danger">*</span></label>
										<input type="text" class="form-control" id="name_en" name="name_en" required
											value="<?php echo safe_htmlspecialchars($eionet_group['name_en'] ?? ''); ?>"
											placeholder="e.g. Air Quality Working Group">
									</div>
								</div>

								<!-- Croatian Translation -->
								<div class="mb-4">
									<h6 class="text-warning">Croatian <span class="text-danger">*</span></h6>
									<div class="mb-3">
										<label for="name_hr" class="form-label">Naziv grupe <span
												class="text-danger">*</span></label>
										<input type="text" class="form-control" id="name_hr" name="name_hr" required
											value="<?php echo safe_htmlspecialchars($eionet_group['name_hr'] ?? ''); ?>"
											placeholder="npr. Radna skupina za kvalitet zraka">
									</div>
								</div>

								<!-- Bosnian Translation -->
								<div class="mb-4">
									<h6 class="text-success">Bosnian <span class="text-danger">*</span></h6>
									<div class="mb-3">
										<label for="name_bs" class="form-label">Naziv grupe <span
												class="text-danger">*</span></label>
										<input type="text" class="form-control" id="name_bs" name="name_bs" required
											value="<?php echo safe_htmlspecialchars($eionet_group['name_bs'] ?? ''); ?>"
											placeholder="npr. Radna skupina za kvalitet zraka">
									</div>
								</div>

								<!-- Serbian Translation -->
								<div class="mb-4">
									<h6 class="text-info">Serbian (Cyrillic) <span class="text-danger">*</span></h6>
									<div class="mb-3">
										<label for="name_sr" class="form-label">Назив групе <span
												class="text-danger">*</span></label>
										<input type="text" class="form-control" id="name_sr" name="name_sr" required
											value="<?php echo safe_htmlspecialchars($eionet_group['name_sr'] ?? ''); ?>"
											placeholder="нпр. Радна група за квалитет ваздуха"
											style="font-family: 'Times New Roman', serif;">
										<div class="form-text">Унесите назив користећи ћирилицу и ијекавицу</div>
									</div>
								</div>
							</div>
						</div>

						<hr>

						<div class="d-flex justify-content-end gap-2">
							<a href="reporting_eionet_groups.php" class="btn btn-secondary">Cancel</a>
							<button type="submit" class="btn btn-primary">
								<i class="bi bi-save"></i>
								<?php echo $is_edit ? 'Update' : 'Create'; ?>
								EIONET Group
							</button>
						</div>
					</form>
				</div>
			</div>
		</div>
	</div>
</div>

<?php if ($is_edit && isset($eionet_group['group_type']) && $eionet_group['group_type'] === 'Reporter'): ?>
<!-- Reporter Management Section -->
<div class="row mt-4">
	<div class="col-12">
		<div class="card">
			<div class="card-header">
				<h5 class="mb-0">
					<i class="bi bi-people"></i>
					Reporter Management
				</h5>
			</div>
			<div class="card-body">
				<div class="d-flex justify-content-between align-items-center mb-3">
					<p class="mb-0">Manage NRC reporters associated with this Reporter group.</p>
					<button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addReporterModal">
						<i class="bi bi-plus-circle"></i>
						Add Reporter
					</button>
				</div>

				<?php if (!empty($associated_reporters)): ?>
				<div class="table-responsive">
					<table class="table table-striped">
						<thead>
							<tr>
								<th>NRC ID</th>
								<th>Name</th>
								<th>Email</th>
								<th>Actions</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($associated_reporters as $reporter): ?>
							<tr>
								<td><?php echo safe_htmlspecialchars($reporter['id_nrc']); ?></td>
								<td><?php echo safe_htmlspecialchars($reporter['name']); ?></td>
								<td><?php echo safe_htmlspecialchars($reporter['email']); ?></td>
								<td>
									<button type="button" class="btn btn-sm btn-outline-danger"
										onclick="removeReporter(<?php echo $reporter['id_nrc']; ?>, '<?php echo safe_htmlspecialchars($reporter['name']); ?>')">
										<i class="bi bi-trash"></i>
										Remove
									</button>
								</td>
							</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<?php else: ?>
				<div class="alert alert-info">
					<i class="bi bi-info-circle"></i>
					No reporters are currently associated with this group.
				</div>
				<?php endif; ?>
			</div>
		</div>
	</div>
</div>

<!-- Add Reporter Modal -->
<div class="modal fade" id="addReporterModal" tabindex="-1" aria-labelledby="addReporterModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title" id="addReporterModalLabel">Add Reporter to Group</h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
			</div>
			<form id="addReporterForm">
				<div class="modal-body">
					<div class="mb-3">
						<label for="reporter_select" class="form-label">Select Reporter</label>
						<select class="form-select" id="reporter_select" name="reporter_id" required>
							<option value="">Choose a reporter...</option>
							<?php foreach ($available_reporters as $reporter): ?>
							<option value="<?php echo $reporter['id_nrc']; ?>">
								<?php echo safe_htmlspecialchars($reporter['name']); ?> (<?php echo safe_htmlspecialchars($reporter['email']); ?>)
							</option>
							<?php endforeach; ?>
						</select>
						<div class="form-text">Only shows reporters not already associated with this group.</div>
					</div>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
					<button type="submit" class="btn btn-primary">Add Reporter</button>
				</div>
			</form>
		</div>
	</div>
</div>
<?php endif; ?>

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
		document.getElementById('eionetGroupForm').addEventListener('submit', function(e) {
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
				alert('Slug can only contain letters, numbers, hyphens, underscores, and spaces.');
			}

			if (hasErrors) {
				e.preventDefault();
				alert(
					'Please fill in all required fields. All four translations (English, Croatian, Bosnian, Serbian) are required.'
				);
			}
		});

		// Remove validation styling on input
		document.querySelectorAll('input, select, textarea').forEach(function(element) {
			element.addEventListener('input', function() {
				this.classList.remove('is-invalid');
			});
		});

		// Reporter management functionality
		<?php if ($is_edit && isset($eionet_group['group_type']) && $eionet_group['group_type'] === 'Reporter'): ?>
		// Add reporter form submission
		document.getElementById('addReporterForm').addEventListener('submit', function(e) {
			e.preventDefault();
			console.log('Add reporter form submitted');

			const formData = new FormData(this);
			formData.append('action', 'add_reporter');
			formData.append('group_id', <?php echo $eionet_group_id; ?>);

			console.log('Form data being sent:');
			for (let [key, value] of formData.entries()) {
				console.log(key + ': ' + value);
			}

			fetch(window.location.href, {
				method: 'POST',
				body: formData
			})
			.then(response => {
				console.log('Response status:', response.status);
				console.log('Response headers:', response.headers);
				return response.text().then(text => {
					console.log('Raw response text:', text);
					try {
						return JSON.parse(text);
					} catch (e) {
						console.error('JSON parse error:', e);
						throw new Error('Invalid JSON response: ' + text);
					}
				});
			})
			.then(data => {
				console.log('Parsed response data:', data);
				if (data.success) {
					console.log('Success - reloading page');
					location.reload(); // Reload to show updated list
				} else {
					console.log('Server returned error:', data.message);
					alert('Error: ' + data.message);
				}
			})
			.catch(error => {
				console.error('Fetch error:', error);
				alert('An error occurred while adding the reporter: ' + error.message);
			});
		});

		// Remove reporter function
		window.removeReporter = function(reporterId, reporterName) {
			console.log('Remove reporter called for ID:', reporterId, 'Name:', reporterName);
			if (confirm('Are you sure you want to remove "' + reporterName + '" from this group?')) {
				const formData = new FormData();
				formData.append('action', 'remove_reporter');
				formData.append('group_id', <?php echo $eionet_group_id; ?>);
				formData.append('reporter_id', reporterId);

				console.log('Remove form data being sent:');
				for (let [key, value] of formData.entries()) {
					console.log(key + ': ' + value);
				}

				fetch(window.location.href, {
					method: 'POST',
					body: formData
				})
				.then(response => {
					console.log('Remove response status:', response.status);
					return response.text().then(text => {
						console.log('Remove raw response text:', text);
						try {
							return JSON.parse(text);
						} catch (e) {
							console.error('Remove JSON parse error:', e);
							throw new Error('Invalid JSON response: ' + text);
						}
					});
				})
				.then(data => {
					console.log('Remove parsed response data:', data);
					if (data.success) {
						console.log('Remove success - reloading page');
						location.reload(); // Reload to show updated list
					} else {
						console.log('Remove server error:', data.message);
						alert('Error: ' + data.message);
					}
				})
				.catch(error => {
					console.error('Remove fetch error:', error);
					alert('An error occurred while removing the reporter: ' + error.message);
				});
			} else {
				console.log('Remove cancelled by user');
			}
		};
		<?php endif; ?>
	});
</script>

<?php include 'includes/footer.php'; ?>
