<?php
// admin/reporting_stakeholder_delete.php
$page_title = 'admin_delete_stakeholder';
require_once 'includes/header.php';

// Check if ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: reporting_stakeholders.php?error=' . urlencode(t('admin_invalid_stakeholder_id')));
    exit;
}

$stakeholder_id = (int)$_GET['id'];
$error_message = '';

try {
    $pdo = get_db_connection('reporting');

    // Get stakeholder details with translations for confirmation
    $stmt = $pdo->prepare("
        SELECT s.*,
               st_en.name as name_en,
               st_bs.name as name_bs,
               st_hr.name as name_hr,
               st_sr.name as name_sr
        FROM stakeholders s
        LEFT JOIN stakeholder_translations st_en ON s.id = st_en.stakeholder_id AND st_en.language_code = 'en'
        LEFT JOIN stakeholder_translations st_bs ON s.id = st_bs.stakeholder_id AND st_bs.language_code = 'bs'
        LEFT JOIN stakeholder_translations st_hr ON s.id = st_hr.stakeholder_id AND st_hr.language_code = 'hr'
        LEFT JOIN stakeholder_translations st_sr ON s.id = st_sr.stakeholder_id AND st_sr.language_code = 'sr'
        WHERE s.id = ?
    ");
    $stmt->execute([$stakeholder_id]);
    $stakeholder = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$stakeholder) {
        header('Location: reporting_stakeholders.php?error=' . urlencode(t('admin_stakeholder_not_found')));
        exit;
    }

    // Handle deletion
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['confirm_delete'])) {
        $pdo->beginTransaction();

        try {
            // Check for related records that might prevent deletion
            $dependencies = [];

            // Check obligations
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM obligations_stakeholders WHERE stakeholder_id = ?");
            $stmt->execute([$stakeholder_id]);
            $obligation_count = $stmt->fetchColumn();
            if ($obligation_count > 0) {
                $dependencies[] = "$obligation_count obligation(s)";
            }

            if (!empty($dependencies)) {
                throw new Exception(t('admin_cannot_delete_stakeholder_referenced') . ' ' . implode(', ', $dependencies) . '. ' . t('admin_remove_references_first'));
            }

            // Delete the stakeholder
            $stmt = $pdo->prepare("DELETE FROM stakeholders WHERE id = ?");
            debug_execute($stmt, [$stakeholder_id]);

            if (!DEBUG_MODE && $stmt->rowCount() == 0) {
                throw new Exception(t('admin_stakeholder_not_found_or_could_not_be_deleted'));
            }

            debug_commit($pdo);

            // Redirect with success message
            if (!DEBUG_MODE) {
                header('Location: reporting_stakeholders.php?success=' . urlencode(t('admin_stakeholder_deleted_successfully')));
                exit;
            }

        } catch (Exception $e) {
            $pdo->rollBack();
            $error_message = $e->getMessage();
        }
    }

} catch (PDOException $e) {
    $error_message = t('admin_database_error') . ': ' . $e->getMessage();
}

?>

