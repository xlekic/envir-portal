<?php
$page_title = 'admin_topic_form';
require_once 'includes/header.php';

// Initialize variables
$topic = null;
$error_message = '';
$success_message = '';
$is_edit = false;

// Get topic ID if editing
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $topic_id = (int)$_GET['id'];
    $is_edit = true;

    // Get topic details with translations
    try {
        $pdo = get_db_connection('reporting');

        // Get topic with translations for all 4 languages
        $stmt = $pdo->prepare("
            SELECT t.*,
                   tt_en.name as name_en,
                   tt_bs.name as name_bs,
                   tt_hr.name as name_hr,
                   tt_sr.name as name_sr
            FROM topics t
            LEFT JOIN topic_translations tt_en ON t.id = tt_en.topic_id AND tt_en.language_code = 'en'
            LEFT JOIN topic_translations tt_bs ON t.id = tt_bs.topic_id AND tt_bs.language_code = 'bs'
            LEFT JOIN topic_translations tt_hr ON t.id = tt_hr.topic_id AND tt_hr.language_code = 'hr'
            LEFT JOIN topic_translations tt_sr ON t.id = tt_sr.topic_id AND tt_sr.language_code = 'sr'
            WHERE t.id = ?
        ");
        $stmt->execute([$topic_id]);
        $topic = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$topic) {
            header('Location: reporting_topics.php?error=' . urlencode(t('admin_topic_not_found')));
            exit;
        }

        $page_title = 'admin_edit_topic';

    } catch (PDOException $e) {
        $error_message = t('admin_database_error') . ': ' . $e->getMessage();
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $pdo = get_db_connection('reporting');

        // Validate required fields - at least English name is required
        if (empty($_POST['name_en'])) {
            throw new Exception(t('admin_english_name_required'));
        }

        // Prepare basic topic data (English as default)
        $name = trim($_POST['name_en']);

        $pdo->beginTransaction();

        if ($is_edit) {
            // Update existing topic
            $stmt = $pdo->prepare("
                UPDATE topics
                SET name = ?, updated_at = NOW()
                WHERE id = ?
            ");
            debug_execute($stmt, [$name, $topic_id]);

            // Delete existing translations
            $delete_stmt = $pdo->prepare("DELETE FROM topic_translations WHERE topic_id = ?");
            debug_execute($delete_stmt, [$topic_id]);

        } else {
            // Create new topic
            $stmt = $pdo->prepare("
                INSERT INTO topics (name, created_at, updated_at)
                VALUES (?, NOW(), NOW())
            ");
            debug_execute($stmt, [$name]);
            if (!DEBUG_MODE) {
                $topic_id = $pdo->lastInsertId();
            }
        }

        // Insert translations for all 4 languages
        $languages = ['en', 'bs', 'hr', 'sr'];
        foreach ($languages as $lang) {
            $lang_name = trim($_POST["name_$lang"] ?? '');

            // Only insert if name is provided
            if (!empty($lang_name)) {
                $insert_stmt = $pdo->prepare("
                    INSERT INTO topic_translations (topic_id, language_code, name)
                    VALUES (?, ?, ?)
                ");
                debug_execute($insert_stmt, [$topic_id, $lang, $lang_name]);
            }
        }

        debug_commit($pdo);

        if ($is_edit) {
            $success_message = t('admin_topic_updated_successfully');
        } else {
            // Redirect after successful creation
            header('Location: reporting_topics.php?success=' . urlencode(t('admin_topic_created_successfully')));
            exit;
        }

    } catch (Exception $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error_message = t('admin_error_saving_topic') . ': ' . $e->getMessage();
    } catch (PDOException $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error_message = t('admin_database_error') . ': ' . $e->getMessage();
    }
}


?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3">
                    <?php echo safe_htmlspecialchars(t($page_title)); ?>
                </h1>
                <a href="reporting_topics.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Back to Topics
                </a>
            </div>

            <?php if ($error_message): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo safe_htmlspecialchars($error_message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <?php if ($success_message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo safe_htmlspecialchars($success_message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-body">
                    <form method="POST" id="topicForm">
                        <div class="row">
                            <!-- Left Column - Basic Information -->
                            <div class="col-md-6">
                                <h5 class="card-title mb-3">
                                    <?php echo t('admin_basic_information'); ?>
                                </h5>

                                <?php if ($is_edit && $topic && !empty($topic['theme'])): ?>
                                <div class="mb-3">
                                    <label
                                        class="form-label"><?php echo t('admin_theme'); ?></label>
                                    <div class="form-control-plaintext">
                                        <i class="bi bi-tag text-muted"></i>
                                        <?php echo safe_htmlspecialchars(t($topic['theme'])); ?>
                                    </div>

                                </div>
                                <?php endif; ?>
                            </div>

                            <!-- Right Column - Translations -->
                            <div class="col-md-6">
                                <h5 class="card-title mb-3">
                                    <?php echo t('admin_translations'); ?>
                                </h5>

                                <!-- English Translation -->
                                <div class="mb-4">
                                    <h6 class="text-primary">
                                        <?php echo t('admin_english'); ?>
                                    </h6>
                                    <div class="mb-3">
                                        <label for="name_en"
                                            class="form-label"><?php echo t('admin_name'); ?>
                                            <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="name_en" name="name_en" required
                                            value="<?php echo safe_htmlspecialchars($topic['name_en'] ?? ''); ?>"
                                            placeholder="<?php echo t('admin_enter_topic_name'); ?>">
                                    </div>
                                </div>

                                <!-- Bosnian Translation -->
                                <div class="mb-4">
                                    <h6 class="text-success">
                                        <?php echo t('admin_bosnian'); ?>
                                    </h6>
                                    <div class="mb-3">
                                        <label for="name_bs"
                                            class="form-label"><?php echo t('admin_name'); ?></label>
                                        <input type="text" class="form-control" id="name_bs" name="name_bs"
                                            value="<?php echo safe_htmlspecialchars($topic['name_bs'] ?? ''); ?>"
                                            placeholder="<?php echo t('admin_enter_topic_name'); ?>">
                                    </div>
                                </div>

                                <!-- Croatian Translation -->
                                <div class="mb-4">
                                    <h6 class="text-info">
                                        <?php echo t('admin_croatian'); ?>
                                    </h6>
                                    <div class="mb-3">
                                        <label for="name_hr"
                                            class="form-label"><?php echo t('admin_name'); ?></label>
                                        <input type="text" class="form-control" id="name_hr" name="name_hr"
                                            value="<?php echo safe_htmlspecialchars($topic['name_hr'] ?? ''); ?>"
                                            placeholder="<?php echo t('admin_enter_topic_name'); ?>">
                                    </div>
                                </div>

                                <!-- Serbian Translation -->
                                <div class="mb-4">
                                    <h6 class="text-warning">
                                        <?php echo t('admin_serbian'); ?>
                                    </h6>
                                    <div class="mb-3">
                                        <label for="name_sr"
                                            class="form-label"><?php echo t('admin_name'); ?></label>
                                        <input type="text" class="form-control" id="name_sr" name="name_sr"
                                            value="<?php echo safe_htmlspecialchars($topic['name_sr'] ?? ''); ?>"
                                            placeholder="<?php echo t('admin_enter_topic_name'); ?>">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-12">
                                <hr>
                                <div class="d-flex justify-content-end gap-2">
                                    <a href="reporting_topics.php"
                                        class="btn btn-secondary"><?php echo t('admin_cancel'); ?></a>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-save"></i>
                                        <?php echo $is_edit ? t('admin_update') : t('admin_create'); ?>
                                        <?php echo t('admin_topic'); ?>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>


        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Form validation
        document.getElementById('topicForm').addEventListener('submit', function(e) {
            const nameEn = document.getElementById('name_en').value.trim();

            if (!nameEn) {
                e.preventDefault();
                document.getElementById('name_en').classList.add('is-invalid');
                alert(
                    '<?php echo t('admin_english_name_required'); ?>'
                    );
                return;
            }

            // Remove validation styling
            document.getElementById('name_en').classList.remove('is-invalid');
        });

        // Remove validation styling on input
        document.querySelectorAll('input').forEach(function(element) {
            element.addEventListener('input', function() {
                this.classList.remove('is-invalid');
            });
        });
    });
</script>

<?php include 'includes/footer.php'; ?>
