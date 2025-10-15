<?php
// admin/reporting_frequencies.php
$page_title = 'admin_frequencies_management';
require_once 'includes/header.php';

// Initialize variables
$frequencies = [];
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

// Get frequencies with their translations
try {
    $pdo = get_db_connection('reporting');

    $sql = "SELECT f.id,
                   f.slug,
                   COALESCE(ft_current.name, ft_en.name, f.slug) as name,
                   COUNT(o.id) as obligation_count
            FROM frequencies f
            LEFT JOIN frequency_translations ft_current ON f.id = ft_current.frequency_id AND ft_current.language_code = :current_lang
            LEFT JOIN frequency_translations ft_en ON f.id = ft_en.frequency_id AND ft_en.language_code = 'en'
            LEFT JOIN frequency_translations ft_ba ON f.id = ft_ba.frequency_id AND ft_ba.language_code = 'ba'
            LEFT JOIN obligations o ON f.id = o.frequency_id
            WHERE 1=1";

    $params = ['current_lang' => $current_lang];

    // Add search filter
    if (!empty($search)) {
        $sql .= " AND (f.slug ILIKE :search OR COALESCE(ft_current.name, ft_en.name, f.slug) ILIKE :search)";
        $params['search'] = "%$search%";
    }

    $sql .= " GROUP BY f.id, f.slug, ft_current.name, ft_en.name, ft_ba.name
              ORDER BY f.id ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $frequencies = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error_message = 'Database error: ' . $e->getMessage();
}

?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3"><?php echo t($page_title); ?></h1>
                <a href="reporting_frequency_form.php" class="btn btn-primary">
                    <i
			class="bi bi-plus-circle me-1"></i>
                    <?php echo t('admin_add_frequency'); ?>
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

            <!-- Search Section -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3" id="searchForm">
                        <div class="col-md-6">
                            <label for="search"
                                class="form-label"><?php echo t('admin_search_frequencies'); ?></label>
                            <input type="text" class="form-control" id="search" name="search"
                                placeholder="<?php echo t('admin_search_by_name'); ?>"
                                value="<?php echo safe_htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <button type="submit" class="btn btn-outline-secondary me-2">
                                <i class="bi bi-search"></i>
                                <?php echo t('admin_filter'); ?>
                            </button>
                            <a href="reporting_frequencies.php" class="btn btn-outline-secondary">
                                <i class="bi bi-x-circle"></i>
                                <?php echo t('admin_clear'); ?>
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <?php if (empty($frequencies)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-clock text-muted" style="font-size: 3rem;"></i>
                        <h5 class="mt-3 text-muted">
                            <?php echo t('admin_no_frequencies_found'); ?>
                        </h5>
                        <p class="text-muted">
                            <?php if (!empty($search)): ?>
                            <?php echo t('admin_try_adjusting_search_criteria'); ?>
                            <a
                                href="reporting_frequencies.php"><?php echo t('admin_view_all_frequencies'); ?></a>.
                            <?php else: ?>
                            <a href="reporting_frequency_form.php"
                                class="btn btn-primary"><?php echo t('admin_add_first_frequency'); ?></a>
                            <?php endif; ?>
                        </p>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover" id="frequenciesTable">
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
                                <?php foreach ($frequencies as $frequency): ?>
                                <tr>
                                    <td><?php echo $frequency['id']; ?>
                                    </td>
                                    <td>
                                        <strong><?php echo safe_htmlspecialchars($frequency['name']); ?></strong>
                                    </td>
                                    <td>
                                        <?php if ($frequency['obligation_count'] > 0): ?>
                                        <span
                                            class="badge bg-success"><?php echo $frequency['obligation_count']; ?>
                                            <?php echo t('admin_obligation_count'); ?></span>
                                        <?php else: ?>
                                        <span
                                            class="badge bg-warning"><?php echo t('admin_unused'); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="reporting_frequency_form.php?id=<?php echo $frequency['id']; ?>"
                                                class="btn btn-outline-primary"
                                                title="<?php echo t('admin_edit'); ?>">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <?php if ($frequency['obligation_count'] > 0): ?>
                                            <button type="button" class="btn btn-outline-secondary" disabled
                                                title="<?php echo t('admin_cannot_delete_used_in_obligations'); ?>">
                                                <i class="bi bi-lock"></i>
                                            </button>
                                            <?php else: ?>
                                            <button type="button" class="btn btn-outline-danger"
                                                onclick="deleteFrequency(<?php echo $frequency['id']; ?>, '<?php echo safe_htmlspecialchars($frequency['name'] ?: $frequency['slug'], ENT_QUOTES); ?>')"
                                                title="<?php echo t('admin_delete'); ?>">
                                                <i class="bi bi-trash"></i>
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
<div class="modal fade" id="deleteFrequencyModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <?php echo t('admin_confirm_delete'); ?>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p><?php echo t('admin_confirm_delete_frequency_message'); ?>
                    <strong id="frequencyName"></strong>?</p>
                <p class="text-danger"><i class="bi bi-exclamation-triangle"></i>
                    <?php echo t('admin_action_cannot_be_undone'); ?>
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary"
                    data-bs-dismiss="modal"><?php echo t('admin_cancel'); ?></button>
                <a href="#" id="confirmDeleteBtn"
                    class="btn btn-danger"><?php echo t('admin_delete_frequency'); ?></a>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Auto-submit form when search input changes
        document.getElementById('search').addEventListener('input', function() {
            // Debounce the search to avoid too many requests
            clearTimeout(this.searchTimeout);
            this.searchTimeout = setTimeout(() => {
                document.getElementById('searchForm').submit();
            }, 500);
        });

        // Initialize DataTable
        $('#frequenciesTable').DataTable({
            order: [
                [0, 'asc']
            ], // Sort by ID
            pageLength: 25,
            responsive: true,
            language: {
                search: "<?php echo t('admin_search_frequencies_label'); ?>:",
                lengthMenu: "<?php echo t('admin_show_frequencies_per_page'); ?>",
                info: "<?php echo t('admin_showing_frequencies_info'); ?>",
                emptyTable: "<?php echo t('admin_no_frequencies_found'); ?>",
                zeroRecords: "<?php echo t('admin_no_matching_frequencies'); ?>"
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

    function deleteFrequency(id, name) {
        document.getElementById('frequencyName').textContent = name;
        document.getElementById('confirmDeleteBtn').href = 'reporting_frequency_delete.php?id=' + id;

        const modal = new bootstrap.Modal(document.getElementById('deleteFrequencyModal'));
        modal.show();
    }
</script>

<?php include 'includes/footer.php'; ?>