<?php
// admin/includes/header.php
session_start();
require_once 'database.php';
require_once __DIR__ . '/functions.php'; // Use absolute path

require_login(); // Every page in the admin panel requires login

// Handle language switching
if (isset($_GET['admin_lang'])) {
    if (set_admin_language($_GET['admin_lang'])) {
        // Redirect to the same page without the language parameter
        $redirect_url = get_current_page_url();
        header("Location: " . $redirect_url);
        exit();
    }
}

// Get current language for admin panel
$current_admin_lang = get_current_admin_language();
$available_admin_languages = get_available_admin_languages();

$current_page = basename($_SERVER['SCRIPT_NAME']);
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?php echo isset($page_title) ? t($page_title, $page_title) : t('admin_panel', 'Admin Panel'); ?>
        - <?php echo SITE_NAME; ?>
    </title>
    <link rel="icon" type="image/x-icon" href="../favicon.ico">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link href="https://cdn.jsdelivr.net/npm/summernote@0.9.0/dist/summernote-bs5.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/custom-styles.css">
</head>

<body class="admin-body">
    <div class="admin-sidebar d-flex flex-column flex-shrink-0 p-3 text-white bg-dark">
        <div class="mb-3">
            <a href="index.php"
                class="d-flex align-items-center justify-content-center mb-3 mb-md-0 me-md-auto text-white text-decoration-none">
                <img src="../assets/images/logo.png" alt="BiH Environmental Reporting Portal Logo"
                    class="header-logo-img bg-light p-1">
                <!-- <span class="fs-4"><?php echo e(SITE_NAME); ?></span> -->
            </a>
        </div>
        <!-- Language Selector -->
        <div class="mb-3 language-selector">
            <div class="dropdown">
                <button class="btn btn-outline-light dropdown-toggle w-100" type="button" id="languageDropdown"
                    data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-translate me-2"></i>
                    <?php echo e($available_admin_languages[$current_admin_lang]); ?>
                </button>
                <ul class="dropdown-menu dropdown-menu-dark w-100" aria-labelledby="languageDropdown">
                    <?php foreach ($available_admin_languages as $lang_code => $lang_name): ?>
                    <?php
                        // Build the URL with the new language
                        $current_query = $_GET;
                        unset($current_query['admin_lang']); // Remove existing language parameter
                        $current_query['admin_lang'] = $lang_code; // Add new language
                        $lang_url = '?' . http_build_query($current_query);
                        ?>
                    <li>
                        <a class="dropdown-item <?php echo $current_admin_lang === $lang_code ? 'active' : ''; ?>"
                            href="<?php echo e($lang_url); ?>">
                            <i
                                class="bi bi-<?php echo $lang_code === $current_admin_lang ? 'check-circle' : 'circle'; ?> me-2"></i>
                            <?php echo e($lang_name); ?>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <hr>
        <ul class="nav nav-pills flex-column mb-auto">
            <li class="nav-item">
                <a href="index.php"
                    class="nav-link text-white <?php echo ($current_page == 'index.php') ? 'active' : ''; ?>">
                    <i
                        class="bi bi-grid me-2"></i><?php echo t('admin_dashboard'); ?>
                </a>
            </li>

            <!-- CMS Section -->
            <li class="nav-item">
                <div class="nav-link text-white-50 fw-bold mt-3 mb-1" style="font-size: 0.875rem;">
                    <i
                        class="bi bi-layout-text-window-reverse me-2"></i><?php echo t('admin_cms_section'); ?>
                </div>
            </li>
            <li>
                <a href="content.php"
                    class="nav-link text-white <?php echo in_array($current_page, ['content.php', 'content_form.php']) ? 'active' : ''; ?>">
                    <i
                        class="bi bi-file-earmark-text me-2"></i><?php echo t('admin_content_management'); ?>
                </a>
            </li>
            <li>
                <a href="media.php"
                    class="nav-link text-white <?php echo ($current_page == 'media.php') ? 'active' : ''; ?>">
                    <i
                        class="bi bi-images me-2"></i><?php echo t('admin_media_library'); ?>
                </a>
            </li>
            <li>
                <a href="menus.php"
                    class="nav-link text-white <?php echo in_array($current_page, ['menus.php', 'menu_editor.php']) ? 'active' : ''; ?>">
                    <i
                        class="bi bi-list me-2"></i><?php echo t('admin_menu_management'); ?>
                </a>
            </li>
            <li>
                <a href="tags.php"
                    class="nav-link text-white <?php echo ($current_page == 'tags.php') ? 'active' : ''; ?>">
                    <i
                        class="bi bi-tags me-2"></i><?php echo t('admin_tags'); ?>
                </a>
            </li>

            <!-- Reporting Section -->
            <li class="nav-item">
                <div class="nav-link text-white-50 fw-bold mt-3 mb-1" style="font-size: 0.875rem;">
                    <i
                        class="bi bi-clipboard-data me-2"></i><?php echo t('admin_environmental_reporting'); ?>
                </div>
            </li>
            <li>
                <a href="reporting_obligations.php"
                    class="nav-link text-white <?php echo in_array($current_page, ['reporting_obligations.php', 'reporting_obligation_form.php']) ? 'active' : ''; ?>">
                    <i
                        class="bi bi-clipboard-check me-2"></i><?php echo t('admin_obligations'); ?>
                </a>
            </li>
            <li>
                <a href="reporting_stakeholders.php"
                    class="nav-link text-white <?php echo in_array($current_page, ['reporting_stakeholders.php', 'reporting_stakeholder_form.php']) ? 'active' : ''; ?>">
                    <i
                        class="bi bi-people me-2"></i><?php echo t('admin_stakeholders'); ?>
                </a>
            </li>
            <li>
                <a href="reporting_topics.php"
                    class="nav-link text-white <?php echo in_array($current_page, ['reporting_topics.php', 'reporting_topic_form.php']) ? 'active' : ''; ?>">
                    <i
                        class="bi bi-tree me-2"></i><?php echo t('admin_topics'); ?>
                </a>
            </li>


            <li>
                <a href="reporting_frequencies.php"
                    class="nav-link text-white <?php echo in_array($current_page, ['reporting_frequencies.php', 'reporting_frequency_form.php', 'reporting_frequency_delete.php']) ? 'active' : ''; ?>">
                    <i
                        class="bi bi-clock me-2"></i><?php echo t('admin_frequencies'); ?>
                </a>
            </li>
            <li>
                <a href="reporting_reporting_bodies.php"
                    class="nav-link text-white <?php echo in_array($current_page, ['reporting_reporting_bodies.php', 'reporting_reporting_body_form.php', 'reporting_reporting_body_delete.php']) ? 'active' : ''; ?>">
                    <i
                        class="bi bi-building me-2"></i><?php echo t('admin_reporting_bodies'); ?>
                </a>
            </li>
            <li>
                <a href="reporting_data_flow_types.php"
                    class="nav-link text-white <?php echo in_array($current_page, ['reporting_data_flow_types.php', 'reporting_data_flow_type_form.php', 'reporting_data_flow_type_delete.php']) ? 'active' : ''; ?>">
                    <i
                        class="bi bi-diagram-3 me-2"></i><?php echo t('admin_data_flow_types'); ?>
                </a>
            </li>
            <li>
                <a href="reporting_timelines.php"
                    class="nav-link text-white <?php echo in_array($current_page, ['reporting_timelines.php', 'reporting_timeline_form.php']) ? 'active' : ''; ?>">
                    <i
                        class="bi bi-clock-history me-2"></i><?php echo t('admin_timeline_history'); ?>
                </a>
            </li>

            <!-- EIONET Section -->
            <li class="nav-item">
                <div class="nav-link text-white-50 fw-bold mt-3 mb-1" style="font-size: 0.875rem;">
                    <i
                        class="bi bi-globe-americas me-2"></i><?php echo t('admin_eionet_organization'); ?>
                </div>
            </li>
            <li>
                <a href="reporting_eionet_groups.php"
                    class="nav-link text-white <?php echo in_array($current_page, ['reporting_eionet_groups.php', 'reporting_eionet_group_form.php']) ? 'active' : ''; ?>">
                    <i
                        class="bi bi-collection me-2"></i><?php echo t('admin_working_groups'); ?>
                </a>
            </li>
            <li>
                <a href="reporting_eionet_nrcs.php"
                    class="nav-link text-white <?php echo in_array($current_page, ['reporting_eionet_nrcs.php', 'reporting_eionet_nrc_form.php']) ? 'active' : ''; ?>">
                    <i
                        class="bi bi-person-badge me-2"></i><?php echo t('admin_national_reference_centers'); ?>
                </a>
            </li>



            <!-- Users Section (Admin Only) -->
            <?php if (get_user_role() === 'admin'): ?>
            <li class="nav-item">
                <div class="nav-link text-white-50 fw-bold mt-3 mb-1" style="font-size: 0.875rem;">
                    <i
                        class="bi bi-gear me-2"></i><?php echo t('admin_system_section'); ?>
                </div>
            </li>
            <li>
                <a href="users.php"
                    class="nav-link text-white <?php echo in_array($current_page, ['users.php', 'user_form.php']) ? 'active' : ''; ?>">
                    <i
                        class="bi bi-person me-2"></i><?php echo t('admin_users'); ?>
                </a>
            </li>
            <?php endif; ?>
        </ul>
        <hr>

        <div class="dropdown">
            <a href="#" class="d-flex align-items-center text-white text-decoration-none dropdown-toggle"
                id="dropdownUser1" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-person-circle me-2"></i>
                <strong><?php echo e($_SESSION['username']); ?></strong>
            </a>
            <ul class="dropdown-menu dropdown-menu-dark text-small shadow" aria-labelledby="dropdownUser1">
                <li><a class="dropdown-item"
                        href="logout.php"><?php echo t('admin_sign_out'); ?></a>
                </li>
            </ul>
        </div>
    </div>
    <main class="admin-main p-4">
