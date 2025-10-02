<?php
// admin/menus.php
$page_title = 'Menus';
include 'includes/header.php';
$pdo = get_db_connection();
$menus = $pdo->query("SELECT * FROM menus ORDER BY name")->fetchAll();
?>
<div class="d-flex justify-content-between align-items-center mb-4">
	<h1 class="h3"><?php echo t('admin_menu_management'); ?></h1>
	<a href="menu_form.php" class="btn btn-primary">
		<i class="bi bi-plus-circle me-1"></i> <?php echo t('admin_add_new_menu'); ?>
	</a>
</div>

<div class="card shadow-sm">
	<div class="card-header">
		<h5 class="mb-0"><?php echo t('admin_available_menus'); ?></h5>
	</div>
	<div class="card-body">
		<p class="card-text"><?php echo t('admin_select_menu_below'); ?></p>
		<div class="table-responsive">
			<table class="table table-hover align-middle">
				<thead class="table-light">
					<tr>
						<th><?php echo t('admin_menu_name'); ?></th>
						<th><?php echo t('admin_slug'); ?></th>
						<th class="text-end"><?php echo t('admin_actions'); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($menus as $menu): ?>
					<tr>
						<td><?php echo e($menu['name']); ?>
						</td>
						<td><code><?php echo e($menu['slug']); ?></code>
						</td>
						<td class="text-end">
							<div class="btn-group" role="group">
								<a href="menu_editor.php?menu_id=<?php echo $menu['id']; ?>"
									class="btn btn-sm btn-primary">
									<i class="bi bi-pencil-square me-1"></i> <?php echo t('admin_edit_items'); ?>
								</a>
								<a href="menu_form.php?id=<?php echo $menu['id']; ?>"
									class="btn btn-sm btn-outline-secondary">
									<i class="bi bi-pencil me-1"></i> <?php echo t('admin_edit_menu'); ?>
								</a>
								<a href="menu_delete.php?id=<?php echo $menu['id']; ?>"
									class="btn btn-sm btn-outline-danger"
									onclick="return confirm('<?php echo t('admin_delete_menu_confirmation'); ?>');"> 
									<i class="bi bi-trash me-1"></i> <?php echo t('admin_delete'); ?>
								</a>
							</div>
						</td>
					</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>

<?php include 'includes/footer.php'; ?>