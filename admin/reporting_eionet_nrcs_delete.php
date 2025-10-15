<?php
$page_title = 'Delete EIONET NRC';
require_once 'includes/header.php';

// Initialize variables
$nrc = [];
$error_message = '';
$success_message = '';

if (!isset($_GET['id'])) {
    header('Location: reporting_eionet_nrcs.php?error=' . urlencode('NRC ID not provided.'));
    exit;
}

$nrc_id = (int)$_GET['id'];

try {
    $pdo = get_db_connection('reporting');

    // Get NRC data with relationships
    $stmt = $pdo->prepare("
        SELECT en.*,
               COUNT(DISTINCT eneg.eionet_group_id) as group_count,
               COUNT(DISTINCT ens.stakeholder_id) as stakeholder_count,
               STRING_AGG(DISTINCT egt_current.group_name, ', ') as group_names,
               STRING_AGG(DISTINCT st_current.name, ', ') as stakeholder_names
        FROM eionet_nrcs en
        LEFT JOIN eionet_nrcs_eionet_groups eneg ON en.id_nrc = eneg.eionet_nrc_id
        LEFT JOIN eionet_groups eg ON eneg.eionet_group_id = eg.id_group
        LEFT JOIN eionet_groups_translations egt_current ON eg.id_group = egt_current.eionet_group_id AND egt_current.language_code = '" . get_current_admin_language() . "'
        LEFT JOIN eionet_nrcs_stakeholders ens ON en.id_nrc = ens.eionet_nrc_id
        LEFT JOIN stakeholders s ON ens.stakeholder_id = s.id
        LEFT JOIN stakeholder_translations st_current ON s.id = st_current.stakeholder_id AND st_current.language_code = '" . get_current_admin_language() . "'
        WHERE en.id_nrc = ?
        GROUP BY en.id_nrc, en.salutation, en.name, en.email
    ");
    $stmt->execute([$nrc_id]);
    $nrc = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$nrc) {
        header('Location: reporting_eionet_nrcs.php?error=' . urlencode('NRC not found.'));
        exit;
    }

} catch (PDOException $e) {
    header('Location: reporting_eionet_nrcs.php?error=' . urlencode('Database error: ' . $e->getMessage()));
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = get_db_connection('reporting');
        $pdo->beginTransaction();

        // Delete relationships first (due to foreign key constraints)
        $stmt1 = $pdo->prepare("DELETE FROM eionet_nrcs_eionet_groups WHERE eionet_nrc_id = ?");
        debug_execute($stmt1, [$nrc_id]);
        $stmt2 = $pdo->prepare("DELETE FROM eionet_nrcs_stakeholders WHERE eionet_nrc_id = ?");
        debug_execute($stmt2, [$nrc_id]);

        // Delete the NRC record
        $stmt3 = $pdo->prepare("DELETE FROM eionet_nrcs WHERE id_nrc = ?");
        debug_execute($stmt3, [$nrc_id]);

        debug_commit($pdo);
        if (!DEBUG_MODE) {
            header('Location: reporting_eionet_nrcs.php?success=' . urlencode('NRC deleted successfully.'));
            exit;
        }

    } catch (Exception $e) {
        $pdo->rollBack();
        $error_message = $e->getMessage();
    }
}

?>

