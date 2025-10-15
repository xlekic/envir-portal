<?php
$page_title = 'admin_file_details_management';
require_once 'includes/header.php';

// Get specific obligation info if filtering by ID
$specific_obligation = null;
if ($specific_obligation_id) {
    $stmt = $pdo->prepare("
        SELECT o.id, ot.name
        FROM obligations o
        LEFT JOIN obligation_translations ot ON o.id = ot.obligation_id AND ot.language_code = 'en'
        WHERE o.id = ?
    ");
    $stmt->execute([$specific_obligation_id]);
    $specific_obligation = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($specific_obligation) {
        $page_title = t('admin_files_for_obligation') . ': ' . ($specific_obligation['name'] ?: "ID: {$specific_obligation['id']}");
    }
}

// Initialize database connection
$pdo = get_db_connection('reporting');

// Handle form submissions for file details management
if ($_POST) {
    if (isset($_POST['action'])) {
        switch($_POST['action']) {
            case 'create':
                $stmt = $pdo->prepare("INSERT INTO files_details (obligation_id, file_name, subfolder, file_type, file_path, file_size) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $_POST['obligation_id'],
                    $_POST['file_name'],
                    $_POST['subfolder'],
                    $_POST['file_type'],
                    $_POST['file_path'],
                    $_POST['file_size']
                                ]);
                $success_message = t('admin_file_details_created_successfully');
                break;
                
            case 'update':
                $stmt = $pdo->prepare("UPDATE files_details SET obligation_id = ?, file_name = ?, subfolder = ?, file_type = ?, file_path = ?, file_size = ? WHERE id = ?");
                $stmt->execute([
                    $_POST['obligation_id'],
                    $_POST['file_name'],
                    $_POST['subfolder'],
                    $_POST['file_type'],
                    $_POST['file_path'],
                    $_POST['file_size'],
                    $_POST['id']
                ]);
                $success_message = t('admin_file_details_updated_successfully');
                break;
                
            case 'delete':
                $stmt = $pdo->prepare("DELETE FROM files_details WHERE id = ?");
                $stmt->execute([$_POST['id']]);
                $success_message = t('admin_file_details_deleted_successfully');
                break;
        }
    }
}

// Get search and filter parameters
$search = $_GET['search'] ?? '';
$obligation_filter = $_GET['obligation'] ?? '';
$file_type_filter = $_GET['file_type'] ?? '';

// Check for ?id= parameter (specific obligation view)
$specific_obligation_id = $_GET['id'] ?? null;
if ($specific_obligation_id && !$obligation_filter) {
    $obligation_filter = $specific_obligation_id;
}

// Build query with search and filters
$where_clauses = [];
$params = [];

if ($search) {
    $where_clauses[] = "(fd.file_name ILIKE ? OR fd.file_path ILIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($obligation_filter) {
    $where_clauses[] = "fd.obligation_id = ?";
    $params[] = $obligation_filter;
}

if ($file_type_filter) {
    $where_clauses[] = "fd.file_type = ?";
    $params[] = $file_type_filter;
}

$where_sql = $where_clauses ? 'WHERE ' . implode(' AND ', $where_clauses) : '';

$sql = "SELECT 
            fd.id,
            fd.obligation_id,
            fd.file_name,
            fd.subfolder,
            fd.file_type,
            fd.file_path,
            fd.file_size,
            ot.name as obligation_name,
            COUNT(fc.id) as content_count,
            COUNT(fwl.id) as links_count
        FROM files_details fd
        LEFT JOIN obligations o ON fd.obligation_id = o.id
        LEFT JOIN obligation_translations ot ON o.id = ot.obligation_id AND ot.language_code = 'en'
        LEFT JOIN files_content fc ON fd.id = fc.file_id
        LEFT JOIN files_web_links fwl ON fd.id = fwl.file_id
        $where_sql
        GROUP BY fd.id, fd.obligation_id, fd.file_name, fd.subfolder, fd.file_type, fd.file_path, fd.file_size, ot.name
        ORDER BY fd.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$file_details = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get available obligations for dropdown
