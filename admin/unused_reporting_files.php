<?php
$page_title = 'admin_files_management_overview';
require_once 'includes/header.php';

// Initialize database connection
$pdo = get_db_connection('reporting');

// Get files statistics
$total_files = $pdo->query("SELECT COUNT(*) FROM files_details")->fetchColumn();
$total_content_extractions = $pdo->query("SELECT COUNT(*) FROM files_content")->fetchColumn();
$total_web_links = $pdo->query("SELECT COUNT(*) FROM files_web_links")->fetchColumn();
$total_obligation_mappings = $pdo->query("SELECT COUNT(*) FROM files_obligations")->fetchColumn();

// Get file type breakdown
$file_types_stmt = $pdo->query("
    SELECT 
        COALESCE(file_type, 'Unknown') as file_type,
        COUNT(*) as count
    FROM files_details 
    GROUP BY file_type 
    ORDER BY count DESC 
    LIMIT 10
");
$file_types = $file_types_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get language breakdown for content
$languages_stmt = $pdo->query("
    SELECT 
        language_code,
        COUNT(*) as count
    FROM files_content 
    GROUP BY language_code 
    ORDER BY count DESC
");
$languages = $languages_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent file activity
$recent_files_stmt = $pdo->query("
    SELECT 
        fd.id,
        fd.file_name,
        fd.file_type,
        fd.file_size,
        ot.name as obligation_name,
        COUNT(fc.id) as content_count,
        COUNT(fwl.id) as links_count
    FROM files_details fd
    LEFT JOIN obligations o ON fd.obligation_id = o.id
    LEFT JOIN obligation_translations ot ON o.id = ot.obligation_id AND ot.language_code = 'en'
    LEFT JOIN files_content fc ON fd.id = fc.file_id
    LEFT JOIN files_web_links fwl ON fd.id = fwl.file_id
    GROUP BY fd.id, fd.file_name, fd.file_type, fd.file_size, ot.name
    ORDER BY fd.id DESC 
    LIMIT 10
");
$recent_files = $recent_files_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get top obligations by file count
$top_obligations_stmt = $pdo->query("
    SELECT 
        o.id,
        ot.name as obligation_name,
        COUNT(fd.id) as file_count,
        COUNT(fc.id) as content_count,
        COUNT(fwl.id) as links_count
    FROM obligations o
    LEFT JOIN obligation_translations ot ON o.id = ot.obligation_id AND ot.language_code = 'en'
    LEFT JOIN files_details fd ON o.id = fd.obligation_id
    LEFT JOIN files_content fc ON o.id = fc.obligation_id
    LEFT JOIN files_web_links fwl ON o.id = fwl.obligation_id
    GROUP BY o.id, ot.name
    HAVING COUNT(fd.id) > 0
    ORDER BY file_count DESC 
    LIMIT 8
");
$top_obligations = $top_obligations_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                <h4 class="mb-sm-0"><?php echo t('admin_files_management_overview'); ?></h4>
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="index.php"><?php echo t('admin_dashboard'); ?></a></li>
                        <li class="breadcrumb-item active"><?php echo t('admin_files'); ?></li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <!-- Files Statistics -->
    <div class="row">
        <div class="col-md-3">
            <div class="card text-center border-primary">
                <div class="card-body">
                    <i class="bi bi-file-earmark text-primary" style="font-size: 2.5rem;"></i>
                    <h3 class="mt-2 mb-1"><?php echo number_format($total_files); ?></h3>
                    <p class="text-muted mb-2"><?php echo t('admin_total_files'); ?></p>
                    <a href="reporting_files_details.php" class="btn btn-primary btn-sm"><?php echo t('admin_manage_files'); ?></a>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center border-success">
                <div class="card-body">
                    <i class="bi bi-file-text text-success" style="font-size: 2.5rem;"></i>
                    <h3 class="mt-2 mb-1"><?php echo number_format($total_content_extractions); ?></h3>
                    <p class="text-muted mb-2"><?php echo t('admin_content_extractions'); ?></p>
                    <a href="reporting_files_content.php" class="btn btn-success btn-sm"><?php echo t('admin_manage_content'); ?></a>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center border-info">
                <div class="card-body">
                    <i class="bi bi-link-45deg text-info" style="font-size: 2.5rem;"></i>
                    <h3 class="mt-2 mb-1"><?php echo number_format($total_web_links); ?></h3>
                    <p class="text-muted mb-2"><?php echo t('admin_web_links'); ?></p>
                    <a href="reporting_files_web_links.php" class="btn btn-info btn-sm"><?php echo t('admin_manage_links'); ?></a>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center border-warning">
                <div class="card-body">
                    <i class="bi bi-folder-fill text-warning" style="font-size: 2.5rem;"></i>
                    <h3 class="mt-2 mb-1"><?php echo number_format($total_obligation_mappings); ?></h3>
                    <p class="text-muted mb-2"><?php echo t('admin_obligation_mappings'); ?></p>
                    <a href="reporting_files_obligations.php" class="btn btn-warning btn-sm"><?php echo t('admin_manage_mappings'); ?></a>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0"><?php echo t('admin_quick_actions'); ?></h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="d-grid">
                                <a href="reporting_files_details.php" class="btn btn-outline-primary">
                                    <i class="bi bi-file-plus me-2"></i><?php echo t('admin_add_new_file'); ?>
                                </a>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="d-grid">
                                <a href="reporting_files_content.php" class="btn btn-outline-success">
                                    <i class="bi bi-card-text me-2"></i><?php echo t('admin_extract_content'); ?>
                                </a>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="d-grid">
                                <a href="reporting_files_web_links.php" class="btn btn-outline-info">
                                    <i class="bi bi-link me-2"></i><?php echo t('admin_add_web_link'); ?>
                                </a>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="d-grid">
                                <a href="reporting_files_obligations.php" class="btn btn-outline-warning">
                                    <i class="bi bi-folder-plus me-2"></i><?php echo t('admin_create_mapping'); ?>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- File Types Breakdown -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0"><?php echo t('admin_file_types_breakdown'); ?></h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($file_types)): ?>
                        <?php foreach ($file_types as $type): ?>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div>
                                    <span class="badge bg-secondary me-2"><?php echo strtoupper($type['file_type']); ?></span>
                                </div>
                                <div>
                                    <span class="fw-bold"><?php echo $type['count']; ?></span> files
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted text-center">No file types found</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Language Distribution -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Content Language Distribution</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($languages)): ?>
                        <?php foreach ($languages as $lang): ?>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div>
                                    <span class="badge bg-primary me-2"><?php echo strtoupper($lang['language_code']); ?></span>
                                </div>
                                <div>
                                    <span class="fw-bold"><?php echo $lang['count']; ?></span> extractions
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted text-center">No content extractions found</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Recent Files -->
        <div class="col-md-7">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Recent Files</h5>
                    <a href="reporting_files_details.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body">
                    <?php if (!empty($recent_files)): ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>File Name</th>
                                        <th>Type</th>
                                        <th>Size</th>
                                        <th>Content/Links</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_files as $file): ?>
                                        <tr>
                                            <td>
                                                <div style="max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                                    <strong><?php echo safe_htmlspecialchars($file['file_name']); ?></strong>
                                                    <?php if ($file['obligation_name']): ?>
                                                        <br><small class="text-muted"><?php echo safe_htmlspecialchars($file['obligation_name']); ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <?php if ($file['file_type']): ?>
                                                    <span class="badge bg-secondary"><?php echo strtoupper($file['file_type']); ?></span>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($file['file_size']): ?>
                                                    <small><?php echo number_format($file['file_size']); ?> bytes</small>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="d-flex gap-1">
                                                    <?php if ($file['content_count'] > 0): ?>
                                                        <span class="badge bg-success" title="Content extractions">
                                                            <i class="ri-file-text-line"></i> <?php echo $file['content_count']; ?>
                                                        </span>
                                                    <?php endif; ?>
                                                    <?php if ($file['links_count'] > 0): ?>
                                                        <span class="badge bg-info" title="Web links">
                                                            <i class="ri-links-line"></i> <?php echo $file['links_count']; ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-muted text-center">No files found</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Top Obligations by Files -->
        <div class="col-md-5">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Top Obligations by Files</h5>
                    <a href="reporting_obligations.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body">
                    <?php if (!empty($top_obligations)): ?>
                        <?php foreach ($top_obligations as $obligation): ?>
                            <div class="border-bottom py-2">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1" style="min-width: 0;">
                                        <div style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                            <strong><?php echo safe_htmlspecialchars($obligation['obligation_name'] ?: "Obligation ID: {$obligation['id']}"); ?></strong>
                                        </div>
                                        <div class="d-flex gap-2 mt-1">
                                            <small class="text-primary"><i class="ri-file-3-line"></i> <?php echo $obligation['file_count']; ?> files</small>
                                            <?php if ($obligation['content_count'] > 0): ?>
                                                <small class="text-success"><i class="ri-file-text-line"></i> <?php echo $obligation['content_count']; ?> content</small>
                                            <?php endif; ?>
                                            <?php if ($obligation['links_count'] > 0): ?>
                                                <small class="text-info"><i class="ri-links-line"></i> <?php echo $obligation['links_count']; ?> links</small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted text-center">No obligations with files found</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.card {
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    border: 1px solid rgba(0, 0, 0, 0.125);
}

.card:hover {
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
    transition: box-shadow 0.15s ease-in-out;
}
</style>

<?php require_once 'includes/footer.php'; ?>