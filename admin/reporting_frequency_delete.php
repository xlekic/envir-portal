<?php
require_once 'includes/header.php';

// Check if ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: reporting_frequencies.php?error=' . urlencode('Invalid frequency ID.'));
    exit;
}

$frequency_id = (int)$_GET['id'];

try {
    $pdo = get_db_connection('reporting');

    // Get frequency details for confirmation
    $stmt = $pdo->prepare("
        SELECT f.id, f.slug,
               ft_en.name as name_en,
               ft_ba.name as name_ba,
               COUNT(o.id) as obligation_count
        FROM frequencies f
        LEFT JOIN frequency_translations ft_en ON f.id = ft_en.frequency_id AND ft_en.language_code = 'en'
        LEFT JOIN frequency_translations ft_ba ON f.id = ft_ba.frequency_id AND ft_ba.language_code = 'ba'
        LEFT JOIN obligations o ON f.id = o.frequency_id
        WHERE f.id = ?
        GROUP BY f.id, f.slug, ft_en.name, ft_ba.name
    ");
    $stmt->execute([$frequency_id]);
    $frequency = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$frequency) {
        header('Location: reporting_frequencies.php?error=' . urlencode('Frequency not found.'));
        exit;
    }

    // Check if frequency is used in obligations
    if ($frequency['obligation_count'] > 0) {
        header('Location: reporting_frequencies.php?error=' . urlencode('Cannot delete frequency: it is used in ' . $frequency['obligation_count'] . ' obligation(s). Please remove these associations first.'));
        exit;
    }

    // If confirmed, proceed with deletion
    if (isset($_POST['confirm_delete'])) {
        $pdo->beginTransaction();

        try {
            // Delete translations first (due to foreign key constraint)
            $stmt1 = $pdo->prepare("DELETE FROM frequency_translations WHERE frequency_id = ?");
            debug_execute($stmt1, [$frequency_id]);

            // Delete the frequency
            $stmt2 = $pdo->prepare("DELETE FROM frequencies WHERE id = ?");
            debug_execute($stmt2, [$frequency_id]);

            debug_commit($pdo);

            $frequency_name = $frequency['name_en'] ?: $frequency['slug'];
            if (!DEBUG_MODE) {
                header('Location: reporting_frequencies.php?success=' . urlencode('Frequency "' . $frequency_name . '" deleted successfully.'));
                exit;
            }

        } catch (Exception $e) {
            debug_rollback($pdo);
            throw $e;
        }
    }

} catch (PDOException $e) {
    header('Location: reporting_frequencies.php?error=' . urlencode('Database error: ' . $e->getMessage()));
    exit;
} catch (Exception $e) {
    header('Location: reporting_frequencies.php?error=' . urlencode('Error: ' . $e->getMessage()));
    exit;
}

$page_title = 'Delete Frequency';
$frequency_name = $frequency['name_en'] ?: $frequency['slug'];

?>

<div class="container-fluid">
	<div class="row">
		<div class="col-12">
			<div class="d-flex justify-content-between align-items-center mb-4">
				<h1 class="h3">
					<?php echo safe_htmlspecialchars($page_title); ?></h1>
				<a href="reporting_frequencies.php" class="btn btn-outline-secondary">
					<i class="bi bi-arrow-left"></i> Back to Frequencies
				</a>
			</div>

			<!-- Delete Confirmation -->
			<div class="card border-danger">
				<div class="card-header bg-danger text-white">
					<h5 class="mb-0">
						<i class="bi bi-exclamation-triangle"></i> Confirm Deletion
					</h5>
				</div>
				<div class="card-body">
					<div class="alert alert-danger" role="alert">
						<h5 class="alert-heading">Warning: This action cannot be undone!</h5>
						<p class="mb-0">
							You are about to permanently delete the frequency:
							<strong><?php echo safe_htmlspecialchars($frequency_name); ?></strong>
						</p>
					</div>

					<div class="row">
						<div class="col-md-6">
							<h6>Frequency Details:</h6>
							<table class="table table-sm">
								<tr>
									<th width="30%">ID:</th>
									<td><?php echo $frequency['id']; ?>
									</td>
								</tr>
								<tr>
									<th>Slug:</th>
									<td><code><?php echo safe_htmlspecialchars($frequency['slug']); ?></code>
									</td>
								</tr>
								<tr>
									<th>English Name:</th>
									<td><?php echo safe_htmlspecialchars($frequency['name_en'] ?: 'Not set'); ?>
									</td>
								</tr>
								<tr>
									<th>Bosnian Name:</th>
									<td><?php echo safe_htmlspecialchars($frequency['name_ba'] ?: 'Not set'); ?>
									</td>
								</tr>
							</table>
						</div>

						<div class="col-md-6">
							<h6>Impact Assessment:</h6>
							<div class="list-group">
								<div class="list-group-item">
									<div class="d-flex w-100 justify-content-between">
										<h6 class="mb-1">Related Obligations</h6>
										<span class="badge bg-success">0 affected</span>
									</div>
									<p class="mb-1">This frequency is not used in any obligations.</p>
									<small class="text-success">✓ Safe to delete</small>
								</div>

								<div class="list-group-item">
									<div class="d-flex w-100 justify-content-between">
										<h6 class="mb-1">Translations</h6>
										<span class="badge bg-info">
											<?php
                                            $translation_count = 0;
