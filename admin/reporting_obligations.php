<?php
// admin/reporting_obligations.php
$page_title = 'admin_reporting_obligations';
include 'includes/header.php';

$pdo = get_reporting_db_connection();

// Handle data flow filter
$data_flow_filter = $_GET['data_flow'] ?? '';

// Get current admin language for translations
$current_lang = get_current_admin_language();

// Base query with translations - try current language first, fallback to English
$sql = "
    SELECT
        o.id,
        o.priority,
        o.deadline,
        o.scoring,
        COALESCE(ot_current.name, ot_en.name) as name,
        COALESCE(ot_current.description_rod, ot_en.description_rod) as description_rod,
        dft.slug as data_flow_slug,
        COALESCE(dftt_current.name, dftt_en.name, dft.slug) as data_flow_name,
        rb.slug as reporting_body_slug,
        COALESCE(rbt_current.name, rbt_en.name, rb.slug) as reporting_body_name,
        f.slug as frequency_slug,
        COALESCE(ft_current.name, ft_en.name, f.slug) as frequency_name,
        (
            SELECT COUNT(*)
            FROM obligation_visualizations ov2
            WHERE ov2.obligation_id = o.id AND ov2.is_active = true
        ) as visualizations_count,
        COUNT(DISTINCT fd.id) + COUNT(DISTINCT fc.id) + COUNT(DISTINCT fwl.id) as files_count
    FROM obligations o
    LEFT JOIN obligation_translations ot_current ON o.id = ot_current.obligation_id AND ot_current.language_code = :current_lang
    LEFT JOIN obligation_translations ot_en ON o.id = ot_en.obligation_id AND ot_en.language_code = 'en'
    LEFT JOIN data_flow_types dft ON o.data_flow_type_id = dft.id
    LEFT JOIN data_flow_type_translations dftt_current ON dft.id = dftt_current.data_flow_type_id AND dftt_current.language_code = :current_lang
    LEFT JOIN data_flow_type_translations dftt_en ON dft.id = dftt_en.data_flow_type_id AND dftt_en.language_code = 'en'
    LEFT JOIN reporting_bodies rb ON o.reporting_body_id = rb.id
    LEFT JOIN reporting_body_translations rbt_current ON rb.id = rbt_current.reporting_body_id AND rbt_current.language_code = :current_lang
    LEFT JOIN reporting_body_translations rbt_en ON rb.id = rbt_en.reporting_body_id AND rbt_en.language_code = 'en'
    LEFT JOIN frequencies f ON o.frequency_id = f.id
    LEFT JOIN frequency_translations ft_current ON f.id = ft_current.frequency_id AND ft_current.language_code = :current_lang
    LEFT JOIN frequency_translations ft_en ON f.id = ft_en.frequency_id AND ft_en.language_code = 'en'
    LEFT JOIN files_obligations fo ON CAST(o.id_rod AS VARCHAR) = fo.id_rod
    LEFT JOIN files_details fd ON fo.id = fd.obligation_id
    LEFT JOIN files_content fc ON fo.id = fc.obligation_id
    LEFT JOIN files_web_links fwl ON fo.id = fwl.obligation_id
";

// Filtering logic
$where_clauses = [];
$params = ['current_lang' => $current_lang];

if (!empty($data_flow_filter)) {
    $where_clauses[] = "dft.slug = :data_flow";
    $params['data_flow'] = $data_flow_filter;
}

if (!empty($where_clauses)) {
    $sql .= " WHERE " . implode(" AND ", $where_clauses);
}

$sql .= " GROUP BY o.id, ot_current.name, ot_en.name, ot_current.description_rod, ot_en.description_rod, dft.slug, dftt_current.name, dftt_en.name, rb.slug, rbt_current.name, rbt_en.name, f.slug, ft_current.name, ft_en.name ORDER BY o.id ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$obligations = $stmt->fetchAll();

