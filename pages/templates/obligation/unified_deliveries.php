<?php
/**
 * Unified Deliveries Template.
 *
 * Fetches and displays deliveries for an obligation from both CDR and ReportNet
 * using DeliveryQueryService class (direct include, no exec).
 *
 * Variables expected from parent:
 *   - $obligation_id: The obligation ID from URL
 *   - $obligation['id_rod']: The ROD obligation ID
 *   - $current_lang: Current language code
 *   - $pdo: PDO database connection (from parent)
 *
 * NOTE: This template is included INSIDE the delivery-history card in
 * comprehensive_obligation.php. It does NOT render its own header — that
 * is already done by the parent.
 *
 * IMPORTANT: Never use exit(); here — this is a template fragment included
 * within a page. All errors result in fallback messages, not page termination.
 */

// ── Ensure variables are available ─────────────────────────────────────────────
$obligation_id = $obligation_id ?? 0;
$id_rod = $obligation['id_rod'] ?? null;
$pdo = $pdo ?? null;

// ── State flags (never exit) ───────────────────────────────────────────────────
$has_rod = false;
$has_query = false;
$query_error = '';
$query_result = null;
$total_count = 0;
$reportnet_count = 0;
$cdR_count = 0;

// ── Step 1: Check id_rod and DB connection ────────────────────────────────────
if (!$id_rod) {
    $query_error = 'No ROD ID assigned to this obligation yet.';
} elseif (!$pdo) {
    $query_error = 'Database connection not available.';
} else {
    $has_rod = true;

    // ── Step 2: Use DeliveryQueryService directly (no exec) ────────────────────
    $queryServicePath = __DIR__.'/../../../api/query_service.php';

    if (!file_exists($queryServicePath)) {
        $query_error = 'Query service not found (api/query_service.php missing).';
    } else {
        // Include the class (does NOT execute CLI code because php_sapi_name !== 'cli')
        require_once $queryServicePath;

        try {
            $svc = new DeliveryQueryService($pdo);
            $query_result = $svc->query((int) $id_rod, 'all', 'BA');

            if (isset($query_result['sources'])) {
                $has_query = true;
                $total_count = $query_result['summary']['total_count'] ?? 0;
                $reportnet_count = $query_result['sources']['reportnet']['count'] ?? 0;
                $cdR_count = $query_result['sources']['cdr']['count'] ?? 0;
            } else {
                $query_error = 'Invalid query response structure.';
            }
        } catch (Exception $e) {
            error_log('DeliveryQueryService error: '.$e->getMessage());
            $query_error = 'Database query failed: '.htmlspecialchars($e->getMessage());
        }
    }
}
?>

