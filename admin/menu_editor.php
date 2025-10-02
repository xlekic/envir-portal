<?php
// admin/menu_editor.php
$page_title = 'Menu Editor';
include 'includes/header.php';

$pdo = get_db_connection();
$menu_id = $_GET['menu_id'] ?? null;

if (!$menu_id) {
    header("Location: menus.php");
    exit();
}

// Fetch menu details
$menu_stmt = $pdo->prepare("SELECT name FROM menus WHERE id = ?");
$menu_stmt->execute([$menu_id]);
$menu = $menu_stmt->fetch();
$page_title = t('admin_edit_menu_colon') . e($menu['name']);

// Handle form submission for adding/editing a menu item
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_id = $_POST['item_id'] ?? null;
    $parent_id = empty($_POST['parent_id']) ? null : $_POST['parent_id'];
    $url = $_POST['url'];
    $item_order = $_POST['item_order'];

    $pdo->beginTransaction();
    try {
        if ($item_id) { // Editing
            $sql = "UPDATE menu_items SET parent_id = ?, url = ?, item_order = ? WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            debug_execute($stmt, [$parent_id, $url, $item_order, $item_id]);
        } else { // Adding
            $sql = "INSERT INTO menu_items (menu_id, parent_id, url, item_order) VALUES (?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            debug_execute($stmt, [$menu_id, $parent_id, $url, $item_order]);
            if (!DEBUG_MODE) {
                $item_id = $pdo->lastInsertId();
            }
        }

        // Handle translations (UPSERT)
        $trans_sql = "INSERT INTO menu_item_translations (menu_item_id, language_code, title) VALUES (?, ?, ?)
                      ON CONFLICT (menu_item_id, language_code) DO UPDATE SET title = EXCLUDED.title";
        $trans_stmt = $pdo->prepare($trans_sql);
        foreach ($_POST['translations'] as $lang_code => $trans) {
            if (!empty($trans['title'])) {
                debug_execute($trans_stmt, [$item_id, $lang_code, $trans['title']]);
            }
        }
        debug_commit($pdo);
    } catch (Exception $e) {
        $pdo->rollBack();
        die("Error processing menu item: " . $e->getMessage());
    }
    // Redirect to avoid form resubmission
    header("Location: menu_editor.php?menu_id=" . $menu_id);
    exit();
}


// Fetch languages for translations
$languages = $pdo->query("SELECT * FROM languages ORDER BY name")->fetchAll();

// Handle editing existing item
$edit_item = null;
$edit_translations = [];
$edit_id = $_GET['edit_id'] ?? null;
if ($edit_id) {
    $stmt = $pdo->prepare("SELECT * FROM menu_items WHERE id = ? AND menu_id = ?");
    $stmt->execute([$edit_id, $menu_id]);
    $edit_item = $stmt->fetch();

    if ($edit_item) {
        // Fetch translations for editing
        $stmt = $pdo->prepare("SELECT * FROM menu_item_translations WHERE menu_item_id = ?");
        $stmt->execute([$edit_id]);
        $trans_data = $stmt->fetchAll();
        foreach ($trans_data as $t) {
            $edit_translations[$t['language_code']] = $t;
        }
    }
}

