<?php
$page_title = 'EIONET Dataflows Timeline';
require_once 'includes/header.php';

// Initialize variables
$timeline_entries = [];
$error_message = '';
$success_message = '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_year = isset($_GET['year']) ? $_GET['year'] : '';

// Handle messages from redirects
if (isset($_GET['success'])) {
    $success_message = $_GET['success'];
}
if (isset($_GET['error'])) {
    $error_message = $_GET['error'];
}

// Get timeline entries with filtering
try {
    $pdo = get_db_connection('reporting');
    
    $sql = "SELECT et.*, 
                ot.title as obligation_title,
                os.stakeholder_id
            FROM eionet_dataflows_timeline et
            LEFT JOIN obligations o ON et.obligation_id = o.id
            LEFT JOIN obligation_translations ot ON o.id = ot.obligation_id AND ot.language = 'en'
            LEFT JOIN obligations_stakeholders os ON o.id = os.obligation_id
            WHERE 1=1";
    $params = [];
    
    // Add search filter
    if (!empty($search)) {
        $sql .= " AND (et.delivery_cicle ILIKE ? OR et.delivered_by ILIKE ? OR et.delivery_scope ILIKE ? OR ot.title ILIKE ?)";
        $search_param = "%$search%";
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
    }
    
    // Add year filter
    if (!empty($filter_year)) {
        $sql .= " AND EXTRACT(YEAR FROM et.delivery_date) = ?";
        $params[] = $filter_year;
    }
    
    $sql .= " ORDER BY et.delivery_date DESC NULLS LAST, et.id DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $timeline_entries = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get available years for filter
    $stmt = $pdo->query("
        SELECT DISTINCT EXTRACT(YEAR FROM delivery_date) as year 
        FROM eionet_dataflows_timeline 
        WHERE delivery_date IS NOT NULL 
        ORDER BY year DESC
    ");
    $available_years = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Get statistics
    $stats = [];
    $stmt = $pdo->query("SELECT COUNT(*) FROM eionet_dataflows_timeline");
    $stats['total'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("
        SELECT COUNT(*) FROM eionet_dataflows_timeline 
        WHERE delivery_date >= CURRENT_DATE - INTERVAL '12 months'
    ");
    $stats['last_year'] = $stmt->fetchColumn();
    
} catch (PDOException $e) {
    $error_message = 'Database error: ' . $e->getMessage();
}

?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3"><?php echo safe_htmlspecialchars($page_title); ?></h1>
                <div class="btn-group">
                    <a href="reporting_eionet_timeline_form.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> Add EIONET Timeline Entry
                    </a>
                    <a href="reporting_timelines.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left"></i> Back to All Timelines
                    </a>
                </div>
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

            <!-- Statistics -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="card border-success">
                        <div class="card-body text-center">
                            <i class="bi bi-globe-europe text-success" style="font-size: 2rem;"></i>
                            <h3 class="text-success mt-2 mb-0"><?php echo $stats['total']; ?></h3>
                            <p class="text-muted mb-0">Total EIONET Entries</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card border-info">
                        <div class="card-body text-center">
                            <i class="bi bi-calendar-check text-info" style="font-size: 2rem;"></i>
                            <h3 class="text-info mt-2 mb-0"><?php echo $stats['last_year']; ?></h3>
                            <p class="text-muted mb-0">Entries in Last 12 Months</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-6">
                            <label for="search" class="form-label">Search</label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   placeholder="Search by delivery cycle, delivered by, scope, or obligation..." 
                                   value="<?php echo safe_htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="year" class="form-label">Delivery Year</label>
                            <select class="form-select" id="year" name="year">
                                <option value="">All Years</option>
                                <?php foreach ($available_years as $year): ?>
                                    <option value="<?php echo $year; ?>" <?php echo $filter_year == $year ? 'selected' : ''; ?>>
                                        <?php echo $year; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <div class="btn-group w-100">
                                <button type="submit" class="btn btn-outline-primary">
                                    <i class="bi bi-search"></i> Filter
                                </button>
                                <a href="reporting_eionet_timeline.php" class="btn btn-outline-secondary">
                                    <i class="bi bi-x-circle"></i> Clear
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Timeline Entries -->
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="bi bi-globe-europe"></i> EIONET Timeline Entries
                        <span class="badge bg-success ms-2"><?php echo count($timeline_entries); ?> entries</span>
                    </h6>
                </div>
                <div class="card-body">
                    <?php if (empty($timeline_entries)): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-globe-europe text-muted" style="font-size: 3rem;"></i>
                            <h5 class="mt-3 text-muted">No EIONET timeline entries found</h5>
                            <p class="text-muted">
                                <?php if (!empty($search) || !empty($filter_year)): ?>
                                    Try adjusting your search criteria or <a href="reporting_eionet_timeline.php">view all entries</a>.
                                <?php else: ?>
                                    <a href="reporting_eionet_timeline_form.php" class="btn btn-primary">Add your first EIONET timeline entry</a>
                                <?php endif; ?>
                            </p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover" id="eionetTimelineTable">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Obligation</th>
                                        <th>Delivery Date</th>
                                        <th>Period Scope</th>
                                        <th>Delivery Cycle</th>
                                        <th>Delivered By</th>
                                        <th>EIONET Score</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($timeline_entries as $entry): ?>
                                        <tr>
                                            <td>
                                                <span class="badge bg-secondary"><?php echo $entry['id']; ?></span>
                                            </td>
                                            <td>
                                                <div>
                                                    <?php if (!empty($entry['obligation_title'])): ?>
                                                        <strong><?php echo safe_htmlspecialchars($entry['obligation_title']); ?></strong>
                                                        <br><small class="text-muted">ID: <?php echo $entry['obligation_id']; ?></small>
                                                    <?php else: ?>
                                                        <span class="text-muted">Obligation ID: <?php echo $entry['obligation_id']; ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <?php if (!empty($entry['delivery_date'])): ?>
                                                    <span class="badge bg-info">
                                                        <?php echo date('M j, Y', strtotime($entry['delivery_date'])); ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if (!empty($entry['period_scope'])): ?>
                                                    <small><?php echo safe_htmlspecialchars($entry['period_scope']); ?></small>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if (!empty($entry['delivery_cicle'])): ?>
                                                    <small><?php echo safe_htmlspecialchars($entry['delivery_cicle']); ?></small>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if (!empty($entry['delivered_by'])): ?>
                                                    <small><?php echo safe_htmlspecialchars($entry['delivered_by']); ?></small>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div>
                                                    <?php if (!empty($entry['eionet_score_old'])): ?>
                                                        <small class="text-muted">Old: <?php echo safe_htmlspecialchars($entry['eionet_score_old']); ?></small><br>
                                                    <?php endif; ?>
                                                    <?php if (!empty($entry['eionet_score_new'])): ?>
                                                        <small class="text-success">New: <?php echo safe_htmlspecialchars($entry['eionet_score_new']); ?></small>
                                                    <?php endif; ?>
                                                    <?php if (empty($entry['eionet_score_old']) && empty($entry['eionet_score_new'])): ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="reporting_eionet_timeline_form.php?id=<?php echo $entry['id']; ?>" 
                                                       class="btn btn-sm btn-outline-primary" title="Edit">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <a href="reporting_eionet_timeline_delete.php?id=<?php echo $entry['id']; ?>" 
                                                       class="btn btn-sm btn-outline-danger" title="Delete"
                                                       onclick="return confirm('Are you sure you want to delete this timeline entry?');">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#eionetTimelineTable').DataTable({
        "pageLength": 25,
        "order": [[ 2, "desc" ]],
        "columnDefs": [
            { "orderable": false, "targets": 7 }
        ],
        "language": {
            "search": "Search entries:",
            "lengthMenu": "Show _MENU_ entries per page",
            "info": "Showing _START_ to _END_ of _TOTAL_ entries",
            "paginate": {
                "first": "First",
                "last": "Last",
                "next": "Next",
                "previous": "Previous"
            }
        }
    });
});
</script>

<?php include 'includes/footer.php'; ?>
