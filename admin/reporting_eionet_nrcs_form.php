<?php
$page_title = 'admin_eionet_nrc_form';
require_once 'includes/header.php';

// Initialize variables
$nrc = [];
$is_edit = false;
$error_message = '';
$success_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = get_db_connection('reporting');
        $pdo->beginTransaction();

        // Get form data
        $id_nrc = (int)$_POST['id_nrc'];
        $salutation = trim($_POST['salutation']);
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $organisation = ''; // Handled through stakeholder association
        $eionet_groups = ''; // Handled through group selection
        $group_ids = isset($_POST['group_ids']) ? $_POST['group_ids'] : [];
        $stakeholder_id = isset($_POST['stakeholder_ids']) && !empty($_POST['stakeholder_ids'][0]) ? (int)$_POST['stakeholder_ids'][0] : null;

        // Validate required fields
        if (empty($id_nrc) || empty($name)) {
            throw new Exception(t('admin_nrc_id_and_name_required'));
        }

        if ($is_edit) {
            // Update existing NRC

            // Update NRC record
            $stmt = $pdo->prepare("UPDATE eionet_nrcs SET salutation = ?, name = ?, email = ? WHERE id_nrc = ?");
            debug_execute($stmt, [$salutation, $name, $email, $id_nrc]);

            // Update EIONET group relationships
            $delete_groups_stmt = $pdo->prepare("DELETE FROM eionet_nrcs_eionet_groups WHERE eionet_nrc_id = ?");
            debug_execute($delete_groups_stmt, [$id_nrc]);
            if (!empty($group_ids)) {
                $group_stmt = $pdo->prepare("INSERT INTO eionet_nrcs_eionet_groups (eionet_nrc_id, eionet_group_id) VALUES (?, ?)");
                foreach ($group_ids as $group_id) {
                    debug_execute($group_stmt, [$id_nrc, $group_id]);
                }
            }

            // Update stakeholder relationships
            $delete_stakeholders_stmt = $pdo->prepare("DELETE FROM eionet_nrcs_stakeholders WHERE eionet_nrc_id = ?");
            debug_execute($delete_stakeholders_stmt, [$id_nrc]);
            if ($stakeholder_id) {
                $stakeholder_stmt = $pdo->prepare("INSERT INTO eionet_nrcs_stakeholders (eionet_nrc_id, stakeholder_id) VALUES (?, ?)");
                debug_execute($stakeholder_stmt, [$id_nrc, $stakeholder_id]);
            }

            debug_commit($pdo);
            if (!DEBUG_MODE) {
                header('Location: reporting_eionet_nrcs.php?success=' . urlencode(t('admin_nrc_updated_successfully')));
                exit;
            }

        } else {
            // Create new NRC

            // Check if NRC ID already exists
            $stmt = $pdo->prepare("SELECT id_nrc FROM eionet_nrcs WHERE id_nrc = ?");
            $stmt->execute([$id_nrc]);
            if ($stmt->fetch()) {
                throw new Exception(t('admin_nrc_id_already_exists'));
            }

            // Insert NRC record
            $stmt = $pdo->prepare("INSERT INTO eionet_nrcs (id_nrc, salutation, name, email) VALUES (?, ?, ?, ?)");
            debug_execute($stmt, [$id_nrc, $salutation, $name, $email]);

            // Handle EIONET group relationships
            if (!empty($group_ids)) {
                $group_stmt = $pdo->prepare("INSERT INTO eionet_nrcs_eionet_groups (eionet_nrc_id, eionet_group_id) VALUES (?, ?)");
                foreach ($group_ids as $group_id) {
                    debug_execute($group_stmt, [$id_nrc, $group_id]);
                }
            }

            // Handle stakeholder relationships
            if ($stakeholder_id) {
                $stakeholder_stmt = $pdo->prepare("INSERT INTO eionet_nrcs_stakeholders (eionet_nrc_id, stakeholder_id) VALUES (?, ?)");
                debug_execute($stakeholder_stmt, [$id_nrc, $stakeholder_id]);
            }

            debug_commit($pdo);
            if (!DEBUG_MODE) {
                header('Location: reporting_eionet_nrcs.php?success=' . urlencode(t('admin_nrc_created_successfully')));
                exit;
            }
        }

    } catch (Exception $e) {
        $pdo->rollBack();
        $error_message = $e->getMessage();
    }
}

