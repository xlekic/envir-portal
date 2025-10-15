<?php
$page_title = 'admin_web_links_management';
require_once 'includes/header.php';

// Initialize database connection
$pdo = get_db_connection('reporting');

// Handle form submissions for web links management
if ($_POST) {
    if (isset($_POST['action'])) {
        switch($_POST['action']) {
            case 'create':
                $stmt = $pdo->prepare("INSERT INTO files_web_links (obligation_id, file_id, link_title, link_url, language_code) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([
                    $_POST['obligation_id'],
                    $_POST['file_id'],
                    $_POST['link_title'],
                    $_POST['link_url'],
                    $_POST['language_code']
                ]);
                $success_message = t('admin_web_link_created_successfully');
                break;
                
            case 'update':
                $stmt = $pdo->prepare("UPDATE files_web_links SET obligation_id = ?, file_id = ?, link_title = ?, link_url = ?, language_code = ? WHERE id = ?");
                $stmt->execute([
                    $_POST['obligation_id'],
                    $_POST['file_id'],
                    $_POST['link_title'],
                    $_POST['link_url'],
                    $_POST['language_code'],
                    $_POST['id']
                ]);
                $success_message = t('admin_web_link_updated_successfully');
                break;
                
            case 'delete':
                $stmt = $pdo->prepare("DELETE FROM files_web_links WHERE id = ?");
                $stmt->execute([$_POST['id']]);
                $success_message = t('admin_web_link_deleted_successfully');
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
    $where_clauses[] = "(fwl.link_title ILIKE ? OR fwl.link_url ILIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($obligation_filter) {
    $where_clauses[] = "fwl.obligation_id = ?";
    $params[] = $obligation_filter;
}

if ($language_filter) {
    $where_clauses[] = "fwl.language_code = ?";
    $params[] = $language_filter;
}

$where_sql = $where_clauses ? 'WHERE ' . implode(' AND ', $where_clauses) : '';

$sql = "SELECT 
            fwl.id,
            fwl.obligation_id,
            fwl.file_id,
            fwl.link_title,
            fwl.link_url,
            fwl.language_code,
            ot.name as obligation_name,
            fd.file_name
        FROM files_web_links fwl
        LEFT JOIN obligations o ON fwl.obligation_id = o.id
        LEFT JOIN obligation_translations ot ON o.id = ot.obligation_id AND ot.language_code = 'en'
        LEFT JOIN files_details fd ON fwl.file_id = fd.id
        $where_sql
        ORDER BY fwl.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$web_links = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
$languages_stmt = $pdo->query("SELECT DISTINCT language_code FROM files_web_links ORDER BY language_code");
$languages = $languages_stmt->fetchAll(PDO::FETCH_COLUMN);
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                <h4 class="mb-sm-0"><?php echo t('admin_web_links_management'); ?></h4>
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="index.php"><?php echo t('admin_dashboard'); ?></a></li>
                        <li class="breadcrumb-item"><?php echo t('admin_files'); ?></li>
                        <li class="breadcrumb-item active"><?php echo t('admin_web_links'); ?></li>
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
                <strong><?php echo t('admin_web_links_extraction_title'); ?>:</strong> <?php echo t('admin_web_links_extraction_description'); ?>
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
                        <div class="col-md-4">
                            <label for="search" class="form-label"><?php echo t('admin_search_links'); ?></label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   value="<?php echo safe_htmlspecialchars($search); ?>" 
                                   placeholder="<?php echo t('admin_search_links_placeholder'); ?>">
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

    <!-- Web Links List -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0"><?php echo t('admin_web_links_count', ['count' => count($web_links)]); ?></h5>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#linksModal" onclick="openLinksModal()">
                        <i class="bi bi-plus-lg"></i> <?php echo t('admin_add_new_link'); ?>
                    </button>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover" id="linksTable">
                            <thead>
                                <tr>
                                    <th><?php echo t('admin_id'); ?></th>
                                    <th><?php echo t('admin_title'); ?></th>
                                    <th><?php echo t('admin_url'); ?></th>
                                    <th><?php echo t('admin_obligation'); ?></th>
                                    <th><?php echo t('admin_file'); ?></th>
                                    <th><?php echo t('admin_language'); ?></th>
                                    <th><?php echo t('admin_actions'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($web_links as $link): ?>
                                <tr>
                                    <td><?php echo safe_htmlspecialchars($link['id']); ?></td>
                                    <td>
                                        <div style="max-width: 200px;">
                                            <strong><?php echo safe_htmlspecialchars($link['link_title']); ?></strong>
                                        </div>
                                    </td>
                                    <td>
                                        <div style="max-width: 250px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                            <a href="<?php echo safe_htmlspecialchars($link['link_url']); ?>" target="_blank" class="text-decoration-none">
                                                <?php echo safe_htmlspecialchars($link['link_url']); ?>
                                                <i class="ri-external-link-line ms-1"></i>
                                            </a>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($link['obligation_name']): ?>
                                            <div style="max-width: 150px;">
                                                <strong><?php echo safe_htmlspecialchars($link['obligation_name']); ?></strong>
                                                <br><small class="text-muted">ID: <?php echo $link['obligation_id']; ?></small>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted">ID: <?php echo $link['obligation_id']; ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($link['file_name']): ?>
                                            <small class="text-info"><?php echo safe_htmlspecialchars($link['file_name']); ?></small>
                                            <br><small class="text-muted">File ID: <?php echo $link['file_id']; ?></small>
                                        <?php else: ?>
                                            <span class="text-muted">File ID: <?php echo $link['file_id']; ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary"><?php echo strtoupper($link['language_code']); ?></span>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="<?php echo safe_htmlspecialchars($link['link_url']); ?>" target="_blank" 
                                               class="btn btn-outline-info" title="<?php echo t('admin_visit_link'); ?>">
                                                <i class="bi bi-box-arrow-up-right"></i>
                                            </a>
                                            <button type="button" class="btn btn-outline-primary" 
                                                    onclick="editLink(<?php echo safe_htmlspecialchars(json_encode($link)); ?>)"
                                                    data-bs-toggle="modal" data-bs-target="#linksModal" title="<?php echo t('admin_edit'); ?>">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button type="button" class="btn btn-outline-danger" 
                                                    onclick="deleteLink(<?php echo $link['id']; ?>, '<?php echo safe_htmlspecialchars($link['link_title']); ?>')" title="<?php echo t('admin_delete'); ?>">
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

<!-- Web Links Modal -->
<div class="modal fade" id="linksModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="linksForm" method="POST">
                <div class="modal-header">
                    <h5 class="modal-title" id="linksModalTitle"><?php echo t('admin_add_new_web_link'); ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" id="linksAction" value="create">
                    <input type="hidden" name="id" id="linksId">
                    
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
                                <label for="file_id" class="form-label"><?php echo t('admin_source_file'); ?></label>
                                <select class="form-select" id="file_id" name="file_id">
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
                                        <label for="link_title" class="form-label"><?php echo t('admin_link_title'); ?> <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="link_title" name="link_title" required 
                               placeholder="<?php echo t('admin_link_title_placeholder'); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="link_url" class="form-label"><?php echo t('admin_url'); ?> <span class="text-danger">*</span></label>
                        <input type="url" class="form-control" id="link_url" name="link_url" required 
                               placeholder="https://example.com/resource">
                        <div class="form-text"><?php echo t('admin_url_help'); ?></div>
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
                    
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i>
                        <strong><?php echo t('admin_note'); ?>:</strong> <?php echo t('admin_web_link_note'); ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo t('admin_cancel'); ?></button>
                    <button type="submit" class="btn btn-primary" id="linksSubmitBtn"><?php echo t('admin_create_link'); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Initialize DataTable
$(document).ready(function() {
    $('#linksTable').DataTable({
        "pageLength": 25,
        "order": [[6, "desc"]],
        "columnDefs": [
            { "orderable": false, "targets": -1 }
        ]
    });
});

function openLinksModal() {
    document.getElementById('linksForm').reset();
    document.getElementById('linksAction').value = 'create';
    document.getElementById('linksModalTitle').textContent = '<?php echo t('admin_add_new_web_link'); ?>';
    document.getElementById('linksSubmitBtn').textContent = '<?php echo t('admin_create_link'); ?>';
}

function editLink(link) {
    document.getElementById('linksAction').value = 'update';
    document.getElementById('linksModalTitle').textContent = '<?php echo t('admin_edit_web_link'); ?>';
    document.getElementById('linksSubmitBtn').textContent = '<?php echo t('admin_update_link'); ?>';
    
    document.getElementById('linksId').value = link.id;
    document.getElementById('obligation_id').value = link.obligation_id || '';
    document.getElementById('file_id').value = link.file_id || '';
    document.getElementById('link_title').value = link.link_title || '';
    document.getElementById('link_url').value = link.link_url || '';
    document.getElementById('language_code').value = link.language_code || 'en';
}

function deleteLink(id, title) {
    if (confirm(`<?php echo t('admin_confirm_delete_web_link'); ?>

"${title}"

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