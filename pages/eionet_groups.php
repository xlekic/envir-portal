<?php
// pages/eionet_groups.php - EIONET Groups and NRCs Directory

// Include core files
require_once 'language.php';
require_once 'db.php';
require_once 'functions.php';

// Helper function to translate group types
function translateGroupType($groupType)
{
    $translationKey = 'group_type_' . strtolower(str_replace(' ', '_', $groupType));
    $translated = t($translationKey);
    return $translated !== $translationKey ? $translated : $groupType; // Fallback to original if no translation
}

// Get search/filter parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$group_type_filter = isset($_GET['group_type']) ? $_GET['group_type'] : '';

// Build the main query for EIONET groups with translations and related data
$sql = "
    SELECT
        eg.id_group,
        eg.slug,
        eg.group_type,
        eg.reportnet2_acronym,
        eg.reportnet3_acronym,
        COALESCE(egt_lang.group_name, egt_en.group_name) AS group_name,
        -- Count of related NRCs
        (
            SELECT COUNT(*)
            FROM reporting.eionet_nrcs_eionet_groups eneg
            WHERE eneg.eionet_group_id = eg.id_group
        ) AS nrc_count,
        -- Related NRCs with stakeholders
        (
            SELECT STRING_AGG(
                DISTINCT en.name || ':::' ||
                COALESCE(st.name, 'N/A') || ':::' ||
                s.level || ':::' ||
                COALESCE(s.role_slug, ''),
                '|||'
            )
            FROM reporting.eionet_nrcs_eionet_groups eneg
            JOIN reporting.eionet_nrcs en ON eneg.eionet_nrc_id = en.id_nrc
            LEFT JOIN reporting.eionet_nrcs_stakeholders ens ON en.id_nrc = ens.eionet_nrc_id
            LEFT JOIN reporting.stakeholders s ON ens.stakeholder_id = s.id
            LEFT JOIN reporting.stakeholder_translations st ON s.id = st.stakeholder_id
                AND st.language_code = :lang
            WHERE eneg.eionet_group_id = eg.id_group
        ) AS nrc_stakeholders
    FROM reporting.eionet_groups eg
    LEFT JOIN reporting.eionet_groups_translations egt_lang
        ON eg.id_group = egt_lang.eionet_group_id AND egt_lang.language_code = :lang
    LEFT JOIN reporting.eionet_groups_translations egt_en
        ON eg.id_group = egt_en.eionet_group_id AND egt_en.language_code = 'en'
    WHERE 1=1
";

$params = [':lang' => $current_lang];

// Add search filter
if (!empty($search)) {
    $sql .= " AND (
        COALESCE(egt_lang.group_name, egt_en.group_name) ILIKE :search
        OR eg.slug ILIKE :search
        OR eg.reportnet2_acronym ILIKE :search
        OR eg.reportnet3_acronym ILIKE :search
    )";
    $params[':search'] = '%' . $search . '%';
}

// Add group type filter
if (!empty($group_type_filter)) {
    $sql .= " AND eg.group_type = :group_type";
    $params[':group_type'] = $group_type_filter;
}

$sql .= " ORDER BY
    CASE eg.group_type
        WHEN 'National Representative' THEN 1
        WHEN 'Thematic Group' THEN 2
        WHEN 'Eionet Group' THEN 3
        WHEN 'Working Group' THEN 4
        ELSE 5
    END ASC,
    eg.id_group ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$eionet_groups = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics for the dashboard
$stats_sql = "
    SELECT
        eg.group_type,
        COUNT(*) as group_count,
        SUM((
            SELECT COUNT(*)
            FROM reporting.eionet_nrcs_eionet_groups eneg
            WHERE eneg.eionet_group_id = eg.id_group
        )) as total_nrcs
    FROM reporting.eionet_groups eg
    GROUP BY eg.group_type
    ORDER BY
    CASE eg.group_type
        WHEN 'National Representative' THEN 1
        WHEN 'Thematic Group' THEN 2
        WHEN 'Eionet Group' THEN 3
        WHEN 'Working Group' THEN 4
        ELSE 5
    END ASC";

