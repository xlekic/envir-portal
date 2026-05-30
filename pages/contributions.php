<div class="container mt-4">
	<div class="card shadow-sm">
		<div class="card-header bg-white sticky-header">
			<div class="d-flex justify-content-between align-items-center">
				<div>
					<h1><?php echo t('historical_contributions'); ?>
					</h1>
					<p class="text-muted">
						<?php echo t('browse_historical_contributions'); ?>
					</p>
				</div>
			</div>
		</div>
		<div class="card-body has-sticky-header-noscroll">


			<?php
            // --- Handle Filter State ---
            $filter_options = ['Eionet', 'Convention', 'Eurostat'];

					// Get selected sources from URL
					$selected_sources = [];
					if (!isset($_GET['filter_interacted'])) {
					    // First visit - select all by default
					    $selected_sources = $filter_options;
					} elseif (isset($_GET['data_source']) && is_array($_GET['data_source']) && !empty($_GET['data_source'])) {
					    // User has selected specific items
					    $selected_sources = array_intersect($filter_options, $_GET['data_source']);
					}
					// If filter_interacted is set but data_source is not set or empty, selected_sources remains empty

					// --- Handle Pagination State ---
					$items_per_page_options = [10, 25, 50, 100, 'all'];
					$limit = isset($_GET['limit']) && in_array($_GET['limit'], $items_per_page_options) ? $_GET['limit'] : 10;
					$current_page = isset($_GET['p']) ? (int) $_GET['p'] : 1;
					if ($current_page < 1) {
					    $current_page = 1;
					}

					$contributions = [];
					$total_items = 0;

					// Handle data source filtering
					$execute_query = false;
					if (!empty($selected_sources)) {
					    // --- SQL Query with Filtering and Pagination ---
					    $base_sql_cte = "
                    WITH all_contributions AS (
                        -- CDR Envelopes (EIONET CDR)
                        SELECT
                            TO_DATE(period, 'DD Mon YYYY') AS delivery_date,
                            envelope_name AS document_title,
                            'Eionet' AS data_source,
                            envelope_url AS link_to_delivery,
                            TRIM(SPLIT_PART(obligation, '->', 2)) AS obligation_name,
							'CDR' as tag
                        FROM reporting.hermes_cdr_envelope
                        WHERE period IS NOT NULL and status<>'Draft'
                        
                        UNION ALL
                        
                        -- ReportNet Deliveries (EIONET Reportnet)
                        SELECT
                            deadline_date AS delivery_date,
                            name AS document_title,
                            'Eionet' AS data_source,
                            'https://reportnet.europa.eu/public/dataflow/' || dataflow_id AS link_to_delivery,
                            obligation_name AS obligation_name,
							'ReportNet' as tag
                        FROM reporting.hermes_reportnet_delivery
                        WHERE deadline_date IS NOT NULL AND delivery_status='TECHNICALLY_ACCEPTED'
                        
                        UNION ALL
                        
                        -- Convention Dataflows
                        SELECT
                            delivery_date, document_title, 'Convention' AS data_source, link_to_delivery,
                            (SELECT name FROM reporting.obligation_translations WHERE obligation_id = t.obligation_id AND language_code = :lang) as obligation_name,
							'' as tag
                        FROM reporting.convention_dataflows_timeline t WHERE delivery_date IS NOT NULL
                        
                        UNION ALL
                        
                        -- Eurostat Dataflows
                        SELECT
                            TO_DATE(delivery_year::text, 'YYYY') AS delivery_date, 'Data delivery for ' || delivery_year AS document_title, 'Eurostat' AS data_source, d.eurostat_link AS link_to_delivery,
                            (SELECT name FROM reporting.obligation_translations WHERE obligation_id = t.obligation_id AND language_code = :lang) as obligation_name,
							'' as tag
                        FROM reporting.eurostat_dataflows_timeline t
                        LEFT JOIN reporting.eurostat_dataflows d ON t.obligation_id = d.obligation_id
                        WHERE delivery_year IS NOT NULL
                    )
                ";

					    $params = [':lang' => $current_lang];
					    $placeholders = [];
					    foreach ($selected_sources as $key => $source) {
					        $placeholder = ':source'.$key;
					        $placeholders[] = $placeholder;
					        $params[$placeholder] = $source;
					    }
					    $where_sql = ' WHERE data_source IN ('.implode(', ', $placeholders).')';
					    $execute_query = true;
					} elseif (isset($_GET['filter_interacted']) && empty($selected_sources)) {
					    // User has interacted with filters but deselected all data sources - force empty result
					    $base_sql_cte = "
                    WITH all_contributions AS (
                        SELECT
                            delivery_date, delivery_cicle AS document_title, 'Eionet' AS data_source, link_to_delivery,
                            (SELECT name FROM reporting.obligation_translations WHERE obligation_id = t.obligation_id AND language_code = :lang) as obligation_name, '' as tag
                        FROM reporting.eionet_dataflows_timeline t WHERE delivery_date IS NOT NULL AND 1 = 0
                    )
                ";
					    $params = [':lang' => $current_lang];
					    $where_sql = '';
					    $execute_query = true;
					}

					// Execute query if we have valid SQL setup
					if ($execute_query) {
					    // Get Total Count for Pagination
					    $count_sql = $base_sql_cte.'SELECT COUNT(*) FROM all_contributions'.$where_sql;
					    $count_stmt = $pdo->prepare($count_sql);
					    $count_stmt->execute($params);
					    $total_items = $count_stmt->fetchColumn();

					    $total_pages = ('all' !== $limit && $limit > 0) ? ceil($total_items / $limit) : 1;
					    if ($current_page > $total_pages && $total_pages > 0) {
					        $current_page = $total_pages;
					    }
					    $offset = ('all' !== $limit) ? ($current_page - 1) * $limit : 0;

					    // Fetch Paginated Data
					    $data_sql = $base_sql_cte.'SELECT * FROM all_contributions'.$where_sql.' ORDER BY delivery_date DESC';
					    if ('all' !== $limit) {
					        $data_sql .= ' LIMIT :limit OFFSET :offset';
					    }

					    $stmt = $pdo->prepare($data_sql);
					    foreach ($params as $key => &$val) {
					        $stmt->bindParam($key, $val);
					    }
					    if ('all' !== $limit) {
					        $stmt->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
					        $stmt->bindValue(':offset', (int) $offset, PDO::PARAM_INT);
					    }
					    $stmt->execute();
					    $contributions = $stmt->fetchAll();
					}

					$total_pages = ($total_items > 0 && 'all' !== $limit) ? ceil($total_items / $limit) : 1;
					$preserved_params = $_GET;
					unset($preserved_params['p']);
					?>

			<div class="filters bg-light p-3 rounded mb-4 border">
				<form action="index.php" method="get" id="filters-form">
					<input type="hidden" name="page" value="contributions">
					<input type="hidden" name="filter_interacted" value="1">
					<div class="text-center">
						<label
							class="form-label fw-bold"><?php echo t('filter_by_data_source'); ?>:</label>
						<div class="d-flex justify-content-center flex-wrap">
							<div class="btn-group-toggle" data-bs-toggle="buttons">
								<?php foreach ($filter_options as $source) { ?>
								<?php $is_active = in_array($source, $selected_sources); ?>
								<label
									class="btn btn-outline-primary me-2 mb-2 <?php echo $is_active ? 'active' : ''; ?>">
									<input class="form-check-input auto-submit-checkbox" type="checkbox"
										name="data_source[]"
										value="<?php echo $source; ?>"
										autocomplete="off"
										<?php echo $is_active ? 'checked' : ''; ?>>
									<?php echo e(t($source)); ?>
								</label>
								<?php } ?>
							</div>
						</div>
					</div>
				</form>
			</div>

			<div class="d-flex justify-content-between align-items-center mb-3">
				<div class="pagination-summary">
					<strong><?php echo t('total_contributions'); ?>:
						<?php echo $total_items; ?></strong>
				</div>
				<?php echo renderPagination($current_page, $total_pages, $preserved_params); ?>
			</div>

			<div class="table-responsive">
				<table class="table table-hover" id="sortable-table">
					<thead class="table-light">
						<tr>
							<th scope="col" class="sortable w-15 text-center">
								<?php echo t('delivery_date'); ?>
							</th>
							<th scope="col" class="sortable w-30">
								<?php echo t('obligation_name'); ?>
							</th>
							<th scope="col" class="sortable w-25 text-center">
								<?php echo t('document_title'); ?>
							</th>
							<th scope="col" class="sortable w-10 text-center">
								<?php echo t('data_flow_type'); ?>
							</th>
							<th scope="col" class="w-20 text-center">
								<?php echo t('remote_link'); ?>
							</th>
						</tr>
					</thead>
					<tbody>
						<?php if ($contributions) { ?>
						<?php foreach ($contributions as $item) { ?>
						<tr>
							<td class="text-center">
								<?php echo e(date(t('date_format_long'), strtotime($item['delivery_date']))); ?>
							</td>
							<td><?php echo e($item['obligation_name']); ?>
							</td>
							<td class="text-center">
								<?php echo e($item['document_title']); ?>
							</td>
							<td class="text-center"><span
									class="badge bg-secondary"><?php echo e(t($item['data_source'])).'<br/>'.$item['tag']; ?></span>
							</td>
							<td class="text-center">
								<?php if (!empty($item['link_to_delivery'])) { ?>
								<a href="<?php echo e($item['link_to_delivery']); ?>"
									target="_blank" rel="noopener noreferrer"
									class="btn btn-sm btn-outline-primary"><?php echo t('view_button'); ?>
									<i class="bi bi-box-arrow-up-right"></i></a>
								<?php } else { ?>
								<span
									class="text-muted"><?php echo t('not_applicable'); ?></span>
								<?php } ?>
							</td>
						</tr>
						<?php } ?>
						<?php } else { ?>
						<tr>
							<td colspan="5" class="text-center">
								<?php echo t('no_contributions_found'); ?>
							</td>
						</tr>
						<?php } ?>
					</tbody>
				</table>
			</div>

			<div class="d-flex justify-content-between align-items-center mt-3">
				<div class="items-per-page">
					<form action="index.php" method="get" class="d-flex align-items-center">
						<input type="hidden" name="page" value="contributions">
						<?php foreach ($preserved_params as $key => $value) {
						    if ('limit' !== $key) { ?>
						<?php if (is_array($value)) {
						    foreach ($value as $val) { ?>
						<input type="hidden"
							name="<?php echo safe_htmlspecialchars($key); ?>[]"
							value="<?php echo safe_htmlspecialchars($val); ?>">
						<?php }
						    } else { ?>
						<input type="hidden"
							name="<?php echo safe_htmlspecialchars($key); ?>"
							value="<?php echo safe_htmlspecialchars($value); ?>">
						<?php } ?>
						<?php }
						    } ?>
						<label for="limit-select"
							class="form-label me-2 mb-0"><?php echo t('items_per_page'); ?>:</label>
						<select name="limit" id="limit-select"
							class="form-select form-select-sm auto-submit-select w-auto">
							<?php foreach ($items_per_page_options as $option) { ?>
							<option value="<?php echo $option; ?>"
								<?php echo ($limit == $option) ? 'selected' : ''; ?>><?php echo ('all' === $option) ? t('all') : $option; ?>
							</option>
							<?php } ?>
						</select>
					</form>
				</div>
				<?php echo renderPagination($current_page, $total_pages, $preserved_params); ?>
			</div>
		</div>
	</div>
</div>