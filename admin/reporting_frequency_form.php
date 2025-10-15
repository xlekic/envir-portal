<?php
$page_title = 'admin_frequency_form';
require_once 'includes/header.php';

// Initialize variables
$frequency = [];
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
        $name_en = trim($_POST['name_en']);
        $name_hr = trim($_POST['name_hr']);
        $name_bs = trim($_POST['name_bs']);
        $name_sr = trim($_POST['name_sr']);
        $frequency_id = isset($_POST['frequency_id']) ? (int)$_POST['frequency_id'] : null;

        // Validate required fields
        if (empty($slug) || empty($name_en) || empty($name_hr) || empty($name_bs) || empty($name_sr)) {
            throw new Exception(t('admin_slug_and_translations_required'));
        }

        // Validate slug format (alphanumeric, hyphens, underscores)
        if (!preg_match('/^[a-zA-Z0-9_-]+$/', $slug)) {
            throw new Exception(t('admin_slug_format_invalid'));
        }
        
        if ($frequency_id) {
            // Update existing frequency
            
            // Check if slug is unique (excluding current record)
            $stmt = $pdo->prepare("SELECT id FROM frequencies WHERE slug = ? AND id != ?");
            $stmt->execute([$slug, $frequency_id]);
            if ($stmt->fetch()) {
                throw new Exception(t('admin_slug_already_exists'));
            }
            
            // Update frequency
            $stmt = $pdo->prepare("UPDATE frequencies SET slug = ? WHERE id = ?");
            debug_execute($stmt, [$slug, $frequency_id]);

            // Update translations
            if (!empty($name_en)) {
                $stmt = $pdo->prepare("
                    INSERT INTO frequency_translations (frequency_id, language_code, name)
                    VALUES (?, 'en', ?)
                    ON CONFLICT (frequency_id, language_code)
                    DO UPDATE SET name = EXCLUDED.name
                ");
                debug_execute($stmt, [$frequency_id, $name_en]);
            }

            if (!empty($name_hr)) {
                $stmt = $pdo->prepare("
                    INSERT INTO frequency_translations (frequency_id, language_code, name)
                    VALUES (?, 'hr', ?)
                    ON CONFLICT (frequency_id, language_code)
                    DO UPDATE SET name = EXCLUDED.name
                ");
                debug_execute($stmt, [$frequency_id, $name_hr]);
            }

            if (!empty($name_bs)) {
                $stmt = $pdo->prepare("
                    INSERT INTO frequency_translations (frequency_id, language_code, name)
                    VALUES (?, 'bs', ?)
                    ON CONFLICT (frequency_id, language_code)
                    DO UPDATE SET name = EXCLUDED.name
                ");
                debug_execute($stmt, [$frequency_id, $name_bs]);
            }

            if (!empty($name_sr)) {
                $stmt = $pdo->prepare("
                    INSERT INTO frequency_translations (frequency_id, language_code, name)
                    VALUES (?, 'sr', ?)
                    ON CONFLICT (frequency_id, language_code)
                    DO UPDATE SET name = EXCLUDED.name
                ");
                debug_execute($stmt, [$frequency_id, $name_sr]);
            }

            debug_commit($pdo);
            if (!DEBUG_MODE) {
                header('Location: reporting_frequencies.php?success=' . urlencode(t('admin_frequency_updated_successfully')));
                exit;
            }
            
        } else {
            // Create new frequency
            
            // Check if slug is unique
            $stmt = $pdo->prepare("SELECT id FROM frequencies WHERE slug = ?");
            $stmt->execute([$slug]);
            if ($stmt->fetch()) {
                throw new Exception(t('admin_slug_already_exists'));
            }
            
            // Insert frequency
            $stmt = $pdo->prepare("INSERT INTO frequencies (slug) VALUES (?) RETURNING id");
            debug_execute($stmt, [$slug]);
            if (!DEBUG_MODE) {
                $frequency_id = $stmt->fetchColumn();
            }

            // Insert translations
            if (!empty($name_en)) {
                $stmt = $pdo->prepare("INSERT INTO frequency_translations (frequency_id, language_code, name) VALUES (?, 'en', ?)");
                debug_execute($stmt, [$frequency_id, $name_en]);
            }

            if (!empty($name_hr)) {
                $stmt = $pdo->prepare("INSERT INTO frequency_translations (frequency_id, language_code, name) VALUES (?, 'hr', ?)");
                debug_execute($stmt, [$frequency_id, $name_hr]);
            }

            if (!empty($name_bs)) {
                $stmt = $pdo->prepare("INSERT INTO frequency_translations (frequency_id, language_code, name) VALUES (?, 'bs', ?)");
                debug_execute($stmt, [$frequency_id, $name_bs]);
            }

            if (!empty($name_sr)) {
                $stmt = $pdo->prepare("INSERT INTO frequency_translations (frequency_id, language_code, name) VALUES (?, 'sr', ?)");
                debug_execute($stmt, [$frequency_id, $name_sr]);
            }

            debug_commit($pdo);
            if (!DEBUG_MODE) {
                header('Location: reporting_frequencies.php?success=' . urlencode(t('admin_frequency_created_successfully')));
                exit;
            }
        }
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $error_message = $e->getMessage();
    }
}

// Load existing frequency for editing
if (isset($_GET['id'])) {
    $frequency_id = (int)$_GET['id'];
    $is_edit = true;
    $page_title = 'admin_edit_frequency';
    
    try {
        $pdo = get_db_connection('reporting');
        
        // Get frequency data with translations
        $stmt = $pdo->prepare("
            SELECT f.id, f.slug,
                   ft_en.name as name_en,
                   ft_hr.name as name_hr,
                   ft_bs.name as name_bs,
                   ft_sr.name as name_sr,
                   COUNT(o.id) as obligation_count
            FROM frequencies f
            LEFT JOIN frequency_translations ft_en ON f.id = ft_en.frequency_id AND ft_en.language_code = 'en'
            LEFT JOIN frequency_translations ft_hr ON f.id = ft_hr.frequency_id AND ft_hr.language_code = 'hr'
            LEFT JOIN frequency_translations ft_bs ON f.id = ft_bs.frequency_id AND ft_bs.language_code = 'bs'
            LEFT JOIN frequency_translations ft_sr ON f.id = ft_sr.frequency_id AND ft_sr.language_code = 'sr'
            LEFT JOIN obligations o ON f.id = o.frequency_id
            WHERE f.id = ?
            GROUP BY f.id, f.slug, ft_en.name, ft_hr.name, ft_bs.name, ft_sr.name
        ");
        $stmt->execute([$frequency_id]);
        $frequency = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$frequency) {
            header('Location: reporting_frequencies.php?error=' . urlencode(t('admin_frequency_not_found')));
            exit;
        }
        
    } catch (PDOException $e) {
        header('Location: reporting_frequencies.php?error=' . urlencode(t('admin_database_error') . ': ' . $e->getMessage()));
        exit;
    }
} else {
    $page_title = 'admin_add_frequency';
}

?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3"><?php echo safe_htmlspecialchars(t($page_title)); ?></h1>
                <a href="reporting_frequencies.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> <?php echo t('admin_back_to_frequencies'); ?>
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
                        <?php echo $is_edit ? t('Uredi') : t('Dodaj'); ?> <?php echo t('admin_frequency'); ?>
                    </h5>
                </div>
                <div class="card-body">
                    <?php if ($is_edit && $frequency['obligation_count'] > 0): ?>
                        <div class="alert alert-info" role="alert">
                            <i class="bi bi-info-circle"></i>
                            <?php echo str_replace('{count}', $frequency['obligation_count'], t('admin_frequency_usage_warning')); ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" id="frequencyForm">
                        <?php if ($is_edit): ?>
                            <input type="hidden" name="frequency_id" value="<?php echo $frequency['id']; ?>">
                        <?php endif; ?>

                        <div class="row">
                            <!-- Left Column -->
                            <div class="col-md-6">
                                <h5 class="card-title mb-3"><?php echo t('admin_basic_information'); ?></h5>

                                <div class="mb-3">
                                    <label for="slug" class="form-label"><?php echo t('admin_slug'); ?> <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="slug" name="slug" required
                                           value="<?php echo safe_htmlspecialchars($frequency['slug'] ?? ''); ?>"
                                           pattern="[a-zA-Z0-9_-]+"
                                           title="<?php echo t('admin_slug_format_help'); ?>">
                                    <div class="form-text">
                                        <?php echo t('admin_slug_description'); ?>
                                    </div>
                                </div>

                                <?php if ($is_edit): ?>
                                    <div class="mb-3">
                                        <label class="form-label"><?php echo t('admin_current_usage'); ?></label>
                                        <div class="form-control-plaintext">
                                            <?php if ($frequency['obligation_count'] > 0): ?>
                                                <span class="badge bg-success"><?php echo $frequency['obligation_count']; ?> <?php echo t('admin_obligations'); ?></span>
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
                                    <h6 class="text-primary"><?php echo t('admin_english'); ?> <span class="text-danger">*</span></h6>
                                    <div class="mb-3">
                                        <label for="name_en" class="form-label"><?php echo t('admin_name'); ?> <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="name_en" name="name_en" required
                                               value="<?php echo safe_htmlspecialchars($frequency['name_en'] ?? ''); ?>"
                                               placeholder="<?php echo t('admin_frequency_placeholder_en'); ?>">
                                    </div>
                                </div>

                                <!-- Croatian Translation -->
                                <div class="mb-4">
                                    <h6 class="text-warning"><?php echo t('admin_croatian'); ?> <span class="text-danger">*</span></h6>
                                    <div class="mb-3">
                                        <label for="name_hr" class="form-label"><?php echo t('admin_name_hr'); ?> <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="name_hr" name="name_hr" required
                                               value="<?php echo safe_htmlspecialchars($frequency['name_hr'] ?? ''); ?>"
                                               placeholder="<?php echo t('admin_frequency_placeholder_hr'); ?>">
                                    </div>
                                </div>

                                <!-- Bosnian Translation -->
                                <div class="mb-4">
                                    <h6 class="text-success"><?php echo t('admin_bosnian'); ?> <span class="text-danger">*</span></h6>
                                    <div class="mb-3">
                                        <label for="name_bs" class="form-label"><?php echo t('admin_name_bs'); ?> <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="name_bs" name="name_bs" required
                                               value="<?php echo safe_htmlspecialchars($frequency['name_bs'] ?? ''); ?>"
                                               placeholder="<?php echo t('admin_frequency_placeholder_bs'); ?>">
                                    </div>
                                </div>

                                <!-- Serbian Translation -->
                                <div class="mb-4">
                                    <h6 class="text-info"><?php echo t('admin_serbian_cyrillic'); ?> <span class="text-danger">*</span></h6>
                                    <div class="mb-3">
                                        <label for="name_sr" class="form-label"><?php echo t('admin_name_sr'); ?> <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="name_sr" name="name_sr" required
                                               value="<?php echo safe_htmlspecialchars($frequency['name_sr'] ?? ''); ?>"
                                               placeholder="<?php echo t('admin_frequency_placeholder_sr'); ?>"
                                               style="font-family: 'Times New Roman', serif;">
                                        <div class="form-text"><?php echo t('admin_serbian_instruction'); ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <hr>
                        
                        <div class="d-flex justify-content-end gap-2">
                            <a href="reporting_frequencies.php" class="btn btn-secondary"><?php echo t('admin_cancel'); ?></a>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-floppy"></i> <?php echo $is_edit ? t('admin_update') : t('admin_create'); ?> <?php echo t('admin_frequency'); ?>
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
    document.getElementById('frequencyForm').addEventListener('submit', function(e) {
        const requiredFields = ['slug', 'name_en', 'name_hr', 'name_bs', 'name_sr'];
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

        // Validate slug pattern
        const slugElement = document.getElementById('slug');
        const slugPattern = /^[a-zA-Z0-9_-]+$/;
        if (slugElement.value && !slugPattern.test(slugElement.value)) {
            slugElement.classList.add('is-invalid');
            hasErrors = true;
            alert('<?php echo t('admin_slug_format_alert'); ?>');
        }

        if (hasErrors) {
            e.preventDefault();
            alert('<?php echo t('admin_required_fields_alert'); ?>');
        }
    });
    
    // Remove validation styling on input
    document.querySelectorAll('input, select, textarea').forEach(function(element) {
        element.addEventListener('input', function() {
            this.classList.remove('is-invalid');
        });
    });
});
</script>

<?php include 'includes/footer.php'; ?>
