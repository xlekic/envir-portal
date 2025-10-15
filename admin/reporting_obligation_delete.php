<?php
require_once 'includes/functions.php';
require_once 'includes/auth.php';

// Check if ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: reporting_obligations.php?error=' . urlencode(t('admin_invalid_obligation_id')));
    exit;
}

$obligation_id = (int)$_GET['id'];
$error_message = '';
$success_message = '';

try {
    $pdo = get_db_connection('reporting');

    // Get obligation details for confirmation
    $stmt = $pdo->prepare("
        SELECT o.id, ot.title 
        FROM obligations o
        LEFT JOIN obligation_translations ot ON o.id = ot.obligation_id AND ot.language = 'en'
        WHERE o.id = ?
    ");
    $stmt->execute([$obligation_id]);
    $obligation = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$obligation) {
        header('Location: reporting_obligations.php?error=' . urlencode(t('admin_obligation_not_found')));
        exit;
    }

    // Handle deletion
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['confirm_delete'])) {
        $pdo->beginTransaction();

        try {
            // Check for related records that might prevent deletion
            $dependencies = [];

            // Check obligation_visualizations
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM obligation_visualizations WHERE obligation_id = ?");
            $stmt->execute([$obligation_id]);
            $viz_count = $stmt->fetchColumn();
            if ($viz_count > 0) {
                $dependencies[] = "$viz_count visualization(s)";
            }

            if (!empty($dependencies)) {
                throw new Exception(t('admin_cannot_delete_obligation_referenced') . ' ' . implode(', ', $dependencies) . '. ' . t('admin_remove_references_first'));
            }

            // Delete translations first
            $stmt1 = $pdo->prepare("DELETE FROM obligation_translations WHERE obligation_id = ?");
            debug_execute($stmt1, [$obligation_id]);

            // Delete the obligation
            $stmt2 = $pdo->prepare("DELETE FROM obligations WHERE id = ?");
            debug_execute($stmt2, [$obligation_id]);

            if (!DEBUG_MODE && $stmt2->rowCount() == 0) {
                throw new Exception(t('admin_obligation_not_found_or_could_not_be_deleted'));
            }

            debug_commit($pdo);

            // Redirect with success message
            if (!DEBUG_MODE) {
                header('Location: reporting_obligations.php?success=' . urlencode(t('admin_obligation_deleted_successfully')));
                exit;
            }

        } catch (Exception $e) {
            debug_rollback($pdo);
            $error_message = $e->getMessage();
        }
    }

} catch (PDOException $e) {
    $error_message = t('admin_database_error') . ': ' . $e->getMessage();
}

$page_title = t('admin_delete_obligation');
include 'includes/header.php';
?>

<div class="container-fluid">
	<div class="row">
		<div class="col-12">
			<div class="d-flex justify-content-between align-items-center mb-4">
				<h1 class="h3">
					<?php echo safe_htmlspecialchars($page_title); ?></h1>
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

			<div class="card">
				<div class="card-body">
					<div class="row">
						<div class="col-md-8 mx-auto">
							<div class="text-center mb-4">
								<i class="bi bi-exclamation-triangle text-warning" style="font-size: 4rem;"></i>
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
									<?php echo t('admin_about_to_delete_obligation'); ?>:
								</p>
							</div>

							<div class="card border-danger">
								<div class="card-body">
									<h6 class="card-title text-danger">
										<i class="bi bi-clipboard-list"></i>
										<?php echo safe_htmlspecialchars($obligation['title'] ?? t('admin_untitled_obligation')); ?>
									</h6>
									<p class="card-text">
										<strong><?php echo t('admin_id'); ?>:</strong>
										<?php echo $obligation['id']; ?>
									</p>
								</div>
							</div>

							<div class="alert alert-danger mt-3" role="alert">
								<strong><?php echo t('admin_action_cannot_be_undone'); ?>!</strong>
								<?php echo t('admin_associated_translations_will_be_deleted'); ?>.
							</div>

							<form method="POST" class="text-center mt-4">
								<div class="d-flex justify-content-center gap-3">
									<a href="reporting_obligations.php" class="btn btn-secondary btn-lg">
										<i class="bi bi-x-circle"></i>
										<?php echo t('admin_cancel'); ?>
									</a>
									<button type="submit" name="confirm_delete" class="btn btn-danger btn-lg"
										onclick="return confirm('<?php echo t('admin_confirm_delete_obligation_final'); ?>');">
										<i class="bi bi-trash"></i>
										<?php echo t('admin_yes_delete_obligation'); ?>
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