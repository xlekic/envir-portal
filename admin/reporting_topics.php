<?php
$page_title = 'admin_topic_management';
require_once 'includes/header.php';

// Initialize variables
$topics = [];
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

// Get topics with filtering
try {
    $pdo = get_reporting_db_connection();
    
    $sql = "SELECT t.*, tt.name, COUNT(ot.obligation_id) as obligation_count
            FROM topics t
            LEFT JOIN topic_translations tt ON t.id = tt.topic_id AND tt.language_code = :lang
            LEFT JOIN obligation_topics ot ON t.id = ot.topic_id
            WHERE 1=1";
    $params = ['lang' => get_current_admin_language()];
    
    // Add search filter
    if (!empty($search)) {
        $sql .= " AND (tt.name ILIKE :search1 OR t.slug ILIKE :search2)";
        $search_param = "%$search%";
        $params['search1'] = $search_param;
        $params['search2'] = $search_param;
    }
    
    $sql .= " GROUP BY t.id, tt.name ORDER BY t.id ASC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $topics = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error_message = 'Database error: ' . $e->getMessage();
}

?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3"><?php echo t($page_title); ?></h1>
                <a href="reporting_topic_form.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> <?php echo t('admin_add_new_topic'); ?>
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
                            <label for="search" class="form-label"><?php echo t('admin_search'); ?></label>
                            <input type="text" class="form-control" id="search" name="search"
                                   placeholder="<?php echo t('admin_search_by_name'); ?>"
                                   value="<?php echo safe_htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <button type="submit" class="btn btn-outline-secondary me-2">
                                <i class="bi bi-search"></i> <?php echo t('admin_filter'); ?>
                            </button>
                            <a href="reporting_topics.php" class="btn btn-outline-secondary">
                                <i class="bi bi-x-circle"></i> <?php echo t('admin_clear'); ?>
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Topics Table -->
            <div class="card">
                <div class="card-body">
                    <?php if (empty($topics)): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-tags text-muted" style="font-size: 3rem;"></i>
                            <h5 class="mt-3 text-muted"><?php echo t('admin_no_topics_found'); ?></h5>
                            <p class="text-muted">
                                <?php if (!empty($search)): ?>
                                    <?php echo t('admin_try_adjusting_search_criteria'); ?> <a href="reporting_topics.php"><?php echo t('admin_view_all_topics'); ?></a>.
                                <?php else: ?>
                                    <a href="reporting_topic_form.php" class="btn btn-primary"><?php echo t('admin_add_first_topic'); ?></a>
                                <?php endif; ?>
                            </p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover" id="topicsTable">
                                <thead class="table-light">
                                    <tr>
                                        <th><?php echo t('admin_id'); ?></th>
                                        <th><?php echo t('admin_name'); ?></th>
                                        <th><?php echo t('admin_theme'); ?></th>
                                        <th><?php echo t('admin_obligations'); ?></th>
                                        <th><?php echo t('admin_actions'); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($topics as $topic): ?>
                                        <tr>
                                            <td><?php echo $topic['id']; ?></td>
                                            <td>
                                                <strong><?php echo safe_htmlspecialchars($topic['name']); ?></strong>
                                            </td>
                                            <td>
                                                <?php if (!empty($topic['theme'])): ?>
                                                    <?php
                                                    $theme = safe_htmlspecialchars($topic['theme']);
                                                    echo strlen($theme) > 100 ? substr(t($theme), 0, 100) . '...' : t($theme);
                                                    ?>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($topic['obligation_count'] > 0): ?>
                                                    <span class="badge bg-primary">
                                                        <?php echo $topic['obligation_count']; ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-muted">0</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <a href="reporting_topic_form.php?id=<?php echo $topic['id']; ?>"
                                                       class="btn btn-outline-primary" title="Edit">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <?php if ($topic['obligation_count'] > 0): ?>
                                                        <button type="button" class="btn btn-outline-secondary"
                                                                disabled title="<?php echo t('admin_cannot_delete_used_in_obligations'); ?>">
                                                            <i class="bi bi-lock"></i>
                                                        </button>
                                                    <?php else: ?>
                                                        <a href="reporting_topic_delete.php?id=<?php echo $topic['id']; ?>"
                                                           class="btn btn-outline-danger" title="Delete"
                                                           onclick="return confirm('<?php echo t('admin_confirm_delete_topic'); ?>');">
                                                            <i class="bi bi-trash"></i>
                                                        </a>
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

<style>
.badge {
    font-size: 0.75rem;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize DataTable
    $('#topicsTable').DataTable({
        responsive: true,
        pageLength: 25,
        order: [[0, 'asc']], // Sort by ID
        columnDefs: [
            { targets: [4], orderable: false }, // Actions column
            { targets: [0], width: '60px' }, // ID column
            { targets: [4], width: '100px' } // Actions column
        ],
        language: {
            search: "<?php echo t('admin_search_topics'); ?>",
            lengthMenu: "<?php echo t('admin_show_topics_per_page'); ?>",
            info: "<?php echo t('admin_showing_topics_info'); ?>",
            infoEmpty: "<?php echo t('admin_no_topics_found'); ?>",
            infoFiltered: "<?php echo t('admin_filtered_from_total_topics'); ?>"
        }
    });
});
</script>

<?php include 'includes/footer.php'; ?>