// Load existing NRC for editing
if (isset($_GET['id'])) {
    $nrc_id = (int)$_GET['id'];
    $is_edit = true;
    $page_title = t('admin_edit_eionet_nrc');

    try {
        $pdo = get_db_connection('reporting');

        // Get NRC data
        $stmt = $pdo->prepare("SELECT * FROM eionet_nrcs WHERE id_nrc = ?");
        $stmt->execute([$nrc_id]);
        $nrc = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$nrc) {
            header('Location: reporting_eionet_nrcs.php?error=' . urlencode(t('admin_nrc_not_found')));
            exit;
        }

        // Get associated groups
        $stmt = $pdo->prepare("SELECT eionet_group_id FROM eionet_nrcs_eionet_groups WHERE eionet_nrc_id = ?");
        $stmt->execute([$nrc_id]);
        $nrc['group_ids'] = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // Get associated stakeholders
        $stmt = $pdo->prepare("SELECT stakeholder_id FROM eionet_nrcs_stakeholders WHERE eionet_nrc_id = ?");
        $stmt->execute([$nrc_id]);
        $nrc['stakeholder_ids'] = $stmt->fetchAll(PDO::FETCH_COLUMN);

    } catch (PDOException $e) {
        header('Location: reporting_eionet_nrcs.php?error=' . urlencode(t('admin_database_error') . ': ' . $e->getMessage()));
        exit;
    }
} else {
    $page_title = t('admin_add_eionet_nrc');
}

