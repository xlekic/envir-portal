<?php
$page_title = 'admin_file_obligation_mappings';
require_once 'includes/header.php';

// Initialize database connection
$pdo = get_db_connection('reporting');

// Handle form submissions for files obligations management
if ($_POST) {
    if (isset($_POST['action'])) {
        switch($_POST['action']) {
            case 'create':
                $stmt = $pdo->prepare("INSERT INTO files_obligations (id_rod, folder_name, path) VALUES (?, ?, ?)");
                $stmt->execute([
                    $_POST['id_rod'],
                    $_POST['folder_name'],
                    $_POST['path']
                ]);
                $success_message = t('admin_file_obligation_mapping_created_successfully');
                break;
                
            case 'update':
                $stmt = $pdo->prepare("UPDATE files_obligations SET id_rod = ?, folder_name = ?, path = ? WHERE id = ?");
                $stmt->execute([
                    $_POST['id_rod'],
                    $_POST['folder_name'],
                    $_POST['path'],
                    $_POST['id']
                ]);
                $success_message = t('admin_file_obligation_mapping_updated_successfully');
                break;
                
            case 'delete':
                $stmt = $pdo->prepare("DELETE FROM files_obligations WHERE id = ?");
                $stmt->execute([$_POST['id']]);
                $success_message = t('admin_file_obligation_mapping_deleted_successfully');
                break;
        }
    }
}

// Get search and filter parameters
$search = $_GET['search'] ?? '';
$rod_filter = $_GET['rod_id'] ?? '';

// Build query with search and filters
$where_clauses = [];
$params = [];

if ($search) {
    $where_clauses[] = "(fo.folder_name ILIKE ? OR fo.path ILIKE ? OR fo.id_rod ILIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($rod_filter) {
    $where_clauses[] = "fo.id_rod = ?";
    $params[] = $rod_filter;
}

$where_sql = $where_clauses ? 'WHERE ' . implode(' AND ', $where_clauses) : '';

$sql = "SELECT 
            fo.id,
            fo.id_rod,
            fo.folder_name,
            fo.path,
            ot.name as obligation_name,
            o.id as obligation_id,
            COUNT(fd.id) as file_count
        FROM files_obligations fo
        LEFT JOIN obligations o ON CAST(fo.id_rod AS INTEGER) = o.id_rod
        LEFT JOIN obligation_translations ot ON o.id = ot.obligation_id AND ot.language_code = 'en'
        LEFT JOIN files_details fd ON fd.obligation_id = o.id
        $where_sql
        GROUP BY fo.id, fo.id_rod, fo.folder_name, fo.path, ot.name, o.id
        ORDER BY fo.folder_name";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$file_obligations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get unique ROD IDs for filter
