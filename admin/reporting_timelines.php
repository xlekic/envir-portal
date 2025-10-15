<?php
$page_title = 'admin_timeline_history_management';
require_once 'includes/header.php';

// Initialize variables
$timeline_data = [];
$error_message = '';
$success_message = '';
$filter_type = isset($_GET['type']) ? $_GET['type'] : '';
$filter_year = isset($_GET['year']) ? (int)$_GET['year'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Handle messages from redirects
if (isset($_GET['success'])) {
    $success_message = $_GET['success'];
}
if (isset($_GET['error'])) {
    $error_message = $_GET['error'];
}

// Get timeline statistics and data
try {
    $pdo = get_db_connection('reporting');


    // Get current admin language for translations
    $current_lang = get_current_admin_language();

    // Get recent timeline entries across all timeline tables
    $timeline_sql = "
        SELECT
            'convention' as timeline_type,
            ct.id,
            ct.obligation_id,
            ct.delivery_date,
            ct.period_scope,
            ct.document_title,
            ct.delivered_by,
            ct.delivery_scope,
            ct.comment,
            ot.name as obligation_title
        FROM convention_dataflows_timeline ct
        LEFT JOIN obligations o ON ct.obligation_id = o.id
        LEFT JOIN obligation_translations ot ON o.id = ot.obligation_id AND ot.language_code = '$current_lang'
        WHERE 1=1
    ";

    $params = [];

    // Add search filter for convention
    if (!empty($search)) {
        $timeline_sql .= " AND (ct.document_title ILIKE ? OR ct.delivered_by ILIKE ? OR ot.title ILIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    // Add year filter for convention
    if (!empty($filter_year)) {
        $timeline_sql .= " AND EXTRACT(YEAR FROM ct.delivery_date) = ?";
        $params[] = $filter_year;
    }

    // Only show convention if type filter matches or no filter
    if (!empty($filter_type) && $filter_type !== 'convention') {
        $timeline_sql = "SELECT NULL as timeline_type, NULL as id, NULL as obligation_id, NULL as delivery_date, NULL as period_scope, NULL as document_title, NULL as delivered_by, NULL as delivery_scope, NULL as comment, NULL as obligation_title WHERE 1=0";
        $params = [];
    }

    $timeline_sql .= "
        UNION ALL
        SELECT 
            'eionet' as timeline_type,
            et.id,
            et.obligation_id,
            et.delivery_date,
            et.period_scope,
            NULL as document_title,
            et.delivered_by,
            et.delivery_scope,
            et.comment,
            ot.name as obligation_title
        FROM eionet_dataflows_timeline et
        LEFT JOIN obligations o ON et.obligation_id = o.id
        LEFT JOIN obligation_translations ot ON o.id = ot.obligation_id AND ot.language_code = '$current_lang'
        WHERE 1=1
    ";

    // Add filters for EIONET
    if (!empty($search)) {
        $timeline_sql .= " AND (et.delivered_by ILIKE ? OR ot.title ILIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    if (!empty($filter_year)) {
        $timeline_sql .= " AND EXTRACT(YEAR FROM et.delivery_date) = ?";
        $params[] = $filter_year;
    }

    // Only show EIONET if type filter matches or no filter
    if (!empty($filter_type) && $filter_type !== 'eionet') {
        // Skip EIONET union
    } else {
        $timeline_sql .= "
            UNION ALL
            SELECT
                'eurostat' as timeline_type,
                eut.id,
                eut.obligation_id,
                NULL as delivery_date,
                CAST(eut.delivery_year AS VARCHAR) as period_scope,
                NULL as document_title,
                NULL as delivered_by,
                NULL as delivery_scope,
                NULL as comment,
                ot.name as obligation_title
            FROM eurostat_dataflows_timeline eut
            LEFT JOIN obligations o ON eut.obligation_id = o.id
            LEFT JOIN obligation_translations ot ON o.id = ot.obligation_id AND ot.language_code = '$current_lang'
            WHERE 1=1
        ";

        // Add filters for Eurostat
        if (!empty($search)) {
            $timeline_sql .= " AND ot.title ILIKE ?";
            $params[] = "%$search%";
        }

        if (!empty($filter_year)) {
            $timeline_sql .= " AND eut.delivery_year = ?";
            $params[] = $filter_year;
        }
    }

    $timeline_sql .= " ORDER BY delivery_date DESC NULLS LAST, id DESC LIMIT 100";

    $stmt = $pdo->prepare($timeline_sql);
    $stmt->execute($params);
    $timeline_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get available years for filter
    $years_sql = "
        SELECT DISTINCT EXTRACT(YEAR FROM delivery_date) as year 
        FROM convention_dataflows_timeline 
        WHERE delivery_date IS NOT NULL
        UNION
        SELECT DISTINCT EXTRACT(YEAR FROM delivery_date) as year 
        FROM eionet_dataflows_timeline 
        WHERE delivery_date IS NOT NULL
        UNION
        SELECT DISTINCT delivery_year as year 
        FROM eurostat_dataflows_timeline 
        WHERE delivery_year IS NOT NULL
        ORDER BY year DESC
    ";
    $stmt = $pdo->query($years_sql);
    $available_years = $stmt->fetchAll(PDO::FETCH_COLUMN);

} catch (PDOException $e) {
    $error_message = 'Database error: ' . $e->getMessage();
}

?>

<div class="container-fluid">
	<div class="row">
		<div class="col-12">
			<div class="d-flex justify-content-between align-items-center mb-4">
				<h1 class="h3"><?php echo t($page_title); ?></h1>
				<div class="btn-group">
					<div class="dropdown">
						<button class="btn btn-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
							<i
			class="bi bi-plus-circle me-1"></i>
							<?php echo t('admin_add_timeline_entry'); ?>
						</button>
						<ul class="dropdown-menu">
							<li><a class="dropdown-item" href="reporting_convention_timeline_form.php">
									<i class="bi bi-file-earmark-text"></i>
									<?php echo t('admin_convention_timeline'); ?>
								</a></li>
							<li><a class="dropdown-item" href="reporting_eionet_timeline_form.php">
									<i class="bi bi-diagram-2"></i>
									<?php echo t('admin_eionet_timeline'); ?>
								</a></li>
							<li><a class="dropdown-item" href="reporting_eurostat_timeline_form.php">
									<i class="bi bi-graph-up"></i>
									<?php echo t('admin_eurostat_timeline'); ?>
								</a></li>
						</ul>
					</div>
				</div>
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
							<a href="reporting_timelines.php" class="btn btn-outline-secondary">
								<i class="bi bi-x-circle"></i>
								<?php echo t('admin_clear'); ?>
							</a>
						</div>
					</form>
				</div>
			</div>

			<!-- Timeline Entries -->
			<div class="card">
				<div class="card-body">
					<?php if (empty($timeline_data)): ?>
					<div class="text-center py-5">
						<i class="bi bi-clock-history text-muted" style="font-size: 3rem;"></i>
						<h5 class="mt-3 text-muted">
							<?php echo t('admin_no_timeline_entries_found'); ?>
						</h5>
						<p class="text-muted">
							<?php if (!empty($search) || !empty($filter_type) || !empty($filter_year)): ?>
							<?php echo t('admin_try_adjusting_search_or'); ?>
							<a
								href="reporting_timelines.php"><?php echo t('admin_view_all_entries'); ?></a>.
							<?php else: ?>
							<?php echo t('admin_start_by_adding_first_timeline'); ?>
							<?php endif; ?>
						</p>
					</div>
					<?php else: ?>
					<div class="table-responsive">
						<table class="table table-hover" id="timelineTable">
							<thead class="table-light">
								<tr>
									<th><?php echo t('admin_delivery_date'); ?>
									</th>
									<th><?php echo t('admin_type'); ?>
									</th>
									<th><?php echo t('admin_obligation'); ?>
									</th>
									<th><?php echo t('admin_period_year'); ?>
									</th>
									<th><?php echo t('admin_document_title'); ?>
									</th>
									<th><?php echo t('admin_scope'); ?>
									</th>
									<th><?php echo t('admin_actions'); ?>
									</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ($timeline_data as $entry): ?>
								<tr>
									<td>
										<?php if (!empty($entry['delivery_date'])): ?>
										<?php echo date('M j, Y', strtotime($entry['delivery_date'])); ?>
										<?php else: ?>
										<span class="text-muted">-</span>
										<?php endif; ?>
									</td>
									<td>
										<span class="badge bg-<?php
                                                    echo $entry['timeline_type'] == 'convention' ? 'primary' :
                                                        ($entry['timeline_type'] == 'eionet' ? 'success' : 'info');
								    ?>">
											<i class="bi bi-<?php
								            echo $entry['timeline_type'] == 'convention' ? 'file-earmark-text' :
								                ($entry['timeline_type'] == 'eionet' ? 'diagram-2' : 'graph-up');
								    ?>"></i>
											<?php echo ucfirst($entry['timeline_type']); ?>
										</span>
									</td>
									<td>
										<div>
											<?php if (!empty($entry['obligation_title'])): ?>
											<strong><?php echo safe_htmlspecialchars($entry['obligation_title']); ?></strong>
											<br><small class="text-muted">ID:
												<?php echo $entry['obligation_id']; ?></small>
											<?php else: ?>
											<span
												class="text-muted"><?php echo t('admin_obligation_id'); ?>:
												<?php echo $entry['obligation_id']; ?></span>
											<?php endif; ?>
										</div>
									</td>
									<td>
										<?php if (!empty($entry['period_scope'])): ?>
										<small><?php echo safe_htmlspecialchars($entry['period_scope']); ?></small>
										<?php else: ?>
										<span class="text-muted">-</span>
										<?php endif; ?>
									</td>
									<td>
										<?php if (!empty($entry['document_title'])): ?>
										<small><?php echo safe_htmlspecialchars(substr($entry['document_title'], 0, 50)); ?>
											<?php if (strlen($entry['document_title']) > 50): ?>...<?php endif; ?></small>
										<?php else: ?>
										<span class="text-muted">-</span>
										<?php endif; ?>
									</td>
									<td>
										<?php if (!empty($entry['delivery_scope'])): ?>
										<small><?php echo safe_htmlspecialchars($entry['delivery_scope']); ?></small>
										<?php else: ?>
										<span class="text-muted">-</span>
										<?php endif; ?>
									</td>
									<td>
										<div class="btn-group btn-group-sm" role="group">
											<a href="reporting_<?php echo $entry['timeline_type']; ?>_timeline_form.php?id=<?php echo $entry['id']; ?>"
												class="btn btn-outline-primary"
												title="<?php echo t('admin_edit'); ?>">
												<i class="bi bi-pencil"></i>
											</a>
											<a href="reporting_<?php echo $entry['timeline_type']; ?>_timeline_delete.php?id=<?php echo $entry['id']; ?>"
												class="btn btn-outline-danger"
												title="<?php echo t('admin_delete'); ?>"
												onclick="return confirm('<?php echo t('admin_confirm_delete_timeline_entry'); ?>');">
												<i class="bi bi-trash"></i>
											</a>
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

<script>
	document.addEventListener('DOMContentLoaded', function() {
		// Initialize DataTable if there are entries
		<?php if (!empty($timeline_data)): ?>
		$('#timelineTable').DataTable({
			responsive: true,
			pageLength: 25,
			order: [
				[0, 'desc']
			], // Sort by delivery date descending
			columnDefs: [{
					targets: [6],
					orderable: false
				}, // Actions column
				{
					targets: [6],
					width: '100px'
				} // Actions column
			],
			language: {
				search: "<?php echo t('admin_search_timeline'); ?>:",
				lengthMenu: "<?php echo t('admin_show_menu_entries'); ?>",
				info: "<?php echo t('admin_showing_timeline_info'); ?>",
				infoEmpty: "<?php echo t('admin_no_timeline_entries_found'); ?>",
				infoFiltered: "<?php echo t('admin_filtered_from_max_entries'); ?>"
			}
		});
		<?php endif; ?>

		// Auto-submit form on filter change
		document.getElementById('type').addEventListener('change', function() {
			this.form.submit();
		});

		document.getElementById('year').addEventListener('change', function() {
			this.form.submit();
		});
	});
</script>

<?php include 'includes/footer.php'; ?>