// Get filter options with current language and fallbacks
$data_flow_types = $pdo->prepare("
    SELECT
        dft.slug,
        COALESCE(dftt_current.name, dftt_en.name, dft.slug) as name
    FROM data_flow_types dft
    LEFT JOIN data_flow_type_translations dftt_current ON dft.id = dftt_current.data_flow_type_id AND dftt_current.language_code = :current_lang
    LEFT JOIN data_flow_type_translations dftt_en ON dft.id = dftt_en.data_flow_type_id AND dftt_en.language_code = 'en'
    ORDER BY COALESCE(dftt_current.name, dftt_en.name, dft.slug)
");
$data_flow_types->execute(['current_lang' => $current_lang]);
$data_flow_options = $data_flow_types->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
	<h1 class="h3">
		<?php echo t('admin_reporting_obligations'); ?>
		<span
			class="badge bg-secondary"><?php echo count($obligations); ?></span>
	</h1>
	<a href="reporting_obligation_form.php" class="btn btn-primary">
		<i
			class="bi bi-plus-circle me-1"></i><?php echo t('admin_add_new_obligation'); ?>
	</a>
</div>

<!-- Filters -->
<div class="card mb-4">
	<div class="card-body">
		<form method="GET" class="row g-3" id="filterForm">
			<div class="col-12">
				<label for="data_flow"
					class="form-label"><?php echo t('admin_data_flow_type'); ?></label>
				<select name="data_flow" id="data_flow" class="form-select">
					<option value="">
						<?php echo t('admin_all_data_flows'); ?>
					</option>
					<?php foreach ($data_flow_options as $option): ?>
					<option
						value="<?php echo e($option['slug']); ?>"
						<?php echo $data_flow_filter === $option['slug'] ? 'selected' : ''; ?>>
						<?php echo e($option['name']); ?>
					</option>
					<?php endforeach; ?>
				</select>
			</div>
		</form>
	</div>
</div>

<div class="card">
	<div class="card-body">
		<div class="table-responsive">
			<table class="table table-striped table-hover">
				<thead class="table-light">
					<tr>
						<th><?php echo t('admin_id'); ?>
						</th>
						<th><?php echo t('admin_name'); ?>
						</th>
						<th><?php echo t('admin_priority'); ?>
						</th>
						<th><?php echo t('admin_data_flow'); ?>
						</th>
						<th><?php echo t('admin_frequency'); ?>
						</th>
						<th><?php echo t('admin_deadline'); ?>
						</th>
						<th><?php echo t('admin_reporting_body'); ?>
						</th>
						<th><?php echo t('admin_visualizations'); ?>
						</th>
						<th><?php echo t('admin_related_files'); ?>
						</th>
						<th><?php echo t('admin_actions'); ?>
						</th>
					</tr>
				</thead>
				<tbody>
					<?php if ($obligations): ?>
					<?php foreach ($obligations as $obligation): ?>
					<tr>
						<td><?php echo e($obligation['id']); ?>
						</td>
						<td>
							<strong><?php echo e($obligation['name'] ?? t('admin_no_name_in_language') . ' ' . DEFAULT_LANGUAGE); ?></strong>
						</td>
						<td>
							<?php
                                    $priority_class = 'secondary';
					    $priority_text = $obligation['priority'];
					    if ($obligation['priority'] === 'High') {
					        $priority_class = 'danger';
					        $priority_text = t('admin_priority_high');
					    } elseif ($obligation['priority'] === 'Medium') {
					        $priority_class = 'warning';
					        $priority_text = t('admin_priority_medium');
					    } elseif ($obligation['priority'] === 'Low') {
					        $priority_class = 'success';
					        $priority_text = t('admin_priority_low');
					    }
					    ?>
							<span
								class="badge bg-<?php echo $priority_class; ?>"><?php echo e($priority_text); ?></span>
						</td>

						<td><?php echo e($obligation['data_flow_name'] ?? $obligation['data_flow_slug']); ?>
						</td>
						<td>
							<?php
					        $frequency_text = $obligation['frequency_name'] ?? $obligation['frequency_slug'] ?? '';
					    if (strlen($frequency_text) > 40) {
					        $frequency_text = substr($frequency_text, 0, 40) . '...';
					    }
					    echo e($frequency_text);
					    ?>
						</td>
						<td><?php echo e($obligation['deadline']); ?>
						</td>
						<td><?php echo e($obligation['reporting_body_name'] ?? $obligation['reporting_body_slug']); ?>
						</td>
						<td>
							<?php if ($obligation['visualizations_count'] > 0): ?>
							<span class="badge bg-primary">
								<i class="bi bi-bar-chart"></i>
								<?php echo $obligation['visualizations_count']; ?>
							</span>
							<?php else: ?>
							<span class="text-muted">0</span>
							<?php endif; ?>
						</td>
						<td>
							<?php if ($obligation['files_count'] > 0): ?>
							<span class="badge bg-info">
								<i class="bi bi-file-earmark"></i>
								<?php echo $obligation['files_count']; ?>
							</span>
							<?php else: ?>
							<span class="text-muted">0</span>
							<?php endif; ?>
						</td>
						<td>
							<div class="btn-group btn-group-sm">
								<a href="reporting_obligation_form.php?id=<?php echo $obligation['id']; ?>"
									class="btn btn-outline-primary">
									<i class="bi bi-pencil"></i>
								</a>
								<a href="reporting_obligation_delete.php?id=<?php echo $obligation['id']; ?>"
									onclick="return confirm('<?php echo t('admin_confirm_delete_obligation'); ?>');"
									class="btn btn-outline-danger">
									<i class="bi bi-trash"></i>
								</a>
								<a href="../index.php?page=comprehensive_obligation&id=<?php echo $obligation['id']; ?>"
									target="_blank" class="btn btn-outline-info">
									<i class="bi bi-eye"></i>
								</a>
							</div>
						</td>
					</tr>
					<?php endforeach; ?>
					<?php else: ?>
					<tr>
						<td colspan="10" class="text-center">
							<?php echo t('admin_no_obligations_found'); ?>
						</td>
					</tr>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>

<script>
	document.addEventListener('DOMContentLoaded', function() {
		// Auto-submit form when dropdown selection changes
		document.getElementById('data_flow').addEventListener('change', function() {
			document.getElementById('filterForm').submit();
		});
	});
</script>

<?php include 'includes/footer.php'; ?>
