<?php
$page_title = 'admin_visualizations_management';
require_once 'includes/header.php';

// Initialize variables
$visualizations = [];
$error_message = '';
$success_message = '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_type = isset($_GET['view_type']) ? $_GET['view_type'] : '';

// Handle messages from redirects
if (isset($_GET['success'])) {
    $success_message = $_GET['success'];
}
if (isset($_GET['error'])) {
    $error_message = $_GET['error'];
}

// Get visualizations with filtering
try {
    $pdo = get_reporting_db_connection();
    
    $sql = "SELECT ov.*, o.url_rod, o.deadline
            FROM obligation_visualizations ov
            LEFT JOIN obligations o ON ov.obligation_id = o.id
            WHERE ov.is_active = true";
    $params = [];
    
    // Add search filter
    if (!empty($search)) {
        $sql .= " AND (ov.title ILIKE ? OR ov.description ILIKE ? OR ov.config_json::text ILIKE ?)";
        $search_param = "%$search%";
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
    }
    
    // Add type filter
    if (!empty($filter_type)) {
        $sql .= " AND ov.view_type = ?";
        $params[] = $filter_type;
    }
    
    $sql .= " ORDER BY ov.sort_order, ov.title";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $visualizations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get unique types for filter dropdown
    $stmt = $pdo->query("SELECT DISTINCT view_type FROM obligation_visualizations WHERE view_type IS NOT NULL AND is_active = true ORDER BY view_type");
    $types = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
} catch (PDOException $e) {
    $error_message = t('admin_database_error') . ': ' . $e->getMessage();
}

?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3"><?php echo t($page_title); ?></h1>
                <a href="reporting_visualization_form.php" class="btn btn-primary">
                    <i class="bi bi-plus"></i> <?php echo t('admin_add_new_visualization'); ?>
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
                        <div class="col-md-4">
                            <label for="search" class="form-label"><?php echo t('admin_search'); ?></label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   placeholder="<?php echo t('admin_search_visualizations_placeholder'); ?>" 
                                   value="<?php echo safe_htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="view_type" class="form-label"><?php echo t('admin_view_type'); ?></label>
                            <select class="form-select" id="view_type" name="view_type">
                                <option value=""><?php echo t('admin_all_types'); ?></option>
                                <?php foreach ($types as $type): ?>
                                    <option value="<?php echo safe_htmlspecialchars($type); ?>" 
                                            <?php echo $filter_type == $type ? 'selected' : ''; ?>>
                                        <?php echo safe_htmlspecialchars(ucfirst($type)); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <div class="btn-group w-100">
                                <button type="submit" class="btn btn-outline-primary">
                                    <i class="bi bi-search"></i> <?php echo t('admin_filter'); ?>
                                </button>
                                <a href="reporting_visualizations.php" class="btn btn-outline-secondary">
                                    <i class="bi bi-x"></i> <?php echo t('admin_clear'); ?>
                                </a>
                            </div>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <span class="text-muted">
                                <i class="bi bi-bar-chart"></i> <?php echo count($visualizations); ?> <?php echo t('admin_visualizations_count'); ?>
                            </span>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Visualizations Table -->
            <?php if (empty($visualizations)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-bar-chart text-muted" style="font-size: 3rem;"></i>
                    <h5 class="mt-3 text-muted"><?php echo t('admin_no_visualizations_found'); ?></h5>
                    <p class="text-muted">
                        <?php if (!empty($search) || !empty($filter_type)): ?>
                            <?php echo t('admin_adjust_search_criteria'); ?> <a href="reporting_visualizations.php"><?php echo t('admin_view_all_visualizations'); ?></a>.
                        <?php else: ?>
                            <a href="reporting_visualization_form.php" class="btn btn-primary"><?php echo t('admin_add_first_visualization'); ?></a>
                        <?php endif; ?>
                    </p>
                </div>
            <?php else: ?>
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">
                            <i class="bi bi-bar-chart"></i> <?php echo t('admin_visualizations_management'); ?>
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover" id="visualizationsTable">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th><?php echo t('admin_title'); ?></th>
                                        <th><?php echo t('admin_view_type'); ?></th>
                                        <th><?php echo t('admin_description'); ?></th>
                                        <th><?php echo t('admin_obligation'); ?></th>
                                        <th><?php echo t('admin_config'); ?></th>
                                        <th><?php echo t('admin_sort_order'); ?></th>
                                        <th><?php echo t('admin_actions'); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($visualizations as $viz): ?>
                                        <tr>
                                            <td>
                                                <span class="badge bg-secondary"><?php echo $viz['id']; ?></span>
                                            </td>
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
                                                <?php if (!empty($viz['obligation_id'])): ?>
                                                    <span class="badge bg-info">
                                                        ID: <?php echo $viz['obligation_id']; ?>
                                                    </span>
                                                    <?php if (!empty($viz['url_rod'])): ?>
                                                        <br><small class="text-muted">ROD</small>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if (!empty($viz['config_json'])): ?>
                                                    <i class="bi bi-check text-success" title="<?php echo t('admin_has_configuration'); ?>"></i>
                                                <?php else: ?>
                                                    <i class="bi bi-x text-muted" title="<?php echo t('admin_no_configuration'); ?>"></i>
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
                                                       class="btn btn-outline-primary" title="<?php echo t('admin_edit'); ?>">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <a href="reporting_visualization_delete.php?id=<?php echo $viz['id']; ?>" 
                                                       class="btn btn-outline-danger" title="<?php echo t('admin_delete'); ?>"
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
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.badge {
    font-size: 0.75rem;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize DataTable
    $('#visualizationsTable').DataTable({
        responsive: true,
        pageLength: 25,
        order: [[1, 'asc']], // Sort by title
        columnDefs: [
            { targets: [7], orderable: false }, // Actions column
            { targets: [0], width: '60px' }, // ID column
            { targets: [7], width: '100px' } // Actions column
        ],
        language: {
            search: "<?php echo t('admin_search_visualizations'); ?>:",
            lengthMenu: "<?php echo t('admin_show_entries_per_page'); ?>",
            info: "<?php echo t('admin_showing_entries'); ?>",
            infoEmpty: "<?php echo t('admin_no_visualizations_found'); ?>",
            infoFiltered: "<?php echo t('admin_filtered_from_total'); ?>"
        }
    });

    // Auto-submit form on filter change
    document.getElementById('view_type').addEventListener('change', function() {
        this.form.submit();
    });
});
</script>

<?php include 'includes/footer.php'; ?>