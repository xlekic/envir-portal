<?php
require_once 'includes/functions.php';
require_once 'database.php';

// Initialize variables
$visualization = null;
$error_message = '';
$success_message = '';
$is_edit = false;

// Get visualization ID if editing
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $visualization_id = (int)$_GET['id'];
    $is_edit = true;

    // Get visualization details
    try {
        $pdo = get_db_connection('reporting');

        $stmt = $pdo->prepare("SELECT * FROM obligation_visualizations WHERE id = ?");
        $stmt->execute([$visualization_id]);
        $visualization = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$visualization) {
            header('Location: reporting_visualizations.php?error=' . urlencode('Visualization not found'));
            exit;
        }

    } catch (PDOException $e) {
        $error_message = 'Database error: ' . $e->getMessage();
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $pdo = get_db_connection('reporting');
        
        // Validate required fields
        $required_fields = ['title', 'type'];
        $missing_fields = [];
        
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                $missing_fields[] = $field;
            }
        }
        
        if (!empty($missing_fields)) {
            throw new Exception('Missing required fields: ' . implode(', ', $missing_fields));
        }
        
        // Validate JSON if provided
        $config_json = null;
        if (!empty($_POST['chart_config'])) {
            $config_json_str = trim($_POST['chart_config']);
            $decoded = json_decode($config_json_str, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('Invalid JSON in chart configuration: ' . json_last_error_msg());
            }
            $config_json = $config_json_str;
        }

        // Prepare data
        $title = trim($_POST['title']);
        $view_type = $_POST['type'];
        $description = !empty($_POST['description']) ? trim($_POST['description']) : null;
        $obligation_id = !empty($_GET['obligation_id']) ? (int)$_GET['obligation_id'] : null;
        $is_active = isset($_POST['is_active']) ? true : false;
        $sort_order = !empty($_POST['sort_order']) ? (int)$_POST['sort_order'] : 1;

        // Validate sort_order range
        if ($sort_order < 1) $sort_order = 1;
        if ($sort_order > 10) $sort_order = 10;

        if ($is_edit) {
            // Update existing visualization
            $stmt = $pdo->prepare("
                UPDATE obligation_visualizations
                SET title = ?, view_type = ?, description = ?, config_json = ?, is_active = ?, sort_order = ?, updated_at = NOW()
                WHERE id = ?
            ");
            debug_execute($stmt, [$title, $view_type, $description, $config_json, $is_active, $sort_order, $visualization_id]);

            $success_message = t('admin_visualization_updated_successfully');

        } else {
            // Create new visualization
            $stmt = $pdo->prepare("
                INSERT INTO obligation_visualizations (obligation_id, title, view_type, description, config_json, sort_order, is_active, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
            ");
            debug_execute($stmt, [$obligation_id, $title, $view_type, $description, $config_json, $sort_order, $is_active]);

            // Redirect after successful creation
            header('Location: reporting_visualizations.php?success=' . urlencode(t('admin_visualization_created_successfully')));
            exit;
        }
        
    } catch (Exception $e) {
        $error_message = 'Error saving visualization: ' . $e->getMessage();
    } catch (PDOException $e) {
        $error_message = 'Database error: ' . $e->getMessage();
    }
}

include 'includes/header.php';

// Set page title after header is included (so t() function is available)
$page_title = $is_edit ? t('admin_edit_visualization') . ': ' . $visualization['title'] : t('admin_visualization_form');
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3"><?php echo safe_htmlspecialchars($page_title); ?></h1>
                <a href="reporting_visualizations.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Back to Visualizations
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
                    <form method="POST" id="visualizationForm">
                        <div class="row">
                            <!-- Left Column -->
                            <div class="col-md-6">
                                <h5 class="card-title mb-3">Basic Information</h5>
                                
                                <div class="mb-3">
                                    <label for="title" class="form-label">Title <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="title" name="title" required
                                           placeholder="Enter visualization title..."
                                           value="<?php echo safe_htmlspecialchars($visualization['title'] ?? ''); ?>">
                                </div>

                                <div class="mb-3">
                                    <label for="type" class="form-label">Type <span class="text-danger">*</span></label>
                                    <select class="form-select" id="type" name="type" required>
                                        <option value="">Select Visualization Type</option>
                                        <option value="chart" <?php echo ($visualization['view_type'] ?? '') == 'chart' ? 'selected' : ''; ?>>Chart</option>
                                        <option value="map" <?php echo ($visualization['view_type'] ?? '') == 'map' ? 'selected' : ''; ?>>Map</option>
                                        <option value="table" <?php echo ($visualization['view_type'] ?? '') == 'table' ? 'selected' : ''; ?>>Table</option>
                                        <option value="dashboard" <?php echo ($visualization['view_type'] ?? '') == 'dashboard' ? 'selected' : ''; ?>>Dashboard</option>
                                        <option value="report" <?php echo ($visualization['view_type'] ?? '') == 'report' ? 'selected' : ''; ?>>Report</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="description" class="form-label">Description</label>
                                    <textarea class="form-control" id="description" name="description" rows="4"
                                              placeholder="Describe the purpose and content of this visualization..."><?php echo safe_htmlspecialchars($visualization['description'] ?? ''); ?></textarea>
                                </div>

                                <div class="mb-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"
                                               <?php echo ($visualization['is_active'] ?? true) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="is_active">
                                            <strong>Active</strong>
                                        </label>
                                        <div class="form-text">
                                            <small class="text-muted">Only active visualizations are displayed in the public interface.</small>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="sort_order" class="form-label">Sort Order</label>
                                    <div class="input-group" style="max-width: 150px;">
                                        <button class="btn btn-outline-secondary" type="button" id="decreaseOrder">
                                            <i class="bi bi-dash"></i>
                                        </button>
                                        <input type="number" class="form-control text-center" id="sort_order" name="sort_order"
                                               min="1" max="10" value="<?php echo safe_htmlspecialchars($visualization['sort_order'] ?? 1); ?>">
                                        <button class="btn btn-outline-secondary" type="button" id="increaseOrder">
                                            <i class="bi bi-plus"></i>
                                        </button>
                                    </div>
                                    <div class="form-text">
                                        <small class="text-muted">Controls the display order (1-10, lower numbers appear first).</small>
                                    </div>
                                </div>
                            </div>

                            <!-- Right Column -->
                            <div class="col-md-6">
                                <h5 class="card-title mb-3">Configuration</h5>
                                
                                <div class="mb-3">
                                    <label for="chart_config" class="form-label">Configuration (JSON)</label>
                                    <textarea class="form-control font-monospace" id="chart_config" name="chart_config" rows="12"
                                              placeholder='Enter JSON configuration for the visualization...&#10;Example:&#10;{&#10;  "type": "line",&#10;  "data": {&#10;    "labels": ["Jan", "Feb", "Mar"],&#10;    "datasets": [{&#10;      "label": "Data",&#10;      "data": [10, 20, 30]&#10;    }]&#10;  },&#10;  "options": {&#10;    "responsive": true&#10;  }&#10;}'><?php
                                        // Display actual config_json content when editing, otherwise empty
                                        if ($is_edit && !empty($visualization['config_json'])) {
                                            // Pretty print JSON for better readability
                                            $decoded = json_decode($visualization['config_json'], true);
                                            if (json_last_error() === JSON_ERROR_NONE) {
                                                echo safe_htmlspecialchars(json_encode($decoded, JSON_PRETTY_PRINT));
                                            } else {
                                                echo safe_htmlspecialchars($visualization['config_json']);
                                            }
                                        }
                                    ?></textarea>
                                    <div class="form-text">
                                        <i class="bi bi-info-circle"></i>
                                        Enter valid JSON configuration for Chart.js, Leaflet, or DataTables depending on the visualization type.
                                        <?php if ($is_edit && !empty($visualization['config_json'])): ?>
                                        <strong>Current configuration loaded from database.</strong>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <div class="card bg-light">
                                        <div class="card-header">
                                            <h6 class="mb-0">
                                                <i class="bi bi-lightbulb"></i> Configuration Examples
                                            </h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="accordion" id="configExamples">
                                                <div class="accordion-item">
                                                    <h2 class="accordion-header">
                                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#chartExample">
                                                            Chart Configuration
                                                        </button>
                                                    </h2>
                                                    <div id="chartExample" class="accordion-collapse collapse" data-bs-parent="#configExamples">
                                                        <div class="accordion-body">
                                                            <small class="text-muted">Basic Chart.js configuration:</small>
                                                            <pre class="bg-dark text-light p-2 rounded mt-1"><code>{
  "type": "bar",
  "data": {
    "labels": ["Q1", "Q2", "Q3", "Q4"],
    "datasets": [{
      "label": "Reports",
      "data": [12, 19, 3, 5],
      "backgroundColor": "rgba(54, 162, 235, 0.2)"
    }]
  },
  "options": {
    "responsive": true,
    "scales": {
      "y": {
        "beginAtZero": true
      }
    }
  }
}</code></pre>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="accordion-item">
                                                    <h2 class="accordion-header">
                                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#mapExample">
                                                            Map Configuration
                                                        </button>
                                                    </h2>
                                                    <div id="mapExample" class="accordion-collapse collapse" data-bs-parent="#configExamples">
                                                        <div class="accordion-body">
                                                            <small class="text-muted">Basic Leaflet map configuration:</small>
                                                            <pre class="bg-dark text-light p-2 rounded mt-1"><code>{
  "center": [43.8486, 18.3564],
  "zoom": 8,
  "layers": [{
    "type": "tile",
    "url": "https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png"
  }],
  "markers": [{
    "lat": 43.8486,
    "lng": 18.3564,
    "popup": "Sarajevo, BiH"
  }]
}</code></pre>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="accordion-item">
                                                    <h2 class="accordion-header">
                                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#tableExample">
                                                            Table Configuration
                                                        </button>
                                                    </h2>
                                                    <div id="tableExample" class="accordion-collapse collapse" data-bs-parent="#configExamples">
                                                        <div class="accordion-body">
                                                            <small class="text-muted">Basic DataTables configuration for environmental data:</small>
                                                            <pre class="bg-dark text-light p-2 rounded mt-1"><code>{
  "rows": [
    {
      "unit": "µg/m³",
      "year": "2023",
      "pollutant": "SO2",
      "dataPoints": 8740,
      "stationName": "BROD-RAFINERIJA (Brod)",
      "euStationCode": "BA0047A",
      "averageConcentration": 13.78
    },
    {
      "unit": "µg/m³",
      "year": "2023",
      "pollutant": "PM10",
      "dataPoints": 8556,
      "stationName": "BROD-RAFINERIJA (Brod)",
      "euStationCode": "BA0047A",
      "averageConcentration": 43.29
    }
  ],
  "headers": [
    {"key": "stationName", "label": "Station Name"},
    {"key": "euStationCode", "label": "EU Station Code"},
    {"key": "pollutant", "label": "Pollutant"},
    {"key": "year", "label": "Year"},
    {"key": "averageConcentration", "label": "Avg Concentration (µg/m³)"},
    {"key": "dataPoints", "label": "Data Points"},
    {"key": "unit", "label": "Unit"}
  ],
  "metadata": {
    "type": "Aggregated Measurements",
    "year": "2023",
    "tableRows": 18,
    "stationsCount": 3,
    "aggregationType": "yearly_average",
    "pollutantsCount": 6,
    "totalDataPoints": 146684
  }
}</code></pre>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-12">
                                <hr>
                                <div class="d-flex justify-content-end gap-2">
                                    <button type="button" class="btn btn-outline-secondary" id="validateJson">
                                        <i class="bi bi-check"></i> Validate JSON
                                    </button>
                                    <a href="reporting_visualizations.php" class="btn btn-secondary">Cancel</a>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-save"></i> <?php echo $is_edit ? 'Update' : 'Create'; ?> Visualization
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <?php if ($is_edit && $visualization): ?>
                <!-- Usage Information -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h6 class="mb-0">
                            <i class="bi bi-info-circle"></i> Visualization Usage
                        </h6>
                    </div>
                    <div class="card-body">
                        <?php
                        try {
                            // Get obligation using this visualization (each visualization belongs to one obligation)
                            $stmt = $pdo->prepare("
                                SELECT o.id, ot.name as title
                                FROM obligations o
                                LEFT JOIN obligation_translations ot ON o.id = ot.obligation_id AND ot.language_code = '" . get_current_admin_language() . "'
                                WHERE o.id = ?
                            ");
                            $stmt->execute([$visualization['obligation_id']]);
                            $related_obligation = $stmt->fetch(PDO::FETCH_ASSOC);
                            
                            if (!empty($related_obligation)):
                        ?>
                            <h6 class="text-primary">Belongs to Obligation</h6>
                            <div class="list-group list-group-flush">
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <div>
                                        <i class="bi bi-clipboard-list text-muted"></i>
                                        <?php echo safe_htmlspecialchars($related_obligation['title'] ?? 'Untitled'); ?>
                                    </div>
                                    <div>
                                        <a href="reporting_obligation_form.php?id=<?php echo $related_obligation['id']; ?>"
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-pencil"></i> Edit
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <p class="text-muted mb-0">
                                <i class="bi bi-info-circle"></i>
                                This visualization is not currently used by any obligations.
                            </p>
                        <?php endif;
                        } catch (PDOException $e) {
                            echo '<p class="text-danger">Error loading usage information: ' . safe_htmlspecialchars($e->getMessage()) . '</p>';
                        }
                        ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Form validation
    document.getElementById('visualizationForm').addEventListener('submit', function(e) {
        const title = document.getElementById('title').value.trim();
        const type = document.getElementById('type').value;
        
        if (!title || !type) {
            e.preventDefault();
            if (!title) document.getElementById('title').classList.add('is-invalid');
            if (!type) document.getElementById('type').classList.add('is-invalid');
            alert('Please fill in all required fields.');
            return;
        }
        
        // Validate JSON if provided
        const configText = document.getElementById('chart_config').value.trim();
        if (configText && !isValidJSON(configText)) {
            e.preventDefault();
            document.getElementById('chart_config').classList.add('is-invalid');
            alert('Please enter valid JSON in the chart configuration field.');
            return;
        }
    });
    
    // JSON validation button
    document.getElementById('validateJson').addEventListener('click', function() {
        const configText = document.getElementById('chart_config').value.trim();
        const configField = document.getElementById('chart_config');
        
        if (!configText) {
            alert('No JSON configuration to validate.');
            return;
        }
        
        if (isValidJSON(configText)) {
            configField.classList.remove('is-invalid');
            configField.classList.add('is-valid');
            alert('JSON configuration is valid!');
        } else {
            configField.classList.remove('is-valid');
            configField.classList.add('is-invalid');
            alert('Invalid JSON configuration. Please check your syntax.');
        }
    });
    
    // Remove validation styling on input
    document.querySelectorAll('input, select, textarea').forEach(function(element) {
        element.addEventListener('input', function() {
            this.classList.remove('is-invalid', 'is-valid');
        });
    });
    
    // Helper function to validate JSON
    function isValidJSON(str) {
        try {
            JSON.parse(str);
            return true;
        } catch (e) {
            return false;
        }
    }
    
    // Auto-resize textarea
    const textarea = document.getElementById('chart_config');
    if (textarea) {
        textarea.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = (this.scrollHeight) + 'px';
        });
    }

    // Sort order spinner functionality
    const sortOrderInput = document.getElementById('sort_order');
    const decreaseBtn = document.getElementById('decreaseOrder');
    const increaseBtn = document.getElementById('increaseOrder');

    if (sortOrderInput && decreaseBtn && increaseBtn) {
        // Decrease button
        decreaseBtn.addEventListener('click', function() {
            let currentValue = parseInt(sortOrderInput.value) || 1;
            if (currentValue > 1) {
                sortOrderInput.value = currentValue - 1;
            }
        });

        // Increase button
        increaseBtn.addEventListener('click', function() {
            let currentValue = parseInt(sortOrderInput.value) || 1;
            if (currentValue < 10) {
                sortOrderInput.value = currentValue + 1;
            }
        });

        // Ensure value stays within bounds on manual input
        sortOrderInput.addEventListener('input', function() {
            let value = parseInt(this.value) || 1;
            if (value < 1) this.value = 1;
            if (value > 10) this.value = 10;
        });

        sortOrderInput.addEventListener('blur', function() {
            let value = parseInt(this.value) || 1;
            if (value < 1) this.value = 1;
            if (value > 10) this.value = 10;
        });
    }
});
</script>

<?php include 'includes/footer.php'; ?>
