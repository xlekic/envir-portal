<?php
// pages/topics.php

$themed_topics = get_topics_by_theme($pdo, $current_lang);
$default_icon_path = 'assets/icons/default.png'; // A sensible default

?>

<div class="container mt-4">
    <div class="card shadow-sm">
        <div class="card-header bg-white sticky-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="card-title">
                        <?php echo t('topics_page_title'); ?>
                    </h1>
                    <p class="text-muted">
                        <?php echo t('topics_page_description'); ?>
                    </p>
                </div>
            </div>
        </div>
        <div class="card-body has-sticky-header">


            <?php if (empty($themed_topics)): ?>
            <p class="mt-4">
                <?php echo t('no_topics_found'); ?>
            </p>
            <?php else: ?>
            <?php foreach ($themed_topics as $theme): ?>
            <div
                class="topic-group mt-3 <?php echo safe_htmlspecialchars($theme['key']); ?>">
                <h2 class="topic-group-title">
                    <?php echo safe_htmlspecialchars($theme['name']); ?>
                </h2>
                <hr>
                <div class="topic-grid">
                    <?php foreach ($theme['topics'] as $topic): ?>
                    <a href="index.php?page=obligations&topic_id=<?php echo $topic['id']; ?>"
                        class="topic-card-link">
                        <div class="topic-card">
                            <?php
                                            $icon_path = !empty($topic['icon_path']) ? $topic['icon_path'] : $default_icon_path;
                        ?>
                            <img src="<?php echo safe_htmlspecialchars($icon_path); ?>"
                                alt="<?php echo safe_htmlspecialchars($topic['name']); ?>"
                                class="topic-icon-img">
                            <h5 class="topic-card-title">
                                <?php echo safe_htmlspecialchars($topic['name']); ?>
                            </h5>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>

        </div>
    </div>
</div>