// Fetch all items for this menu with their titles (prefer English, fallback to any available translation)
$items_stmt = $pdo->prepare("
    SELECT DISTINCT mi.*,
           COALESCE(mit_en.title, mit_any.title, 'No Title') as title
    FROM menu_items mi
    LEFT JOIN menu_item_translations mit_en ON mi.id = mit_en.menu_item_id AND mit_en.language_code = 'en'
    LEFT JOIN menu_item_translations mit_any ON mi.id = mit_any.menu_item_id
        AND mit_any.language_code = (SELECT language_code FROM menu_item_translations WHERE menu_item_id = mi.id ORDER BY language_code LIMIT 1)
    WHERE mi.menu_id = ?
    ORDER BY mi.parent_id ASC, mi.item_order ASC
");
$items_stmt->execute([$menu_id]);
$all_items = $items_stmt->fetchAll();

// Check if this is a dynamic menu (no items in database)
$is_dynamic_menu = (count($all_items) === 0);

// Arrange items into a hierarchy for rendering
$items_by_parent = [];
foreach ($all_items as $item) {
    $items_by_parent[$item['parent_id']][] = $item;
}

// Function to recursively render menu items
function render_menu_items($parent_id, $items_by_parent, $level = 0)
{
    if (!isset($items_by_parent[$parent_id])) {
        return;
    }
    // The ul gets list-group classes, and ms-4 for nesting
    echo '<ul class="list-group ' . ($level > 0 ? 'mt-2 ms-4' : '') . '">';
    foreach ($items_by_parent[$parent_id] as $item) {
        // Each li is a list-group-item with flexbox for alignment
        echo '<li class="list-group-item">';
        echo '  <div class="d-flex justify-content-between align-items-center">';
        echo '      <span><i class="bi bi-arrows-move me-2"></i>' . e($item['title'] ?? 'No Title') . ' <small class="text-muted">(' . e($item['url']) . ')</small></span>';
        echo '      <span class="actions">';
        echo '          <a href="menu_editor.php?menu_id=' . $item['menu_id'] . '&edit_id=' . $item['id'] . '" class="btn btn-sm btn-outline-primary">Edit</a> ';
        echo '          <a href="menu_item_delete.php?item_id=' . $item['id'] . '&menu_id=' . $item['menu_id'] . '" onclick="return confirm(\'' . t('admin_are_you_sure') . '\');" class="btn btn-sm btn-outline-danger">Delete</a>';
        echo '      </span>';
        echo '  </div>';

        // Recursive call to render children
        render_menu_items($item['id'], $items_by_parent, $level + 1);

        echo '</li>';
    }
    echo '</ul>';
}
// ... (the rest of the PHP logic is unchanged)
?>

<div class="d-flex justify-content-between align-items-center mb-4">
	<h1 class="h3"><?php echo $page_title; ?></h1>
	<a href="menus.php" class="btn btn-secondary"><?php echo t('admin_back_to_all_menus'); ?></a>
</div>

<div class="row g-4">
	<div class="col-lg-7">
		<div class="card shadow-sm">
			<div class="card-header">
				<h5 class="mb-0"><?php echo t('admin_menu_structure'); ?></h5>
			</div>
			<div class="card-body">
				<?php if ($is_dynamic_menu): ?>
				<div class="alert alert-info">
					<i class="bi bi-info-circle me-2"></i>
					<strong><?php echo t('admin_dynamic_menu'); ?></strong><br>
					<?php echo t('admin_dynamic_menu_desc'); ?>
				</div>
				<div class="text-muted">
					<small>
						<strong><?php echo t('admin_menu_details'); ?></strong><br>
						- <?php echo t('admin_name_colon'); ?>
						<?php echo e($menu['name']); ?><br>
						- <?php echo t('admin_slug_colon'); ?>
						<?php echo e($menu['slug']); ?><br>
						- <?php echo t('admin_items_managed_backend'); ?>
					</small>
				</div>
				<?php else: ?>
				<div class="d-flex justify-content-between align-items-center mb-3">
					<h6 class="mb-0"><?php echo t('admin_drag_items_reorder'); ?></h6>
					<button id="saveOrderBtn" class="btn btn-success btn-sm">
						<i class="bi bi-check-circle me-1"></i><?php echo t('admin_save_order'); ?>
					</button>
				</div>
				<div id="menuStructure">
					<?php render_menu_items(null, $items_by_parent); ?>
				</div>
				<div id="saveStatus" class="mt-3" style="display: none;"></div>
				<?php endif; ?>
			</div>
		</div>
	</div>

	<div class="col-lg-5">
		<div class="card shadow-sm">
			<div class="card-header">
				<h5 class="mb-0">
					<?php echo $edit_item ? t('admin_edit_menu_item') : t('admin_add_new_menu_item'); ?>
				</h5>
			</div>
			<div class="card-body">
				<form
					action="menu_editor.php?menu_id=<?php echo $menu_id; ?>"
					method="post">
					<input type="hidden" name="item_id"
						value="<?php echo $edit_item['id'] ?? ''; ?>">

					<div class="mb-3">
						<label for="parent_id" class="form-label"><?php echo t('admin_parent_item'); ?></label>
						<select class="form-select" name="parent_id" id="parent_id">
							<option value=""><?php echo t('admin_no_parent_root'); ?></option>
							<?php foreach ($all_items as $option_item): ?>
							<?php if (!$edit_item || $edit_item['id'] != $option_item['id']): ?>
							<option
								value="<?php echo $option_item['id']; ?>"
								<?php echo (isset($edit_item['parent_id']) && $edit_item['parent_id'] == $option_item['id']) ? 'selected' : ''; ?>>
								<?php echo e($option_item['title'] ?? 'Item ' . $option_item['id']); ?>
							</option>
							<?php endif; ?>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="mb-3">
						<label for="url" class="form-label"><?php echo t('admin_url'); ?></label>
						<input type="text" class="form-control" name="url" id="url"
							value="<?php echo e($edit_item['url'] ?? '#'); ?>"
							required>
					</div>
					<div class="mb-3">
						<label for="item_order" class="form-label"><?php echo t('admin_order'); ?></label>
						<input type="number" class="form-control" name="item_order" id="item_order"
							value="<?php echo e($edit_item['item_order'] ?? 0); ?>"
							required>
					</div>

					<h5 class="mt-4"><?php echo t('admin_titles'); ?></h5>
					<hr>
					<?php foreach ($languages as $lang):
					    $title = $edit_translations[$lang['code']]['title'] ?? '';
					    ?>
					<div class="mb-3">
						<label
							for="title_<?php echo $lang['code']; ?>"
							class="form-label"><?php echo e($lang['name']); ?>
							<?php echo t('admin_title_suffix'); ?></label>
						<input type="text" class="form-control"
							name="translations[<?php echo $lang['code']; ?>][title]"
							value="<?php echo e($title); ?>">
					</div>
					<?php endforeach; ?>

					<button type="submit"
						class="btn btn-primary"><?php echo $edit_item ? t('admin_update_item') : t('admin_add_item'); ?></button>
					<?php if ($edit_item): ?>
					<a href="menu_editor.php?menu_id=<?php echo $menu_id; ?>"
						class="btn btn-secondary"><?php echo t('admin_cancel_edit'); ?></a>
					<?php endif; ?>
				</form>
			</div>
		</div>
	</div>
</div>

<?php include 'includes/footer.php'; ?>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>

<script>
	$(document).ready(function() {
		var orderChanged = false;

		// Make menu items sortable
		$('.list-group').sortable({
			items: '> .list-group-item',
			handle: '.bi-arrows-move',
			placeholder: 'list-group-item bg-light border-2 border-primary',
			tolerance: 'pointer',
			connectWith: '.list-group',
			start: function(event, ui) {
				// Add visual feedback when dragging starts
				ui.item.addClass('bg-primary-subtle');
			},
			stop: function(event, ui) {
				// Remove visual feedback when dragging stops
				ui.item.removeClass('bg-primary-subtle');
			},
			update: function(event, ui) {
				orderChanged = true;
				$('#saveOrderBtn').show();
				showStatus('Order changed - click Save Order to persist changes', 'info');
			}
		});

		// Manual save button
		$('#saveOrderBtn').click(function() {
			updateMenuOrder(true);
		});

		function updateMenuOrder(isManual = false) {
			var orderData = {};

			// Collect all menu items and their new order
			$('.list-group-item').each(function(index) {
				var itemId = $(this).find('a[href*="edit_id"]').attr('href');
				if (itemId) {
					var editId = itemId.match(/edit_id=(\d+)/);
					if (editId) {
						var parentUl = $(this).parent();
						var parentId = null;

						// Check if this item is nested (has a parent)
						if (parentUl.hasClass('ms-4')) {
							// Find the parent item
							var parentLi = parentUl.closest('.list-group-item');
							if (parentLi.length > 0) {
								var parentHref = parentLi.find('a[href*="edit_id"]').attr('href');
								if (parentHref) {
									var parentMatch = parentHref.match(/edit_id=(\d+)/);
									if (parentMatch) {
										parentId = parentMatch[1];
									}
								}
							}
						}

						// Use array notation for PHP to parse correctly
						orderData['items[' + index + '][id]'] = editId[1];
						orderData['items[' + index + '][order]'] = index;
						orderData['items[' + index + '][parent_id]'] = parentId || '';
					}
				}
			});

			// Add menu_id
			orderData['menu_id'] = <?php echo $menu_id; ?> ;

			// Show saving status
			showStatus('Saving order...', 'warning');
			$('#saveOrderBtn').prop('disabled', true).html('<i class="bi bi-hourglass me-1"></i>Saving...');

			// Send AJAX request to update order
			$.ajax({
				url: 'menu_update_order.php',
				method: 'POST',
				data: orderData,
				success: function(response, status, xhr) {
					console.log('Response received:', response);
					console.log('Response type:', typeof response);

					// jQuery automatically parses JSON responses, so response is already an object
					if (typeof response === 'object' && response !== null) {
						console.log('Response is already parsed JSON object');

						if (response.success) {
							orderChanged = false;
							$('#saveOrderBtn').hide();
							showStatus('Order saved successfully! Updated ' + (response
								.updated_count || 'items') + '.', 'success');
							setTimeout(function() {
								$('#saveStatus').fadeOut();
							}, 3000);
							console.log('Order saved successfully');
						} else {
							showStatus('Error saving order: ' + response.error, 'danger');
							console.error('Server error:', response.error);
						}
					} else {
						// Fallback: try to parse as string if it's not already parsed
						try {
							var jsonResponse = typeof response === 'string' ? JSON.parse(response) :
								response;
							console.log('Parsed JSON:', jsonResponse);

							if (jsonResponse.success) {
								orderChanged = false;
								$('#saveOrderBtn').hide();
								showStatus('Order saved successfully! Updated ' + (jsonResponse
									.updated_count || 'items') + '.', 'success');
								setTimeout(function() {
									$('#saveStatus').fadeOut();
								}, 3000);
								console.log('Order saved successfully');
							} else {
								showStatus('Error saving order: ' + jsonResponse.error, 'danger');
								console.error('Server error:', jsonResponse.error);
							}
						} catch (e) {
							showStatus('Response parsing error', 'danger');
							console.error('Parse error:', e);
							console.error('Raw response:', response);
						}
					}
				},
				error: function(xhr, status, error) {
					console.error('AJAX Error:', status, error);
					console.error('Response:', xhr.responseText);
					showStatus('Error saving order. Please try again.', 'danger');

					// Re-enable save button
					$('#saveOrderBtn').prop('disabled', false).html(
						'<i class="bi bi-check-circle me-1"></i>Save Order');
				},
				complete: function() {
					$('#saveOrderBtn').prop('disabled', false).html(
						'<i class="bi bi-check-circle me-1"></i>Save Order');
				}
			});
		}

		function showStatus(message, type) {
			var statusDiv = $('#saveStatus');
			statusDiv.removeClass('alert-success alert-danger alert-info alert-warning')
				.addClass('alert alert-' + type)
				.html(message)
				.show();
		}

		// Warn user if they try to leave with unsaved changes
		window.addEventListener('beforeunload', function(e) {
			if (orderChanged) {
				e.preventDefault();
				e.returnValue = 'You have unsaved changes. Are you sure you want to leave?';
			}
		});
	});
</script>
