<?php
// admin/media.php (Refactored with Absolute URLs)
$page_title = 'Media Library';
include 'includes/header.php';

$pdo = get_db_connection();
$error = '';
$success = '';

$upload_dir = __DIR__ . '/../uploads/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['media_file'])) {
    // Debug: Log the upload error code
    error_log("Upload error code: " . $_FILES['media_file']['error']);

    if ($_FILES['media_file']['error'] === UPLOAD_ERR_OK) {
        $file_tmp_path = $_FILES['media_file']['tmp_name'];
        $file_name = $_FILES['media_file']['name'];
        $file_size = $_FILES['media_file']['size'];
        $file_type = $_FILES['media_file']['type'];
        $alt_text = $_POST['alt_text'] ?? '';

        $file_name_parts = pathinfo($file_name);
        $file_ext = strtolower($file_name_parts['extension']);
        $new_file_name = uniqid() . '-' . preg_replace('/[^a-z0-9\-\.]/i', '-', $file_name_parts['filename']) . '.' . $file_ext;

        $allowed_mime_types = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        if (in_array($file_type, $allowed_mime_types)) {
            $dest_path = $upload_dir . $new_file_name;
            if (move_uploaded_file($file_tmp_path, $dest_path)) {
                try {
                    $sql = "INSERT INTO cms.media (uploaded_by_id, file_name, file_path, mime_type, alt_text, file_size_kb) VALUES (?, ?, ?, ?, ?, ?)";
                    $stmt = $pdo->prepare($sql);
                    $relative_path_for_db = 'uploads/' . $new_file_name;
                    $stmt->execute([$_SESSION['user_id'], $file_name, $relative_path_for_db, $file_type, $alt_text, round($file_size / 1024)]);
                    $success = t('admin_file_uploaded_successfully');
                } catch (PDOException $e) {
                    unlink($dest_path);
                    $error = t('admin_database_error') . ": " . $e->getMessage();
                }
            } else {
                $error = t('admin_error_moving_file');
            }
        } else {
            $error = t('admin_invalid_file_type');
        }
    } else {
        // Provide specific error messages based on upload error code
        switch ($_FILES['media_file']['error']) {
            case UPLOAD_ERR_INI_SIZE:
                $error = t('admin_file_exceeds_php_limit');
                break;
            case UPLOAD_ERR_FORM_SIZE:
                $error = t('admin_file_exceeds_form_limit');
                break;
            case UPLOAD_ERR_PARTIAL:
                $error = t('admin_file_partially_uploaded');
                break;
            case UPLOAD_ERR_NO_FILE:
                $error = t('admin_no_file_uploaded');
                break;
            case UPLOAD_ERR_NO_TMP_DIR:
                $error = t('admin_missing_temp_folder');
                break;
            case UPLOAD_ERR_CANT_WRITE:
                $error = t('admin_failed_write_to_disk');
                break;
            case UPLOAD_ERR_EXTENSION:
                $error = t('admin_php_extension_stopped_upload');
                break;
            default:
                $error = t('admin_unknown_upload_error') . $_FILES['media_file']['error'] . ').';
                break;
        }
    }
}

$media_items = $pdo->query("SELECT * FROM cms.media ORDER BY created_at DESC")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
	<h1 class="h3"><?php echo t('admin_media_library'); ?></h1>
</div>

<div class="card shadow-sm mb-4">
	<div class="card-header">
		<h5 class="mb-0"><?php echo t('admin_upload_new_media'); ?></h5>
	</div>
	<div class="card-body">
		<?php if ($error): ?>
		<div class="alert alert-danger"><?php echo e($error); ?>
		</div><?php endif; ?>
		<?php if ($success): ?>
		<div class="alert alert-success"><?php echo e($success); ?>
		</div><?php endif; ?>
		<form action="media.php" method="post" enctype="multipart/form-data">
			<div class="mb-3"><label for="media_file" class="form-label"><?php echo t('admin_select_file'); ?></label><input type="file"
					class="form-control" id="media_file" name="media_file" required></div>
			<div class="mb-3"><label for="alt_text" class="form-label"><?php echo t('admin_alt_text'); ?></label><input type="text"
					class="form-control" id="alt_text" name="alt_text"
					placeholder="<?php echo t('admin_alt_text_placeholder'); ?>"></div>
			<div class="mb-3">
				<small class="text-muted"><?php echo t('admin_maximum_file_size'); ?>:
					<?php echo ini_get('upload_max_filesize'); ?>B.
					<?php echo t('admin_supported_formats'); ?></small>
			</div>
			<button type="submit" class="btn btn-primary"><?php echo t('admin_upload'); ?></button>
		</form>
	</div>
</div>

<div class="row g-3">
	<?php foreach ($media_items as $item): ?>
	<div class="col-sm-6 col-md-4 col-lg-3">
		<div class="card shadow-sm h-100">
			<?php
                // **THE SOLUTION IS HERE**
                // 1. For the preview, we need a path relative to the /admin folder.
                $preview_url = '../' . $item['file_path'];

	    // 2. For copying, we need a portable, root-relative path.
	    $admin_path = dirname($_SERVER['PHP_SELF']);
	    $app_root_path = dirname($admin_path);
	    $copy_url = rtrim($app_root_path, '/') . '/' . $item['file_path'];
	    ?>

			<?php if (strpos($item['mime_type'], 'image') === 0): ?>
			<img src="<?php echo e($preview_url); ?>"
				class="card-img-top media-card-img"
				alt="<?php echo e($item['alt_text']); ?>">
			<?php else: ?>
			<div
				class="card-body text-center d-flex flex-column justify-content-center align-items-center bg-light media-card-placeholder">
				<i class="bi bi-file-earmark-text media-card-placeholder-icon"></i>
			</div>
			<?php endif; ?>

			<div class="card-body">
				<p class="card-text fw-bold text-truncate"
					title="<?php echo e($item['file_name']); ?>">
					<?php echo e($item['file_name']); ?>
				</p>
			</div>
			<div class="card-footer d-flex justify-content-between align-items-center">
				<small
					class="text-muted"><?php echo e($item['mime_type']); ?></small>

				<button class="btn btn-sm btn-outline-secondary copy-url-btn"
					data-url="<?php echo e($copy_url); ?>"
					title="<?php echo t('admin_copy_url'); ?>"><i class="bi bi-clipboard"></i></button>
			</div>
		</div>
	</div>
	<?php endforeach; ?>
</div>

<script>
	document.addEventListener('DOMContentLoaded', function() {
		const copyButtons = document.querySelectorAll('.copy-url-btn');
		copyButtons.forEach(button => {
			button.addEventListener('click', function() {
				const urlToCopy = this.dataset.url;
				navigator.clipboard.writeText(urlToCopy).then(() => {
					const originalIcon = this.innerHTML;
					this.innerHTML = '<i class="bi bi-clipboard-check"></i>';
					setTimeout(() => {
						this.innerHTML = originalIcon;
					}, 1500);
				}).catch(err => {
					console.error('Failed to copy URL: ', err);
				});
			});
		});
	});
</script>

<?php include 'includes/footer.php'; ?>