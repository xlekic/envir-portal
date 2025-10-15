<?php
// admin/reporting_stakeholder_form.php
$page_title = 'admin_stakeholder_form';
require_once 'includes/header.php';

// Initialize variables
$stakeholder = null;
$levels = [];
$error_message = '';
$success_message = '';
$is_edit = false;

// Define available levels
$levels = ['State', 'FBiH', 'RS', 'BD', 'EU'];

// Get stakeholder ID if editing
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $stakeholder_id = (int)$_GET['id'];
    $is_edit = true;

    // Get stakeholder details with translations
    try {
        $pdo = get_db_connection('reporting');

        // Get stakeholder with translations for all 4 languages
        $stmt = $pdo->prepare("
            SELECT s.*,
                   st_en.name as name_en,
                   st_bs.name as name_bs,
                   st_hr.name as name_hr,
                   st_sr.name as name_sr
            FROM stakeholders s
            LEFT JOIN stakeholder_translations st_en ON s.id = st_en.stakeholder_id AND st_en.language_code = 'en'
            LEFT JOIN stakeholder_translations st_bs ON s.id = st_bs.stakeholder_id AND st_bs.language_code = 'bs'
            LEFT JOIN stakeholder_translations st_hr ON s.id = st_hr.stakeholder_id AND st_hr.language_code = 'hr'
            LEFT JOIN stakeholder_translations st_sr ON s.id = st_sr.stakeholder_id AND st_sr.language_code = 'sr'
            WHERE s.id = ?
        ");
        $stmt->execute([$stakeholder_id]);
        $stakeholder = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$stakeholder) {
            header('Location: reporting_stakeholders.php?error=' . urlencode(t('admin_stakeholder_not_found')));
            exit;
        }

        $page_title = 'admin_edit_stakeholder';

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

        // Validate email format if provided
        if (!empty($_POST['contact_email']) && !filter_var($_POST['contact_email'], FILTER_VALIDATE_EMAIL)) {
            throw new Exception(t('admin_please_enter_valid_email'));
        }

        // Prepare basic stakeholder data
        // Note: stakeholders.name is used as slug, display names go to translations table
        $name = trim($_POST['name']); // This is the slug from the form
        $level = !empty($_POST['level']) ? $_POST['level'] : null;
        $stakeholder_level = !empty($_POST['stakeholder_level']) ? trim($_POST['stakeholder_level']) : null;
        $nfp = isset($_POST['nfp']) ? 1 : 0;
        $entity_type = !empty($_POST['entity_type']) ? (int)$_POST['entity_type'] : null;
        $role_slug = (!empty($_POST['role_slug']) && $_POST['role_slug'] !== '-') ? trim($_POST['role_slug']) : null;
        $additional_role_slug = (!empty($_POST['additional_role_slug']) && $_POST['additional_role_slug'] !== '-') ? trim($_POST['additional_role_slug']) : null;

        $pdo->beginTransaction();

        if ($is_edit) {
            // Update existing stakeholder
            $sql = "
                UPDATE stakeholders
                SET name = ?, level = ?, stakeholder_level = ?, \"NFP\" = ?, entity_type = ?,
                    role_slug = ?, additional_role_slug = ?
                WHERE id = ?
            ";
            $stmt = $pdo->prepare($sql);
            debug_execute($stmt, [$name, $level, $stakeholder_level, $nfp, $entity_type, $role_slug, $additional_role_slug, $stakeholder_id], $sql);

            // Delete existing translations
            $delete_sql = "DELETE FROM stakeholder_translations WHERE stakeholder_id = ?";
            $delete_stmt = $pdo->prepare($delete_sql);
            debug_execute($delete_stmt, [$stakeholder_id], $delete_sql);

        } else {
            // Create new stakeholder
            $insert_sql = "
                INSERT INTO stakeholders (name, level, stakeholder_level, \"NFP\", entity_type, role_slug, additional_role_slug)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ";
            $stmt = $pdo->prepare($insert_sql);
            debug_execute($stmt, [$name, $level, $stakeholder_level, $nfp, $entity_type, $role_slug, $additional_role_slug], $insert_sql);
            if (!DEBUG_MODE) {
                $stakeholder_id = $pdo->lastInsertId();
            }
        }

        // Insert translations for all 4 languages
        $languages = ['en', 'bs', 'hr', 'sr'];
        foreach ($languages as $lang) {
            $lang_name = trim($_POST["name_$lang"] ?? '');

            // Only insert if name is provided
            if (!empty($lang_name)) {
                $trans_sql = "
                    INSERT INTO stakeholder_translations (stakeholder_id, language_code, name)
                    VALUES (?, ?, ?)
                ";
                $insert_stmt = $pdo->prepare($trans_sql);
                debug_execute($insert_stmt, [$stakeholder_id, $lang, $lang_name], $trans_sql);
            }
        }

        debug_commit($pdo);

        if ($is_edit) {
            $success_message = t('admin_stakeholder_updated_successfully');
        } else {
            // Redirect after successful creation
            header('Location: reporting_stakeholders.php?success=' . urlencode(t('admin_stakeholder_created_successfully')));
            exit;
        }

    } catch (Exception $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error_message = t('admin_error_saving_stakeholder') . ': ' . $e->getMessage();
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
                <h1 class="h3"><?php echo t($page_title); ?></h1>
                <a href="reporting_stakeholders.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> <?php echo t('admin_back_to_stakeholders'); ?>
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
                    <form method="POST" id="stakeholderForm">
                        <div class="row">
                            <!-- Left Column - Basic Information -->
                            <div class="col-md-6">
                                <h5 class="card-title mb-3">
                                    <?php echo t('admin_basic_information'); ?>
                                </h5>

                                <div class="mb-3">
                                    <label for="name" class="form-label"><?php echo t('admin_slug'); ?></label>
                                    <input type="text" class="form-control" id="name" name="name"
                                           value="<?php echo safe_htmlspecialchars($stakeholder['name'] ?? ''); ?>"
                                           placeholder="<?php echo t('admin_enter_slug'); ?>">
                                    <div class="form-text"><?php echo t('admin_slug_description'); ?></div>
                                </div>

                                <div class="mb-3">
                                    <label for="level" class="form-label"><?php echo t('admin_level'); ?></label>
                                    <select class="form-select" id="level" name="level">
                                        <option value=""><?php echo t('admin_select_level'); ?></option>
                                        <?php foreach ($levels as $level_option): ?>
                                            <option value="<?php echo safe_htmlspecialchars($level_option); ?>"
                                                    <?php echo ($stakeholder['level'] ?? '') == $level_option ? 'selected' : ''; ?>>
                                                <?php echo safe_htmlspecialchars($level_option); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="stakeholder_level" class="form-label"><?php echo t('admin_stakeholder_level'); ?></label>
                                    <select class="form-select" id="stakeholder_level" name="stakeholder_level">
                                        <option value="0" <?php echo ($stakeholder['stakeholder_level'] ?? '') == '0' ? 'selected' : ''; ?>>-</option>
                                        <option value="1" <?php echo ($stakeholder['stakeholder_level'] ?? '') == '1' ? 'selected' : ''; ?>>1</option>
                                        <option value="2" <?php echo ($stakeholder['stakeholder_level'] ?? '') == '2' ? 'selected' : ''; ?>>2</option>
                                        <option value="3" <?php echo ($stakeholder['stakeholder_level'] ?? '') == '3' ? 'selected' : ''; ?>>3</option>
                                        <option value="4" <?php echo ($stakeholder['stakeholder_level'] ?? '') == '4' ? 'selected' : ''; ?>>4</option>
                                        <option value="5" <?php echo ($stakeholder['stakeholder_level'] ?? '') == '5' ? 'selected' : ''; ?>>5</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="nfp" name="nfp" value="1"
                                               <?php echo ($stakeholder['NFP'] ?? false) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="nfp">
                                            <?php echo t('admin_nfp'); ?> (<?php echo t('admin_national_focal_point'); ?>)
                                        </label>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="entity_type" class="form-label"><?php echo t('admin_entity_type'); ?></label>
                                    <select class="form-select" id="entity_type" name="entity_type">
                                        <option value=""><?php echo t('admin_select_entity_type'); ?></option>
                                        <option value="1" <?php echo ($stakeholder['entity_type'] ?? '') == '1' ? 'selected' : ''; ?>><?php echo t('admin_organization'); ?></option>
                                        <option value="2" <?php echo ($stakeholder['entity_type'] ?? '') == '2' ? 'selected' : ''; ?>><?php echo t('admin_sector'); ?></option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="role_slug" class="form-label"><?php echo t('admin_role'); ?></label>
                                    <select class="form-select" id="role_slug" name="role_slug">
                                        <option value="-" <?php echo (empty($stakeholder['role_slug']) || $stakeholder['role_slug'] === null) ? 'selected' : ''; ?>>-</option>
                                        <option value="role_ims_state_node" <?php echo ($stakeholder['role_slug'] ?? '') == 'role_ims_state_node' ? 'selected' : ''; ?>><?php echo t('role_ims_state_node'); ?></option>
                                        <option value="role_ims_entity_node" <?php echo ($stakeholder['role_slug'] ?? '') == 'role_ims_entity_node' ? 'selected' : ''; ?>><?php echo t('role_ims_entity_node'); ?></option>
                                        <option value="role_ims_district_node" <?php echo ($stakeholder['role_slug'] ?? '') == 'role_ims_district_node' ? 'selected' : ''; ?>><?php echo t('role_ims_district_node'); ?></option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="additional_role_slug" class="form-label"><?php echo t('admin_additional_role'); ?></label>
                                    <select class="form-select" id="additional_role_slug" name="additional_role_slug">
                                        <option value="-" <?php echo (empty($stakeholder['additional_role_slug']) || $stakeholder['additional_role_slug'] === null) ? 'selected' : ''; ?>>-</option>
                                        <option value="role_data_integration_coordination" <?php echo ($stakeholder['additional_role_slug'] ?? '') == 'role_data_integration_coordination' ? 'selected' : ''; ?>><?php echo t('role_data_integration_coordination'); ?></option>
                                        <option value="role_coordinating_entity_energy" <?php echo ($stakeholder['additional_role_slug'] ?? '') == 'role_coordinating_entity_energy' ? 'selected' : ''; ?>><?php echo t('role_coordinating_entity_energy'); ?></option>
                                    </select>
                                </div>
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
                                        <label for="name_en" class="form-label"><?php echo t('admin_name'); ?> <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="name_en" name="name_en" required
                                               value="<?php echo safe_htmlspecialchars($stakeholder['name_en'] ?? ''); ?>"
                                               placeholder="<?php echo t('admin_enter_stakeholder_name'); ?>">
                                    </div>
                                </div>

                                <!-- Bosnian Translation -->
                                <div class="mb-4">
                                    <h6 class="text-success">
                                        <?php echo t('admin_bosnian'); ?>
                                    </h6>
                                    <div class="mb-3">
                                        <label for="name_bs" class="form-label"><?php echo t('admin_name'); ?></label>
                                        <input type="text" class="form-control" id="name_bs" name="name_bs"
                                               value="<?php echo safe_htmlspecialchars($stakeholder['name_bs'] ?? ''); ?>"
                                               placeholder="<?php echo t('admin_enter_stakeholder_name'); ?>">
                                    </div>
                                </div>

                                <!-- Croatian Translation -->
                                <div class="mb-4">
                                    <h6 class="text-info">
                                        <?php echo t('admin_croatian'); ?>
                                    </h6>
                                    <div class="mb-3">
                                        <label for="name_hr" class="form-label"><?php echo t('admin_name'); ?></label>
                                        <input type="text" class="form-control" id="name_hr" name="name_hr"
                                               value="<?php echo safe_htmlspecialchars($stakeholder['name_hr'] ?? ''); ?>"
                                               placeholder="<?php echo t('admin_enter_stakeholder_name'); ?>">
                                    </div>
                                </div>

                                <!-- Serbian Translation -->
                                <div class="mb-4">
                                    <h6 class="text-warning">
                                        <?php echo t('admin_serbian'); ?>
                                    </h6>
                                    <div class="mb-3">
                                        <label for="name_sr" class="form-label"><?php echo t('admin_name'); ?></label>
                                        <input type="text" class="form-control" id="name_sr" name="name_sr"
                                               value="<?php echo safe_htmlspecialchars($stakeholder['name_sr'] ?? ''); ?>"
                                               placeholder="<?php echo t('admin_enter_stakeholder_name'); ?>">
                                    </div>
                                </div>
                            </div>
                        </div>



                        <div class="row">
                            <div class="col-12">
                                <hr>
                                <div class="d-flex justify-content-end gap-2">
                                    <a href="reporting_stakeholders.php" class="btn btn-secondary"><?php echo t('admin_cancel'); ?></a>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-save"></i> <?php echo $is_edit ? t('admin_update') : t('admin_create'); ?> <?php echo t('admin_save_stakeholder'); ?>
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
    document.getElementById('stakeholderForm').addEventListener('submit', function(e) {
        const nameEn = document.getElementById('name_en').value.trim();

        if (!nameEn) {
            e.preventDefault();
            document.getElementById('name_en').classList.add('is-invalid');
            alert('<?php echo t('admin_english_name_required'); ?>');
            // Focus on the English name field to show the error
            document.getElementById('name_en').focus();
            return;
        }

        // Validate email if provided
        const email = document.getElementById('contact_email').value.trim();
        if (email && !isValidEmail(email)) {
            e.preventDefault();
            document.getElementById('contact_email').classList.add('is-invalid');
            alert('<?php echo t('admin_please_enter_valid_email_address'); ?>');
            return;
        }

        // Validate website URL if provided
        const website = document.getElementById('website').value.trim();
        if (website && !isValidURL(website)) {
            e.preventDefault();
            document.getElementById('website').classList.add('is-invalid');
            alert('<?php echo t('admin_please_enter_valid_website_url'); ?>.');
            return;
        }
    });

    // Remove validation styling on input
    document.querySelectorAll('input, select, textarea').forEach(function(element) {
        element.addEventListener('input', function() {
            this.classList.remove('is-invalid');
        });
    });

    // Helper functions
    function isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }

    function isValidURL(url) {
        try {
            new URL(url);
            return url.startsWith('http://') || url.startsWith('https://');
        } catch {
            return false;
        }
    }
});
</script>

<?php include 'includes/footer.php'; ?>
