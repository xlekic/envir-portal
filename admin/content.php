<?php
// admin/content.php
$page_title = 'Content';
include 'includes/header.php';

$pdo = get_db_connection();

// Base query
$sql = "
    SELECT 
        ci.id, 
        cit.title, 
        u.username AS author_name, 
        ct.name AS type_name, 
        ci.status, 
        ci.published_at,
        ci.updated_at
    FROM content_items ci
    LEFT JOIN content_item_translations cit ON ci.id = cit.content_item_id AND cit.language_code = :lang
    LEFT JOIN users u ON ci.author_id = u.id
    LEFT JOIN content_types ct ON ci.content_type_id = ct.id
";

// Filtering logic
$where_clauses = [];
$params = ['lang' => DEFAULT_LANGUAGE];

if (!empty($_GET['status'])) {
    $where_clauses[] = "ci.status = :status";
    $params['status'] = $_GET['status'];
}

if (!empty($where_clauses)) {
    $sql .= " WHERE " . implode(" AND ", $where_clauses);
}

$sql .= " ORDER BY ci.updated_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$content_items = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3"><?php echo t('admin_content_items'); ?></h1>
    <a href="content_form.php" class="btn btn-primary"><?php echo t('admin_add_new_content'); ?></a>
</div>

<div class="card">
    <div class="card-body">
        <table class="table table-striped table-hover">
            <thead class="table-light">
                <tr>
                    <th><?php echo t('admin_title'); ?></th>
                    <th><?php echo t('admin_author'); ?></th>
                    <th><?php echo t('admin_content_type'); ?></th>
                    <th><?php echo t('admin_status'); ?></th>
                    <th><?php echo t('admin_last_updated'); ?></th>
                    <th><?php echo t('admin_actions'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if ($content_items): ?>
                    <?php foreach ($content_items as $item): ?>
                        <tr>
                            <td><?php echo e($item['title'] ?? t('admin_no_title_in_language') . ' ' . DEFAULT_LANGUAGE); ?></td>
                            <td><?php echo e($item['author_name']); ?></td>
                            <td><?php echo e($item['type_name']); ?></td>
                            <td><span class="badge bg-<?php echo $item['status'] == 'published' ? 'success' : 'secondary'; ?>"><?php echo t('admin_status_' . $item['status'], ucfirst($item['status'])); ?></span></td>
                            <td><?php echo date('M d, Y H:i', strtotime($item['updated_at'])); ?></td>
                            <td>
                                <a href="content_form.php?id=<?php echo $item['id']; ?>" class="btn btn-sm btn-outline-primary"><?php echo t('admin_edit'); ?></a>
                                <a href="content_delete.php?id=<?php echo $item['id']; ?>" onclick="return confirm('<?php echo t('admin_delete_confirmation'); ?>');" class="btn btn-sm btn-outline-danger"><?php echo t('admin_delete'); ?></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center"><?php echo t('admin_no_content_items_found'); ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>