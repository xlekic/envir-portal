<?php
// admin/index.php
$page_title = 'Dashboard';
include 'includes/header.php';

// --- PHP logic remains the same ---
$pdo = get_db_connection();
$total_content = $pdo->query("SELECT COUNT(*) FROM content_items")->fetchColumn();
$published_content = $pdo->query("SELECT COUNT(*) FROM content_items WHERE status = 'published'")->fetchColumn();
$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_media = $pdo->query("SELECT COUNT(*) FROM media")->fetchColumn();

$stmt = $pdo->query("
    SELECT ci.id, cit.title, u.username, ci.updated_at
    FROM content_items ci
    JOIN content_item_translations cit ON ci.id = cit.content_item_id
    JOIN users u ON ci.author_id = u.id
    WHERE cit.language_code = '" . DEFAULT_LANGUAGE . "'
    ORDER BY ci.updated_at DESC
    LIMIT 5
");
$recent_content = $stmt->fetchAll();

// Get reporting statistics
$reporting_pdo = get_reporting_db_connection();
$total_obligations = $reporting_pdo->query("SELECT COUNT(*) FROM obligations")->fetchColumn();
$total_stakeholders = $reporting_pdo->query("SELECT COUNT(*) FROM stakeholders")->fetchColumn();
$total_topics = $reporting_pdo->query("SELECT COUNT(*) FROM topics")->fetchColumn();
// $total_visualizations = $reporting_pdo->query("SELECT COUNT(*) FROM obligation_visualizations WHERE is_active = true")->fetchColumn();



// Get EIONET organizational statistics
$total_eionet_groups = $reporting_pdo->query("SELECT COUNT(*) FROM eionet_groups")->fetchColumn();
$total_eionet_nrcs = $reporting_pdo->query("SELECT COUNT(*) FROM eionet_nrcs")->fetchColumn();

?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3"><?php echo t('admin_dashboard', 'Dashboard'); ?></h1>
</div>

<!-- CMS Statistics -->
<div class="mb-4">
    <h5 class="text-muted mb-3"><i class="bi bi-layout-text-window-reverse me-2"></i><?php echo t('admin_content_management'); ?></h5>
    <div class="row g-4">
        <div class="col-md-6 col-xl-3">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h5 class="card-title text-muted"><?php echo t('admin_total_content_items'); ?></h5>
                    <p class="card-text fs-2 fw-bold"><?php echo $total_content; ?></p>
                    <a href="content.php" class="stretched-link"><?php echo t('admin_view_all'); ?></a>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h5 class="card-title text-muted"><?php echo t('admin_published_items'); ?></h5>
                    <p class="card-text fs-2 fw-bold"><?php echo $published_content; ?></p>
                    <a href="content.php?status=published" class="stretched-link"><?php echo t('admin_view_published'); ?></a>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h5 class="card-title text-muted"><?php echo t('admin_media_library'); ?></h5>
                    <p class="card-text fs-2 fw-bold"><?php echo $total_media; ?></p>
                    <a href="media.php" class="stretched-link"><?php echo t('admin_manage_media'); ?></a>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h5 class="card-title text-muted"><?php echo t('admin_users'); ?></h5>
                    <p class="card-text fs-2 fw-bold"><?php echo $total_users; ?></p>
                    <?php if (get_user_role() === 'admin'): ?>
                        <a href="users.php" class="stretched-link"><?php echo t('admin_manage_users'); ?></a>
                    <?php else: ?>
                        <span class="text-muted"><?php echo t('admin_admin_access'); ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Reporting Statistics -->
<div class="mb-4">
    <h5 class="text-muted mb-3"><i class="bi bi-clipboard-data me-2"></i><?php echo t('admin_environmental_reporting'); ?></h5>
    <div class="row g-4">
        <div class="col-md-6 col-xl-3">
            <div class="card shadow-sm border-primary">
                <div class="card-body">
                    <h5 class="card-title text-muted"><?php echo t('admin_obligations'); ?></h5>
                    <p class="card-text fs-2 fw-bold text-primary"><?php echo $total_obligations; ?></p>
                    <a href="reporting_obligations.php" class="stretched-link"><?php echo t('admin_manage_obligations'); ?></a>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="card shadow-sm border-success">
                <div class="card-body">
                    <h5 class="card-title text-muted"><?php echo t('admin_stakeholders'); ?></h5>
                    <p class="card-text fs-2 fw-bold text-success"><?php echo $total_stakeholders; ?></p>
                    <a href="reporting_stakeholders.php" class="stretched-link"><?php echo t('admin_manage_stakeholders'); ?></a>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="card shadow-sm border-info">
                <div class="card-body">
                    <h5 class="card-title text-muted"><?php echo t('admin_topics'); ?></h5>
                    <p class="card-text fs-2 fw-bold text-info"><?php echo $total_topics; ?></p>
                    <a href="reporting_topics.php" class="stretched-link"><?php echo t('admin_manage_topics'); ?></a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- EIONET Organizational Statistics -->
<div class="mb-4">
    <h5 class="text-muted mb-3"><i class="bi bi-globe-americas me-2"></i><?php echo t('admin_eionet_organization'); ?></h5>
    <div class="row g-4">
        <div class="col-md-6 col-xl-3">
            <div class="card shadow-sm border-primary">
                <div class="card-body">
                    <h5 class="card-title text-muted"><?php echo t('admin_working_groups'); ?></h5>
                    <p class="card-text fs-2 fw-bold text-primary"><?php echo $total_eionet_groups; ?></p>
                    <a href="reporting_eionet_groups.php" class="stretched-link"><?php echo t('admin_manage_groups'); ?></a>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="card shadow-sm border-success">
                <div class="card-body">
                    <h5 class="card-title text-muted"><?php echo t('admin_national_reference_centers'); ?></h5>
                    <p class="card-text fs-2 fw-bold text-success"><?php echo $total_eionet_nrcs; ?></p>
                    <a href="reporting_eionet_nrcs.php" class="stretched-link"><?php echo t('admin_manage_nrcs'); ?></a>
                </div>
            </div>
        </div>
    </div>
</div>






    

<div class="card shadow-sm mt-4">
    <div class="card-header">
        <h5 class="mb-0"><?php echo t('admin_recently_updated_content'); ?></h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th><?php echo t('admin_title'); ?></th>
                        <th><?php echo t('admin_author'); ?></th>
                        <th><?php echo t('admin_last_updated'); ?></th>
                        <th><?php echo t('admin_actions'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($recent_content): ?>
                        <?php foreach ($recent_content as $item): ?>
                            <tr>
                                <td><?php echo e($item['title']); ?></td>
                                <td><?php echo e($item['username']); ?></td>
                                <td><?php echo date('M d, Y H:i', strtotime($item['updated_at'])); ?></td>
                                <td>
                                    <a href="content_form.php?id=<?php echo $item['id']; ?>" class="btn btn-sm btn-outline-primary"><?php echo t('admin_edit'); ?></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="text-center"><?php echo t('admin_no_content_found'); ?></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>