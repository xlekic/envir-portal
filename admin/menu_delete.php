<?php
// admin/menu_delete.php
include 'includes/header.php';

$pdo = get_db_connection();
$id = $_GET['id'] ?? null;

if (!$id) {
    header("Location: menus.php");
    exit();
}

// Check if menu exists
$stmt = $pdo->prepare("SELECT name FROM menus WHERE id = ?");
$stmt->execute([$id]);
$menu = $stmt->fetch();

if (!$menu) {
    header("Location: menus.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Begin transaction
        $pdo->beginTransaction();

        // Delete menu items first (cascade will handle translations)
        $stmt1 = $pdo->prepare("DELETE FROM menu_items WHERE menu_id = ?");
        debug_execute($stmt1, [$id]);

        // Delete the menu
        $stmt2 = $pdo->prepare("DELETE FROM menus WHERE id = ?");
        debug_execute($stmt2, [$id]);

        debug_commit($pdo);

        if (!DEBUG_MODE) {
            header("Location: menus.php");
            exit();
        }
    } catch (PDOException $e) {
        debug_rollback($pdo);
        $error = t('admin_error_deleting_menu') . $e->getMessage();
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
	<h1 class="h3">
		<?php echo t('admin_delete_menu'); ?>
	</h1>
	<a href="menus.php"
		class="btn btn-secondary"><?php echo t('admin_back_to_menus'); ?></a>
</div>

<div class="row justify-content-center">
	<div class="col-md-6">
		<div class="card shadow-sm">
			<div class="card-header">
				<h5 class="mb-0">
					<?php echo t('admin_confirm_deletion'); ?>
				</h5>
			</div>
			<div class="card-body">
				<?php if (isset($error)): ?>
				<div class="alert alert-danger">
					<?php echo e($error); ?>
				</div>
				<?php endif; ?>

				<p><?php echo t('admin_are_you_sure_delete_menu'); ?>
					"<strong><?php echo e($menu['name']); ?></strong>"?
				</p>

				<div class="alert alert-warning">
					<strong><?php echo t('admin_warning'); ?>:</strong>
					<?php echo t('admin_warning_cannot_undo'); ?>
				</div>

				<form method="post">
					<div class="d-flex gap-2">
						<button type="submit"
							class="btn btn-danger"><?php echo t('admin_yes_delete_menu'); ?></button>
						<a href="menus.php"
							class="btn btn-secondary"><?php echo t('admin_cancel'); ?></a>
					</div>
				</form>
			</div>
		</div>
	</div>
</div>

<?php include 'includes/footer.php'; ?>