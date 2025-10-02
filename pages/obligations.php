<div class="container mt-4">
	<div class="card shadow-sm">
		<?php
            // --- Fetch data for filters first ---
            $dft_stmt = $pdo->prepare("SELECT dft.id, dftt.name, dft.slug FROM reporting.data_flow_types dft JOIN reporting.data_flow_type_translations dftt ON dft.id = dftt.data_flow_type_id WHERE dftt.language_code = :lang ORDER BY CASE dft.slug WHEN 'Eionet WB' THEN 1 WHEN 'Eionet' THEN 2 WHEN 'Convention' THEN 3 WHEN 'Eurostat' THEN 4 ELSE 5 END");
		$dft_stmt->execute([':lang' => $current_lang]);
		$data_flow_types_for_filter = $dft_stmt->fetchAll(PDO::FETCH_ASSOC);

		$topics_stmt = $pdo->prepare("SELECT t.id, tt.name FROM reporting.topics t JOIN reporting.topic_translations tt ON t.id = tt.topic_id WHERE tt.language_code = :lang ORDER BY tt.name ASC");
		$topics_stmt->execute([':lang' => $current_lang]);
		$topics_for_filter = $topics_stmt->fetchAll();

		// --- Handle Pagination and Filter State ---
		$items_per_page_options = [10, 25, 50, 100, 'all'];
		$limit = isset($_GET['limit']) && in_array($_GET['limit'], $items_per_page_options) ? $_GET['limit'] : 10;
		$current_page = isset($_GET['p']) ? (int)$_GET['p'] : 1;
		if ($current_page < 1) {
		    $current_page = 1;
		}

		// Get selected IDs from URL
		$selectedDftIds = [];
		if (!isset($_GET['filter_interacted'])) {
		    // First visit - select all by default
		    $selectedDftIds = array_map(function ($dft) { return $dft['id']; }, $data_flow_types_for_filter);
		} elseif (isset($_GET['dft']) && is_array($_GET['dft']) && !empty($_GET['dft'])) {
		    // User has selected specific items
		    $selectedDftIds = array_map('intval', $_GET['dft']);
		}
		// If filter_interacted is set but dft is not set or empty, selectedDftIds remains empty

		$selectedTopicId = isset($_GET['topic_id']) ? (int)$_GET['topic_id'] : 0;

		// --- Build Base SQL and WHERE clause ---
		$sql_from = "FROM reporting.obligations o JOIN reporting.obligation_translations ot ON o.id = ot.obligation_id";
		$sql_where = " WHERE o.status IN ('Active', 'Pending') AND ot.language_code = :lang";
		$params = [':lang' => $current_lang];

		if (!empty($selectedTopicId)) {
		    $sql_from .= " JOIN reporting.obligation_topics ot_filter ON o.id = ot_filter.obligation_id";
		    $sql_where .= " AND ot_filter.topic_id = :topic_id";
		    $params[':topic_id'] = $selectedTopicId;
		}

		// Handle data flow type filtering
		if (!empty($selectedDftIds)) {
		    // User has selected specific data flow types
		    $dft_placeholders = [];
		    foreach ($selectedDftIds as $key => $id) {
		        $placeholder = ':dft' . $key;
		        $dft_placeholders[] = $placeholder;
		        $params[$placeholder] = $id;
		    }
		    $sql_where .= " AND o.data_flow_type_id IN (" . implode(',', $dft_placeholders) . ")";
		} elseif (isset($_GET['filter_interacted']) && empty($selectedDftIds)) {
		    // User has interacted with filters but deselected all data flow types - force empty result
		    $sql_where .= " AND 1 = 0"; // This will always be false, returning no results
		}


		// --- Get Total Count for Pagination ---
		$count_sql = "SELECT COUNT(DISTINCT o.id) " . $sql_from . $sql_where;
		$count_stmt = $pdo->prepare($count_sql);
		$count_stmt->execute($params);
		$total_items = $count_stmt->fetchColumn();
		$total_pages = ($limit !== 'all' && $limit > 0) ? ceil($total_items / $limit) : 1;
		$offset = ($limit !== 'all') ? ($current_page - 1) * $limit : 0;


		// --- Build and Execute the Main SQL Query for fetching DATA ---
		$data_sql = "
                SELECT DISTINCT
                    o.id, ot.name, o.priority, o.scoring, o.data_flow_type_id,
                    (SELECT name FROM reporting.frequency_translations WHERE frequency_id = o.frequency_id AND language_code = :lang) as frequency,
                    (SELECT name FROM reporting.data_flow_type_translations WHERE data_flow_type_id = o.data_flow_type_id AND language_code = :lang) as data_flow_type,
                    (SELECT name FROM reporting.reporting_body_translations WHERE reporting_body_id = o.reporting_body_id AND language_code = :lang) as reporting_body,
                    (SELECT STRING_AGG(tt.name, ', ') 
                     FROM reporting.obligation_topics obt JOIN reporting.topic_translations tt ON obt.topic_id = tt.topic_id
                     WHERE obt.obligation_id = o.id AND tt.language_code = :lang) AS topics_list,
                    CASE o.priority WHEN 'High' THEN 1 WHEN 'Medium' THEN 2 WHEN 'Low' THEN 3 ELSE 4 END as priority_order
                " . $sql_from . $sql_where . " ORDER BY priority_order, ot.name";

		if ($limit !== 'all') {
		    $data_sql .= " LIMIT :limit OFFSET :offset";
		}

		$stmt = $pdo->prepare($data_sql);

		// Bind all parameters for the data query
		foreach ($params as $key => &$val) {
		    $stmt->bindParam($key, $val);
		}
		if ($limit !== 'all') {
		    $stmt->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
		    $stmt->bindValue(':offset', (int) $offset, PDO::PARAM_INT);
		}

		$stmt->execute();
		$obligations = $stmt->fetchAll();

		$preserved_params = $_GET;
		unset($preserved_params['p']);
		?>


		<div class="card-header bg-white sticky-header">
			<div class="d-flex justify-content-between align-items-center">
				<div>
					<h1 class="h1 mb-1">
						<?php echo t('reporting_obligations'); ?>
					</h1>
					<p class="text-muted mb-0 small">
						<?php  echo t('browse_obligations'); ?>
					</p>
				</div>
			</div>
		</div>
		<div class="card-body px-2 has-sticky-header">
			<div class="filters bg-light p-3 rounded mb-4 border">
				<form action="index.php" method="get" id="filters-form">
					<input type="hidden" name="page" value="obligations">
					<input type="hidden" name="filter_interacted" value="1">
					<div class="mb-3 text-center">
						<label
							class="form-label fw-bold"><?php echo t('data_flow_type'); ?>:</label>
						<div class="d-flex justify-content-center flex-wrap">
							<div class="btn-group-toggle" data-bs-toggle="buttons">
								<?php foreach ($data_flow_types_for_filter as $dft): ?>
								<label
									class="btn btn-outline-primary me-2 mb-2 <?php echo in_array($dft['id'], $selectedDftIds) ? 'active' : ''; ?>">
									<input class="form-check-input auto-submit-checkbox" type="checkbox" name="dft[]"
										value="<?php echo $dft['id']; ?>"
										autocomplete="off"
										<?php echo in_array($dft['id'], $selectedDftIds) ? 'checked' : ''; ?>>
									<?php echo htmlspecialchars($dft['name']); ?>
								</label>
								<?php endforeach; ?>
							</div>
						</div>
					</div>
					<hr>
					<div class="row g-3 align-items-center justify-content-center">
						<div class="col-auto">
							<label for="topic-filter"
								class="col-form-label"><?php echo t('filter_by_topic'); ?></label>
						</div>
						<div class="col-md-4">
							<select name="topic_id" id="topic-filter" class="form-select auto-submit-select">
								<option value="0">
									<?php echo t('all_topics'); ?>
								</option>
								<?php foreach ($topics_for_filter as $topic): ?>
								<option
									value="<?php echo $topic['id']; ?>"
									<?php echo ($selectedTopicId == $topic['id']) ? 'selected' : ''; ?>>
									<?php echo htmlspecialchars($topic['name']); ?>
								</option>
								<?php endforeach; ?>
							</select>
						</div>
					</div>
				</form>
			</div>

			<div class="d-flex justify-content-between align-items-center mb-3">
				<div class="pagination-summary">
					<strong><?php echo t('total_obligations'); ?>:
						<?php echo $total_items; ?></strong>
				</div>
				<?php echo renderPagination($current_page, $total_pages, $preserved_params); ?>
			</div>

			<div class="table-responsive">
				<table class="table table-hover table-fixed-layout" id="sortable-table">
					<thead class="table-light">
						<tr>
							<th scope="col" class="sortable w-25" data-sort-by="name">
								<?php echo t('obligation_name'); ?>
							</th>
							<th scope="col" class="sortable w-15" data-sort-by="topics_list">
								<?php echo t('topic'); ?>
							</th>
							<th scope="col" class="sortable w-15" data-sort-by="data_flow_type">
								<?php echo t('data_flow_type'); ?>
							</th>
							<th scope="col" class="sortable w-20" data-sort-by="reporting_body">
								<?php echo t('reporting_body'); ?>
							</th>
							<th scope="col" class="sortable w-10 text-center" data-sort-by="frequency">
								<?php echo t('frequency'); ?>
							</th>
							<th scope="col" class="sortable w-5 text-center" data-sort-by="priority">
								<?php echo t('priority'); ?>
							</th>
							<th scope="col" class="sortable w-10 text-center" data-sort-by="scoring">
								<?php echo t('scoring'); ?>
							</th>
						</tr>
					</thead>
					<tbody>
						<?php if ($obligations): ?>
						<?php foreach ($obligations as $obligation): ?>
						<tr data-href="index.php?page=comprehensive_obligation&id=<?php echo $obligation['id']; ?>"
							class="clickable-row">
							<td><?php echo htmlspecialchars($obligation['name']); ?>
							</td>
							<td><?php echo htmlspecialchars($obligation['topics_list']); ?>
							</td>
							<td><?php echo htmlspecialchars($obligation['data_flow_type']); ?>
							</td>
							<td><?php echo htmlspecialchars($obligation['reporting_body']); ?>
							</td>
							<td class="text-center">
								<?php echo htmlspecialchars($obligation['frequency']); ?>
							</td>
							<td class="text-center">
								<?php
		                            $priorityClass = 'text-bg-secondary';
						    $priorityText = '';
						    switch ($obligation['priority']) {
						        case 'High':
						            $priorityClass = 'text-bg-danger';
						            $priorityText = t('priority_high');
						            break;
						        case 'Medium':
						            $priorityClass = 'text-bg-warning';
						            $priorityText = t('priority_medium');
						            break;
						        case 'Low':
						            $priorityClass = 'text-bg-success';
						            $priorityText = t('priority_low');
						            break;
						        default:
						            $priorityText = htmlspecialchars($obligation['priority']);
						            break;
						    }
						    ?>
								<span
									class="badge <?php echo $priorityClass; ?>"><?php echo $priorityText; ?></span>
							</td>
							<td class="text-center">
								<?php
						    // This is the corrected block to translate the scoring value
						    $scoring_text = '';
						    switch ($obligation['scoring']) {
						        case 'YES':
						            $scoring_text = t('scoring_yes');
						            break;
						        case 'NO':
						            $scoring_text = t('scoring_no');
						            break;
						        case 'YES if available':
						            $scoring_text = t('scoring_yes_if_available');
						            break;
						        case 'YES (prerequisite)':
						            $scoring_text = t('scoring_yes_prerequisite');
						            break;
						        default:
						            $scoring_text = htmlspecialchars($obligation['scoring']);
						            break;
						    }
						    echo $scoring_text;
						    ?>
							</td>
						</tr>
						<?php endforeach; ?>
						<?php else: ?>
						<tr>
							<td colspan="7" class="text-center">
								<?php echo t('no_obligations_found'); ?>
							</td>
						</tr>
						<?php endif; ?>
					</tbody>
				</table>
			</div>

			<div class="d-flex justify-content-between align-items-center mt-3">
				<div class="items-per-page">
					<form action="index.php" method="get" class="d-flex align-items-center">
						<input type="hidden" name="page" value="obligations">
						<?php foreach ($preserved_params as $key => $value): if ($key !== 'limit'): ?>
						<?php if (is_array($value)): foreach ($value as $val): ?>
						<input type="hidden"
							name="<?php echo htmlspecialchars($key); ?>[]"
							value="<?php echo htmlspecialchars($val); ?>">
						<?php endforeach;
						else: ?>
						<input type="hidden"
							name="<?php echo htmlspecialchars($key); ?>"
							value="<?php echo htmlspecialchars($value); ?>">
						<?php endif; ?>
						<?php endif; endforeach; ?>
						<label for="limit-select"
							class="form-label me-2 mb-0"><?php echo t('items_per_page'); ?>:</label>
						<select name="limit" id="limit-select"
							class="form-select form-select-sm auto-submit-select w-auto">
							<?php foreach ($items_per_page_options as $option): ?>
							<option value="<?php echo $option; ?>"
								<?php echo ($limit == $option) ? 'selected' : ''; ?>><?php echo ($option === 'all') ? t('all') : $option; ?>
							</option>
							<?php endforeach; ?>
						</select>
					</form>
				</div>
				<?php echo renderPagination($current_page, $total_pages, $preserved_params); ?>
			</div>
		</div>
	</div>
</div>

<script>
	document.addEventListener('DOMContentLoaded', function() {
		// Make table rows clickable
		const clickableRows = document.querySelectorAll('.clickable-row');

		clickableRows.forEach(row => {
			row.addEventListener('click', function(e) {
				// Don't navigate if clicking on a link or button
				if (e.target.tagName === 'A' || e.target.tagName === 'BUTTON' ||
					e.target.closest('a') || e.target.closest('button')) {
					return;
				}

				// Get the URL from data-href attribute
				const url = this.getAttribute('data-href');
				if (url) {
					window.location.href = url;
				}
			});

			// Add cursor pointer to indicate clickability
			row.style.cursor = 'pointer';

			// Add hover effect
			row.addEventListener('mouseenter', function() {
				this.style.backgroundColor = '#f8f9fa';
			});

			row.addEventListener('mouseleave', function() {
				this.style.backgroundColor = '';
			});
		});
	});
</script>