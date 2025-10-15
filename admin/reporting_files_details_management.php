<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include necessary files for database connection BEFORE any logic
require_once 'config.php';
require_once 'database.php';

// Check if obligation ID is provided BEFORE including header (same as reporting_obligation_form.php)
$obligation_id = $_GET['id'] ?? null;
if (!$obligation_id || !is_numeric($obligation_id)) {
    header('Location: reporting_obligations.php?error=' . urlencode('Obligation ID is required'));
    exit;
}

// Get obligation details using the SAME logic as reporting_obligation_form.php
$pdo = get_db_connection('reporting');

// Get obligation with translations for all 4 languages (same query as reporting_obligation_form.php)
$stmt = $pdo->prepare("
    SELECT o.*,
           ot_en.name as name_en, ot_en.description_rod as description_en,
           ot_bs.name as name_bs, ot_bs.description_rod as description_bs,
           ot_hr.name as name_hr, ot_hr.description_rod as description_hr,
           ot_sr.name as name_sr, ot_sr.description_rod as description_sr
    FROM obligations o
    LEFT JOIN obligation_translations ot_en ON o.id = ot_en.obligation_id AND ot_en.language_code = 'en'
    LEFT JOIN obligation_translations ot_bs ON o.id = ot_bs.obligation_id AND ot_bs.language_code = 'bs'
    LEFT JOIN obligation_translations ot_hr ON o.id = ot_hr.obligation_id AND ot_hr.language_code = 'hr'
    LEFT JOIN obligation_translations ot_sr ON o.id = ot_sr.obligation_id AND ot_sr.language_code = 'sr'
    WHERE o.id = ?
");
$stmt->execute([$obligation_id]);
$obligation = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$obligation) {
    header('Location: reporting_obligations.php?error=' . urlencode('Obligation not found'));
    exit;
}

$page_title = 'admin_file_management_for_obligation';
require_once 'includes/header.php';

// Debug output (after header is included)
echo "<!-- DEBUG: Obligation ID = {$obligation_id} -->";
echo "<!-- DEBUG: PDO connection = " . ($pdo ? 'OK' : 'FAILED') . " -->";
echo "<!-- DEBUG: Obligation query result = FOUND -->";
echo "<!-- DEBUG: Obligation ROD = {$obligation['id_rod']} -->";

// Update page title
$page_title = t('admin_file_management_for') . ': ' . ($obligation['name_en'] ?: "ID: {$obligation['id']}");

// Handle form submissions for file details management
if ($_POST) {
    if (isset($_POST['action'])) {
        switch($_POST['action']) {
            case 'create':
                $stmt = $pdo->prepare("INSERT INTO files_details (obligation_id, file_name, subfolder, file_type, file_path, file_size) VALUES (?, ?, ?, ?, ?, ?)");
                debug_execute($stmt, [
                    $obligation_id, // Always use the current obligation ID
                    $_POST['file_name'],
                    $_POST['subfolder'],
                    $_POST['file_type'],
                    $_POST['file_path'],
                    $_POST['file_size']
                    ]);
                $success_message = t('admin_file_details_created_successfully');
                break;

            case 'update':
                $stmt = $pdo->prepare("UPDATE files_details SET file_name = ?, subfolder = ?, file_type = ?, file_path = ?, file_size = ? WHERE id = ? AND obligation_id = ?");
                debug_execute($stmt, [
                    $_POST['file_name'],
                    $_POST['subfolder'],
                    $_POST['file_type'],
                    $_POST['file_path'],
                    $_POST['file_size'],
                    $_POST['id'],
                    $obligation_id // Ensure we only update files for this obligation
                ]);
                $success_message = t('admin_file_details_updated_successfully');
                break;

            case 'delete':
                $stmt = $pdo->prepare("DELETE FROM files_details WHERE id = ? AND obligation_id = ?");
                debug_execute($stmt, [$_POST['id'], $obligation_id]);
                $success_message = t('admin_file_details_deleted_successfully');
                break;
        }
    }
}

// Get search and filter parameters
$search = $_GET['search'] ?? '';
$file_type_filter = $_GET['file_type'] ?? '';

