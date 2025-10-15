<!-- This wrapper is now part of the page file itself to ensure consistent layout -->
<div class="container mt-4">
	<div class="card shadow-sm">
		<div class="card-body">
			<?php
            // =============== pages/home.php ===============

            // Fetch the translated 'welcome' page content.
            $stmt = $pdo->prepare("
                SELECT cit.title, cit.body
                FROM cms.content_items ci
                JOIN cms.content_item_translations cit ON ci.id = cit.content_item_id
                WHERE ci.slug = 'welcome' AND ci.status = 'published' AND cit.language_code = :lang
            ");
			$stmt->execute([':lang' => $current_lang]);
			$pageContent = $stmt->fetch();

			if ($pageContent) {
			    echo "<h1 class='text-center'>" . safe_htmlspecialchars($pageContent['title']) . "</h1>";
			    echo "<hr class='mb-4'>";
			    echo renderBody($pageContent['body']);
			} else {
			    echo "<h1>".t('welcome')."</h1><p>".t('content_not_found')."</p>";
			}

			// Creative Divider: Reporting Obligations
			echo "<div class='section-divider mt-5 mb-5'>";
			echo "<div class='divider-line'></div>";
			echo "<div class='divider-content'>";
			echo "<i class='bi bi-clipboard-data text-primary m-2'></i>";
			echo "<span class='divider-text'>" . t('reporting_obligations') . "</span>";
			echo "<i class='bi bi-clipboard-data text-primary m-2'></i>";
			echo "</div>";
			echo "<div class='divider-line'></div>";
			echo "</div>";

			// Reporting Obligations Shortcuts Section
			echo "<div class='reporting-shortcuts bg-light p-4 rounded mb-5 border'>";
			echo "<h2 class='text-center mb-3'>" . t('quick_obligations_access') . "</h2>";
			echo "<p class='text-center text-muted mb-4'>" . t('select_data_flow_type') . "</p>";

			// Fetch data flow types (same as obligations page)
			$dft_stmt = $pdo->prepare("SELECT dft.id, dftt.name, dft.slug FROM reporting.data_flow_types dft JOIN reporting.data_flow_type_translations dftt ON dft.id = dftt.data_flow_type_id WHERE dftt.language_code = :lang ORDER BY CASE dft.slug WHEN 'Eionet WB' THEN 1 WHEN 'Eionet' THEN 2 WHEN 'Convention' THEN 3 WHEN 'Eurostat' THEN 4 ELSE 5 END");
			$dft_stmt->execute([':lang' => $current_lang]);
			$data_flow_types = $dft_stmt->fetchAll(PDO::FETCH_ASSOC);

			if (!empty($data_flow_types)) {
			    echo "<div class='text-center'>";
			    echo "<div class='btn-group-toggle d-flex justify-content-center flex-wrap' data-bs-toggle='buttons'>";
			    foreach ($data_flow_types as $dft) {
			        $dft_url = "index.php?page=obligations&dft[]=" . $dft['id'];
			        echo "<a href='" . safe_htmlspecialchars($dft_url) . "' class='btn btn-outline-primary me-2 mb-2'>";
			        echo "<i class='bi bi-arrow-right-circle me-1'></i>";
			        echo safe_htmlspecialchars($dft['name']);
			        echo "</a>";
			    }
			    echo "</div>";
			    echo "</div>";
			}

			echo "<div class='text-center mt-3'>";
			echo "<a href='index.php?page=obligations' class='btn btn-primary'>";
			echo "<i class='bi bi-list-ul me-1'></i>";
			echo t('view_all_obligations');
			echo "</a>";
			echo "</div>";
			echo "</div>";

			// Creative Divider 1: Welcome to Topics
			echo "<div class='section-divider mt-5 mb-5'>";
			echo "<div class='divider-line'></div>";
			echo "<div class='divider-content'>";
			echo "<i class='bi bi-tree-fill text-success m-2'></i>";
			echo "<span class='divider-text'>" . t('divider_themes') . "</span>";
			echo "<i class='bi bi-tree-fill text-success m-2'></i>";
			echo "</div>";
			echo "<div class='divider-line'></div>";
			echo "</div>";

			// Embed Topics Page Content
			$themed_topics = get_topics_by_theme($pdo, $current_lang);
			$default_icon_path = 'assets/icons/default.png';
			echo "<div class='topics-shortcuts bg-light p-4 rounded mb-5 border'>";
			echo "<h2 class='mb-3 text-center'>" . t('topics_page_title') . "</h2>";
			echo "<p class='text-muted text-center'>" . t('topics_page_description') . "</p>";

			if (empty($themed_topics)) {
			    echo "<p class='mt-4'>" . t('no_topics_found') . "</p>";
			} else {
			    foreach ($themed_topics as $theme) {
			        echo "<div class='topic-group mt-3 " . safe_htmlspecialchars($theme['key']) . "'>";
			        echo "<h4 class='topic-group-title text-center'>" . safe_htmlspecialchars($theme['name']) . "</h4>";
			        echo "<div class='topic-grid'>";
			        foreach ($theme['topics'] as $topic) {
			            $icon_path = !empty($topic['icon_path']) ? $topic['icon_path'] : $default_icon_path;
			            echo "<a href='index.php?page=obligations&topic_id=" . $topic['id'] . "' class='topic-card-link'>";
			            echo "<div class='topic-card'>";
			            echo "<img src='" . safe_htmlspecialchars($icon_path) . "' alt='" . safe_htmlspecialchars($topic['name']) . "' class='topic-icon-img'>";
			            echo "<h5 class='topic-card-title'>" . safe_htmlspecialchars($topic['name']) . "</h5>";
			            echo "</div>";
			            echo "</a>";
			        }
			        echo "</div>";
			        echo "</div>";
			    }
			}
			echo "</div>";

			// Creative Divider 2: Topics to Data Portals
			echo "<div class='section-divider mt-5 mb-5'>";
			echo "<div class='divider-line'></div>";
			echo "<div class='divider-content'>";
			echo "<i class='bi bi-hdd-network-fill text-info m-2'></i>";
			echo "<span class='divider-text'>" . t('divider_data_nodes') . "</span>";
			echo "<i class='bi bi-hdd-network-fill text-info m-2'></i>";
			echo "</div>";
			echo "<div class='divider-line'></div>";
			echo "</div>";

			// Embed Data Portals Page Content
			echo "<div class='data-portals-section bg-light p-4 rounded mb-5 border'>";
			echo "<h2 class='mb-3 text-center'>" . t('data_portals_page_title') . "</h2>";
			echo "<p class='text-muted text-center'>" . t('data_portals_page_description') . "</p>";

			echo "<div class='data-portals-container mt-5'>";
			// State Level Row
			echo "<div class='row justify-content-center mb-5'>";
			echo "<div class='col-lg-6 col-md-8'>";
			echo "<a href='#' class='data-portal-card-link' target='_blank' rel='noopener noreferrer'>";
			echo "<div class='data-portal-card data-portal-card--primary'>";
			echo "<div class='external-link-icon'><i class='bi bi-box-arrow-up-right'></i></div>";
			echo "<img src='assets/icons/hub.png' class='portal-icon' alt='" . t('portal_subtitle_integration_node') . "' style='height: 64px; width: auto;' />";
			echo "<h5 class='card-title-portal'>" . t('portal_state_level') . "</h5>";
			echo "<h6 class='card-subtitle-portal'>" .  t('portal_state_level_organisation') ."</h6>";
			echo "<p class='card-text-portal'>" . t('portal_subtitle_integration_node') . "</p>";
			echo "</div>";
			echo "</a>";
			echo "</div>";
			echo "</div>";

			// Entity Level Row
			echo "<div class='row g-4 justify-content-center'>";
			echo "<div class='col-lg-4 col-md-6'>";
			echo "<a href='#' class='data-portal-card-link' target='_blank' rel='noopener noreferrer'>";
			echo "<div class='data-portal-card'>";
			echo "<div class='external-link-icon'><i class='bi bi-box-arrow-up-right'></i></div>";
			echo "<img src='assets/icons/db.png' class='portal-icon' alt='" . t('portal_subtitle_management_node') . "' style='height: 64px; width: auto;' />";
			echo "<h5 class='card-title-portal'>" . t('portal_fbih') . "</h5>";
			echo "<h6 class='card-subtitle-portal'>" .  t('portal_fbih_level_organisation') ."</h6>";
			echo "<p class='card-text-portal'>" . t('portal_subtitle_management_node') . "</p>";
			echo "</div>";
			echo "</a>";
			echo "</div>";

			echo "<div class='col-lg-4 col-md-6'>";
			echo "<a href='#' class='data-portal-card-link' target='_blank' rel='noopener noreferrer'>";
			echo "<div class='data-portal-card'>";
			echo "<div class='external-link-icon'><i class='bi bi-box-arrow-up-right'></i></div>";
			echo "<img src='assets/icons/db.png' class='portal-icon' alt='" . t('portal_subtitle_management_node') . "' style='height: 64px; width: auto;' />";
			echo "<h5 class='card-title-portal'>" . t('portal_bd') . "</h5>";
			echo "<h6 class='card-subtitle-portal'>" .  t('portal_bd_level_organisation') ."</h6>";
			echo "<p class='card-text-portal'>" . t('portal_subtitle_management_node') . "</p>";
			echo "</div>";
			echo "</a>";
			echo "</div>";

			echo "<div class='col-lg-4 col-md-6'>";
			echo "<a href='#' class='data-portal-card-link' target='_blank' rel='noopener noreferrer'>";
			echo "<div class='data-portal-card'>";
			echo "<div class='external-link-icon'><i class='bi bi-box-arrow-up-right'></i></div>";
			echo "<img src='assets/icons/db.png' class='portal-icon' alt='" . t('portal_subtitle_management_node') . "' style='height: 64px; width: auto;' />";
			echo "<h5 class='card-title-portal'>" . t('portal_rs') . "</h5>";
			echo "<h6 class='card-subtitle-portal'>" .  t('portal_rs_level_organisation') ."</h6>";
			echo "<p class='card-text-portal'>" . t('portal_subtitle_management_node') . "</p>";
			echo "</div>";
			echo "</a>";
			echo "</div>";
			echo "</div>";
			echo "</div>";
			echo "</div>";
			?>
		</div>
	</div>
</div>