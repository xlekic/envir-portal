<?php
$page_title = 'admin_data_flows_management';
require_once 'includes/header.php';

// Initialize variables
$data_flows = [];
$error_message = '';
$success_message = '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_type = isset($_GET['type']) ? $_GET['type'] : '';

// Handle messages from redirects
if (isset($_GET['success'])) {
    $success_message = $_GET['success'];
}
if (isset($_GET['error'])) {
    $error_message = $_GET['error'];
}

// Get data flows with filtering and obligation counts
try {
    $pdo = get_reporting_db_connection();
    
    // Get data flows with counts (using proper data_flow_types table)
    $sql = "SELECT 
                dft.id,
                dft.slug as flow_type,
                dftt.name as display_name,
                COUNT(o.id) as count,
                dftt.name as description
            FROM data_flow_types dft 
            LEFT JOIN data_flow_type_translations dftt ON dft.id = dftt.data_flow_type_id AND dftt.language_code = ?
            LEFT JOIN obligations o ON dft.id = o.data_flow_type_id
            GROUP BY dft.id, dft.slug, dftt.name
            ORDER BY dftt.name";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([DEFAULT_LANGUAGE]);
    $flow_summary = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get detailed obligation breakdown
    $detailed_sql = "SELECT 
                        dft.slug as data_flow_type,
                        dftt.name as data_flow_name,
                        o.status,
                        o.priority,
                        COUNT(*) as count
                     FROM obligations o
                     JOIN data_flow_types dft ON o.data_flow_type_id = dft.id
                     LEFT JOIN data_flow_type_translations dftt ON dft.id = dftt.data_flow_type_id AND dftt.language_code = ?
                     WHERE 1=1";
    $params = [DEFAULT_LANGUAGE];
    
    if (!empty($filter_type)) {
        $detailed_sql .= " AND dft.slug = ?";
        $params[] = $filter_type;
    }
    
    $detailed_sql .= " GROUP BY dft.slug, dftt.name, o.status, o.priority
                       ORDER BY dftt.name, o.priority, o.status";
    
    $stmt = $pdo->prepare($detailed_sql);
    $stmt->execute($params);
    $detailed_flows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get recent obligations for each flow type
    $recent_sql = "SELECT 
                       o.id,
                       dft.slug as data_flow_type,
                       dftt.name as data_flow_name,
                       o.status,
                       o.priority,
                       ot.name as title,
                       st.name as stakeholder_name,
                       tt.name as topic_name
                   FROM obligations o
                   JOIN data_flow_types dft ON o.data_flow_type_id = dft.id
                   LEFT JOIN data_flow_type_translations dftt ON dft.id = dftt.data_flow_type_id AND dftt.language_code = ?
                   LEFT JOIN obligation_translations ot ON o.id = ot.obligation_id AND ot.language_code = ?
                   LEFT JOIN obligations_stakeholders os ON o.id = os.obligation_id
                   LEFT JOIN stakeholder_translations st ON os.stakeholder_id = st.stakeholder_id AND st.language_code = ?
                   LEFT JOIN obligation_topics oto ON o.id = oto.obligation_id
                   LEFT JOIN topic_translations tt ON oto.topic_id = tt.topic_id AND tt.language_code = ?
                   WHERE 1=1";
    
    $recent_params = [DEFAULT_LANGUAGE, DEFAULT_LANGUAGE, DEFAULT_LANGUAGE, DEFAULT_LANGUAGE];
    
    if (!empty($filter_type)) {
        $recent_sql .= " AND dft.slug = ?";
        $recent_params[] = $filter_type;
    }
    
    if (!empty($search)) {
        $recent_sql .= " AND (ot.name ILIKE ? OR st.name ILIKE ? OR tt.name ILIKE ?)";
        $search_param = "%$search%";
        $recent_params[] = $search_param;
        $recent_params[] = $search_param;
        $recent_params[] = $search_param;
    }
    
    $recent_sql .= " ORDER BY o.id DESC LIMIT 50";
    
    $stmt = $pdo->prepare($recent_sql);
    $stmt->execute($recent_params);
    $recent_obligations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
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
                    <a href="reporting_obligation_form.php" class="btn btn-primary">
                        <i class="bi bi-plus"></i> <?php echo t('admin_add_new_obligation'); ?>
                    </a>
                    <a href="reporting_obligations.php" class="btn btn-outline-primary">
                        <i class="bi bi-list"></i> <?php echo t('admin_view_all_obligations'); ?>
                    </a>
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

            <!-- <?php echo t('admin_data_flow_overview'); ?> -->
            <div class="row mb-4">
                <?php foreach ($flow_summary as $flow): ?>
                    <div class="col-md-6 mb-3">
                        <div class="card h-100 border-primary">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h5 class="card-title text-primary">
                                            <i class="bi bi-diagram-3"></i>
                                            <?php echo safe_htmlspecialchars($flow['display_name']); ?>
                                        </h5>
                                        <p class="card-text text-muted"><?php echo safe_htmlspecialchars($flow['description']); ?></p>
                                    </div>
                                    <div class="text-end">
                                        <h2 class="text-primary mb-0">
                                            <?php echo $flow['count']; ?>
                                        </h2>
                                        <small class="text-muted"><?php echo t('admin_obligations_count'); ?></small>
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <a href="reporting_obligations.php?data_flow_type=<?php echo urlencode($flow['flow_type']); ?>" 
                                       class="btn btn-outline-primary btn-sm">
                                        <i class="bi bi-eye"></i> <?php echo t('admin_view_details'); ?>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- <?php echo t('admin_filters_and_search'); ?> -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <label for="search" class="form-label"><?php echo t('admin_search'); ?></label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   placeholder="<?php echo t('admin_search_placeholder'); ?>" 
                                   value="<?php echo safe_htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="type" class="form-label"><?php echo t('admin_flow_type'); ?></label>
                            <select class="form-select" id="type" name="type">
                                <option value=""><?php echo t('admin_all_flow_types'); ?></option>
                                <?php foreach ($flow_summary as $flow_option): ?>
                                    <option value="<?php echo safe_htmlspecialchars($flow_option['flow_type']); ?>" 
                                            <?php echo $filter_type == $flow_option['flow_type'] ? 'selected' : ''; ?>>
                                        <?php echo safe_htmlspecialchars($flow_option['display_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <div class="btn-group w-100">
                                <button type="submit" class="btn btn-outline-primary">
                                    <i class="bi bi-search"></i> <?php echo t('admin_filter'); ?>
                                </button>
                                <a href="reporting_data_flows.php" class="btn btn-outline-secondary">
                                    <i class="bi bi-x"></i> <?php echo t('admin_clear'); ?>
                                </a>
                            </div>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <span class="text-muted">
                                <i class="bi bi-list-ul"></i> <?php echo count($recent_obligations); ?> <?php echo t('admin_records'); ?>
                            </span>
                        </div>
                    </form>
                </div>
            </div>

            <!-- <?php echo t('admin_detailed_breakdown'); ?> -->
            <?php if (!empty($detailed_flows)): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        <h6 class="mb-0">
                            <i class="bi bi-pie-chart"></i> <?php echo t('admin_data_flow_breakdown'); ?>
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead class="table-light">
                                    <tr>
                                        <th><?php echo t('admin_flow_type'); ?></th>
                                        <th><?php echo t('admin_status'); ?></th>
                                        <th><?php echo t('admin_priority'); ?></th>
                                        <th><?php echo t('admin_count'); ?></th>
                                        <th><?php echo t('admin_percentage'); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $total_count = array_sum(array_column($detailed_flows, 'count'));
                                    foreach ($detailed_flows as $detail): 
                                        $percentage = $total_count > 0 ? ($detail['count'] / $total_count) * 100 : 0;
                                    ?>
                                        <tr>
                                            <td>
                                                <span class="badge bg-primary">
                                                    <i class="bi bi-diagram-3"></i>
                                                    <?php echo safe_htmlspecialchars($detail['data_flow_name']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php 
                                                    echo $detail['status'] == 'active' ? 'success' : 
                                                        ($detail['status'] == 'pending' ? 'warning' : 
                                                        ($detail['status'] == 'completed' ? 'primary' : 'secondary')); 
                                                ?>">
                                                    <?php echo t('admin_status_' . $detail['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php 
                                                    echo $detail['priority'] == 1 ? 'danger' : 
                                                        ($detail['priority'] == 2 ? 'warning' : 'secondary'); 
                                                ?>">
                                                    <?php echo t('admin_priority'); ?> <?php echo $detail['priority']; ?>
                                                </span>
                                            </td>
                                            <td><strong><?php echo $detail['count']; ?></strong></td>
                                            <td>
                                                <div class="progress" style="height: 20px;">
                                                    <div class="progress-bar bg-primary" 
                                                         style="width: <?php echo $percentage; ?>%">
                                                        <?php echo number_format($percentage, 1); ?>%
                                                    </div>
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

            <!-- <?php echo t('admin_recent_obligations'); ?> -->
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="bi bi-clock"></i> <?php echo t('admin_recent_data_flow_obligations'); ?>
                    </h6>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_obligations)): ?>
                        <div class="text-center py-4">
                            <i class="bi bi-list-ul text-muted" style="font-size: 3rem;"></i>
                            <h5 class="mt-3 text-muted"><?php echo t('admin_no_obligations_found'); ?></h5>
                            <p class="text-muted">
                                <?php if (!empty($search) || !empty($filter_type)): ?>
                                    <?php echo t('admin_try_adjusting_search'); ?> <a href="reporting_data_flows.php"><?php echo t('admin_view_all_data_flows'); ?></a>.
                                <?php else: ?>
                                    <a href="reporting_obligation_form.php" class="btn btn-primary"><?php echo t('admin_create_first_obligation'); ?></a>
                                <?php endif; ?>
                            </p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover" id="dataFlowsTable">
                                <thead class="table-light">
                                    <tr>
                                        <th><?php echo t('admin_id'); ?></th>
                                        <th><?php echo t('admin_title'); ?></th>
                                        <th><?php echo t('admin_flow_type'); ?></th>
                                        <th><?php echo t('admin_status'); ?></th>
                                        <th><?php echo t('admin_priority'); ?></th>
                                        <th><?php echo t('admin_stakeholder'); ?></th>
                                        <th><?php echo t('admin_topic'); ?></th>
                                        <th><?php echo t('admin_created'); ?></th>
                                        <th><?php echo t('admin_actions'); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_obligations as $obligation): ?>
                                        <tr>
                                            <td>
                                                <span class="badge bg-secondary"><?php echo $obligation['id']; ?></span>
                                            </td>
                                            <td>
                                                <strong><?php echo safe_htmlspecialchars($obligation['title'] ?? t('admin_untitled')); ?></strong>
                                            </td>
                                            <td>
                                                <span class="badge bg-primary">
                                                    <i class="bi bi-diagram-3"></i>
                                                    <?php echo safe_htmlspecialchars($obligation['data_flow_name'] ?? $obligation['data_flow_type']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php 
                                                    echo $obligation['status'] == 'active' ? 'success' : 
                                                        ($obligation['status'] == 'pending' ? 'warning' : 
                                                        ($obligation['status'] == 'completed' ? 'primary' : 'secondary')); 
                                                ?>">
                                                    <?php echo t('admin_status_' . $obligation['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php 
                                                    echo $obligation['priority'] == 1 ? 'danger' : 
                                                        ($obligation['priority'] == 2 ? 'warning' : 'secondary'); 
                                                ?>">
                                                    <?php echo $obligation['priority']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if (!empty($obligation['stakeholder_name'])): ?>
                                                    <small><?php echo safe_htmlspecialchars($obligation['stakeholder_name']); ?></small>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if (!empty($obligation['topic_name'])): ?>
                                                    <small><?php echo safe_htmlspecialchars($obligation['topic_name']); ?></small>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    <?php echo t('admin_not_available'); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <a href="reporting_obligation_form.php?id=<?php echo $obligation['id']; ?>" 
                                                       class="btn btn-outline-primary" title="<?php echo t('admin_edit'); ?>">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <a href="reporting_obligation_delete.php?id=<?php echo $obligation['id']; ?>" 
                                                       class="btn btn-outline-danger" title="<?php echo t('admin_delete'); ?>"
                                                       onclick="return confirm('<?php echo t('admin_confirm_delete_obligation'); ?>');">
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
    // Initialize DataTable if there are obligations
    <?php if (!empty($recent_obligations)): ?>
    $('#dataFlowsTable').DataTable({
        responsive: true,
        pageLength: 25,
        order: [[0, 'desc']], // Sort by ID
        columnDefs: [
            { targets: [8], orderable: false }, // Actions column
            { targets: [0], width: '60px' }, // ID column
            { targets: [8], width: '100px' } // Actions column
        ],
        language: {
            search: "<?php echo t('admin_search_obligations'); ?>:",
            lengthMenu: "<?php echo t('admin_show_menu_obligations'); ?>",
            info: "<?php echo t('admin_showing_info_obligations'); ?>",
            infoEmpty: "<?php echo t('admin_no_obligations_found'); ?>",
            infoFiltered: "<?php echo t('admin_filtered_from_max_obligations'); ?>"
        }
    });
    <?php endif; ?>

    // Auto-submit form on filter change
    document.getElementById('type').addEventListener('change', function() {
        this.form.submit();
    });
});
</script>

<?php include 'includes/footer.php'; ?>