if (!empty($frequency['name_en'])) {
    $translation_count++;
}
if (!empty($frequency['name_ba'])) {
    $translation_count++;
}
echo $translation_count . ' will be deleted';
?>
										</span>
									</div>
									<p class="mb-1">All associated translations will be permanently removed.</p>
									<small class="text-muted">This includes all language versions</small>
								</div>
							</div>
						</div>
					</div>

					<hr>

					<div class="d-flex justify-content-between align-items-center">
						<div>
							<p class="text-muted mb-0">
								<i class="bi bi-info-circle"></i>
								This action will permanently delete the frequency and all its translations.
							</p>
						</div>

						<div class="btn-group">
							<a href="reporting_frequencies.php" class="btn btn-secondary">
								<i class="bi bi-x"></i> Cancel
							</a>
							<form method="POST" class="d-inline" onsubmit="return confirmDeletion()">
								<button type="submit" name="confirm_delete" class="btn btn-danger">
									<i class="bi bi-trash"></i> Delete Frequency
								</button>
							</form>
						</div>
					</div>
				</div>
			</div>

			<!-- Additional Information -->
			<div class="card mt-4">
				<div class="card-header">
					<h6 class="mb-0">
						<i class="bi bi-info-circle"></i> What happens when you delete a frequency?
					</h6>
				</div>
				<div class="card-body">
					<div class="row">
						<div class="col-md-6">
							<h6 class="text-success">What will be deleted:</h6>
							<ul class="list-unstyled">
								<li><i class="bi bi-check text-success"></i> The frequency record</li>
								<li><i class="bi bi-check text-success"></i> All translation entries</li>
								<li><i class="bi bi-check text-success"></i> Database references</li>
							</ul>
						</div>
						<div class="col-md-6">
							<h6 class="text-info">What will NOT be affected:</h6>
							<ul class="list-unstyled">
								<li><i class="bi bi-info text-info"></i> Other frequencies</li>
								<li><i class="bi bi-info text-info"></i> System functionality</li>
								<li><i class="bi bi-info text-info"></i> User accounts</li>
							</ul>
						</div>
					</div>

					<div class="alert alert-warning mt-3" role="alert">
						<i class="bi bi-exclamation-triangle"></i>
						<strong>Note:</strong> If this frequency is used in any obligations, you must remove those
						associations first before deletion is allowed.
					</div>
				</div>
			</div>
		</div>
	</div>
</div>

<script>
	function confirmDeletion() {
		const frequencyName = <?php echo json_encode($frequency_name); ?> ;
		return confirm(
			'Are you absolutely sure you want to delete the frequency "' + frequencyName + '"?\n\n' +
			'This action cannot be undone and will permanently remove:\n' +
			'• The frequency record\n' +
			'• All translations\n' +
			'• All database references\n\n' +
			'Type "DELETE" to confirm this is what you want to do.'
		);
	}

	// Add a more secure confirmation
	document.addEventListener('DOMContentLoaded', function() {
		const form = document.querySelector('form[onsubmit]');
		if (form) {
			form.addEventListener('submit', function(e) {
				e.preventDefault();

				const
					frequencyName = <?php echo json_encode($frequency_name); ?> ;
				const userConfirmation = prompt(
					'To confirm deletion, please type "DELETE" (in uppercase):\n\n' +
					'Frequency to delete: ' + frequencyName
				);

				if (userConfirmation === 'DELETE') {
					// Allow form submission
					this.removeEventListener('submit', arguments.callee);
					this.submit();
				} else if (userConfirmation !== null) {
					alert('Deletion cancelled. You must type "DELETE" exactly to confirm.');
				}
			});
		}
	});
</script>

<?php include 'includes/footer.php'; ?>