$obligations_stmt = $pdo->query("
    SELECT o.id, ot.name 
    FROM obligations o
    LEFT JOIN obligation_translations ot ON o.id = ot.obligation_id AND ot.language_code = 'en'
    ORDER BY ot.name
");
$obligations = $obligations_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get unique file types
$file_types_stmt = $pdo->query("SELECT DISTINCT file_type FROM files_details WHERE file_type IS NOT NULL ORDER BY file_type");
$file_types = $file_types_stmt->fetchAll(PDO::FETCH_COLUMN);
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                <h4 class="mb-sm-0">
                    <?php if ($specific_obligation): ?>
                        <?php echo t('admin_files_for_obligation'); ?>: <?php echo safe_htmlspecialchars($specific_obligation['name'] ?: "ID: {$specific_obligation['id']}"); ?>
                    <?php else: ?>
                        <?php echo t('admin_file_details_management'); ?>
                    <?php endif; ?>
                </h4>
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="index.php"><?php echo t('admin_dashboard'); ?></a></li>
                        <li class="breadcrumb-item"><a href="reporting_files.php"><?php echo t('admin_files'); ?></a></li>
                        <?php if ($specific_obligation): ?>
                            <li class="breadcrumb-item"><a href="reporting_files_details.php"><?php echo t('admin_details'); ?></a></li>
                            <li class="breadcrumb-item active"><?php echo safe_htmlspecialchars($specific_obligation['name'] ?: "ID: {$specific_obligation['id']}"); ?></li>
                        <?php else: ?>
                            <li class="breadcrumb-item active"><?php echo t('admin_details'); ?></li>
                        <?php endif; ?>
                    </ol>
                </div>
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

    <!-- Search and Filter Form -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0"><?php echo t('admin_search_filter'); ?></h5>
                </div>
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <label for="search" class="form-label"><?php echo t('admin_search_files'); ?></label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   value="<?php echo safe_htmlspecialchars($search); ?>" 
                                   placeholder="<?php echo t('admin_search_by_file_name_path'); ?>...">
                        </div>
                        <div class="col-md-3">
                            <label for="obligation" class="form-label"><?php echo t('admin_obligation'); ?></label>
                            <select class="form-select" id="obligation" name="obligation">
                                <option value=""><?php echo t('admin_all_obligations'); ?></option>
                                <?php foreach ($obligations as $obligation): ?>
                                    <option value="<?php echo $obligation['id']; ?>" <?php echo $obligation_filter == $obligation['id'] ? 'selected' : ''; ?>>
                                        <?php echo safe_htmlspecialchars($obligation['name'] ?: "ID: {$obligation['id']}"); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="file_type" class="form-label"><?php echo t('admin_file_type'); ?></label>
                            <select class="form-select" id="file_type" name="file_type">
                                <option value=""><?php echo t('admin_all_types'); ?></option>
                                <?php foreach ($file_types as $type): ?>
                                    <option value="<?php echo $type; ?>" <?php echo $file_type_filter === $type ? 'selected' : ''; ?>>
                                        <?php echo strtoupper($type); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary"><?php echo t('admin_search'); ?></button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- File Details Stats -->
    <div class="row">
        <div class="col-12">
            <div class="card mb-4">
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-md-3">
                            <div class="d-flex align-items-center justify-content-center">
                                <i class="bi bi-file-earmark text-primary" style="font-size: 2rem;"></i>
                                <div class="ms-2">
                                    <h4 class="mb-0"><?php echo count($file_details); ?></h4>
                                    <small class="text-muted"><?php echo t('admin_total_files'); ?></small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="d-flex align-items-center justify-content-center">
                                <i class="bi bi-file-text text-success" style="font-size: 2rem;"></i>
                                <div class="ms-2">
                                    <h4 class="mb-0"><?php echo array_sum(array_column($file_details, 'content_count')); ?></h4>
                                    <small class="text-muted"><?php echo t('admin_content_extractions'); ?></small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="d-flex align-items-center justify-content-center">
                                <i class="bi bi-link-45deg text-info" style="font-size: 2rem;"></i>
                                <div class="ms-2">
                                    <h4 class="mb-0"><?php echo array_sum(array_column($file_details, 'links_count')); ?></h4>
                                    <small class="text-muted"><?php echo t('admin_web_links'); ?></small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="d-flex align-items-center justify-content-center">
                                <i class="bi bi-folder-fill text-warning" style="font-size: 2rem;"></i>
                                <div class="ms-2">
                                    <h4 class="mb-0"><?php echo array_sum(array_column($file_details, 'file_size')); ?></h4>
                                    <small class="text-muted"><?php echo t('admin_total_size_bytes'); ?></small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- File Details List -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0"><?php echo t('admin_file_details'); ?> (<?php echo count($file_details); ?>)</h5>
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
                                    <th><?php echo t('admin_obligation'); ?></th>
                                    <th><?php echo t('admin_type'); ?></th>
                                    <th><?php echo t('admin_size'); ?></th>
                                    <th><?php echo t('admin_subfolder'); ?></th>
                                    <th><?php echo t('admin_content_links'); ?></th>
                                    <th><?php echo t('admin_actions'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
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
                                        <?php if ($detail['obligation_name']): ?>
                                            <strong><?php echo safe_htmlspecialchars($detail['obligation_name']); ?></strong>
                                            <br><small class="text-muted">ID: <?php echo $detail['obligation_id']; ?></small>
                                        <?php else: ?>
                                            <span class="text-muted">ID: <?php echo $detail['obligation_id']; ?></span>
                                        <?php endif; ?>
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
                                            <button type="button" class="btn btn-outline-primary" 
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
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="obligation_id" class="form-label"><?php echo t('admin_obligation'); ?></label>
                                <select class="form-select" id="obligation_id" name="obligation_id">
                                    <option value=""><?php echo t('admin_select_obligation'); ?></option>
                                    <?php foreach ($obligations as $obligation): ?>
                                        <option value="<?php echo $obligation['id']; ?>">
                                            <?php echo safe_htmlspecialchars($obligation['name'] ?: "ID: {$obligation['id']}"); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="file_name" class="form-label"><?php echo t('admin_file_name'); ?> <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="file_name" name="file_name" required 
                                       placeholder="<?php echo t('admin_enter_file_name'); ?>...">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="file_type" class="form-label"><?php echo t('admin_file_type'); ?></label>
                                <input type="text" class="form-control" id="file_type" name="file_type" 
                                       placeholder="<?php echo t('admin_file_type_placeholder'); ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="file_size" class="form-label"><?php echo t('admin_file_size_bytes'); ?></label>
                                <input type="number" class="form-control" id="file_size" name="file_size" 
                                       placeholder="<?php echo t('admin_file_size_placeholder'); ?>">
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="file_path" class="form-label"><?php echo t('admin_file_path'); ?></label>
                        <input type="text" class="form-control" id="file_path" name="file_path" 
                               placeholder="<?php echo t('admin_file_path_placeholder'); ?>">
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="subfolder" class="form-label"><?php echo t('admin_subfolder'); ?></label>
                                <input type="text" class="form-control" id="subfolder" name="subfolder" 
                                       placeholder="<?php echo t('admin_subfolder_placeholder'); ?>">
                            </div>
                        </div>
                        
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
        "order": [[7, "desc"]],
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

    // Pre-select obligation if in specific obligation view
    <?php if ($specific_obligation_id): ?>
    document.getElementById('obligation_id').value = '<?php echo $specific_obligation_id; ?>';
    <?php endif; ?>
}

function editDetails(detail) {
    document.getElementById('detailsAction').value = 'update';
    document.getElementById('detailsModalTitle').textContent = '<?php echo t('admin_edit_file_details'); ?>';
    document.getElementById('detailsSubmitBtn').textContent = '<?php echo t('admin_update_file_details'); ?>';
    
    document.getElementById('detailsId').value = detail.id;
    document.getElementById('obligation_id').value = detail.obligation_id || '';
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
