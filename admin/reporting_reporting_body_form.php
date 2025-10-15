<?php
$page_title = 'admin_reporting_body_form';
require_once 'includes/header.php';

// Initialize variables
$reporting_body = [];
$is_edit = false;
$error_message = '';
$success_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = get_db_connection('reporting');
        $pdo->beginTransaction();
        
        // Get form data
        $slug = trim($_POST['slug']);
        $url = trim($_POST['url']);
        $name_en = trim($_POST['name_en']);
        $name_hr = trim($_POST['name_hr']);
        $name_bs = trim($_POST['name_bs']);
        $name_sr = trim($_POST['name_sr']);
        $reporting_body_id = isset($_POST['reporting_body_id']) ? (int)$_POST['reporting_body_id'] : null;

        // Validate required fields
        if (empty($slug) || empty($name_en) || empty($name_hr) || empty($name_bs) || empty($name_sr)) {
            throw new Exception(t('admin_slug_and_translations_required'));
        }

        // Validate URL format if provided
        if (!empty($url) && !filter_var($url, FILTER_VALIDATE_URL)) {
            throw new Exception(t('admin_invalid_url_format'));
        }
        
        if ($reporting_body_id) {
            // Update existing reporting body
            
            // Check if slug is unique (excluding current record)
            $stmt = $pdo->prepare("SELECT id FROM reporting_bodies WHERE slug = ? AND id != ?");
            $stmt->execute([$slug, $reporting_body_id]);
            if ($stmt->fetch()) {
                throw new Exception(t('admin_slug_already_exists'));
            }
            
            // Update reporting body
            $stmt = $pdo->prepare("UPDATE reporting_bodies SET slug = ?, url = ? WHERE id = ?");
            debug_execute($stmt, [$slug, $url ?: null, $reporting_body_id]);

            // Update translations
            if (!empty($name_en)) {
                $stmt = $pdo->prepare("
                    INSERT INTO reporting_body_translations (reporting_body_id, language_code, name)
                    VALUES (?, 'en', ?)
                    ON CONFLICT (reporting_body_id, language_code)
                    DO UPDATE SET name = EXCLUDED.name
                ");
                debug_execute($stmt, [$reporting_body_id, $name_en]);
            }

            if (!empty($name_hr)) {
                $stmt = $pdo->prepare("
                    INSERT INTO reporting_body_translations (reporting_body_id, language_code, name)
                    VALUES (?, 'hr', ?)
                    ON CONFLICT (reporting_body_id, language_code)
                    DO UPDATE SET name = EXCLUDED.name
                ");
                debug_execute($stmt, [$reporting_body_id, $name_hr]);
            }

            if (!empty($name_bs)) {
                $stmt = $pdo->prepare("
                    INSERT INTO reporting_body_translations (reporting_body_id, language_code, name)
                    VALUES (?, 'bs', ?)
                    ON CONFLICT (reporting_body_id, language_code)
                    DO UPDATE SET name = EXCLUDED.name
                ");
                debug_execute($stmt, [$reporting_body_id, $name_bs]);
            }

            if (!empty($name_sr)) {
                $stmt = $pdo->prepare("
                    INSERT INTO reporting_body_translations (reporting_body_id, language_code, name)
                    VALUES (?, 'sr', ?)
                    ON CONFLICT (reporting_body_id, language_code)
                    DO UPDATE SET name = EXCLUDED.name
                ");
                debug_execute($stmt, [$reporting_body_id, $name_sr]);
            }

            debug_commit($pdo);
            if (!DEBUG_MODE) {
                header('Location: reporting_reporting_bodies.php?success=' . urlencode(t('admin_reporting_body_updated')));
                exit;
            }
            
        } else {
            // Create new reporting body
            
            // Check if slug is unique
            $stmt = $pdo->prepare("SELECT id FROM reporting_bodies WHERE slug = ?");
            $stmt->execute([$slug]);
            if ($stmt->fetch()) {
                throw new Exception(t('admin_slug_already_exists'));
            }
            
            // Insert reporting body
            $stmt = $pdo->prepare("INSERT INTO reporting_bodies (slug, url) VALUES (?, ?) RETURNING id");
            debug_execute($stmt, [$slug, $url ?: null]);
            if (!DEBUG_MODE) {
                $reporting_body_id = $stmt->fetchColumn();
            }

            // Insert translations
            if (!empty($name_en)) {
                $stmt = $pdo->prepare("INSERT INTO reporting_body_translations (reporting_body_id, language_code, name) VALUES (?, 'en', ?)");
                debug_execute($stmt, [$reporting_body_id, $name_en]);
            }

            if (!empty($name_hr)) {
                $stmt = $pdo->prepare("INSERT INTO reporting_body_translations (reporting_body_id, language_code, name) VALUES (?, 'hr', ?)");
                debug_execute($stmt, [$reporting_body_id, $name_hr]);
            }

            if (!empty($name_bs)) {
                $stmt = $pdo->prepare("INSERT INTO reporting_body_translations (reporting_body_id, language_code, name) VALUES (?, 'bs', ?)");
                debug_execute($stmt, [$reporting_body_id, $name_bs]);
            }

            if (!empty($name_sr)) {
                $stmt = $pdo->prepare("INSERT INTO reporting_body_translations (reporting_body_id, language_code, name) VALUES (?, 'sr', ?)");
                debug_execute($stmt, [$reporting_body_id, $name_sr]);
            }

            debug_commit($pdo);
            if (!DEBUG_MODE) {
                header('Location: reporting_reporting_bodies.php?success=' . urlencode(t('admin_reporting_body_created')));
                exit;
            }
        }
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $error_message = $e->getMessage();
    }
}

// Load existing reporting body for editing
if (isset($_GET['id'])) {
    $reporting_body_id = (int)$_GET['id'];
    $is_edit = true;
    $page_title = t('admin_edit_reporting_body');
    
    try {
        $pdo = get_db_connection('reporting');
        
        // Get reporting body data with translations
        $stmt = $pdo->prepare("
            SELECT rb.id, rb.slug, rb.url,
                   rbt_en.name as name_en,
                   rbt_hr.name as name_hr,
                   rbt_bs.name as name_bs,
                   rbt_sr.name as name_sr,
                   COUNT(o.id) as obligation_count
            FROM reporting_bodies rb
            LEFT JOIN reporting_body_translations rbt_en ON rb.id = rbt_en.reporting_body_id AND rbt_en.language_code = 'en'
            LEFT JOIN reporting_body_translations rbt_hr ON rb.id = rbt_hr.reporting_body_id AND rbt_hr.language_code = 'hr'
            LEFT JOIN reporting_body_translations rbt_bs ON rb.id = rbt_bs.reporting_body_id AND rbt_bs.language_code = 'bs'
            LEFT JOIN reporting_body_translations rbt_sr ON rb.id = rbt_sr.reporting_body_id AND rbt_sr.language_code = 'sr'
            LEFT JOIN obligations o ON rb.id = o.reporting_body_id
            WHERE rb.id = ?
            GROUP BY rb.id, rb.slug, rb.url, rbt_en.name, rbt_hr.name, rbt_bs.name, rbt_sr.name
        ");
        $stmt->execute([$reporting_body_id]);
        $reporting_body = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$reporting_body) {
            header('Location: reporting_reporting_bodies.php?error=' . urlencode(t('admin_reporting_body_not_found')));
            exit;
        }

    } catch (PDOException $e) {
        header('Location: reporting_reporting_bodies.php?error=' . urlencode(t('admin_database_error') . ': ' . $e->getMessage()));
        exit;
    }
} else {
    $page_title = t('admin_add_reporting_body');
}

?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3"><?php echo safe_htmlspecialchars($page_title); ?></h1>
                <a href="reporting_reporting_bodies.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> <?php echo t('admin_back_to_reporting_bodies'); ?>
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

            <!-- Form -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="bi bi-<?php echo $is_edit ? 'pencil' : 'plus-circle'; ?>"></i>
                        <?php echo $is_edit ? t('admin_edit') : t('admin_add'); ?> <?php echo t('admin_reporting_body'); ?>
                    </h5>
                </div>
                <div class="card-body">
                    <?php if ($is_edit && $reporting_body['obligation_count'] > 0): ?>
                        <div class="alert alert-info" role="alert">
                            <i class="bi bi-info-circle"></i>
                            <?php echo t('admin_reporting_body_in_use', ['count' => $reporting_body['obligation_count']]); ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" id="reportingBodyForm">
                        <?php if ($is_edit): ?>
                            <input type="hidden" name="reporting_body_id" value="<?php echo $reporting_body['id']; ?>">
                        <?php endif; ?>

                        <div class="row">
                            <!-- Left Column -->
                            <div class="col-md-6">
                                <h5 class="card-title mb-3"><?php echo t('admin_basic_information'); ?></h5>
                                
                                <div class="mb-3">
                                    <label for="slug" class="form-label"><?php echo t('admin_slug'); ?> <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="slug" name="slug" required
                                           value="<?php echo safe_htmlspecialchars($reporting_body['slug'] ?? ''); ?>"
                                           title="<?php echo t('admin_slug_title_text'); ?>">
                                    <div class="form-text">
                                        <?php echo t('admin_slug_help_text'); ?>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="url" class="form-label"><?php echo t('admin_website_url'); ?></label>
                                    <input type="url" class="form-control" id="url" name="url"
                                           value="<?php echo safe_htmlspecialchars($reporting_body['url'] ?? ''); ?>"
                                           placeholder="<?php echo t('admin_website_placeholder'); ?>">
                                    <div class="form-text">
                                        <?php echo t('admin_website_url_help'); ?>
                                    </div>
                                </div>

                                <?php if ($is_edit): ?>
                                    <div class="mb-3">
                                        <label class="form-label"><?php echo t('admin_current_usage'); ?></label>
                                        <div class="form-control-plaintext">
                                            <?php if ($reporting_body['obligation_count'] > 0): ?>
                                                <span class="badge bg-success"><?php echo $reporting_body['obligation_count']; ?> <?php echo t('admin_obligations'); ?></span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary"><?php echo t('admin_not_used'); ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Right Column -->
                            <div class="col-md-6">
                                <h5 class="card-title mb-3"><?php echo t('admin_translations'); ?></h5>
                                
                                <!-- English Translation -->
                                <div class="mb-4">
                                    <h6 class="text-primary"><?php echo t('admin_english_name'); ?> <span class="text-danger">*</span></h6>
                                    <div class="mb-3">
                                        <label for="name_en" class="form-label"><?php echo t('admin_name_label'); ?> <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="name_en" name="name_en" required
                                               value="<?php echo safe_htmlspecialchars($reporting_body['name_en'] ?? ''); ?>"
                                               placeholder="<?php echo t('admin_english_placeholder'); ?>">
                                    </div>
                                </div>

                                <!-- Croatian Translation -->
                                <div class="mb-4">
                                    <h6 class="text-warning"><?php echo t('admin_croatian_name'); ?> <span class="text-danger">*</span></h6>
                                    <div class="mb-3">
                                        <label for="name_hr" class="form-label"><?php echo t('admin_name_hr'); ?> <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="name_hr" name="name_hr" required
                                               value="<?php echo safe_htmlspecialchars($reporting_body['name_hr'] ?? ''); ?>"
                                               placeholder="<?php echo t('admin_croatian_placeholder'); ?>">
                                    </div>
                                </div>

                                <!-- Bosnian Translation -->
                                <div class="mb-4">
                                    <h6 class="text-success"><?php echo t('admin_bosnian_name'); ?> <span class="text-danger">*</span></h6>
                                    <div class="mb-3">
                                        <label for="name_bs" class="form-label"><?php echo t('admin_name_bs'); ?> <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="name_bs" name="name_bs" required
                                               value="<?php echo safe_htmlspecialchars($reporting_body['name_bs'] ?? ''); ?>"
                                               placeholder="<?php echo t('admin_bosnian_placeholder'); ?>">
                                    </div>
                                </div>

                                <!-- Serbian Translation -->
                                <div class="mb-4">
                                    <h6 class="text-info"><?php echo t('admin_serbian_cyrillic_name'); ?> <span class="text-danger">*</span></h6>
                                    <div class="mb-3">
                                        <label for="name_sr" class="form-label"><?php echo t('admin_name_sr'); ?> <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="name_sr" name="name_sr" required
                                               value="<?php echo safe_htmlspecialchars($reporting_body['name_sr'] ?? ''); ?>"
                                               placeholder="<?php echo t('admin_serbian_placeholder'); ?>"
                                               style="font-family: 'Times New Roman', serif;">
                                        <div class="form-text"><?php echo t('admin_serbian_instruction'); ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <hr>
                        
                        <div class="d-flex justify-content-end gap-2">
                            <a href="reporting_reporting_bodies.php" class="btn btn-secondary"><?php echo t('admin_cancel'); ?></a>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-floppy"></i> <?php echo $is_edit ? t('admin_update') : t('admin_create'); ?> <?php echo t('admin_reporting_body'); ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-generate slug from English name
    const nameEnInput = document.getElementById('name_en');
    const slugInput = document.getElementById('slug');
    const isEditing = <?php echo $is_edit ? 'true' : 'false'; ?>;
    
    if (!isEditing) {
        nameEnInput.addEventListener('input', function() {
            if (!slugInput.dataset.manuallyEdited) {
                const slug = this.value
                    .toLowerCase()
                    .replace(/[^a-zA-Z0-9\s-]/g, '')
                    .replace(/\s+/g, '-')
                    .replace(/-+/g, '-')
                    .trim('-');
                slugInput.value = slug;
            }
        });
        
        slugInput.addEventListener('input', function() {
            slugInput.dataset.manuallyEdited = 'true';
        });
    }
    
    // Form validation
    document.getElementById('reportingBodyForm').addEventListener('submit', function(e) {
        const requiredFields = ['slug', 'name_en'];
        let hasErrors = false;
        
        requiredFields.forEach(function(field) {
            const element = document.getElementById(field);
            if (!element.value.trim()) {
                element.classList.add('is-invalid');
                hasErrors = true;
            } else {
                element.classList.remove('is-invalid');
            }
        });
        

        
        // Validate URL format if provided
        const urlElement = document.getElementById('url');
        if (urlElement.value && !isValidUrl(urlElement.value)) {
            urlElement.classList.add('is-invalid');
            hasErrors = true;
            alert('<?php echo t('admin_invalid_url_format'); ?>');
        }
        
        if (hasErrors) {
            e.preventDefault();
            alert('<?php echo t('admin_fill_required_fields'); ?>');
        }
    });
    
    // URL validation function
    function isValidUrl(string) {
        try {
            new URL(string);
            return true;
        } catch (_) {
            return false;
        }
    }
    
    // Remove validation styling on input
    document.querySelectorAll('input, select, textarea').forEach(function(element) {
        element.addEventListener('input', function() {
            this.classList.remove('is-invalid');
        });
    });
});
</script>

<?php include 'includes/footer.php'; ?>
