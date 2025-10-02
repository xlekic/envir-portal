<?php
// admin/menu_form.php
include 'includes/header.php';

$pdo = get_db_connection();
$id = $_GET['id'] ?? null;
$is_editing = $id !== null;
$page_title = $is_editing ? t('admin_edit_menu_title') : t('admin_add_new_menu_title');
$menu = ['name' => '', 'slug' => ''];

if ($is_editing) {
    $stmt = $pdo->prepare("SELECT * FROM menus WHERE id = ?");
    $stmt->execute([$id]);
    $menu = $stmt->fetch();
    if (!$menu) {
        header("Location: menus.php");
        exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $slug = trim($_POST['slug']);

    // Basic validation
    if (empty($name) || empty($slug)) {
        $error = t('admin_name_slug_required');
    } else {
        try {
            if ($is_editing) {
                // Check if slug is unique (excluding current menu)
                $stmt = $pdo->prepare("SELECT id FROM menus WHERE slug = ? AND id != ?");
                $stmt->execute([$slug, $id]);
                if ($stmt->fetch()) {
                    $error = t('admin_menu_slug_exists');
                } else {
                    $sql = "UPDATE menus SET name = ?, slug = ? WHERE id = ?";
                    $stmt = $pdo->prepare($sql);
                    debug_execute($stmt, [$name, $slug, $id]);
                    if (!DEBUG_MODE) {
                        header("Location: menus.php");
                        exit();
                    }
                }
            } else {
                // Check if slug is unique for new menu
                $stmt = $pdo->prepare("SELECT id FROM menus WHERE slug = ?");
                $stmt->execute([$slug]);
                if ($stmt->fetch()) {
                    $error = t('admin_menu_slug_exists');
                } else {
                    $sql = "INSERT INTO menus (name, slug) VALUES (?, ?)";
                    $stmt = $pdo->prepare($sql);
                    debug_execute($stmt, [$name, $slug]);
                    if (!DEBUG_MODE) {
                        header("Location: menus.php");
                        exit();
                    }
                }
            }
        } catch (PDOException $e) {
            $error = t('admin_database_error') . ": " . $e->getMessage();
        }
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
	<h1 class="h3"><?php echo e($page_title); ?></h1>
	<a href="menus.php"
		class="btn btn-secondary"><?php echo t('admin_back_to_menus'); ?></a>
</div>

<div class="row justify-content-center">
	<div class="col-md-6">
		<div class="card shadow-sm">
			<div class="card-header">
				<h5 class="mb-0"><?php echo e($page_title); ?></h5>
			</div>
			<div class="card-body">
				<?php if (isset($error)): ?>
				<div class="alert alert-danger">
					<?php echo e($error); ?></div>
				<?php endif; ?>

				<form
					action="menu_form.php<?php echo $is_editing ? '?id=' . $id : ''; ?>"
					method="post">
					<div class="mb-3">
						<label for="name"
							class="form-label"><?php echo t('admin_menu_name'); ?></label>
						<input type="text" class="form-control" id="name" name="name"
							value="<?php echo e($menu['name']); ?>"
							required>
						<div class="form-text">
							<?php echo t('admin_display_name_menu'); ?>
						</div>
					</div>

					<div class="mb-3">
						<label for="slug"
							class="form-label"><?php echo t('admin_menu_slug_label'); ?></label>
						<input type="text" class="form-control" id="slug" name="slug"
							value="<?php echo e($menu['slug']); ?>"
							required pattern="[a-z0-9\-_]+"
							title="Only lowercase letters, numbers, hyphens, and underscores allowed">
						<div class="form-text">
							<?php echo t('admin_unique_identifier_menu'); ?>
						</div>
					</div>

					<div class="d-flex gap-2">
						<button type="submit" class="btn btn-primary">
							<?php echo $is_editing ? t('admin_update_menu') : t('admin_create_menu'); ?>
						</button>
						<?php if ($is_editing): ?>
						<a href="menu_delete.php?id=<?php echo $id; ?>"
							onclick="return confirm('<?php echo t('admin_delete_menu_confirmation'); ?>');"
							class="btn btn-outline-danger"><?php echo t('admin_delete_menu'); ?></a>
						<?php endif; ?>
					</div>
				</form>
			</div>
		</div>
	</div>
</div>

<script>
	// Auto-generate slug from name
	document.getElementById('name').addEventListener('input', function() {
		const name = this.value;
		const slug = name.toLowerCase()
			.replace(/[^a-z0-9\-_]/g, '-') // Replace non-alphanumeric with hyphens
			.replace(/-+/g, '-') // Replace multiple hyphens with single
			.replace(/^-|-$/g, ''); // Remove leading/trailing hyphens
		document.getElementById('slug').value = slug;
	});
</script>

<?php include 'includes/footer.php'; ?>