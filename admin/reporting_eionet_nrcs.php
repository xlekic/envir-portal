<?php
$page_title = 'admin_eionet_nrcs_management';
require_once 'includes/header.php';

// Initialize database connection
$pdo = get_db_connection('reporting');

// Handle messages from redirects
if (isset($_GET['success'])) {
    $success_message = $_GET['success'];
}
if (isset($_GET['error'])) {
    $error_message = $_GET['error'];
}

// Get search and filter parameters
$search = $_GET['search'] ?? '';
$group_filter = $_GET['group'] ?? '';

// Build query with search and filters
$where_clauses = [];
$params = [];

if ($search) {
    $where_clauses[] = "(en.name ILIKE ? OR en.email ILIKE ? OR st_current.name ILIKE ? OR st_en.name ILIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($group_filter) {
    $where_clauses[] = "EXISTS (SELECT 1 FROM eionet_nrcs_eionet_groups eneg 
                       JOIN eionet_groups eg ON eneg.eionet_group_id = eg.id_group 
                       JOIN eionet_groups_translations egt ON eg.id_group = egt.eionet_group_id 
                       WHERE eneg.eionet_nrc_id = en.id_nrc AND egt.group_name ILIKE ?)";
    $params[] = "%$group_filter%";
}

$where_sql = $where_clauses ? 'WHERE ' . implode(' AND ', $where_clauses) : '';

$sql = "SELECT
            en.id_nrc,
            en.salutation,
            en.name,
            en.email,
            COUNT(DISTINCT eneg.eionet_group_id) as group_count,
            STRING_AGG(DISTINCT CONCAT(egt_current.group_name, ' (', eg.group_type, ')'), ', ') as group_names,
            STRING_AGG(DISTINCT st_current.name, ', ') as stakeholder_names
        FROM eionet_nrcs en
        LEFT JOIN eionet_nrcs_eionet_groups eneg ON en.id_nrc = eneg.eionet_nrc_id
        LEFT JOIN eionet_groups eg ON eneg.eionet_group_id = eg.id_group
        LEFT JOIN eionet_groups_translations egt_current ON eg.id_group = egt_current.eionet_group_id AND egt_current.language_code = '" . get_current_admin_language() . "'
        LEFT JOIN eionet_groups_translations egt_en ON eg.id_group = egt_en.eionet_group_id AND egt_en.language_code = 'en'
        LEFT JOIN eionet_nrcs_stakeholders ens ON en.id_nrc = ens.eionet_nrc_id
        LEFT JOIN stakeholders s ON ens.stakeholder_id = s.id
        LEFT JOIN stakeholder_translations st_current ON s.id = st_current.stakeholder_id AND st_current.language_code = '" . get_current_admin_language() . "'
        LEFT JOIN stakeholder_translations st_en ON s.id = st_en.stakeholder_id AND st_en.language_code = 'en'
        $where_sql
        GROUP BY en.id_nrc, en.salutation, en.name, en.email
        ORDER BY en.id_nrc ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$nrcs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get available groups for selection
$groups_stmt = $pdo->query("
    SELECT eg.id_group, eg.slug, eg.group_type, egt_en.group_name as name_en
    FROM eionet_groups eg
    LEFT JOIN eionet_groups_translations egt_en ON eg.id_group = egt_en.eionet_group_id AND egt_en.language_code = 'en'
    ORDER BY egt_en.group_name
");
$available_groups = $groups_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get available stakeholders for selection
$stakeholders_stmt = $pdo->query("
    SELECT s.id, st_en.name as name_en
    FROM stakeholders s
    LEFT JOIN stakeholder_translations st_en ON s.id = st_en.stakeholder_id AND st_en.language_code = 'en'
    ORDER BY st_en.name
");
$available_stakeholders = $stakeholders_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3"><?php echo t($page_title); ?></h1>
                <a href="reporting_eionet_nrcs_form.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle me-1"></i>
                    <?php echo t('admin_add_new_nrc'); ?>
                </a>
            </div>
        </div>
    </div>

    <?php if (isset($success_message)): ?>
    <div class="row">
        <div class="col-12">
            <div class="alert alert-success alert-dismissible fade show">
                <?php echo $success_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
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
                    <a href="reporting_eionet_nrcs.php" class="btn btn-outline-secondary">
                        <i class="bi bi-x-circle"></i>
                        <?php echo t('admin_clear'); ?>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- NRCs List -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover" id="nrcsTable">
                            <thead>
                                <tr>
                                    <th><?php echo t('admin_id'); ?>
                                    </th>
                                    <th><?php echo t('admin_name'); ?>
                                    </th>
                                    <th><?php echo t('admin_email'); ?>
                                    </th>
                                    <th><?php echo t('admin_stakeholder'); ?>
                                    </th>
                                    <th><?php echo t('admin_eionet_groups'); ?>
                                    </th>
                                    <th><?php echo t('admin_group_count'); ?>
                                    </th>
                                    <th><?php echo t('admin_actions'); ?>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($nrcs as $nrc): ?>
                                <tr>
                                    <td><?php echo $nrc['id_nrc']; ?>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div>
                                                <?php if ($nrc['salutation']): ?>
                                                <small
                                                    class="text-muted"><?php echo safe_htmlspecialchars($nrc['salutation']); ?></small><br>
                                                <?php endif; ?>
                                                <strong><?php echo safe_htmlspecialchars($nrc['name']); ?></strong>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($nrc['email']): ?>
                                        <a
                                            href="mailto:<?php echo safe_htmlspecialchars($nrc['email']); ?>"><?php echo safe_htmlspecialchars($nrc['email']); ?></a>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($nrc['stakeholder_names']): ?>
                                        <small
                                            class="text-muted"><?php echo safe_htmlspecialchars($nrc['stakeholder_names']); ?></small>
                                        <?php else: ?>
                                        <span
                                            class="text-muted"><?php echo t('admin_no_stakeholders_assigned'); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($nrc['group_names']): ?>
                                        <small
                                            class="text-muted"><?php echo safe_htmlspecialchars($nrc['group_names']); ?></small>
                                        <?php else: ?>
                                        <span
                                            class="text-muted"><?php echo t('admin_no_groups_assigned'); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span
                                            class="badge bg-info"><?php echo $nrc['group_count']; ?></span>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm" role="group">
                                            <a href="reporting_eionet_nrcs_form.php?id=<?php echo $nrc['id_nrc']; ?>"
                                                class="btn btn-outline-primary"
                                                title="<?php echo t('admin_edit'); ?>">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <a href="reporting_eionet_nrcs_delete.php?id=<?php echo $nrc['id_nrc']; ?>"
                                                class="btn btn-outline-danger"
                                                title="<?php echo t('admin_delete'); ?>"
                                                onclick="return confirm('<?php echo t('admin_confirm_delete_nrc'); ?>');">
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
        </div>
    </div>
</div>



<script>
    // Initialize DataTable
    $(document).ready(function() {
        $('#nrcsTable').DataTable({
            "pageLength": 25,
            "order": [
                [0, "asc"]
            ],
            "columnDefs": [{
                "orderable": false,
                "targets": -1
            }]
        });
    });
</script>

<?php require_once 'includes/footer.php'; ?>
