<?php
// admin/tags.php
$page_title = 'Tags';
include 'includes/header.php';
// --- PHP logic remains the same ---
$pdo = get_db_connection();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['name'])) {
    try {
        $sql = "INSERT INTO tags (name, slug) VALUES (?, ?)";
        $pdo->prepare($sql)->execute([$_POST['name'], strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $_POST['name'])))]);
    } catch (PDOException $e) {
        if ($e->getCode() == 23505) { // Unique violation
             $error = t('admin_tag_already_exists');
        } else {
             $error = t('admin_an_error_occurred');
        }
    }
}

$tags = $pdo->query("SELECT * FROM tags ORDER BY name")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3"><?php echo t('admin_tags'); ?></h1>
</div>

<div class="row g-4">
    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-header">
                <h5 class="mb-0"><?php echo t('admin_add_new_tag'); ?></h5>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo e($error); ?></div>
                <?php endif; ?>
                <form action="tags.php" method="post">
                    <div class="mb-3">
                        <label for="name" class="form-label"><?php echo t('admin_tag_name'); ?></label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <button type="submit" class="btn btn-primary"><?php echo t('admin_add_tag'); ?></button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card shadow-sm">
             <div class="card-header">
                <h5 class="mb-0"><?php echo t('admin_existing_tags'); ?></h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th><?php echo t('admin_name'); ?></th>
                                <th><?php echo t('admin_slug'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tags as $tag): ?>
                            <tr>
                                <td><?php echo e($tag['name']); ?></td>
                                <td><?php echo e($tag['slug']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>