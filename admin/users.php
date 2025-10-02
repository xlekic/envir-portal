<?php
// admin/users.php
$page_title = 'Users';
include 'includes/header.php';
check_role('admin'); // Only admins can see this page

$pdo = get_db_connection();
$users = $pdo->query("SELECT id, username, full_name, email, role FROM users ORDER BY username")->fetchAll();
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3"><?php echo t('admin_user_management'); ?></h1>
    <a href="user_form.php" class="btn btn-primary">
        <i class="bi bi-person-plus-fill me-1"></i> <?php echo t('admin_add_new_user'); ?>
    </a>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th><?php echo t('admin_username'); ?></th>
                        <th><?php echo t('admin_full_name'); ?></th>
                        <th><?php echo t('admin_email'); ?></th>
                        <th><?php echo t('admin_role'); ?></th>
                        <th class="text-end"><?php echo t('admin_actions'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td><strong><?php echo e($user['username']); ?></strong></td>
                        <td><?php echo e($user['full_name']); ?></td>
                        <td><?php echo e($user['email']); ?></td>
                        <td><span class="badge bg-info-subtle border border-info-subtle text-info-emphasis rounded-pill"><?php echo e(ucfirst($user['role'])); ?></span></td>
                        <td class="text-end">
                            <a href="user_form.php?id=<?php echo $user['id']; ?>" class="btn btn-sm btn-outline-primary"><?php echo t('admin_edit'); ?></a>
                            <?php if ($user['id'] != $_SESSION['user_id']): // Can't delete yourself ?>
                            <a href="user_delete.php?id=<?php echo $user['id']; ?>" onclick="return confirm('<?php echo t('admin_are_you_sure_delete_user'); ?>');" class="btn btn-sm btn-outline-danger"><?php echo t('admin_delete'); ?></a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>