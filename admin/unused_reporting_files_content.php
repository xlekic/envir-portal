<?php
$page_title = 'admin_file_content_management';
require_once 'includes/header.php';

// Initialize database connection
$pdo = get_db_connection('reporting');

// Handle form submissions for file content management
if ($_POST) {
    if (isset($_POST['action'])) {
        switch($_POST['action']) {
            case 'create':
                $stmt = $pdo->prepare("INSERT INTO files_content (obligation_id, file_id, content, language_code) VALUES (?, ?, ?, ?)");
                $stmt->execute([
                    $_POST['obligation_id'],
                    $_POST['file_id'],
                    $_POST['content'],
                    $_POST['language_code']
                ]);
                $success_message = t('admin_file_content_created_successfully');
                break;
                
            case 'update':
                $stmt = $pdo->prepare("UPDATE files_content SET obligation_id = ?, file_id = ?, content = ?, language_code = ? WHERE id = ?");
                $stmt->execute([
                    $_POST['obligation_id'],
                    $_POST['file_id'],
                    $_POST['content'],
                    $_POST['language_code'],
                    $_POST['id']
                ]);
                $success_message = t('admin_file_content_updated_successfully');
                break;
                
            case 'delete':
                $stmt = $pdo->prepare("DELETE FROM files_content WHERE id = ?");
                $stmt->execute([$_POST['id']]);
                $success_message = t('admin_file_content_deleted_successfully');
                break;
        }
    }
}

// Get search and filter parameters
$search = $_GET['search'] ?? '';
$obligation_filter = $_GET['obligation'] ?? '';
$language_filter = $_GET['language'] ?? '';

// Build query with search and filters
$where_clauses = [];
$params = [];

if ($search) {
    $where_clauses[] = "fc.content ILIKE ?";
    $params[] = "%$search%";
}

if ($obligation_filter) {
    $where_clauses[] = "fc.obligation_id = ?";
    $params[] = $obligation_filter;
}

if ($language_filter) {
    $where_clauses[] = "fc.language_code = ?";
    $params[] = $language_filter;
}

$where_sql = $where_clauses ? 'WHERE ' . implode(' AND ', $where_clauses) : '';

$sql = "SELECT 
            fc.id,
            fc.obligation_id,
            fc.file_id,
            fc.content,
            fc.language_code,
            ot.name as obligation_name,
            fd.file_name,
            LENGTH(fc.content) as content_length
        FROM files_content fc
        LEFT JOIN obligations o ON fc.obligation_id = o.id
        LEFT JOIN obligation_translations ot ON o.id = ot.obligation_id AND ot.language_code = 'en'
        LEFT JOIN files_details fd ON fc.file_id = fd.id
        $where_sql
        ORDER BY fc.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$file_contents = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get available obligations for dropdown
