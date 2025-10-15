<?php
$page_title = 'admin_data_flow_types_management';
require_once 'includes/header.php';

// Initialize variables
$data_flow_types = [];
$error_message = '';
$success_message = '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Handle messages from redirects
if (isset($_GET['success'])) {
    $success_message = $_GET['success'];
}
if (isset($_GET['error'])) {
    $error_message = $_GET['error'];
}

// Get current admin language for translations
$current_lang = get_current_admin_language();

// Get data flow types with their translations
try {
    $pdo = get_reporting_db_connection();

    $sql = "SELECT dft.id,
                   dft.slug,
                   COALESCE(dftt_current.name, dftt_en.name, dft.slug) as name,
                   COUNT(o.id) as obligation_count
            FROM data_flow_types dft
            LEFT JOIN data_flow_type_translations dftt_current ON dft.id = dftt_current.data_flow_type_id AND dftt_current.language_code = ?
            LEFT JOIN data_flow_type_translations dftt_en ON dft.id = dftt_en.data_flow_type_id AND dftt_en.language_code = 'en'
            LEFT JOIN obligations o ON dft.id = o.data_flow_type_id
            WHERE 1=1";

    $params = [$current_lang];

    // Add search filter
    if (!empty($search)) {
        $sql .= " AND (dft.slug ILIKE ? OR COALESCE(dftt_current.name, dftt_en.name, dft.slug) ILIKE ?)";
        $search_param = "%$search%";
        $params[] = $search_param;
        $params[] = $search_param;
    }

    $sql .= " GROUP BY dft.id, dft.slug, COALESCE(dftt_current.name, dftt_en.name, dft.slug)
              ORDER BY dft.id ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $data_flow_types = $stmt->fetchAll(PDO::FETCH_ASSOC);


} catch (PDOException $e) {
    $error_message = 'Database error: ' . $e->getMessage();
}

?>

