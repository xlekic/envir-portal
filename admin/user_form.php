<?php
// admin/user_form.php
include 'includes/header.php';
check_role('admin');

// --- PHP logic remains the same ---
$pdo = get_db_connection();
$id = $_GET['id'] ?? null;
$is_editing = $id !== null;
$page_title = $is_editing ? t('admin_edit_user_title') : t('admin_add_new_user_title');
$user = ['username' => '', 'full_name' => '', 'email' => '', 'role' => 'author'];
if ($is_editing) {
    $stmt = $pdo->prepare("SELECT username, full_name, email, role FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ... (form processing logic is unchanged)
    $username = $_POST['username'];
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $role = $_POST['role'];
    $password = $_POST['password'];

    try {
        if ($is_editing) {
            if (!empty($password)) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $sql = "UPDATE users SET username=?, full_name=?, email=?, role=?, password_hash=? WHERE id=?";
                $pdo->prepare($sql)->execute([$username, $full_name, $email, $role, $hash, $id]);
            } else {
                $sql = "UPDATE users SET username=?, full_name=?, email=?, role=? WHERE id=?";
                $pdo->prepare($sql)->execute([$username, $full_name, $email, $role, $id]);
            }
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $sql = "INSERT INTO users (username, full_name, email, role, password_hash) VALUES (?, ?, ?, ?, ?)";
            $pdo->prepare($sql)->execute([$username, $full_name, $email, $role, $hash]);
        }
        header("Location: users.php");
        exit();
    } catch (PDOException $e) {
        die("Error: " . $e->getMessage());
    }
}
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3"><?php echo e($page_title); ?></h1>
    <a href="users.php" class="btn btn-secondary"><?php echo t('admin_back_to_list'); ?></a>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <form class="needs-validation" action="user_form.php<?php echo $is_editing ? '?id='.$id : ''; ?>" method="post" novalidate>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="username" class="form-label"><?php echo t('admin_username'); ?></label>
                    <input type="text" class="form-control" id="username" name="username" value="<?php echo e($user['username']); ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="full_name" class="form-label"><?php echo t('admin_full_name'); ?></label>
                    <input type="text" class="form-control" id="full_name" name="full_name" value="<?php echo e($user['full_name']); ?>">
                </div>
            </div>
            <div class="mb-3">
                <label for="email" class="form-label"><?php echo t('admin_email'); ?></label>
                <input type="email" class="form-control" id="email" name="email" value="<?php echo e($user['email']); ?>" required>
            </div>
             <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="password" class="form-label"><?php echo t('admin_password'); ?></label>
                    <input type="password" class="form-control" id="password" name="password" <?php echo !$is_editing ? 'required' : ''; ?>>
                    <?php if ($is_editing): ?><div class="form-text"><?php echo t('admin_leave_blank_password'); ?></div><?php endif; ?>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="role" class="form-label"><?php echo t('admin_role'); ?></label>
                    <select class="form-select" id="role" name="role" required>
                        <option value="author" <?php echo ($user['role'] == 'author') ? 'selected' : ''; ?>><?php echo t('admin_author'); ?></option>
                        <option value="editor" <?php echo ($user['role'] == 'editor') ? 'selected' : ''; ?>><?php echo t('admin_editor'); ?></option>
                        <option value="admin" <?php echo ($user['role'] == 'admin') ? 'selected' : ''; ?>><?php echo t('admin_admin'); ?></option>
                    </select>
                </div>
            </div>
            <hr class="my-4">
            <button type="submit" class="btn btn-primary"><?php echo t('admin_save_user'); ?></button>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>