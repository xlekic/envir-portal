<?php
$page_title = 'Convention Dataflows Timeline';
require_once 'includes/header.php';

// Initialize variables
$timeline_entries = [];
$error_message = '';
$success_message = '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_year = isset($_GET['year']) ? (int)$_GET['year'] : '';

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
    
    $sql = "SELECT 
                ct.*,
                ot.title as obligation_title,
                s.name as stakeholder_name
            FROM convention_dataflows_timeline ct
            LEFT JOIN obligations o ON ct.obligation_id = o.id
            LEFT JOIN obligation_translations ot ON o.id = ot.obligation_id AND ot.language = 'en'
            LEFT JOIN obligations_stakeholders os ON o.id = os.obligation_id
            LEFT JOIN stakeholders s ON os.stakeholder_id = s.id
            WHERE 1=1";
    $params = [];
    
    // Add search filter
    if (!empty($search)) {
        $sql .= " AND (ct.document_title ILIKE ? OR ct.document_official_title ILIKE ? OR ct.delivered_by ILIKE ? OR ot.title ILIKE ?)";
        $search_param = "%$search%";
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
    }
    
    // Add year filter
    if (!empty($filter_year)) {
        $sql .= " AND EXTRACT(YEAR FROM ct.delivery_date) = ?";
        $params[] = $filter_year;
    }
    
    $sql .= " ORDER BY ct.delivery_date DESC NULLS LAST, ct.id DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $timeline_entries = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get available years for filter
    $stmt = $pdo->query("
        SELECT DISTINCT EXTRACT(YEAR FROM delivery_date) as year 
        FROM convention_dataflows_timeline 
        WHERE delivery_date IS NOT NULL 
        ORDER BY year DESC
    ");
    $available_years = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Get statistics
    $stats = [];
    $stmt = $pdo->query("SELECT COUNT(*) FROM convention_dataflows_timeline");
    $stats['total'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("
        SELECT COUNT(*) FROM convention_dataflows_timeline 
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
                    <a href="reporting_convention_timeline_form.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> Add Convention Timeline Entry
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
                    <div class="card border-primary">
                        <div class="card-body text-center">
                            <i class="bi bi-file-earmark-text text-primary" style="font-size: 2rem;"></i>
                            <h3 class="text-primary mt-2 mb-0"><?php echo $stats['total']; ?></h3>
                            <p class="text-muted mb-0">Total Convention Entries</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card border-success">
                        <div class="card-body text-center">
                            <i class="bi bi-calendar-check text-success" style="font-size: 2rem;"></i>
                            <h3 class="text-success mt-2 mb-0"><?php echo $stats['last_year']; ?></h3>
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
                                   placeholder="Search by document title, delivered by, or obligation..." 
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
                                <a href="reporting_convention_timeline.php" class="btn btn-outline-secondary">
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
                        <i class="bi bi-file-earmark-text"></i> Convention Timeline Entries
                        <span class="badge bg-primary ms-2"><?php echo count($timeline_entries); ?> entries</span>
                    </h6>
                </div>
                <div class="card-body">
                    <?php if (empty($timeline_entries)): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-file-earmark-text text-muted" style="font-size: 3rem;"></i>
                            <h5 class="mt-3 text-muted">No convention timeline entries found</h5>
                            <p class="text-muted">
                                <?php if (!empty($search) || !empty($filter_year)): ?>
                                    Try adjusting your search criteria or <a href="reporting_convention_timeline.php">view all entries</a>.
                                <?php else: ?>
                                    <a href="reporting_convention_timeline_form.php" class="btn btn-primary">Add your first convention timeline entry</a>
                                <?php endif; ?>
                            </p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover" id="conventionTimelineTable">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Obligation</th>
                                        <th>Delivery Date</th>
                                        <th>Period Scope</th>
                                        <th>Document Title</th>
                                        <th>Delivered By</th>
                                        <th>Delivery Scope</th>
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
                                                    <?php if (!empty($entry['stakeholder_name'])): ?>
                                                        <br><small class="text-info"><?php echo safe_htmlspecialchars($entry['stakeholder_name']); ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <?php if (!empty($entry['delivery_date'])): ?>
                                                    <?php echo date('M j, Y', strtotime($entry['delivery_date'])); ?>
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
                                                <div>
                                                    <?php if (!empty($entry['document_title'])): ?>
                                                        <strong><?php echo safe_htmlspecialchars(substr($entry['document_title'], 0, 40)); ?>
                                                        <?php if (strlen($entry['document_title']) > 40): ?>...<?php endif; ?></strong>
                                                    <?php endif; ?>
                                                    <?php if (!empty($entry['document_official_title'])): ?>
                                                        <br><small class="text-muted"><?php echo safe_htmlspecialchars(substr($entry['document_official_title'], 0, 50)); ?>
                                                        <?php if (strlen($entry['document_official_title']) > 50): ?>...<?php endif; ?></small>
                                                    <?php endif; ?>
                                                    <?php if (empty($entry['document_title']) && empty($entry['document_official_title'])): ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <?php if (!empty($entry['delivered_by'])): ?>
                                                    <small><?php echo safe_htmlspecialchars($entry['delivered_by']); ?></small>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if (!empty($entry['delivery_scope'])): ?>
                                                    <small><?php echo safe_htmlspecialchars($entry['delivery_scope']); ?></small>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <a href="reporting_convention_timeline_form.php?id=<?php echo $entry['id']; ?>" 
                                                       class="btn btn-outline-primary" title="Edit">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <?php if (!empty($entry['link_to_delivery'])): ?>
                                                        <a href="<?php echo safe_htmlspecialchars($entry['link_to_delivery']); ?>" 
                                                           class="btn btn-outline-info" title="View Document" target="_blank">
                                                            <i class="bi bi-box-arrow-up-right"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                    <a href="reporting_convention_timeline_delete.php?id=<?php echo $entry['id']; ?>" 
                                                       class="btn btn-outline-danger" title="Delete"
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
document.addEventListener('DOMContentLoaded', function() {
    // Initialize DataTable if there are entries
    <?php if (!empty($timeline_entries)): ?>
    $('#conventionTimelineTable').DataTable({
        responsive: true,
        pageLength: 25,
        order: [[2, 'desc']], // Sort by delivery date
        columnDefs: [
            { targets: [7], orderable: false }, // Actions column
            { targets: [0], width: '60px' }, // ID column
            { targets: [7], width: '120px' } // Actions column
        ],
        language: {
            search: "Search timeline entries:",
            lengthMenu: "Show _MENU_ entries per page",
            info: "Showing _START_ to _END_ of _TOTAL_ timeline entries",
            infoEmpty: "No timeline entries found",
            infoFiltered: "(filtered from _MAX_ total entries)"
        }
    });
    <?php endif; ?>

    // Auto-submit form on filter change
    document.getElementById('year').addEventListener('change', function() {
        this.form.submit();
    });
});
</script>

<?php include 'includes/footer.php'; ?>