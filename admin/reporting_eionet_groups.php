<?php
$page_title = 'admin_eionet_groups_management';
require_once 'includes/header.php';

// Initialize variables
$eionet_groups = [];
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

// Get EIONET groups with filtering
try {
    $pdo = get_db_connection('reporting');

    $sql = "SELECT
                eg.id_group,
                eg.slug,
                eg.group_type,
                eg.reportnet2_acronym,
                eg.reportnet3_acronym,
                egt_current.group_name as group_name_current,
                egt_en.group_name as group_name_en,
                COUNT(DISTINCT engeg.eionet_nrc_id) as nrc_count
            FROM eionet_groups eg
            LEFT JOIN eionet_groups_translations egt_current ON eg.id_group = egt_current.eionet_group_id AND egt_current.language_code = '" . get_current_admin_language() . "'
            LEFT JOIN eionet_groups_translations egt_en ON eg.id_group = egt_en.eionet_group_id AND egt_en.language_code = 'en'
            LEFT JOIN eionet_nrcs_eionet_groups engeg ON eg.id_group = engeg.eionet_group_id
            WHERE 1=1";
    $params = [];

    // Add search filter
    if (!empty($search)) {
        $sql .= " AND (eg.slug ILIKE ? OR egt_current.group_name ILIKE ? OR egt_en.group_name ILIKE ? OR eg.reportnet2_acronym ILIKE ? OR eg.reportnet3_acronym ILIKE ?)";
        $search_param = "%$search%";
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
    }

    // Add type filter
    if (!empty($filter_type)) {
        $sql .= " AND eg.group_type = ?";
        $params[] = $filter_type;
    }

    $sql .= " GROUP BY eg.id_group, eg.slug, eg.group_type, eg.reportnet2_acronym, eg.reportnet3_acronym, egt_current.group_name, egt_en.group_name
              ORDER BY eg.id_group ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $eionet_groups = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get unique group types for filter dropdown
    $stmt = $pdo->query("SELECT DISTINCT group_type FROM eionet_groups WHERE group_type IS NOT NULL ORDER BY group_type");
    $group_types = $stmt->fetchAll(PDO::FETCH_COLUMN);

} catch (PDOException $e) {
    $error_message = 'Database error: ' . $e->getMessage();
}

?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3"><?php echo t($page_title); ?></h1>
                <a href="reporting_eionet_group_form.php" class="btn btn-primary">
                    <i
			class="bi bi-plus-circle me-1"></i>
                    <?php echo t('admin_add_new_eionet_group'); ?>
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
                            <a href="reporting_eionet_groups.php" class="btn btn-outline-secondary">
                                <i class="bi bi-x-circle"></i>
                                <?php echo t('admin_clear'); ?>
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- EIONET Groups Grid -->
            <?php if (empty($eionet_groups)): ?>
            <div class="text-center py-5">
                <i class="bi bi-people text-muted" style="font-size: 3rem;"></i>
                <h5 class="mt-3 text-muted">
                    <?php echo t('admin_no_eionet_groups_found'); ?>
                </h5>
                <p class="text-muted">
                    <?php if (!empty($search) || !empty($filter_type)): ?>
                    <?php echo t('admin_try_adjusting_search_or'); ?>
                    <a
                        href="reporting_eionet_groups.php"><?php echo t('admin_view_all_groups'); ?></a>.
                    <?php else: ?>
                    <a href="reporting_eionet_group_form.php"
                        class="btn btn-primary"><?php echo t('admin_add_first_eionet_group'); ?></a>
                    <?php endif; ?>
                </p>
            </div>
            <?php else: ?>
            <!-- Groups Table -->
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover" id="eionetGroupsTable">
                            <thead class="table-light">
                                <tr>
                                    <th><?php echo t('admin_id'); ?>
                                    </th>
                                    <th><?php echo t('admin_group_name'); ?>
                                    </th>
                                    <th><?php echo t('admin_type'); ?>
                                    </th>
                                    <th><?php echo t('admin_reportnet_acronyms'); ?>
                                    </th>
                                    <th><?php echo t('admin_nrcs'); ?>
                                    </th>
                                    <th><?php echo t('admin_actions'); ?>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($eionet_groups as $group): ?>
                                <tr>
                                    <td><?php echo $group['id_group']; ?>
                                    </td>
                                    <td>
                                        <div>
                                            <strong><?php echo safe_htmlspecialchars($group['group_name_current'] ?? $group['group_name_en'] ?? $group['slug']); ?></strong>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if (!empty($group['group_type'])): ?>
                                        <span class="badge bg-info">
                                            <?php echo safe_htmlspecialchars(ucfirst($group['group_type'])); ?>
                                        </span>
                                        <?php else: ?>
                                        <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div>
                                            <?php if (!empty($group['reportnet2_acronym'])): ?>
                                            <span class="badge bg-warning text-dark me-1">
                                                RN2:
                                                <?php echo safe_htmlspecialchars($group['reportnet2_acronym']); ?>
                                            </span>
                                            <?php endif; ?>
                                            <?php if (!empty($group['reportnet3_acronym'])): ?>
                                            <span class="badge bg-success">
                                                RN3:
                                                <?php echo safe_htmlspecialchars($group['reportnet3_acronym']); ?>
                                            </span>
                                            <?php endif; ?>
                                            <?php if (empty($group['reportnet2_acronym']) && empty($group['reportnet3_acronym'])): ?>
                                            <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($group['nrc_count'] > 0): ?>
                                        <span class="badge bg-primary">
                                            <?php echo $group['nrc_count']; ?>
                                        </span>
                                        <?php else: ?>
                                        <span class="text-muted">0</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm" role="group">
                                            <a href="reporting_eionet_group_form.php?id=<?php echo $group['id_group']; ?>"
                                                class="btn btn-outline-primary"
                                                title="<?php echo t('admin_edit'); ?>">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <a href="reporting_eionet_group_delete.php?id=<?php echo $group['id_group']; ?>"
                                                class="btn btn-outline-danger"
                                                title="<?php echo t('admin_delete'); ?>"
                                                onclick="return confirm('<?php echo t('admin_confirm_delete_eionet_group'); ?>');">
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
    .hover-card {
        transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
    }

    .hover-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15) !important;
    }

    .card-title {
        color: #495057;
        font-weight: 600;
    }

    .badge {
        font-size: 0.75rem;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize DataTable
        $('#eionetGroupsTable').DataTable({
            responsive: true,
            pageLength: 25,
            order: [
                [0, 'asc']
            ], // Sort by ID
            columnDefs: [{
                    targets: [5],
                    orderable: false
                }, // Actions column
                {
                    targets: [0],
                    width: '60px'
                }, // ID column
                {
                    targets: [5],
                    width: '100px'
                } // Actions column
            ],
            language: {
                search: "<?php echo t('admin_search_eionet_groups'); ?>:",
                lengthMenu: "<?php echo t('admin_show_menu_groups_per_page'); ?>",
                info: "<?php echo t('admin_showing_groups_info'); ?>",
                infoEmpty: "<?php echo t('admin_no_eionet_groups_found'); ?>",
                infoFiltered: "<?php echo t('admin_filtered_from_max_groups'); ?>"
            }
        });

        // Auto-submit form on filter change
        document.getElementById('type').addEventListener('change', function() {
            this.form.submit();
        });
    });
</script>

<?php include 'includes/footer.php'; ?>