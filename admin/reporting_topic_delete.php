<?php
require_once 'includes/header.php';

// Check if ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: reporting_topics.php?error=' . urlencode('Invalid topic ID'));
    exit;
}

$topic_id = (int)$_GET['id'];
$error_message = '';

try {
    $pdo = get_db_connection('reporting');

    // Get topic details for confirmation
    $stmt = $pdo->prepare("SELECT * FROM topics WHERE id = ?");
    $stmt->execute([$topic_id]);
    $topic = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$topic) {
        header('Location: reporting_topics.php?error=' . urlencode('Topic not found'));
        exit;
    }

    // Handle deletion
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['confirm_delete'])) {
        $pdo->beginTransaction();

        try {
            // Check for related records that might prevent deletion
            $dependencies = [];

            // Check obligations
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM obligation_topics WHERE topic_id = ?");
            $stmt->execute([$topic_id]);
            $obligation_count = $stmt->fetchColumn();
            if ($obligation_count > 0) {
                $dependencies[] = "$obligation_count obligation(s)";
            }

            if (!empty($dependencies)) {
                throw new Exception('Cannot delete topic. It is referenced by: ' . implode(', ', $dependencies) . '. Please remove these references first.');
            }

            // Delete the topic
            $stmt = $pdo->prepare("DELETE FROM topics WHERE id = ?");
            debug_execute($stmt, [$topic_id]);

            if (!DEBUG_MODE && $stmt->rowCount() == 0) {
                throw new Exception('Topic not found or could not be deleted');
            }

            debug_commit($pdo);

            // Redirect with success message
            if (!DEBUG_MODE) {
                header('Location: reporting_topics.php?success=' . urlencode('Topic deleted successfully'));
                exit;
            }

        } catch (Exception $e) {
            $pdo->rollBack();
            $error_message = $e->getMessage();
        }
    }

} catch (PDOException $e) {
    $error_message = 'Database error: ' . $e->getMessage();
}

$page_title = 'Delete Topic';
include 'includes/header.php';
?>

<div class="container-fluid">
	<div class="row">
		<div class="col-12">
			<div class="d-flex justify-content-between align-items-center mb-4">
				<h1 class="h3">
					<?php echo safe_htmlspecialchars($page_title); ?></h1>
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

			<div class="card">
				<div class="card-body">
					<div class="row">
						<div class="col-md-8 mx-auto">
							<div class="text-center mb-4">
								<i class="bi bi-exclamation-triangle text-warning" style="font-size: 4rem;"></i>
							</div>

							<h4 class="text-center mb-4">Confirm Deletion</h4>

							<div class="alert alert-warning" role="alert">
								<h5 class="alert-heading">
									<i class="bi bi-exclamation-triangle"></i> Warning!
								</h5>
								<p class="mb-0">
									You are about to permanently delete the following topic:
								</p>
							</div>

							<div class="card border-danger">
								<div class="card-body">
									<h6 class="card-title text-danger">
										<i class="bi bi-tags"></i>
										<?php echo safe_htmlspecialchars($topic['name']); ?>
									</h6>
									<div class="row">
										<div class="col-md-6">
											<p class="card-text">
												<strong>ID:</strong>
												<?php echo $topic['id']; ?>
											</p>
											<p class="card-text">
												<strong>Created:</strong>
												<?php echo date('M j, Y', strtotime($topic['created_at'])); ?>
											</p>
										</div>
										<div class="col-md-6">
											<?php if ($topic['updated_at'] != $topic['created_at']): ?>
											<p class="card-text">
												<strong>Updated:</strong>
												<?php echo date('M j, Y', strtotime($topic['updated_at'])); ?>
											</p>
											<?php endif; ?>
										</div>
									</div>
									<?php if (!empty($topic['description'])): ?>
									<p class="card-text">
										<strong>Description:</strong><br>
										<?php echo safe_htmlspecialchars($topic['description']); ?>
									</p>
									<?php endif; ?>
								</div>
							</div>

							<?php
                            // Show usage information
                            try {
                                $stmt = $pdo->prepare("
                                    SELECT o.id, ot.title 
                                    FROM obligations o
                                    LEFT JOIN obligation_translations ot ON o.id = ot.obligation_id AND ot.language = 'en'
                                    JOIN obligation_topics otp ON o.id = otp.obligation_id
                                    WHERE otp.topic_id = ?
                                    ORDER BY ot.title
                                    LIMIT 5
                                ");
                                $stmt->execute([$topic_id]);
                                $related_obligations = $stmt->fetchAll(PDO::FETCH_ASSOC);

                                if (!empty($related_obligations)):
                                    ?>
							<div class="alert alert-info mt-3" role="alert">
								<strong><i class="bi bi-info-circle"></i> Usage Information:</strong><br>
								This topic is currently used by the following obligations:
								<ul class="mb-0 mt-2">
									<?php foreach ($related_obligations as $obligation): ?>
									<li><?php echo safe_htmlspecialchars($obligation['title'] ?? 'Untitled'); ?>
									</li>
									<?php endforeach; ?>
								</ul>
							</div>
							<?php
                                endif;
                            } catch (PDOException $e) {
                                // Ignore errors in usage display
                            }
?>

							<div class="alert alert-danger mt-3" role="alert">
								<strong>This action cannot be undone!</strong> All data associated with this topic will
								be permanently deleted.
							</div>

							<form method="POST" class="text-center mt-4">
								<div class="d-flex justify-content-center gap-3">
									<a href="reporting_topics.php" class="btn btn-secondary btn-lg">
										<i class="bi bi-x"></i> Cancel
									</a>
									<button type="submit" name="confirm_delete" class="btn btn-danger btn-lg"
										onclick="return confirm('Are you absolutely sure you want to delete this topic? This action cannot be undone.');">
										<i class="bi bi-trash"></i> Yes, Delete Topic
									</button>
								</div>
							</form>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>

<style>
	.card.border-danger {
		border-width: 2px;
	}

	.alert-warning {
		border-left: 4px solid #ffc107;
	}

	.alert-danger {
		border-left: 4px solid #dc3545;
	}

	.alert-info {
		border-left: 4px solid #0dcaf0;
	}
</style>

<?php include 'includes/footer.php'; ?>