$stats_stmt = $pdo->prepare($stats_sql);
$stats_stmt->execute();
$group_stats = $stats_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get unique group types for filter dropdown
$types_sql = "SELECT DISTINCT group_type FROM reporting.eionet_groups ORDER BY group_type";
$types_stmt = $pdo->prepare($types_sql);
$types_stmt->execute();
$group_types = $types_stmt->fetchAll(PDO::FETCH_COLUMN);

?>

<div class="container mt-4">
	<div class="card shadow-sm">
		<div class="card-header bg-white sticky-header">
			<div class="d-flex justify-content-between align-items-center">
				<div>
					<h1 class="h1 mb-1">
						<?php echo t('eionet_groups_title'); ?>
					</h1>
					<p class="text-muted mb-0 small">
						<?php echo t('eionet_groups_subtitle'); ?>
					</p>
				</div>
				<div class="text-muted">
					<small><?php echo t('total_groups'); ?>:
						<?php echo count($eionet_groups); ?></small>
				</div>
			</div>
		</div>

		<div class="card-body has-sticky-header">
			<!-- Search and Filter Bar -->
			<div class="row mb-4">
				<div class="col-md-8">
					<form method="GET" action="index.php" class="d-flex gap-2">
						<input type="hidden" name="page" value="eionet_groups">
						<div class="input-group">
							<input type="text" name="search" class="form-control"
								placeholder="<?php echo t('search_groups_placeholder'); ?>"
								value="<?php echo safe_htmlspecialchars($search); ?>">
							<button class="btn btn-outline-secondary" type="submit">
								<i class="bi bi-search"></i>
							</button>
						</div>
					</form>
				</div>
				<div class="col-md-4">
					<form method="GET" action="index.php" class="d-flex gap-2">
						<input type="hidden" name="page" value="eionet_groups">
						<input type="hidden" name="search"
							value="<?php echo safe_htmlspecialchars($search); ?>">
						<select name="group_type" class="form-select" onchange="this.form.submit()">
							<option value="">
								<?php echo t('all_group_types'); ?>
							</option>
							<?php foreach ($group_types as $type): ?>
							<option
								value="<?php echo safe_htmlspecialchars($type); ?>"
								<?php echo ($group_type_filter === $type) ? 'selected' : ''; ?>>
								<?php echo safe_htmlspecialchars(translateGroupType($type)); ?>
							</option>
							<?php endforeach; ?>
						</select>
						<?php if (!empty($search) || !empty($group_type_filter)): ?>
						<a href="index.php?page=eionet_groups" class="btn btn-outline-secondary"
							title="<?php echo t('clear_filters'); ?>">
							<i class="bi bi-x-circle"></i>
						</a>
						<?php endif; ?>
					</form>
				</div>
			</div>

			<!-- Statistics Dashboard -->
			<?php if (!empty($group_stats)): ?>
			<div class="row mb-4">
				<div class="col-12">
					<h5 class="mb-3 text-center">
						<?php echo t('group_statistics'); ?>
					</h5>
					<div class="row g-3">
						<?php foreach ($group_stats as $stat): ?>
						<div class="col-md-3">
							<div class="card border-primary-subtle">
								<div class="card-body text-center">
									<h6 class="card-title text-primary">
										<?php echo safe_htmlspecialchars(translateGroupType($stat['group_type'])); ?>
									</h6>
									<div class="row">
										<div class="col-6">
											<div class="fw-bold text-primary">
												<?php echo $stat['group_count']; ?>
											</div>
											<small
												class="text-muted"><?php echo t('groups'); ?></small>
										</div>
										<div class="col-6">
											<div class="fw-bold text-warning">
												<?php echo $stat['total_nrcs']; ?>
											</div>
											<small
												class="text-muted"><?php echo t('nrcs'); ?></small>
										</div>
									</div>
								</div>
							</div>
						</div>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
			<?php endif; ?>

			<!-- Groups List -->
			<?php if (!empty($eionet_groups)): ?>
			<div class="groups-grid-container">
				<?php
                    $current_group_type = '';
			    foreach ($eionet_groups as $group):
			        // Group type header
			        if ($current_group_type !== $group['group_type']):
			            if ($current_group_type !== ''): ?>
			</div> <!-- Close previous group section -->
			<?php endif; ?>
			<div class="group-section-header">
				<h4 class="text-primary border-bottom pb-1 text-center">
					<i class="bi bi-diagram-3"></i>
					<?php echo safe_htmlspecialchars(translateGroupType($group['group_type'])); ?>
				</h4>
			</div>
			<div class="groups-grid border-bottom pb-4">
				<?php $current_group_type = $group['group_type'];
			        endif; ?>

				<div class="group-card">
					<div class="card border-left-primary">
						<div class="card-header bg-light">
							<div class="d-flex justify-content-between align-items-start">
								<div>
									<h6 class="card-title mb-1">
										<?php echo safe_htmlspecialchars($group['group_name']); ?>
									</h6>
									<small
										class="text-muted"><?php echo safe_htmlspecialchars($group['slug']); ?></small>
								</div>
								<span
									class="badge bg-primary"><?php echo safe_htmlspecialchars(translateGroupType($group['group_type'])); ?></span>
							</div>
						</div>

						<div class="card-body">
							<!-- Acronyms -->
							<div class="mb-3">
								<?php if (!empty($group['reportnet2_acronym'])): ?>
								<div class="mb-2">
									<small
										class="text-muted d-block"><?php echo t('reportnet2'); ?></small>
									<code
										class="bg-light px-2 py-1 rounded"><?php echo safe_htmlspecialchars($group['reportnet2_acronym']); ?></code>
								</div>
								<?php endif; ?>
								<?php if (!empty($group['reportnet3_acronym'])): ?>
								<div class="mb-2">
									<small
										class="text-muted d-block"><?php echo t('reportnet3'); ?></small>
									<code
										class="bg-light px-2 py-1 rounded"><?php echo safe_htmlspecialchars($group['reportnet3_acronym']); ?></code>
								</div>
								<?php endif; ?>
							</div>




						</div>

						<div class="card-footer bg-transparent">
							<!-- NRC Members Button and Content -->
							<div class="mb-2">
								<?php
			                    $nrc_count = 0;
			        if (!empty($group['nrc_stakeholders'])) {
			            $nrc_count = substr_count($group['nrc_stakeholders'], '|||') + 1;
			        }
			        $nrc_disabled = ($nrc_count === 0) ? 'disabled' : '';
			        ?>
								<button
									class="btn btn-sm btn-outline-warning w-100 <?php echo $nrc_disabled; ?>"
									type="button"
									<?php if ($nrc_count > 0): ?>data-bs-toggle="collapse"
									data-bs-target="#nrcs-<?php echo $group['id_group']; ?>"<?php endif; ?>
									aria-expanded="false">
									<i class="bi bi-people"></i>
									<?php echo t('view_nrc_members'); ?>
									<span
										class="badge bg-warning ms-1"><?php echo $nrc_count; ?></span>
								</button>

								<?php if ($nrc_count > 0): ?>
								<div class="collapse mt-2"
									id="nrcs-<?php echo $group['id_group']; ?>">
									<div class="card card-body bg-light p-2">
										<?php
			                $nrc_list = explode('|||', $group['nrc_stakeholders']);
								    foreach ($nrc_list as $nrc_data):
								        list($nrc_name, $stakeholder_name, $stakeholder_level, $stakeholder_role) = explode(':::', $nrc_data, 4);
								        ?>
										<div
											class="d-flex justify-content-between align-items-start mb-2 pb-2 border-bottom">
											<div class="flex-grow-1">
												<div class="fw-medium small">
													<?php echo safe_htmlspecialchars(bosnianToSerbianCyrillic($nrc_name, $current_lang)); ?>
												</div>
												<?php if ($stakeholder_name !== 'N/A'): ?>
												<div class="text-muted small">
													<i class="bi bi-person"></i>
													<?php echo safe_htmlspecialchars($stakeholder_name); ?>
													<?php if (!empty($stakeholder_level)): ?>
													<span
														class="badge bg-dark text-light ms-1"><?php echo safe_htmlspecialchars($stakeholder_level); ?></span>
													<?php endif; ?>
												</div>
												<?php endif; ?>
											</div>
										</div>
										<?php endforeach; ?>
									</div>
								</div>
								<?php endif; ?>
							</div>

							<!-- Stakeholders Button and Content -->
							<div>
								<?php
                                $stakeholder_count = 0;
			        if (!empty($group['nrc_stakeholders'])) {
			            $nrc_list = explode('|||', $group['nrc_stakeholders']);
			            $unique_stakeholders = [];
			            foreach ($nrc_list as $nrc_data) {
			                list($nrc_name, $stakeholder_name, $stakeholder_level, $stakeholder_role) = explode(':::', $nrc_data, 4);
			                if ($stakeholder_name !== 'N/A' && !in_array($stakeholder_name, $unique_stakeholders)) {
			                    $unique_stakeholders[] = $stakeholder_name;
			                }
			            }
			            $stakeholder_count = count($unique_stakeholders);
			        }
			        $stakeholder_disabled = ($stakeholder_count === 0) ? 'disabled' : '';
			        ?>
								<button
									class="btn btn-sm btn-outline-danger w-100 <?php echo $stakeholder_disabled; ?>"
									type="button"
									<?php if ($stakeholder_count > 0): ?>data-bs-toggle="collapse"
									data-bs-target="#stakeholders-<?php echo $group['id_group']; ?>"<?php endif; ?>
									aria-expanded="false">
									<i class="bi bi-building"></i>
									<?php echo t('view_stakeholders'); ?>
									<span
										class="badge bg-danger ms-1"><?php echo $stakeholder_count; ?></span>
								</button>

								<?php if ($stakeholder_count > 0): ?>
								<div class="collapse mt-2"
									id="stakeholders-<?php echo $group['id_group']; ?>">
									<div class="card card-body bg-light p-2">
										<?php
			                $nrc_list = explode('|||', $group['nrc_stakeholders']);
								    $displayed_stakeholders = [];
								    foreach ($nrc_list as $nrc_data):
								        list($nrc_name, $stakeholder_name, $stakeholder_level, $stakeholder_role) = explode(':::', $nrc_data, 4);
								        if ($stakeholder_name !== 'N/A' && !in_array($stakeholder_name, $displayed_stakeholders)):
								            $displayed_stakeholders[] = $stakeholder_name;
								            ?>
										<div
											class="d-flex justify-content-between align-items-start mb-2 pb-2 border-bottom">
											<div class="flex-grow-1">
												<div class="fw-medium small">
													<?php echo safe_htmlspecialchars($stakeholder_name); ?>
												</div>
												<div class="text-muted small">
													<i class="bi bi-building"></i>
													<?php echo safe_htmlspecialchars($nrc_name); ?>
													<?php if (!empty($stakeholder_level)): ?>
													<span
														class="badge bg-dark text-light ms-1"><?php echo safe_htmlspecialchars($stakeholder_level); ?></span>
													<?php endif; ?>
												</div>
											</div>
										</div>
										<?php
								        endif;
								    endforeach;
								    ?>
									</div>
								</div>
								<?php endif; ?>
							</div>
						</div>
					</div>
				</div>

				<?php endforeach; ?>
			</div> <!-- Close last group section -->
		</div>
		<?php else: ?>
		<div class="text-center py-5">
			<i class="bi bi-search text-muted" style="font-size: 3rem;"></i>
			<h5 class="text-muted mt-3">
				<?php echo t('no_groups_found'); ?>
			</h5>
			<p class="text-muted">
				<?php echo t('try_different_search'); ?>
			</p>
			<?php if (!empty($search) || !empty($group_type_filter)): ?>
			<a href="index.php?page=eionet_groups" class="btn btn-primary">
				<i class="bi bi-arrow-counterclockwise"></i>
				<?php echo t('clear_filters'); ?>
			</a>
			<?php endif; ?>
		</div>
		<?php endif; ?>
	</div>
</div>
</div>