// Get available groups for selection
try {
    $pdo = get_db_connection('reporting');
    $current_lang = get_current_admin_language();

    $groups_stmt = $pdo->prepare("
        SELECT eg.id_group, eg.slug, eg.group_type,
               COALESCE(egt_current.group_name, egt_en.group_name, eg.slug) as display_name
        FROM eionet_groups eg
        LEFT JOIN eionet_groups_translations egt_current ON eg.id_group = egt_current.eionet_group_id AND egt_current.language_code = ?
        LEFT JOIN eionet_groups_translations egt_en ON eg.id_group = egt_en.eionet_group_id AND egt_en.language_code = 'en'
        ORDER BY COALESCE(egt_current.group_name, egt_en.group_name, eg.slug)
    ");
    $groups_stmt->execute([$current_lang]);
    $available_groups = $groups_stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get available stakeholders for selection
    $stakeholders_stmt = $pdo->prepare("
        SELECT s.id,
               COALESCE(st_current.name, st_en.name, s.id::text) as display_name
        FROM stakeholders s
        LEFT JOIN stakeholder_translations st_current ON s.id = st_current.stakeholder_id AND st_current.language_code = ?
        LEFT JOIN stakeholder_translations st_en ON s.id = st_en.stakeholder_id AND st_en.language_code = 'en'
        ORDER BY COALESCE(st_current.name, st_en.name, s.id::text)
    ");
    $stakeholders_stmt->execute([$current_lang]);
    $available_stakeholders = $stakeholders_stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $available_groups = [];
    $available_stakeholders = [];
}

?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3">
                    <?php echo safe_htmlspecialchars($page_title); ?>
                </h1>
                <a href="reporting_eionet_nrcs.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> <?php echo t('admin_back_to_eionet_timeline'); ?>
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
                        <?php echo $is_edit ? t('admin_edit') : t('admin_add'); ?> NRC
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" id="nrcForm">
                        <div class="row">
                            <div class="col-md-6">
                                <h5 class="card-title mb-3"><?php echo t('admin_basic_information'); ?></h5>

                                <div class="mb-3">
                                    <label for="id_nrc" class="form-label"><?php echo t('admin_nrc_id'); ?> <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="id_nrc" name="id_nrc" required
                                        value="<?php echo safe_htmlspecialchars($nrc['id_nrc'] ?? ''); ?>"
                                        <?php echo $is_edit ? 'readonly' : ''; ?>>
                                    <div class="form-text">
                                        <?php echo $is_edit ? t('admin_nrc_id_cannot_be_changed') : t('admin_unique_identifier_for_nrc'); ?>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="salutation" class="form-label"><?php echo t('admin_salutation'); ?></label>
                                    <select class="form-select" id="salutation" name="salutation">
                                        <option value="">
                                            <?php echo t('admin_select_salutation'); ?>
                                        </option>
                                        <option value="Mr." <?php echo ($nrc['salutation'] ?? '') == 'Mr.' ? 'selected' : ''; ?>>
                                            <?php echo t('admin_mr'); ?>
                                        </option>
                                        <option value="Ms." <?php echo ($nrc['salutation'] ?? '') == 'Ms.' ? 'selected' : ''; ?>>
                                            <?php echo t('admin_ms'); ?>
                                        </option>
                                        <option value="Mrs." <?php echo ($nrc['salutation'] ?? '') == 'Mrs.' ? 'selected' : ''; ?>>
                                            <?php echo t('admin_mrs'); ?>
                                        </option>
                                        <option value="Dr." <?php echo ($nrc['salutation'] ?? '') == 'Dr.' ? 'selected' : ''; ?>>
                                            <?php echo t('admin_dr'); ?>
                                        </option>
                                        <option value="Prof." <?php echo ($nrc['salutation'] ?? '') == 'Prof.' ? 'selected' : ''; ?>>
                                            <?php echo t('admin_prof'); ?>
                                        </option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="name" class="form-label"><?php echo t('admin_name'); ?> <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="name" name="name" required
                                        value="<?php echo safe_htmlspecialchars($nrc['name'] ?? ''); ?>">
                                </div>

                                <div class="mb-3">
                                    <label for="email" class="form-label"><?php echo t('admin_email'); ?></label>
                                    <input type="email" class="form-control" id="email" name="email"
                                        value="<?php echo safe_htmlspecialchars($nrc['email'] ?? ''); ?>">
                                </div>


                            </div>

                            <div class="col-md-6">
                                <h5 class="card-title mb-3"><?php echo t('admin_associations'); ?></h5>

                                <div class="mb-3">
                                    <label class="form-label"><?php echo t('admin_associated_eionet_groups'); ?></label>
                                    <div class="border rounded p-3" style="max-height: 200px; overflow-y: auto;">
                                        <?php foreach ($available_groups as $group): ?>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="group_ids[]"
                                                value="<?php echo $group['id_group']; ?>"
                                                id="group_<?php echo $group['id_group']; ?>"
                                                <?php echo in_array($group['id_group'], $nrc['group_ids'] ?? []) ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="group_<?php echo $group['id_group']; ?>">
                                                <strong><?php echo safe_htmlspecialchars($group['display_name']); ?></strong>
                                                <?php if ($group['group_type']): ?>
                                                <span class="badge bg-secondary ms-1"><?php echo safe_htmlspecialchars($group['group_type']); ?></span>
                                                <?php endif; ?>
                                            </label>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label"><?php echo t('admin_associated_stakeholders'); ?></label>
                                    <div class="border rounded p-3" style="max-height: 200px; overflow-y: auto;">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="stakeholder_ids[]"
                                                value=""
                                                id="stakeholder_none"
                                                <?php echo empty($nrc['stakeholder_ids']) ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="stakeholder_none">
                                                <em><?php echo t('admin_no_stakeholder_assigned'); ?></em>
                                            </label>
                                        </div>
                                        <?php foreach ($available_stakeholders as $stakeholder): ?>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="stakeholder_ids[]"
                                                value="<?php echo $stakeholder['id']; ?>"
                                                id="stakeholder_<?php echo $stakeholder['id']; ?>"
                                                <?php echo in_array($stakeholder['id'], $nrc['stakeholder_ids'] ?? []) ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="stakeholder_<?php echo $stakeholder['id']; ?>">
                                                <strong><?php echo safe_htmlspecialchars($stakeholder['display_name']); ?></strong>
                                            </label>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <hr>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="reporting_eionet_nrcs.php" class="btn btn-secondary"><?php echo t('admin_cancel'); ?></a>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save"></i>
                                <?php echo $is_edit ? t('admin_update') : t('admin_create'); ?> NRC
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
    // Form validation
    document.getElementById('nrcForm').addEventListener('submit', function(e) {
        const requiredFields = ['id_nrc', 'name'];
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

        if (hasErrors) {
            e.preventDefault();
            alert(t('admin_please_fill_in_all_required_fields'));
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

<?php require_once 'includes/footer.php'; ?>