<div class="container-fluid">
	<div class="row">
		<div class="col-12">
			<div class="d-flex justify-content-between align-items-center mb-4">
				<h1 class="h3"><?php echo t($page_title); ?></h1>
				<a href="reporting_stakeholders.php" class="btn btn-secondary">
					<i class="bi bi-arrow-left"></i>
					<?php echo t('admin_back_to_stakeholders'); ?>
				</a>
			</div>

			<?php if ($error_message): ?>
			<div class="alert alert-danger alert-dismissible fade show" role="alert">
				<?php echo safe_htmlspecialchars($error_message); ?>
				<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
			</div>
			<?php endif; ?>

			<div class="card">
				<div class="card-body">
					<div class="row">
						<div class="col-md-8 mx-auto">
							<div class="text-center mb-4">
								<i class="bi bi-exclamation-triangle-fill text-warning" style="font-size: 4rem;"></i>
							</div>

							<h4 class="text-center mb-4">
								<?php echo t('admin_confirm_deletion'); ?>
							</h4>

							<div class="alert alert-warning" role="alert">
								<h5 class="alert-heading">
									<i class="bi bi-exclamation-triangle"></i>
									<?php echo t('admin_warning'); ?>!
								</h5>
								<p class="mb-0">
									<?php echo t('admin_about_to_delete_stakeholder'); ?>:
								</p>
							</div>

							<div class="card border-danger">
								<div class="card-body">
									<h6 class="card-title text-danger">
										<i class="bi bi-people"></i>
										<?php echo safe_htmlspecialchars($stakeholder['name_en'] ?: $stakeholder['name']); ?>
									</h6>

									<!-- Translations Section -->
									<div class="mb-3">
										<strong><?php echo t('admin_translations'); ?>:</strong>
										<div class="row mt-2">
											<?php if (!empty($stakeholder['name_bs'])): ?>
											<div class="col-md-3">
												<small class="text-muted">
													<i class="bi bi-flag-fill text-success"></i> BS:
													<?php echo safe_htmlspecialchars($stakeholder['name_bs']); ?>
												</small>
											</div>
											<?php endif; ?>
											<?php if (!empty($stakeholder['name_hr'])): ?>
											<div class="col-md-3">
												<small class="text-muted">
													<i class="bi bi-flag-fill text-info"></i> HR:
													<?php echo safe_htmlspecialchars($stakeholder['name_hr']); ?>
												</small>
											</div>
											<?php endif; ?>
											<?php if (!empty($stakeholder['name_sr'])): ?>
											<div class="col-md-3">
												<small class="text-muted">
													<i class="bi bi-flag-fill text-warning"></i> SR:
													<?php echo safe_htmlspecialchars($stakeholder['name_sr']); ?>
												</small>
											</div>
											<?php endif; ?>
										</div>
									</div>

									<div class="row">
										<div class="col-md-6">
											<p class="card-text">
												<strong><?php echo t('admin_id'); ?>:</strong>
												<?php echo $stakeholder['id']; ?>
											</p>
											<?php if (!empty($stakeholder['type'])): ?>
											<p class="card-text">
												<strong><?php echo t('admin_type'); ?>:</strong>
												<?php echo safe_htmlspecialchars(ucfirst($stakeholder['type'])); ?>
											</p>
											<?php endif; ?>
											<?php if (!empty($stakeholder['contact_email'])): ?>
											<p class="card-text">
												<strong><?php echo t('admin_email'); ?>:</strong>
												<?php echo safe_htmlspecialchars($stakeholder['contact_email']); ?>
											</p>
											<?php endif; ?>
										</div>
										<div class="col-md-6">
											<?php if (!empty($stakeholder['contact_phone'])): ?>
											<p class="card-text">
												<strong><?php echo t('admin_phone'); ?>:</strong>
												<?php echo safe_htmlspecialchars($stakeholder['contact_phone']); ?>
											</p>
											<?php endif; ?>
											<p class="card-text">
												<strong><?php echo t('admin_created'); ?>:</strong>
												<?php echo date('M j, Y', strtotime($stakeholder['created_at'])); ?>
											</p>
										</div>
									</div>

									<!-- Description with translations -->
									<?php if (!empty($stakeholder['description_en']) || !empty($stakeholder['description'])): ?>
									<div class="mt-3">
										<strong><?php echo t('admin_description'); ?>:</strong>
										<div class="mt-2">
											<?php if (!empty($stakeholder['description_en'])): ?>
											<div class="mb-2">
												<small class="text-muted">
													<i class="bi bi-flag-fill text-primary"></i> EN:
												</small><br>
												<?php echo safe_htmlspecialchars($stakeholder['description_en']); ?>
											</div>
											<?php endif; ?>

											<?php if (!empty($stakeholder['description_bs'])): ?>
											<div class="mb-2">
												<small class="text-muted">
													<i class="bi bi-flag-fill text-success"></i> BS:
												</small><br>
												<?php echo safe_htmlspecialchars($stakeholder['description_bs']); ?>
											</div>
											<?php endif; ?>

											<?php if (!empty($stakeholder['description_hr'])): ?>
											<div class="mb-2">
												<small class="text-muted">
													<i class="bi bi-flag-fill text-info"></i> HR:
												</small><br>
												<?php echo safe_htmlspecialchars($stakeholder['description_hr']); ?>
											</div>
											<?php endif; ?>

											<?php if (!empty($stakeholder['description_sr'])): ?>
											<div class="mb-2">
												<small class="text-muted">
													<i class="bi bi-flag-fill text-warning"></i> SR:
												</small><br>
												<?php echo safe_htmlspecialchars($stakeholder['description_sr']); ?>
											</div>
											<?php endif; ?>

											<?php if (empty($stakeholder['description_en']) && !empty($stakeholder['description'])): ?>
											<div>
												<?php echo safe_htmlspecialchars($stakeholder['description']); ?>
											</div>
											<?php endif; ?>
										</div>
									</div>
									<?php endif; ?>
								</div>
							</div>

							<div class="alert alert-danger mt-3" role="alert">
								<strong><?php echo t('admin_action_cannot_be_undone'); ?></strong>
							</div>

							<form method="POST" class="text-center mt-4">
								<div class="d-flex justify-content-center gap-3">
									<a href="reporting_stakeholders.php" class="btn btn-secondary btn-lg">
										<i class="bi bi-x-circle"></i>
										<?php echo t('admin_cancel'); ?>
									</a>
									<button type="submit" name="confirm_delete" class="btn btn-danger btn-lg"
										onclick="return confirm('<?php echo t('admin_confirm_delete_stakeholder_final'); ?>');">
										<i class="bi bi-trash"></i>
										<?php echo t('admin_yes_delete_stakeholder'); ?>
									</button>
								</div>
							</form>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>

<style>
	.card.border-danger {
		border-width: 2px;
	}

	.alert-warning {
		border-left: 4px solid #ffc107;
	}

	.alert-danger {
		border-left: 4px solid #dc3545;
	}
</style>

<?php include 'includes/footer.php'; ?>