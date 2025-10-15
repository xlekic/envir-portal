<!-- This wrapper is now part of the page file itself to ensure consistent layout -->
<div class="container mt-4">
	<div class="card shadow-sm">
		<div class="card-body">
			<?php
            // =============== pages/page.php ===============

            if (!$slug) {
                echo "<h1>".t('page_not_found')."</h1><p>".t('no_page_specified')."</p>";
                return;
            }

			// Fetch the translated content for the given slug and language.
			$stmt = $pdo->prepare("
                SELECT cit.title, cit.body, ci.published_at
                FROM cms.content_items ci
                JOIN cms.content_item_translations cit ON ci.id = cit.content_item_id
                WHERE ci.slug = :slug AND ci.status = 'published' AND cit.language_code = :lang
            ");
			$stmt->execute([':slug' => $slug, ':lang' => $current_lang]);
			$pageContent = $stmt->fetch();

			if ($pageContent) {
			    echo "<h1 class='text-center'>" . safe_htmlspecialchars($pageContent['title']) . "</h1>";
			    if ($pageContent['published_at']) {
			        echo "<p class='text-muted border-bottom pb-2 mb-4'>".t('published_on').": " . date(t('date_format_long'), strtotime($pageContent['published_at'])) . "</p>";
			    }
			    echo "<hr class='mb-4'>";
			    echo "<div class='page-body'>";
			    echo renderBody($pageContent['body']);
			    echo "</div>";
			} else {
			    header("HTTP/1.0 404 Not Found");
			    echo "<h1>" . t('error_404_prefix') . t('page_not_found') . "</h1>";
			    echo "<p>".t('page_not_found_message')."</p>";
			}
			?>
		</div>
	</div>
</div>