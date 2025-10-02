<?php
// admin/content_form.php
include 'includes/header.php';

$pdo = get_db_connection();
$id = $_GET['id'] ?? null;
$is_editing = $id !== null;

// Page title changes based on context
$page_title = $is_editing ? t('admin_edit_content_title') : t('admin_add_new_content_title');

// Fetch related data for form dropdowns
$content_types = $pdo->query("SELECT * FROM content_types ORDER BY name")->fetchAll();
$languages = $pdo->query("SELECT * FROM languages ORDER BY name")->fetchAll();
$all_tags = $pdo->query("SELECT * FROM tags ORDER BY name")->fetchAll();

// Initialize variables
$item = ['slug' => '', 'content_type_id' => '', 'status' => 'draft', 'published_at' => date('Y-m-d H:i:s')];
$translations = [];
$item_tags = [];

if ($is_editing) {
    // Fetch main content item
    $stmt = $pdo->prepare("SELECT * FROM content_items WHERE id = ?");
    $stmt->execute([$id]);
    $item = $stmt->fetch();

    // Fetch translations
    $stmt = $pdo->prepare("SELECT * FROM content_item_translations WHERE content_item_id = ?");
    $stmt->execute([$id]);
    $trans_data = $stmt->fetchAll();
    foreach ($trans_data as $t) {
        $translations[$t['language_code']] = $t;
    }

    // Fetch tags for this item
    $stmt = $pdo->prepare("SELECT tag_id FROM content_item_tags WHERE content_item_id = ?");
    $stmt->execute([$id]);
    $item_tags = $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Begin transaction
    $pdo->beginTransaction();
    try {
        $slug = $_POST['slug'];
        $content_type_id = $_POST['content_type_id'];
        $status = $_POST['status'];
        $author_id = $_SESSION['user_id'];
        $published_at = !empty($_POST['published_at']) ? date('Y-m-d H:i:s', strtotime($_POST['published_at'])) : null;

        if ($is_editing) {
            // Update content_items
            $sql = "UPDATE content_items SET slug = ?, content_type_id = ?, status = ?, published_at = ?, updated_at = NOW() WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            debug_execute($stmt, [$slug, $content_type_id, $status, $published_at, $id]);
        } else {
            // Insert new content_items
            $sql = "INSERT INTO content_items (slug, content_type_id, author_id, status, published_at) VALUES (?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            debug_execute($stmt, [$slug, $content_type_id, $author_id, $status, $published_at]);
            if (!DEBUG_MODE) {
                $id = $pdo->lastInsertId();
            }
        }

        // Handle translations (UPSERT logic)
        $trans_sql = "INSERT INTO content_item_translations (content_item_id, language_code, title, body, excerpt) VALUES (?, ?, ?, ?, ?)
                      ON CONFLICT (content_item_id, language_code) 
                      DO UPDATE SET title = EXCLUDED.title, body = EXCLUDED.body, excerpt = EXCLUDED.excerpt";
        $trans_stmt = $pdo->prepare($trans_sql);

        foreach ($languages as $lang) {
            $lang_code = $lang['code'];
            $title = $_POST['translations'][$lang_code]['title'] ?? '';
            $body_html = $_POST['translations'][$lang_code]['body'] ?? '';
            $excerpt = $_POST['translations'][$lang_code]['excerpt'] ?? '';

            // **FIX 1**: Save translation if title is present OR if the body has actual text content.
            // This prevents data loss if a user only fills the body.
            if (!empty(trim($title)) || !empty(trim(strip_tags($body_html)))) {

                // **FIX 2**: Wrap the raw HTML from CKEditor in a JSON structure
                // that our modified renderBody function can understand.
                // We create a single "block" of type "html".
                $body_json = json_encode([
                    [
                        'type' => 'html',
                        'data' => [
                            'html' => $body_html
                        ]
                    ]
                ]);

                debug_execute($trans_stmt, [$id, $lang_code, $title, $body_json, $excerpt]);
            }
        }

        // Handle tags
        $delete_stmt = $pdo->prepare("DELETE FROM content_item_tags WHERE content_item_id = ?");
        debug_execute($delete_stmt, [$id]);
        if (!empty($_POST['tags'])) {
            $tag_sql = "INSERT INTO content_item_tags (content_item_id, tag_id) VALUES (?, ?)";
            $tag_stmt = $pdo->prepare($tag_sql);
            foreach ($_POST['tags'] as $tag_id) {
                debug_execute($tag_stmt, [$id, $tag_id]);
            }
        }

        // Commit transaction
        debug_commit($pdo);
        if (!DEBUG_MODE) {
            header("Location: content.php");
            exit();
        }

    } catch (Exception $e) {
        // Rollback on error
        debug_rollback($pdo);
        die(t('admin_error_occurred') . ": " . $e->getMessage());
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
	<h1 class="h3"><?php echo e($page_title); ?></h1>
	<a href="content.php"
		class="btn btn-secondary"><?php echo t('admin_back_to_list'); ?></a>
</div>

<div class="card">
	<div class="card-body">
		<form
			action="content_form.php<?php echo $is_editing ? '?id='.$id : ''; ?>"
			method="post">
			<div class="mb-3">
				<label for="slug"
					class="form-label"><?php echo t('admin_slug_url'); ?></label>
				<input type="text" class="form-control" id="slug" name="slug"
					value="<?php echo e($item['slug']); ?>"
					required>
			</div>
			<div class="row">
				<div class="col-md-6 mb-3">
					<label for="content_type_id"
						class="form-label"><?php echo t('admin_content_type'); ?></label>
					<select class="form-select" id="content_type_id" name="content_type_id" required>
						<?php foreach ($content_types as $type): ?>
						<option
							value="<?php echo $type['id']; ?>"
							<?php echo ($item['content_type_id'] == $type['id']) ? 'selected' : ''; ?>>
							<?php echo e($type['name']); ?>
						</option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="col-md-6 mb-3">
					<label for="status"
						class="form-label"><?php echo t('admin_status'); ?></label>
					<select class="form-select" id="status" name="status" required>
						<option value="draft" <?php echo ($item['status'] == 'draft') ? 'selected' : ''; ?>><?php echo t('admin_draft'); ?>
						</option>
						<option value="published" <?php echo ($item['status'] == 'published') ? 'selected' : ''; ?>><?php echo t('admin_published'); ?>
						</option>
						<option value="archived" <?php echo ($item['status'] == 'archived') ? 'selected' : ''; ?>><?php echo t('admin_archived'); ?>
						</option>
					</select>
				</div>
			</div>

			<h5 class="mt-4">
				<?php echo t('admin_translations'); ?>
			</h5>
			<ul class="nav nav-tabs" id="translationsTab" role="tablist">
				<?php foreach ($languages as $index => $lang): ?>
				<li class="nav-item" role="presentation">
					<button
						class="nav-link <?php echo $index === 0 ? 'active' : ''; ?>"
						id="<?php echo $lang['code']; ?>-tab"
						data-bs-toggle="tab"
						data-bs-target="#tab-<?php echo $lang['code']; ?>"
						type="button"
						role="tab"><?php echo e($lang['name']); ?></button>
				</li>
				<?php endforeach; ?>
			</ul>
			<div class="tab-content pt-3" id="translationsTabContent">
				<?php foreach ($languages as $index => $lang):
				    $lang_code = $lang['code'];
				    $current_trans = $translations[$lang_code] ?? ['title' => '', 'excerpt' => '', 'body' => ''];
				    $body_content = '';
				    if (!empty($current_trans['body'])) {
				        $body_data = json_decode($current_trans['body'], true);
				        if (json_last_error() === JSON_ERROR_NONE && isset($body_data[0]['type']) && $body_data[0]['type'] === 'html') {
				            $body_content = $body_data[0]['data']['html'];
				        } else {
				            $body_content = $current_trans['body']; // Fallback for old data
				        }
				    }
				    ?>
				<div class="tab-pane fade <?php echo $index === 0 ? 'show active' : ''; ?>"
					id="tab-<?php echo $lang['code']; ?>"
					role="tabpanel">
					<div class="mb-3">
						<label for="title_<?php echo $lang_code; ?>"
							class="form-label"><?php echo t('admin_title'); ?></label>
						<input type="text" class="form-control"
							id="title_<?php echo $lang_code; ?>"
							name="translations[<?php echo $lang_code; ?>][title]"
							value="<?php echo e($current_trans['title']); ?>">
					</div>
					<div class="mb-3">
						<label
							for="excerpt_<?php echo $lang_code; ?>"
							class="form-label"><?php echo t('admin_excerpt'); ?></label>
						<textarea class="form-control"
							id="excerpt_<?php echo $lang_code; ?>"
							name="translations[<?php echo $lang_code; ?>][excerpt]"><?php echo e($current_trans['excerpt']); ?></textarea>
					</div>
					<div class="mb-3">
						<label for="body_<?php echo $lang_code; ?>"
							class="form-label"><?php echo t('admin_body'); ?></label>
						<textarea class="richtext-editor form-control"
							id="body_<?php echo $lang_code; ?>"
							name="translations[<?php echo $lang_code; ?>][body]"><?php echo e($body_content); ?></textarea>
					</div>
				</div>
				<?php endforeach; ?>
			</div>

			<div class="mb-3 mt-4">
				<label for="tags"
					class="form-label"><?php echo t('admin_tags'); ?></label>
				<select class="form-select" id="tags" name="tags[]" multiple size="5">
					<?php foreach ($all_tags as $tag): ?>
					<option
						value="<?php echo $tag['id']; ?>"
						<?php echo in_array($tag['id'], $item_tags) ? 'selected' : ''; ?>>
						<?php echo e($tag['name']); ?>
					</option>
					<?php endforeach; ?>
				</select>
			</div>

			<button type="submit"
				class="btn btn-primary"><?php echo t('admin_save_content'); ?></button>
		</form>
	</div>
</div>

<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.9.0/dist/summernote-bs5.min.js"></script>


<script>
	// Initialize the Summernote editor
	$(document).ready(function() {
		$('.richtext-editor').each(function() {
			const editor = $(this);
			editor.summernote({
				placeholder: '<?php echo t('admin_enter_content_here'); ?>',
				tabsize: 2,
				height: 300,
				toolbar: [
					['style', ['style']],
					['font', ['bold', 'underline', 'clear']],
					['para', ['ul', 'ol', 'paragraph']],
					['table', ['table']],
					['insert', ['link', 'picture', 'video']],
					['view', ['fullscreen', 'codeview']]
				],
				callbacks: {
					onImageUpload: function(files) {
						const file = files[0];
						const formData = new FormData();
						formData.append('upload', file);

						fetch('image_upload.php', {
								method: 'POST',
								body: formData
							})
							.then(response => response.json())
							.then(data => {
								if (data.location) {
									editor.summernote('insertImage', data.location);
								} else {
									console.error('Image upload failed:', data.error);
								}
							})
							.catch(error => {
								console.error('Error during image upload:', error);
							});
					}
				}
			});
		});
	});
</script>

<?php include 'includes/footer.php'; ?>