$rod_ids_stmt = $pdo->query("SELECT DISTINCT id_rod FROM files_obligations ORDER BY id_rod");
$rod_ids = $rod_ids_stmt->fetchAll(PDO::FETCH_COLUMN);
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                <h4 class="mb-sm-0"><?php echo t('admin_file_obligation_mappings'); ?></h4>
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="index.php"><?php echo t('admin_dashboard'); ?></a></li>
                        <li class="breadcrumb-item"><?php echo t('admin_files'); ?></li>
                        <li class="breadcrumb-item active"><?php echo t('admin_obligation_mappings'); ?></li>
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

    <!-- Info Card -->
    <div class="row">
        <div class="col-12">
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i>
                <strong><?php echo t('admin_file_obligation_mappings_title'); ?>:</strong> <?php echo t('admin_file_obligation_mappings_description'); ?>
            </div>
        </div>
    </div>

    <!-- Search and Filter Form -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0"><?php echo t('admin_search_filter'); ?></h5>
                </div>
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-6">
                            <label for="search" class="form-label"><?php echo t('admin_search'); ?></label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   value="<?php echo safe_htmlspecialchars($search); ?>" 
                                   placeholder="<?php echo t('admin_search_mappings_placeholder'); ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="rod_id" class="form-label"><?php echo t('admin_rod_id'); ?></label>
                            <select class="form-select" id="rod_id" name="rod_id">
                                <option value=""><?php echo t('admin_all_rod_ids'); ?></option>
                                <?php foreach ($rod_ids as $rod_id): ?>
                                    <option value="<?php echo $rod_id; ?>" <?php echo $rod_filter === $rod_id ? 'selected' : ''; ?>>
                                        <?php echo safe_htmlspecialchars($rod_id); ?>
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

    <!-- File Obligations List -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0"><?php echo t('admin_file_obligation_mappings_count', ['count' => count($file_obligations)]); ?></h5>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#obligationModal" onclick="openObligationModal()">
                        <i class="bi bi-plus-lg"></i> <?php echo t('admin_add_new_mapping'); ?>
                    </button>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover" id="obligationsTable">
                            <thead>
                                <tr>
                                    <th><?php echo t('admin_id'); ?></th>
                                    <th><?php echo t('admin_rod_id'); ?></th>
                                    <th><?php echo t('admin_obligation_name'); ?></th>
                                    <th><?php echo t('admin_folder_name'); ?></th>
                                    <th><?php echo t('admin_path'); ?></th>
                                    <th><?php echo t('admin_file_count'); ?></th>
                                    <th><?php echo t('admin_actions'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($file_obligations as $obligation): ?>
                                <tr>
                                    <td><?php echo safe_htmlspecialchars($obligation['id']); ?></td>
                                    <td>
                                        <span class="badge bg-primary"><?php echo safe_htmlspecialchars($obligation['id_rod']); ?></span>
                                    </td>
                                    <td>
                                        <?php if ($obligation['obligation_name']): ?>
                                            <strong><?php echo safe_htmlspecialchars($obligation['obligation_name']); ?></strong>
                                            <br><small class="text-muted">DB ID: <?php echo $obligation['obligation_id']; ?></small>
                                        <?php else: ?>
                                            <span class="text-muted"><?php echo t('admin_no_matching_obligation'); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <code><?php echo safe_htmlspecialchars($obligation['folder_name']); ?></code>
                                    </td>
                                    <td>
                                        <div style="max-width: 250px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                            <small class="text-muted"><?php echo safe_htmlspecialchars($obligation['path']); ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($obligation['file_count'] > 0): ?>
                                            <span class="badge bg-success"><?php echo $obligation['file_count']; ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">0</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-primary" 
                                                    onclick="editObligation(<?php echo safe_htmlspecialchars(json_encode($obligation)); ?>)"
                                                    data-bs-toggle="modal" data-bs-target="#obligationModal" title="<?php echo t('admin_edit'); ?>">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button type="button" class="btn btn-outline-danger" 
                                                    onclick="deleteObligation(<?php echo $obligation['id']; ?>, '<?php echo safe_htmlspecialchars($obligation['folder_name']); ?>', '<?php echo safe_htmlspecialchars($obligation['id_rod']); ?>')" title="<?php echo t('admin_delete'); ?>">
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

<!-- File Obligation Modal -->
<div class="modal fade" id="obligationModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="obligationForm" method="POST">
                <div class="modal-header">
                    <h5 class="modal-title" id="obligationModalTitle"><?php echo t('admin_add_new_file_obligation_mapping'); ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" id="obligationAction" value="create">
                    <input type="hidden" name="id" id="obligationId">
                    
                    <div class="mb-3">
                        <label for="id_rod" class="form-label"><?php echo t('admin_rod_id'); ?> <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="id_rod" name="id_rod" required 
                               placeholder="<?php echo t('admin_rod_id_placeholder'); ?>">
                        <div class="form-text"><?php echo t('admin_rod_id_help'); ?></div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="folder_name" class="form-label"><?php echo t('admin_folder_name'); ?> <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="folder_name" name="folder_name" required 
                               placeholder="<?php echo t('admin_folder_name_placeholder'); ?>">
                        <div class="form-text"><?php echo t('admin_folder_name_help'); ?></div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="path" class="form-label"><?php echo t('admin_path'); ?> <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="path" name="path" required 
                               placeholder="<?php echo t('admin_path_placeholder'); ?>">
                        <div class="form-text"><?php echo t('admin_path_help'); ?></div>
                    </div>
                    
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle"></i>
                        <strong><?php echo t('admin_note'); ?>:</strong> <?php echo t('admin_file_obligation_mapping_note'); ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo t('admin_cancel'); ?></button>
                    <button type="submit" class="btn btn-primary" id="obligationSubmitBtn"><?php echo t('admin_create_mapping'); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Initialize DataTable
$(document).ready(function() {
    $('#obligationsTable').DataTable({
        "pageLength": 25,
        "order": [[3, "asc"]],
        "columnDefs": [
            { "orderable": false, "targets": -1 }
        ]
    });
});

function openObligationModal() {
    document.getElementById('obligationForm').reset();
    document.getElementById('obligationAction').value = 'create';
    document.getElementById('obligationModalTitle').textContent = '<?php echo t('admin_add_new_file_obligation_mapping'); ?>';
    document.getElementById('obligationSubmitBtn').textContent = '<?php echo t('admin_create_mapping'); ?>';
}

function editObligation(obligation) {
    document.getElementById('obligationAction').value = 'update';
    document.getElementById('obligationModalTitle').textContent = '<?php echo t('admin_edit_file_obligation_mapping'); ?>';
    document.getElementById('obligationSubmitBtn').textContent = '<?php echo t('admin_update_mapping'); ?>';
    
    document.getElementById('obligationId').value = obligation.id;
    document.getElementById('id_rod').value = obligation.id_rod || '';
    document.getElementById('folder_name').value = obligation.folder_name || '';
    document.getElementById('path').value = obligation.path || '';
}

function deleteObligation(id, folderName, rodId) {
    if (confirm(`<?php echo t('admin_confirm_delete_mapping'); ?>

<?php echo t('admin_rod_id'); ?>: ${rodId}
<?php echo t('admin_folder'); ?>: ${folderName}

<?php echo t('admin_action_cannot_be_undone'); ?>`)) {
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