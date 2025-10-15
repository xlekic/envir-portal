<?php
// templates/obligation/files.php
// Updated to match api/obligation_files.php functionality
// This template is included from pages/comprehensive_obligation.php
// and expects $obligation and $pdo to be set.

// 1. INPUT VALIDATION
if (!isset($obligation['id_rod']) || empty($obligation['id_rod'])) {
    echo '<p class="text-muted small">' . t('no_files_found') . '</p>';
    return;
}

$id_rod = $obligation['id_rod'];
$lang = $current_lang; // This line is restored for the t() function.

// 2. FETCH ALL REQUIRED DATA IN SEPARATE QUERIES

// A. Fetch Web Links
$stmt_links = $pdo->prepare("
    SELECT fwl.link_title, fwl.link_url
    FROM reporting.files_web_links fwl
    JOIN reporting.files_obligations fo ON fwl.obligation_id = fo.id
    WHERE fo.id_rod = :id_rod
    ORDER BY fwl.id
");
$stmt_links->execute([':id_rod' => $id_rod]);
$web_links = $stmt_links->fetchAll(PDO::FETCH_ASSOC);

// B. Fetch content of "General information.docx"
$stmt_content = $pdo->prepare("
    SELECT fc.content
    FROM reporting.files_content fc
    JOIN reporting.files_obligations fo ON fc.obligation_id = fo.id
    JOIN reporting.files_details fd ON fc.file_id = fd.id
    WHERE fo.id_rod = :id_rod
      AND fd.file_name = 'General information.docx'
    LIMIT 1
");
$stmt_content->execute([':id_rod' => $id_rod]);
$general_content = $stmt_content->fetchColumn();

// C. Fetch files from specific folders using ILIKE
$stmt_folders = $pdo->prepare("
    SELECT fd.subfolder, fd.file_name, fd.file_path, fd.file_size
    FROM reporting.files_obligations fo
    JOIN reporting.files_details fd ON fo.id = fd.obligation_id
    WHERE fo.id_rod = :id_rod
      AND (fd.subfolder ILIKE '%Example%' OR fd.subfolder ILIKE '%Template%' OR fd.subfolder ILIKE '%Schema%')
    ORDER BY fd.subfolder, fd.file_name
");
$stmt_folders->execute([':id_rod' => $id_rod]);
$folder_files = $stmt_folders->fetchAll(PDO::FETCH_ASSOC);

// Group the folder files for easy rendering
$grouped_folders = [];
foreach ($folder_files as $file) {
    $grouped_folders[$file['subfolder']][] = $file;
}

// Check if there is anything to display at all
if (empty($web_links) && empty($general_content) && empty($grouped_folders)) {
    echo '<p class="text-muted small">' . t('no_files_found') . '</p>';
    return;
}

// 3. RENDER THE HTML LAYOUT
?>

<?php if (!empty($web_links)): ?>
    <div class="mb-4">
        <h6 class="text-muted border-bottom pb-2 mb-2"><?php echo t('relevant_links'); ?></h6>
        <ul class="list-unstyled">
            <?php foreach ($web_links as $link): ?>
                <li>
                    <i class="bi bi-link-45deg text-secondary"></i>
                    <a href="<?php echo safe_htmlspecialchars($link['link_url']); ?>" target="_blank" rel="noopener noreferrer">
                        <?php echo safe_htmlspecialchars($link['link_title']); ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-12">
        <?php if (!empty($grouped_folders)): ?>
            <h6 class="text-muted border-bottom pb-2 mb-2"><?php echo t('document_library'); ?></h6>
            <div class="d-grid gap-3">
                <?php foreach ($grouped_folders as $folder_name => $files): ?>
                    <div class="card">
                        <div class="card-header bg-light">
                            <i class="bi bi-folder-fill text-primary"></i>
                            <strong><?php echo safe_htmlspecialchars($folder_name); ?></strong>
                        </div>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($files as $file): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <a href="<?php echo safe_htmlspecialchars($file['file_path']); ?>" target="_blank">
                                        <i class="bi bi-file-earmark-text"></i> <?php echo safe_htmlspecialchars($file['file_name']); ?>
                                    </a>
                                    <span class="badge text-bg-secondary rounded-pill"><?php echo round($file['file_size'] / 1024, 1) . ' ' . t('file_size_kb'); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    <div class="col-12">
        <?php if (!empty($general_content)): ?>
            <h6 class="text-muted border-bottom pb-2 mb-2"><?php echo t('general_information'); ?></h6>
            <div class="small bg-light p-3 rounded">
                <?php
                $allowed_tags = '<p><ul><li><ol><b><i><u><br><a>';
                echo strip_tags($general_content, $allowed_tags);
                ?>
            </div>
        <?php endif; ?>
    </div>
</div>