$obligations_stmt = $pdo->query("
    SELECT o.id, ot.name 
    FROM obligations o
    LEFT JOIN obligation_translations ot ON o.id = ot.obligation_id AND ot.language_code = 'en'
    ORDER BY ot.name
");
$obligations = $obligations_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get available files for dropdown
$files_stmt = $pdo->query("
    SELECT id, file_name, file_path 
    FROM files_details 
    ORDER BY file_name
");
$files = $files_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get unique languages
$languages_stmt = $pdo->query("SELECT DISTINCT language_code FROM files_content ORDER BY language_code");
$languages = $languages_stmt->fetchAll(PDO::FETCH_COLUMN);
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                <h4 class="mb-sm-0"><?php echo t('admin_file_content_management'); ?></h4>
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="index.php"><?php echo t('admin_dashboard'); ?></a></li>
                        <li class="breadcrumb-item"><?php echo t('admin_files'); ?></li>
                        <li class="breadcrumb-item active"><?php echo t('admin_content'); ?></li>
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
                            <label for="search" class="form-label"><?php echo t('admin_search_content'); ?></label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   value="<?php echo safe_htmlspecialchars($search); ?>" 
                                   placeholder="<?php echo t('admin_search_content_placeholder'); ?>">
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
                            <label for="language" class="form-label"><?php echo t('admin_language'); ?></label>
                            <select class="form-select" id="language" name="language">
                                <option value=""><?php echo t('admin_all_languages'); ?></option>
                                <?php foreach ($languages as $lang): ?>
                                    <option value="<?php echo $lang; ?>" <?php echo $language_filter === $lang ? 'selected' : ''; ?>>
                                        <?php echo strtoupper($lang); ?>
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

    <!-- File Contents List -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0"><?php echo t('admin_file_contents_count', ['count' => count($file_contents)]); ?></h5>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#contentModal" onclick="openContentModal()">
                        <i class="bi bi-plus-lg"></i> <?php echo t('admin_add_new_content'); ?>
                    </button>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover" id="contentsTable">
                            <thead>
                                <tr>
                                    <th><?php echo t('admin_id'); ?></th>
                                    <th><?php echo t('admin_obligation'); ?></th>
                                    <th><?php echo t('admin_file_name'); ?></th>
                                    <th><?php echo t('admin_language'); ?></th>
                                    <th><?php echo t('admin_content_preview'); ?></th>
                                    <th><?php echo t('admin_size'); ?></th>
                                    <th><?php echo t('admin_actions'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($file_contents as $content): ?>
                                <tr>
                                    <td><?php echo safe_htmlspecialchars($content['id']); ?></td>
                                    <td>
                                        <?php if ($content['obligation_name']): ?>
                                            <strong><?php echo safe_htmlspecialchars($content['obligation_name']); ?></strong>
                                            <br><small class="text-muted">ID: <?php echo $content['obligation_id']; ?></small>
                                        <?php else: ?>
                                            <span class="text-muted">ID: <?php echo $content['obligation_id']; ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($content['file_name']): ?>
                                            <small class="text-info"><?php echo safe_htmlspecialchars($content['file_name']); ?></small>
                                            <br><small class="text-muted">File ID: <?php echo $content['file_id']; ?></small>
                                        <?php else: ?>
                                            <span class="text-muted">File ID: <?php echo $content['file_id']; ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary"><?php echo strtoupper($content['language_code']); ?></span>
                                    </td>
                                    <td>
                                        <div style="max-width: 300px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                            <?php echo safe_htmlspecialchars(substr($content['content'], 0, 150)); ?>
                                            <?php if (strlen($content['content']) > 150): ?>...<?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <small class="text-muted"><?php echo number_format($content['content_length']); ?> chars</small>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-info" 
                                                    onclick="viewContent(<?php echo safe_htmlspecialchars(json_encode($content)); ?>)"
                                                    data-bs-toggle="modal" data-bs-target="#viewModal" title="<?php echo t('admin_view_content'); ?>">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                            <button type="button" class="btn btn-outline-primary" 
                                                    onclick="editContent(<?php echo safe_htmlspecialchars(json_encode($content)); ?>)"
                                                    data-bs-toggle="modal" data-bs-target="#contentModal" title="<?php echo t('admin_edit'); ?>">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button type="button" class="btn btn-outline-danger" 
                                                    onclick="deleteContent(<?php echo $content['id']; ?>, 'content from <?php echo safe_htmlspecialchars($content['file_name'] ?: 'file ID ' . $content['file_id']); ?>')" title="<?php echo t('admin_delete'); ?>">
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

<!-- Content Modal -->
<div class="modal fade" id="contentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="contentForm" method="POST">
                <div class="modal-header">
                    <h5 class="modal-title" id="contentModalTitle"><?php echo t('admin_add_new_file_content'); ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" id="contentAction" value="create">
                    <input type="hidden" name="id" id="contentId">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="obligation_id" class="form-label"><?php echo t('admin_obligation'); ?> <span class="text-danger">*</span></label>
                                <select class="form-select" id="obligation_id" name="obligation_id" required>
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
                                <label for="file_id" class="form-label"><?php echo t('admin_file'); ?> <span class="text-danger">*</span></label>
                                <select class="form-select" id="file_id" name="file_id" required>
                                    <option value=""><?php echo t('admin_select_file'); ?></option>
                                    <?php foreach ($files as $file): ?>
                                        <option value="<?php echo $file['id']; ?>">
                                            <?php echo safe_htmlspecialchars($file['file_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="language_code" class="form-label"><?php echo t('admin_language'); ?> <span class="text-danger">*</span></label>
                        <select class="form-select" id="language_code" name="language_code" required>
                            <option value="en"><?php echo t('admin_english'); ?> (EN)</option>
                            <option value="ba"><?php echo t('admin_bosnian'); ?> (BA)</option>
                            <option value="hr"><?php echo t('admin_croatian'); ?> (HR)</option>
                            <option value="sr"><?php echo t('admin_serbian'); ?> (SR)</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="content" class="form-label"><?php echo t('admin_content'); ?> <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="content" name="content" rows="10" required 
                                  placeholder="<?php echo t('admin_content_placeholder'); ?>"></textarea>
                        <div class="form-text"><?php echo t('admin_content_help'); ?></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo t('admin_cancel'); ?></button>
                    <button type="submit" class="btn btn-primary" id="contentSubmitBtn"><?php echo t('admin_create_content'); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Content Modal -->
<div class="modal fade" id="viewModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><?php echo t('admin_view_file_content'); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong><?php echo t('admin_obligation'); ?>:</strong> <span id="viewObligation"></span>
                    </div>
                    <div class="col-md-6">
                        <strong><?php echo t('admin_file'); ?>:</strong> <span id="viewFile"></span>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong><?php echo t('admin_language'); ?>:</strong> <span id="viewLanguage"></span>
                    </div>
                    <div class="col-md-6">
                        <strong><?php echo t('admin_extracted'); ?>:</strong> <span id="viewExtracted"></span>
                    </div>
                </div>
                <div class="mb-3">
                    <strong><?php echo t('admin_content'); ?>:</strong>
                    <div class="border rounded p-3 mt-2" style="max-height: 400px; overflow-y: auto; background-color: #f8f9fa;">
                        <pre id="viewContent" style="white-space: pre-wrap; font-family: inherit;"></pre>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo t('admin_close'); ?></button>
            </div>
        </div>
    </div>
</div>

<script>
// Initialize DataTable
$(document).ready(function() {
    $('#contentsTable').DataTable({
        "pageLength": 25,
        "order": [[6, "desc"]],
        "columnDefs": [
            { "orderable": false, "targets": -1 }
        ]
    });
});

function openContentModal() {
    document.getElementById('contentForm').reset();
    document.getElementById('contentAction').value = 'create';
    document.getElementById('contentModalTitle').textContent = '<?php echo t('admin_add_new_file_content'); ?>';
    document.getElementById('contentSubmitBtn').textContent = '<?php echo t('admin_create_content'); ?>';
}

function editContent(content) {
    document.getElementById('contentAction').value = 'update';
    document.getElementById('contentModalTitle').textContent = '<?php echo t('admin_edit_file_content'); ?>';
    document.getElementById('contentSubmitBtn').textContent = '<?php echo t('admin_update_content'); ?>';
    
    document.getElementById('contentId').value = content.id;
    document.getElementById('obligation_id').value = content.obligation_id || '';
    document.getElementById('file_id').value = content.file_id || '';
    document.getElementById('language_code').value = content.language_code || 'en';
    document.getElementById('content').value = content.content || '';
}

function viewContent(content) {
    document.getElementById('viewObligation').textContent = content.obligation_name || `ID: ${content.obligation_id}`;
    document.getElementById('viewFile').textContent = content.file_name || `File ID: ${content.file_id}`;
    document.getElementById('viewLanguage').textContent = content.language_code.toUpperCase();
    document.getElementById('viewContent').textContent = content.content || 'No content available';
}

function deleteContent(id, description) {
    if (confirm(`<?php echo t('admin_confirm_delete_content'); ?>

${description}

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