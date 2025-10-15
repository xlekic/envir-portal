<?php
// admin/reporting_stakeholders.php
$page_title = 'admin_stakeholder_management';
require_once 'includes/header.php';

// Initialize variables
$stakeholders = [];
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

// Get stakeholders with filtering
try {
    $pdo = get_db_connection('reporting');

    // Get current admin language for translations
    $admin_lang = get_current_admin_language();

    $sql = "SELECT s.id,
                   st_current.name as name,
                   st_en.name as name_en,
                   s.name as slug,
                   s.level,
                   s.stakeholder_level,
                   s.\"NFP\",
                   s.role_slug,
                   s.additional_role_slug,
                   COUNT(os.obligation_id) as obligation_count
            FROM stakeholders s
            LEFT JOIN stakeholder_translations st_current ON s.id = st_current.stakeholder_id AND st_current.language_code = ?
            LEFT JOIN stakeholder_translations st_en ON s.id = st_en.stakeholder_id AND st_en.language_code = 'en'
            LEFT JOIN obligations_stakeholders os ON s.id = os.stakeholder_id
            WHERE 1=1";
    $params = [$admin_lang];

    // Add search filter
    if (!empty($search)) {
        $sql .= " AND (st_current.name ILIKE ? OR st_en.name ILIKE ? OR s.name ILIKE ?)";
        $search_param = "%$search%";
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
    }

    $sql .= " GROUP BY s.id, st_current.name, st_en.name, s.name, s.level, s.stakeholder_level, s.\"NFP\", s.role_slug, s.additional_role_slug ORDER BY s.id ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $stakeholders = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error_message = t('admin_database_error') . ': ' . $e->getMessage();
}

?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3"><?php echo t($page_title); ?></h1>
                <a href="reporting_stakeholder_form.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i>
                    <?php echo t('admin_add_new_stakeholder'); ?>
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
                            <a href="reporting_stakeholders.php" class="btn btn-outline-secondary">
                                <i class="bi bi-x-circle"></i>
                                <?php echo t('admin_clear'); ?>
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Stakeholders Table -->
            <div class="card">
                <div class="card-body">
                    <?php if (empty($stakeholders)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-people text-muted" style="font-size: 3rem;"></i>
                        <h5 class="mt-3 text-muted">
                            <?php echo t('admin_no_stakeholders_found'); ?>
                        </h5>
                        <p class="text-muted">
                            <?php if (!empty($search)): ?>
                            <?php echo t('admin_try_adjusting_search'); ?>
                            <a
                                href="reporting_stakeholders.php"><?php echo t('admin_view_all_stakeholders'); ?></a>.
                            <?php else: ?>
                            <a href="reporting_stakeholder_form.php"
                                class="btn btn-primary"><?php echo t('admin_add_your_first_stakeholder'); ?></a>
                            <?php endif; ?>
                        </p>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover" id="stakeholdersTable">
                            <thead class="table-light">
                                <tr>
                                    <th><?php echo t('admin_id'); ?>
                                    </th>
                                    <th><?php echo t('admin_name'); ?>
                                    </th>
                                    <th><?php echo t('admin_level'); ?>
                                    </th>
                                    <th><?php echo t('admin_stakeholder_level'); ?>
                                    </th>
                                    <th><?php echo t('admin_role'); ?>
                                    </th>
                                    <th><?php echo t('admin_nfp'); ?>
                                    </th>
                                    <th><?php echo t('admin_obligations'); ?>
                                    </th>
                                    <th><?php echo t('admin_actions'); ?>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($stakeholders as $stakeholder): ?>
                                <tr>
                                    <td><?php echo $stakeholder['id']; ?>
                                    </td>
                                    <td>
                                        <strong><?php echo safe_htmlspecialchars($stakeholder['name'] ?: $stakeholder['name_en'] ?: $stakeholder['original_name'] ?: t('admin_unnamed_stakeholder')); ?></strong>
                                    </td>
                                    <td>
                                        <?php if (!empty($stakeholder['level'])): ?>
                                        <span class="badge bg-info">
                                            <?php echo safe_htmlspecialchars(ucfirst($stakeholder['level'])); ?>
                                        </span>
                                        <?php else: ?>
                                        <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($stakeholder['stakeholder_level'])): ?>
                                        <span class="badge bg-secondary">
                                            <?php echo safe_htmlspecialchars($stakeholder['stakeholder_level']); ?>
                                        </span>
                                        <?php else: ?>
                                        <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($stakeholder['role_slug'])): ?>
                                        <span class="badge bg-warning text-dark">
                                            <?php echo t($stakeholder['role_slug']); ?>
                                        </span>
                                        <?php else: ?>
                                        <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($stakeholder['NFP']): ?>
                                        <span class="badge bg-success">
                                            <i class="bi bi-check-circle"></i> NFP
                                        </span>
                                        <?php else: ?>
                                        <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($stakeholder['obligation_count'] > 0): ?>
                                        <span class="badge bg-primary">
                                            <?php echo $stakeholder['obligation_count']; ?>
                                        </span>
                                        <?php else: ?>
                                        <span class="text-muted">0</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm" role="group">
                                            <a href="reporting_stakeholder_form.php?id=<?php echo $stakeholder['id']; ?>"
                                                class="btn btn-outline-primary"
                                                title="<?php echo t('admin_edit'); ?>">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <a href="reporting_stakeholder_delete.php?id=<?php echo $stakeholder['id']; ?>"
                                                class="btn btn-outline-danger"
                                                title="<?php echo t('admin_delete'); ?>"
                                                onclick="return confirm('<?php echo t('admin_confirm_delete_stakeholder'); ?>');">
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
        // Initialize DataTable if there are stakeholders
        <?php if (!empty($stakeholders)): ?>
        $('#stakeholdersTable').DataTable({
            responsive: true,
            pageLength: 25,
            order: [
                [0, 'asc']
            ], // Sort by ID
            columnDefs: [{
                    targets: [7],
                    orderable: false
                }, // Actions column
                {
                    targets: [0],
                    width: '60px'
                }, // ID column
                {
                    targets: [7],
                    width: '100px'
                } // Actions column
            ],
            language: {
                search: "<?php echo t('admin_search_stakeholders'); ?>",
                lengthMenu: "<?php echo t('admin_show_stakeholders_per_page'); ?>",
                info: "<?php echo t('admin_showing_stakeholders_info'); ?>",
                infoEmpty: "<?php echo t('admin_no_stakeholders_datatable'); ?>",
                infoFiltered: "<?php echo t('admin_filtered_from_total_stakeholders'); ?>"
            }
        });
        <?php endif; ?>

        // Form interaction handlers can be added here if needed
    });
</script>

<?php include 'includes/footer.php'; ?>
