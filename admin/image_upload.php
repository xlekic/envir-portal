<?php

// admin/image_upload.php (Returns a Root-Relative Path)

session_start();
require_once 'database.php';
require_once __DIR__ . '/includes/functions.php';

if (!is_logged_in()) {
    header('HTTP/1.1 403 Forbidden');
    echo json_encode(['error' => ['message' => t('admin_user_not_authenticated')]]);
    exit();
}

if (isset($_FILES['upload']) && $_FILES['upload']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = __DIR__ . '/../uploads/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    $file_tmp_path = $_FILES['upload']['tmp_name'];
    $file_name = $_FILES['upload']['name'];
    $file_type = $_FILES['upload']['type'];

    $file_name_parts = pathinfo($file_name);
    $file_ext = strtolower($file_name_parts['extension']);
    $safe_filename = preg_replace('/[^a-z0-9\-\.]/i', '-', $file_name_parts['filename']);
    $new_file_name = uniqid() . '-' . $safe_filename . '.' . $file_ext;

    $allowed_mime_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($file_type, $allowed_mime_types)) {
        echo json_encode(['error' => ['message' => t('admin_invalid_file_type')]]);
        exit();
    }

    $dest_path = $upload_dir . $new_file_name;

    if (move_uploaded_file($file_tmp_path, $dest_path)) {
        // **THE SOLUTION IS HERE**
        // 1. Get the path of the /admin directory from the web root (e.g., /envir/admin)
        $admin_path = dirname($_SERVER['PHP_SELF']);
        // 2. Go up one level to get the application's root path (e.g., /envir)
        $app_root_path = dirname($admin_path);
        // 3. Construct the portable, root-relative URL using adaptive path
        $base_path = get_app_base_path();
        $root_relative_url = $base_path . 'uploads/' . $new_file_name;

        // 4. Return this path to the editor (Summernote expects 'location')
        echo json_encode(['location' => $root_relative_url]);
    } else {
        echo json_encode(['error' => ['message' => t('admin_failed_to_move_file')]]);
    }
} else {
    echo json_encode(['error' => ['message' => t('admin_upload_error_occurred')]]);
}