// Use the SAME logic as reporting_obligation_form.php for finding files
// First find the files_obligations record that matches this obligation's ROD
$stmt = $pdo->prepare("SELECT * FROM files_obligations WHERE id_rod = CAST(? AS VARCHAR)");
$stmt->execute([$obligation['id_rod']]);
$files_obligation = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$files_obligation) {
    // No files_obligations record found for this obligation
    $file_details = [];
    $file_types = [];
} else {
    // Use the files_obligations.id as the obligation_id for files_details queries
    $files_obligation_id = $files_obligation['id'];

    // Build query with search and filters using the SAME logic as reporting_obligation_form.php
    $where_clauses = ["fd.obligation_id = ?"];
    $params = [$files_obligation_id];

    if ($search) {
        $where_clauses[] = "(fd.file_name ILIKE ? OR fd.file_path ILIKE ? OR fd.subfolder ILIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    if ($file_type_filter) {
        $where_clauses[] = "fd.file_type = ?";
        $params[] = $file_type_filter;
    }

    $where_sql = 'WHERE ' . implode(' AND ', $where_clauses);

    $sql = "SELECT
                fd.id,
                fd.obligation_id,
                fd.file_name,
                fd.subfolder,
                fd.file_type,
                fd.file_path,
                fd.file_size,
                fo.folder_name,
                COUNT(fc.id) as content_count,
                COUNT(fwl.id) as links_count
            FROM files_details fd
            LEFT JOIN files_obligations fo ON fd.obligation_id = fo.id
            LEFT JOIN files_content fc ON fd.id = fc.file_id
            LEFT JOIN files_web_links fwl ON fd.id = fwl.file_id
            $where_sql
            GROUP BY fd.id, fd.obligation_id, fd.file_name, fd.subfolder, fd.file_type, fd.file_path, fd.file_size, fo.folder_name
            ORDER BY fd.id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $file_details = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get unique file types for this obligation
    $file_types_stmt = $pdo->prepare("SELECT DISTINCT file_type FROM files_details WHERE file_type IS NOT NULL AND obligation_id = ? ORDER BY file_type");
    $file_types_stmt->execute([$files_obligation_id]);
    $file_types = $file_types_stmt->fetchAll(PDO::FETCH_COLUMN);
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="mb-0"><?php echo t('admin_file_management_for'); ?>: <?php echo safe_htmlspecialchars($obligation['name_en'] ?: "ID: {$obligation['id']}"); ?></h4>
                <a href="reporting_obligation_form.php?id=<?php echo $obligation_id; ?>" class="btn btn-outline-primary">
                    <i class="bi bi-arrow-left me-1"></i><?php echo t('admin_back_to_obligation'); ?>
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



    <!-- File Details List -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0"><?php echo t('admin_files_for_obligation'); ?> (<?php echo count($file_details); ?>)</h5>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#detailsModal" onclick="openDetailsModal()">
                        <i class="bi bi-plus-lg"></i> <?php echo t('admin_add_new_file'); ?>
                    </button>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover" id="detailsTable">
                            <thead>
                                <tr>
                                    <th><?php echo t('admin_id'); ?></th>
                                    <th><?php echo t('admin_file_name'); ?></th>
                                    <th><?php echo t('admin_type'); ?></th>
                                    <th><?php echo t('admin_size'); ?></th>
                                    <th><?php echo t('admin_subfolder'); ?></th>
                                    <th><?php echo t('admin_content_links'); ?></th>
                                    <th><?php echo t('admin_actions'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($file_details)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4">
                                        <i class="bi bi-file-earmark-x text-muted" style="font-size: 3rem;"></i>
                                        <h6 class="mt-3 text-muted"><?php echo t('admin_no_files_found'); ?></h6>
                                        <p class="text-muted"><?php echo t('admin_no_files_for_obligation'); ?></p>
                                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#detailsModal" onclick="openDetailsModal()">
                                            <i class="bi bi-plus-lg me-1"></i><?php echo t('admin_add_first_file'); ?>
                                        </button>
                                    </td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach ($file_details as $detail): ?>
                                    <tr>
                                        <td><?php echo safe_htmlspecialchars($detail['id']); ?></td>
                                        <td>
                                            <div>
                                                <strong><?php echo safe_htmlspecialchars($detail['file_name']); ?></strong>
                                                <?php if ($detail['file_path']): ?>
                                                    <br><small class="text-muted"><?php echo safe_htmlspecialchars($detail['file_path']); ?></small>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($detail['file_type']): ?>
                                                <span class="badge bg-secondary"><?php echo strtoupper($detail['file_type']); ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($detail['file_size']): ?>
                                                <small class="text-muted"><?php echo number_format($detail['file_size']); ?> bytes</small>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($detail['subfolder']): ?>
                                                <small class="text-info"><?php echo safe_htmlspecialchars($detail['subfolder']); ?></small>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="d-flex gap-2">
                                                <?php if ($detail['content_count'] > 0): ?>
                                                    <span class="badge bg-success" title="<?php echo t('admin_content_extractions'); ?>">
                                                        <i class="bi bi-file-text"></i> <?php echo $detail['content_count']; ?>
                                                    </span>
                                                <?php endif; ?>
                                                <?php if ($detail['links_count'] > 0): ?>
                                                    <span class="badge bg-info" title="<?php echo t('admin_web_links'); ?>">
                                                        <i class="bi bi-link-45deg"></i> <?php echo $detail['links_count']; ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <?php
                                                // Determine the file path to use
                                                $file_path = null;
                                                if (!empty($detail['file_path']) && trim($detail['file_path']) !== '') {
                                                    // Use the stored file_path if available
                                                    $file_path = $detail['file_path'];
                                                } elseif (!empty($detail['file_name'])) {
                                                    // Construct path with "Data Flows" prefix using the same folder structure as files with file_path not null
                                                    $folder_path = !empty($detail['folder_name']) ? $detail['folder_name'] : '';
                                                    $subfolder_path = !empty($detail['subfolder']) ? '/' . $detail['subfolder'] : '';
                                                    $file_path = 'Data Flows/' . $folder_path . $subfolder_path . '/' . $detail['file_name'];
                                                }

                                                // Always show the button if we have a file_name (which means we can construct a path)
                                                if (!empty($detail['file_name'])): ?>
                                                    <a href="<?php echo safe_htmlspecialchars($file_path); ?>" target="_blank" class="btn btn-outline-primary" title="<?php echo t('admin_open_file'); ?>">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted" title="<?php echo t('admin_no_file_path_available'); ?>">
                                                        <i class="bi bi-eye-slash"></i>
                                                    </span>
                                                <?php endif; ?>
                                                <button type="button" class="btn btn-outline-secondary"
                                                        onclick="editDetails(<?php echo safe_htmlspecialchars(json_encode($detail)); ?>)"
                                                        data-bs-toggle="modal" data-bs-target="#detailsModal" title="<?php echo t('admin_edit'); ?>">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button type="button" class="btn btn-outline-danger"
                                                        onclick="deleteDetails(<?php echo $detail['id']; ?>, '<?php echo safe_htmlspecialchars($detail['file_name']); ?>')" title="<?php echo t('admin_delete'); ?>">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- File Details Modal -->
<div class="modal fade" id="detailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="detailsForm" method="POST">
                <div class="modal-header">
                    <h5 class="modal-title" id="detailsModalTitle"><?php echo t('admin_add_new_file_details'); ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" id="detailsAction" value="create">
                    <input type="hidden" name="id" id="detailsId">

                    <!-- Obligation is fixed for this management page -->
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i>
                        <strong><?php echo t('admin_managing_files_for'); ?>:</strong> <?php echo safe_htmlspecialchars($obligation['name_en'] ?: "ID: {$obligation['id']}"); ?>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="file_name" class="form-label"><?php echo t('admin_file_name'); ?> <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="file_name" name="file_name" required
                                       placeholder="<?php echo t('admin_enter_file_name'); ?>...">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="file_type" class="form-label"><?php echo t('admin_file_type'); ?></label>
                                <input type="text" class="form-control" id="file_type" name="file_type"
                                       placeholder="<?php echo t('admin_file_type_placeholder'); ?>">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="file_size" class="form-label"><?php echo t('admin_file_size_bytes'); ?></label>
                                <input type="number" class="form-control" id="file_size" name="file_size"
                                       placeholder="<?php echo t('admin_file_size_placeholder'); ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="subfolder" class="form-label"><?php echo t('admin_subfolder'); ?></label>
                                <input type="text" class="form-control" id="subfolder" name="subfolder"
                                       placeholder="<?php echo t('admin_subfolder_placeholder'); ?>">
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="file_path" class="form-label"><?php echo t('admin_file_path'); ?></label>
                        <input type="text" class="form-control" id="file_path" name="file_path"
                               placeholder="<?php echo t('admin_file_path_placeholder'); ?>">
                        <div class="form-text"><?php echo t('admin_file_path_help'); ?></div>
                    </div>

                    
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo t('admin_cancel'); ?></button>
                    <button type="submit" class="btn btn-primary" id="detailsSubmitBtn"><?php echo t('admin_create_file_details'); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Initialize DataTable
$(document).ready(function() {
    $('#detailsTable').DataTable({
        "pageLength": 25,
        "order": [[5, "desc"]],
        "columnDefs": [
            { "orderable": false, "targets": -1 }
        ]
    });
});

function openDetailsModal() {
    document.getElementById('detailsForm').reset();
    document.getElementById('detailsAction').value = 'create';
    document.getElementById('detailsModalTitle').textContent = '<?php echo t('admin_add_new_file_details'); ?>';
    document.getElementById('detailsSubmitBtn').textContent = '<?php echo t('admin_create_file_details'); ?>';
}

function editDetails(detail) {
    document.getElementById('detailsAction').value = 'update';
    document.getElementById('detailsModalTitle').textContent = '<?php echo t('admin_edit_file_details'); ?>';
    document.getElementById('detailsSubmitBtn').textContent = '<?php echo t('admin_update_file_details'); ?>';

    document.getElementById('detailsId').value = detail.id;
    document.getElementById('file_name').value = detail.file_name || '';
    document.getElementById('file_type').value = detail.file_type || '';
    document.getElementById('file_size').value = detail.file_size || '';
    document.getElementById('file_path').value = detail.file_path || '';
    document.getElementById('subfolder').value = detail.subfolder || '';

    
}

function deleteDetails(id, fileName) {
    if (confirm(`<?php echo t('admin_confirm_delete_file'); ?> "${fileName}"?\n\n<?php echo t('admin_delete_file_warning'); ?>\n<?php echo t('admin_action_cannot_be_undone'); ?>`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.style.display = 'none';

        const actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'delete';

        const idInput = document.createElement('input');
        idInput.type = 'hidden';
        idInput.name = 'id';
        idInput.value = id;

        form.appendChild(actionInput);
        form.appendChild(idInput);
        document.body.appendChild(form);
        form.submit();
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>
