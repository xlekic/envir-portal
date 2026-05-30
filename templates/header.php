<?php
session_start();

// =============== templates/header.php (Refactored for AJAX) ===============

$mainMenu = getMenuBySlug($pdo, 'main-navigation', $current_lang);
$languages_stmt = $pdo->query("SELECT code, name FROM cms.languages ORDER BY name");
$all_languages = $languages_stmt->fetchAll();
$body_class = ($current_lang === 'sr') ? 'script-cyrillic' : '';
?>
<!DOCTYPE html>
<html lang="<?php echo safe_htmlspecialchars($current_lang); ?>">

<head>
	<script>
		const APP_BASE_URL =
			'<?php echo get_app_base_path(); ?>';

		<?php
        // Create a JSON object of translations for JavaScript
        global $translations;
$js_translations = [];
foreach ($translations as $key => $value) {
    if (strpos($key, 'js_') === 0) {
        $js_translations[$key] = $value;
    }
}
?>
		window.i18n = <?php echo json_encode($js_translations); ?> ;

		// Helper function for JavaScript translations
		function jt(key) {
			return window.i18n[key] || key;
		}
	</script>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>enviR - <?php echo t('site_title'); ?>
	</title>

	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
	<!-- Select2 CSS -->
	<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
	<link rel="stylesheet"
		href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />

	<!-- Leaflet CSS -->
	<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
		integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />

	<link href="assets/material-overrides.css" rel="stylesheet">
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
	<link rel="stylesheet" href="assets/style.css">
	<link rel="stylesheet" href="assets/custom-styles.css">

	<!-- Favicon -->
	<link rel="icon" type="image/x-icon" href="favicon.ico">

	<!-- Leaflet JS -->
	<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
		integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

	<!-- Chart.js -->
	<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

	<!-- DataTables CSS -->
	<link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">


</head>

<body class="<?php echo $body_class; ?>">
	<header class="site-header">
		<!-- Top Header Bar -->
		<div class="top-header">
			<div class="container d-flex justify-content-between align-items-center">
				<a class="navbar-brand" href="index.php?page=home">
					<img src="assets/images/logo.png" alt="BiH Environmental Reporting Portal Logo"
						class="header-logo-img">
				</a>
				<div class="d-flex align-items-center ms-auto">
					<div class="header-title me-3">
						<?php echo t('header_super_title'); ?>
					</div>
					<div class="dropdown">
						<button class="btn btn-sm btn-info dropdown-toggle" type="button" id="dataNodesMenu"
							data-bs-toggle="dropdown" aria-expanded="false">
							<?php echo t('data_nodes_menu_title'); ?>
						</button>
						<ul class="dropdown-menu dropdown-menu-end" aria-labelledby="dataNodesMenu">
							<li><a class="dropdown-item" href="#" target="_blank"
									rel="noopener noreferrer"><?php echo t('portal_state_level') . ' - ' . t('portal_subtitle_integration_node'); ?><i
										class="bi bi-box-arrow-up-right ms-2"></i></a></li>
							<li>
								<hr class="dropdown-divider">
							</li>
							<li><a class="dropdown-item" href="#" target="_blank"
									rel="noopener noreferrer"><?php echo t('portal_rs') . ' - ' . t('portal_subtitle_management_node'); ?><i
										class="bi bi-box-arrow-up-right ms-2"></i></a></li>
							<li><a class="dropdown-item" href="#" target="_blank"
									rel="noopener noreferrer"><?php echo t('portal_fbih') . ' - ' . t('portal_subtitle_management_node'); ?><i
										class="bi bi-box-arrow-up-right ms-2"></i></a></li>
							<li><a class="dropdown-item" href="#" target="_blank"
									rel="noopener noreferrer"><?php echo t('portal_bd') . ' - ' . t('portal_subtitle_management_node'); ?><i
										class="bi bi-box-arrow-up-right ms-2"></i></a></li>
						</ul>
					</div>
				</div>
			</div>
		</div>

		<!-- Main Navigation Bar -->
		<nav class="navbar navbar-expand-lg">
			<div class="container">
				<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar"
					aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
					<span class="navbar-toggler-icon"></span>
				</button>
				<div class="collapse navbar-collapse" id="mainNavbar">
					<ul class="navbar-nav me-auto mb-2 mb-lg-0">
						<?php foreach ($mainMenu as $item): ?>
						<?php if (empty($item['children'])): ?>
						<li class="nav-item">
							<a class="nav-link"
								href="<?php echo safe_htmlspecialchars($item['url']); ?>"><?php echo safe_htmlspecialchars($item['title']); ?></a>
						</li>
						<?php else: ?>
						<li class="nav-item dropdown">
							<a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown"
								aria-expanded="false">
								<?php echo safe_htmlspecialchars($item['title']); ?>
							</a>
							<ul class="dropdown-menu">
								<?php foreach ($item['children'] as $child): ?>
								<li><a class="dropdown-item"
										href="<?php echo safe_htmlspecialchars($child['url']); ?>"><?php echo safe_htmlspecialchars($child['title']); ?></a>
								</li>
								<?php endforeach; ?>
							</ul>
						</li>
						<?php endif; ?>
						<?php endforeach; ?>
					</ul>
					<div class="d-flex align-items-center">
						<div class="search-container position-relative me-3 search-container-width">
							<select id="global-search" class="form-control"></select>
						</div>
						<div class="dropdown">
							<button class="btn btn-outline-secondary bg-white text-dark btn-sm dropdown-toggle" type="button"
								id="languageSwitcher" data-bs-toggle="dropdown" aria-expanded="false">
								<?php echo strtoupper($current_lang); ?>
							</button>
							<ul class="dropdown-menu dropdown-menu-end" aria-labelledby="languageSwitcher">
								<?php foreach ($all_languages as $lang): ?>
								<li>
									<a class="dropdown-item" href="#"
										data-lang="<?php echo safe_htmlspecialchars($lang['code']); ?>">
										<?php echo safe_htmlspecialchars($lang['name']); ?>
									</a>
								</li>
								<?php endforeach; ?>
							</ul>
						</div>
					</div>
				</div>
			</div>
		</nav>
	</header>
	<?php /* 
	// DEBUGGING: Display sync errors from session as an alert
	if (isset($_SESSION['sync_error'])): ?>
	    <div class="container mt-3">
	        <div class="alert alert-danger alert-dismissible fade show" role="alert">
	            <i class="bi bi-exclamation-triangle-fill me-2"></i>
	            <strong>Sync Error:</strong> <?php echo htmlspecialchars($_SESSION['sync_error']); ?>
	            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
	        </div>
	    </div>
	    <?php unset($_SESSION['sync_error']); ?>
	<?php endif; 
	*/ ?>