<div class="container-fluid">
	<div class="row">
		<div class="col-12">
			<div class="d-flex justify-content-between align-items-center mb-4">
				<h1 class="h3"><?php echo t($page_title); ?></h1>
				<a href="reporting_data_flow_type_form.php" class="btn btn-primary">
					<i class="bi bi-plus-circle"></i>
					<?php echo t('admin_add_data_flow_type'); ?>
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





			<!-- Filters -->
			<div class="card mb-4">
				<div class="card-body">
					<form method="GET" class="row g-3">
						<div class="col-md-6">
							<label for="search"
								class="form-label"><?php echo t('admin_search'); ?></label>
							<input type="text" class="form-control" id="search" name="search"
								placeholder="<?php echo t('admin_search_by_name'); ?>"
								value="<?php echo safe_htmlspecialchars($search); ?>">
						</div>
						<div class="col-md-6 d-flex align-items-end">
							<button type="submit" class="btn btn-outline-secondary me-2">
								<i class="bi bi-search"></i>
								<?php echo t('admin_filter'); ?>
							</button>
							<a href="reporting_data_flow_types.php" class="btn btn-outline-secondary">
								<i class="bi bi-x-circle"></i>
								<?php echo t('admin_clear'); ?>
							</a>
						</div>
					</form>
				</div>
			</div>

			<!-- Data Flow Types Table -->
			<div class="card">
				<div class="card-body">
					<?php if (empty($data_flow_types)): ?>
					<div class="text-center py-5">
						<i class="bi bi-diagram-3 text-muted" style="font-size: 3rem;"></i>
						<h5 class="mt-3 text-muted">
							<?php echo t('admin_no_data_flow_types_found'); ?>
						</h5>
						<p class="text-muted">
							<?php if (!empty($search)): ?>
							<?php echo t('admin_try_adjusting_search_or'); ?>
							<a
								href="reporting_data_flow_types.php"><?php echo t('admin_view_all_types'); ?></a>.
							<?php else: ?>
							<a href="reporting_data_flow_type_form.php"
								class="btn btn-primary"><?php echo t('admin_add_first_type'); ?></a>
							<?php endif; ?>
						</p>
					</div>
					<?php else: ?>
					<div class="table-responsive">
						<table class="table table-striped table-hover" id="dataFlowTypesTable">
							<thead class="table-light">
								<tr>
									<th><?php echo t('admin_id'); ?>
									</th>
									<th><?php echo t('admin_name'); ?>
									</th>
									<th><?php echo t('admin_obligations'); ?>
									</th>
									<th><?php echo t('admin_actions'); ?>
									</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ($data_flow_types as $type): ?>
								<tr>
									<td><?php echo $type['id']; ?></td>
									<td>
										<strong><?php echo safe_htmlspecialchars($type['name']); ?></strong>
									</td>
									<td>
										<?php if ($type['obligation_count'] > 0): ?>
										<span
											class="badge bg-success"><?php echo $type['obligation_count']; ?>
											<?php echo t('admin_obligations_count'); ?></span>
										<?php else: ?>
										<span
											class="badge bg-warning"><?php echo t('admin_unused'); ?></span>
										<?php endif; ?>
									</td>
									<td>
										<div class="btn-group btn-group-sm">
											<a href="reporting_data_flow_type_form.php?id=<?php echo $type['id']; ?>"
												class="btn btn-outline-primary"
												title="<?php echo t('admin_edit'); ?>">
												<i class="bi bi-pencil"></i>
											</a>
											<?php if ($type['obligation_count'] == 0): ?>
											<button type="button" class="btn btn-outline-danger"
												onclick="deleteDataFlowType(<?php echo $type['id']; ?>, '<?php echo safe_htmlspecialchars($type['name'], ENT_QUOTES); ?>')"
												title="<?php echo t('admin_delete'); ?>">
												<i class="bi bi-trash"></i>
											</button>
											<?php else: ?>
											<button type="button" class="btn btn-outline-secondary" disabled
												title="<?php echo t('admin_cannot_delete_used_in_obligations'); ?>">
												<i class="bi bi-lock"></i>
											</button>
											<?php endif; ?>
										</div>
									</td>
								</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteDataFlowTypeModal" tabindex="-1">
	<div class="modal-dialog">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title">
					<?php echo t('admin_confirm_delete'); ?>
				</h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
			</div>
			<div class="modal-body">
				<p><?php echo t('admin_confirm_delete_type_message'); ?>
					<strong id="dataFlowTypeName"></strong>?
				</p>
				<p class="text-danger"><i class="bi bi-exclamation-triangle"></i>
					<?php echo t('admin_action_cannot_be_undone'); ?>
				</p>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-secondary"
					data-bs-dismiss="modal"><?php echo t('admin_cancel'); ?></button>
				<a href="#" id="confirmDeleteBtn"
					class="btn btn-danger"><?php echo t('admin_delete_data_flow_type'); ?></a>
			</div>
		</div>
	</div>
</div>

<script>
	// Initialize DataTable
	$(document).ready(function() {
		$('#dataFlowTypesTable').DataTable({
			order: [
				[0, 'asc']
			], // Sort by ID
			pageLength: 25,
			responsive: true,
			language: {
				search: "<?php echo t('admin_search_types'); ?>:",
				lengthMenu: "<?php echo t('admin_show_menu_types'); ?>",
				info: "<?php echo t('admin_showing_types_info'); ?>",
				emptyTable: "<?php echo t('admin_no_data_flow_types_found'); ?>",
				zeroRecords: "<?php echo t('admin_no_matching_types'); ?>"
			},
			columnDefs: [{
					targets: [0],
					width: '60px'
				},
				{
					targets: [2],
					width: '120px'
				},
				{
					targets: [3],
					width: '100px',
					orderable: false
				}
			]
		});
	});

	function deleteDataFlowType(id, name) {
		document.getElementById('dataFlowTypeName').textContent = name;
		document.getElementById('confirmDeleteBtn').href = 'reporting_data_flow_type_delete.php?id=' + id;

		const modal = new bootstrap.Modal(document.getElementById('deleteDataFlowTypeModal'));
		modal.show();
	}
</script>

<?php include 'includes/footer.php'; ?>