<div class="container-fluid">
	<div class="row">
		<div class="col-12">
			<div class="d-flex justify-content-between align-items-center mb-4">
				<h1 class="h3">
					<?php echo safe_htmlspecialchars($page_title); ?></h1>
				<a href="reporting_eionet_nrcs.php" class="btn btn-secondary">
					<i class="bi bi-arrow-left"></i>
					<?php echo t('admin_back_to_eionet_timeline'); ?>
				</a>
			</div>

			<?php if ($error_message): ?>
			<div class="alert alert-danger alert-dismissible fade show" role="alert">
				<?php echo safe_htmlspecialchars($error_message); ?>
				<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
			</div>
			<?php endif; ?>

			<!-- NRC Details -->
			<div class="card mb-4">
				<div class="card-header">
					<h5 class="mb-0">
						<i class="bi bi-person-x"></i>
						NRC Details
					</h5>
				</div>
				<div class="card-body">
					<div class="row">
						<div class="col-md-6">
							<table class="table table-borderless">
								<tr>
									<th class="text-muted">ID:</th>
									<td><?php echo $nrc['id_nrc']; ?>
									</td>
								</tr>
								<tr>
									<th class="text-muted">
										<?php echo t('admin_name'); ?>:
									</th>
									<td>
										<?php if ($nrc['salutation']): ?>
										<?php echo safe_htmlspecialchars($nrc['salutation']); ?>
										<?php endif; ?>
										<?php echo safe_htmlspecialchars($nrc['name']); ?>
									</td>
								</tr>
								<tr>
									<th class="text-muted">
										<?php echo t('admin_email'); ?>:
									</th>
									<td>
										<?php if ($nrc['email']): ?>
										<a
											href="mailto:<?php echo safe_htmlspecialchars($nrc['email']); ?>">
											<?php echo safe_htmlspecialchars($nrc['email']); ?>
										</a>
										<?php else: ?>
										<span class="text-muted">-</span>
										<?php endif; ?>
									</td>
								</tr>
							</table>
						</div>
						<div class="col-md-6">
							<table class="table table-borderless">
								<tr>
									<th class="text-muted">
										<?php echo t('admin_eionet_groups'); ?>:
									</th>
									<td>
										<?php if ($nrc['group_names']): ?>
										<?php echo safe_htmlspecialchars($nrc['group_names']); ?>
										<br><small
											class="text-muted">(<?php echo $nrc['group_count']; ?>
											groups)</small>
										<?php else: ?>
										<span
											class="text-muted"><?php echo t('admin_no_groups_assigned'); ?></span>
										<?php endif; ?>
									</td>
								</tr>
								<tr>
									<th class="text-muted">
										<?php echo t('admin_stakeholders'); ?>:
									</th>
									<td>
										<?php if ($nrc['stakeholder_names']): ?>
										<?php echo safe_htmlspecialchars($nrc['stakeholder_names']); ?>
										<br><small
											class="text-muted">(<?php echo $nrc['stakeholder_count']; ?>
											stakeholders)</small>
										<?php else: ?>
										<span
											class="text-muted"><?php echo t('admin_no_stakeholders_assigned'); ?></span>
										<?php endif; ?>
									</td>
								</tr>
							</table>
						</div>
					</div>
				</div>
			</div>

			<!-- Warning Alert -->
			<div class="alert alert-warning" role="alert">
				<i class="bi bi-exclamation-triangle"></i>
				<strong><?php echo t('admin_warning'); ?>:</strong>
				<?php echo t('admin_confirm_delete_nrc'); ?>
				<br><br>
				<strong><?php echo t('admin_confirm_delete_nrc_relationships'); ?></strong>
			</div>

			<!-- Delete Form -->
			<div class="card">
				<div class="card-header">
					<h5 class="mb-0">
						<i class="bi bi-trash"></i>
						<?php echo t('admin_confirm_deletion'); ?>
					</h5>
				</div>
				<div class="card-body">
					<p><?php echo t('admin_delete_warning_message'); ?>
					</p>

					<form method="POST"
						onsubmit="return confirm('<?php echo t('admin_confirm_delete_nrc'); ?>');">
						<div class="d-flex justify-content-end gap-2">
							<a href="reporting_eionet_nrcs.php"
								class="btn btn-secondary"><?php echo t('admin_cancel'); ?></a>
							<button type="submit" class="btn btn-danger">
								<i class="bi bi-trash"></i>
								<?php echo t('admin_delete_nrc'); ?>
							</button>
						</div>
					</form>
				</div>
			</div>
		</div>
	</div>
</div>

<?php require_once 'includes/footer.php'; ?>