<!-- Delivery Section (header already provided by parent comprehensive_obligation.php) -->
<?php if (!$has_rod) { ?>
<!-- No ROD ID -->
<div class="alert alert-info"><i
		class="bi bi-info-circle me-2"></i><?php echo htmlspecialchars($query_error); ?>
</div>

<?php } elseif (!empty($query_error)) { ?>
<!-- Query error (sync needed, service missing, etc.) -->
<div class="alert alert-warning">
	<i class="bi bi-exclamation-triangle me-2"></i>
	<?php echo htmlspecialchars($query_error); ?>
</div>
<div class="alert alert-info">
	<i class="bi bi-arrow-repeat me-2"></i>
	Click the <strong>Sync Now</strong> button above to fetch the latest data.
	<a href="?page=comprehensive_obligation&id=<?php echo (int) $obligation_id; ?>&sync=1"
		class="btn btn-sm btn-outline-primary ms-2">
		<i class="bi bi-arrow-repeat me-1"></i>Run Sync Now
	</a>
</div>

<?php } else { ?>
<!-- Success: render delivery data -->

<!-- Delivery Summary -->
<div class="row mb-3">
	<div class="col-md-4">
		<div class="card bg-light border-0">
			<div class="card-body py-2 px-3">
				<div class="text-muted small">Total</div>
				<div class="h5 mb-0 fw-bold">
					<?php echo $total_count; ?>
				</div>
			</div>
		</div>
	</div>
	<div class="col-md-4">
		<div class="card bg-light border-0">
			<div class="card-body py-2 px-3">
				<div class="text-muted small"><i class="bi bi-cloud-download me-1"></i> ReportNet</div>
				<div class="h5 mb-0 fw-bold">
					<?php echo $reportnet_count; ?>
				</div>
			</div>
		</div>
	</div>
	<div class="col-md-4">
		<div class="card bg-light border-0">
			<div class="card-body py-2 px-3">
				<div class="text-muted small"><i class="bi bi-cloud-download me-1"></i> CDR</div>
				<div class="h5 mb-0 fw-bold">
					<?php echo $cdR_count; ?>
				</div>
			</div>
		</div>
	</div>
</div>

<!-- ReportNet Deliveries -->
<?php if (!empty($query_result['sources']['reportnet']['deliveries'])) { ?>
<div class="card shadow-sm mb-3">
	<div class="card-header bg-light d-flex align-items-center">
		<i class="bi bi-file-earmark-text me-2"></i>
		<strong>ReportNet Deliveries
			(<?php echo count($query_result['sources']['reportnet']['deliveries']); ?>)</strong>
	</div>
	<div class="list-group list-group-flush">
		<?php foreach ($query_result['sources']['reportnet']['deliveries'] as $delivery) {
		    // Determine status badge
		    $status_class = 'bg-secondary';
		    $status_label = $delivery['delivery_status'] ?? 'Unknown';
		    switch (strtoupper($status_label)) {
		        case 'TECHNICALLY_ACCEPTED':
		            $status_class = 'bg-success';
		            break;
		        case 'PENDING':
		            $status_class = 'bg-warning text-dark';
		            break;
		        default:
		            $status_class = 'bg-secondary';
		    }
		    ?>
		<div class="list-group-item d-flex flex-wrap justify-content-between align-items-start">
			<div class="flex-grow-1">
				<div class="fw-bold mb-1">
					<?php echo htmlspecialchars($delivery['name'] ?? 'Unknown'); ?>
				</div>
				<div class="small text-muted">
					<i class="bi bi-calendar me-1"></i>
					<?php
		                $deadline = $delivery['deadline_date'];
		    if (!empty($deadline)) {
		        $dt = is_string($deadline) ? DateTime::createFromFormat('Y-m-d H:i:s', $deadline) : null;
		        if (false === $dt || null === $dt) {
		            $dt = $deadline instanceof DateTime ? $deadline : null;
		        }
		        echo $dt ? $dt->format('d.m.Y.') : htmlspecialchars($deadline);
		    } else {
		        echo 'N/A';
		    }
		    ?>
				</div>
				<div class="small text-muted">
					<i class="bi bi-tag me-1"></i>
					DataFlow Reportnet ID:
					<?php echo htmlspecialchars($delivery['dataflow_id'] ?? 'N/A'); ?>
				</div>
				<div class="small text-muted mt-1">
					<i class="bi bi-link-45deg me-1"></i>
					<a href="https://reportnet.europa.eu/public/dataflow/<?php echo htmlspecialchars($delivery['dataflow_id']); ?>"
						target="_blank" rel="noopener noreferrer" class="text-decoration-none">
						Link to delivery
					</a>
				</div>
			</div>
			<div class="ms-3 mt-2 mt-md-0 text-end">
				<span
					class="badge <?php echo $status_class; ?> rounded-pill"><?php echo htmlspecialchars($status_label); ?></span>
			</div>
		</div>
		<?php } ?>
	</div>
</div>
<?php } ?>

<!-- CDR Envelopes -->
<?php if (!empty($query_result['sources']['cdr']['deliveries'])) { ?>
<div class="card shadow-sm mb-3">
	<div class="card-header bg-light d-flex align-items-center">
		<i class="bi bi-cloud-download me-2"></i>
		<strong>CDR Envelopes
			(<?php echo count($query_result['sources']['cdr']['deliveries']); ?>)</strong>
	</div>
	<div class="list-group list-group-flush">
		<?php foreach ($query_result['sources']['cdr']['deliveries'] as $delivery) {
		    // Determine status badge
		    $status_class = 'bg-secondary';
		    $status_label = $delivery['status'] ?? 'Unknown';
		    switch (strtolower($status_label)) {
		        case 'end':
		            $status_class = 'bg-success';
		            break;
		        case 'released':
		            $status_class = 'bg-primary';
		            break;
		        case 'draft':
		            $status_class = 'bg-warning text-dark';
		            break;
		    }
		    ?>
		<div class="list-group-item d-flex flex-wrap justify-content-between align-items-start">
			<div class="flex-grow-1">
				<div class="fw-bold mb-1">
					<?php echo htmlspecialchars($delivery['envelope_name'] ?? 'Unknown'); ?>
				</div>
				<?php if (!empty($delivery['period'])) { ?>
				<div class="small text-muted">
					<i class="bi bi-calendar me-1"></i>
					<?php
		                $period = $delivery['period'];
				    if (!empty($period)) {
				        // Try ISO format first (Y-m-d), then PostgreSQL format (d M Y)
				        $dt = DateTime::createFromFormat('Y-m-d', $period);
				        if (false === $dt) {
				            $dt = DateTime::createFromFormat('d M Y', $period);
				        }
				        if (false === $dt || null === $dt) {
				            $dt = $period instanceof DateTime ? $period : null;
				        }
				        echo $dt ? $dt->format('d.m.Y.') : htmlspecialchars($period);
				    } else {
				        echo htmlspecialchars($period);
				    }
				    ?>
				</div>
				<?php } ?>
				<div class="small text-muted mt-1">
					<i class="bi bi-link-45deg me-1"></i>
					<a href="<?php echo htmlspecialchars($delivery['envelope_url'] ?? '#'); ?>"
						target="_blank" rel="noopener noreferrer" class="text-decoration-none">
						Link to delivery
					</a>
				</div>
			</div>
			<div class="ms-3 mt-2 mt-md-0 text-end">
				<span
					class="badge <?php echo $status_class; ?> rounded-pill"><?php echo htmlspecialchars($status_label); ?></span>
				<?php if (!empty($delivery['file_count'])) { ?>
				<div class="small text-muted mt-1">
					<i
						class="bi bi-file-earmark me-1"></i><?php echo $delivery['file_count']; ?>
					files
				</div>
				<?php } ?>
			</div>
		</div>
		<?php } ?>
	</div>
</div>
<?php } ?>

<!-- No deliveries message -->
<?php if (0 === $total_count) { ?>
<div class="alert alert-info">
	<i class="bi bi-info-circle me-2"></i>
	No deliveries found for this obligation. Run a sync to update the data.
	<a href="?page=comprehensive_obligation&id=<?php echo (int) $obligation_id; ?>&sync=1"
		class="btn btn-sm btn-outline-primary ms-2">
		<i class="bi bi-arrow-repeat me-1"></i>Run Sync Now
	</a>
</div>
<?php } ?>

<?php } ?>