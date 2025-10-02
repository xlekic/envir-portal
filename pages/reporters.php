<div class="container mt-4">
	<div class="card shadow-sm">
		<div class="card-header bg-white sticky-header">
			<div class="d-flex justify-content-between align-items-center">
				<div>
					<h1><?php echo t('reporters_matrix'); ?>
					</h1>
					<p class="text-muted">
						<?php echo t('reporters_matrix_desc'); ?>
					</p>
				</div>
			</div>
		</div>
		<div class="card-body has-sticky-header">


			<?php
                    // Get obligations with data_flow_type_id=3
                    $sql_obligations = "SELECT o.id, COALESCE(ot_lang.name, ot_en.name) AS name FROM reporting.obligations o LEFT JOIN reporting.obligation_translations ot_lang ON o.id = ot_lang.obligation_id AND ot_lang.language_code = :lang LEFT JOIN reporting.obligation_translations ot_en ON o.id = ot_en.obligation_id AND ot_en.language_code = 'en' WHERE o.data_flow_type_id = 3 ORDER BY o.id";
					$stmt_obligations = $pdo->prepare($sql_obligations);
					$stmt_obligations->execute([':lang' => $current_lang]);
					$obligations = $stmt_obligations->fetchAll();

					// Get NRCs for each obligation and administrative level
					$nrc_map = [];
					$sql_nrcs = "
                        SELECT DISTINCT
                            enor.obligations_id,
                            s.level,
                            en.name AS nrc_name,
                            COALESCE(st_lang.name, st_en.name) AS stakeholder_name
                        FROM reporting.eionet_nrcs_obligation_reporters enor
                        JOIN reporting.eionet_nrcs en ON enor.eionet_nrc_id = en.id_nrc
                        JOIN reporting.eionet_nrcs_stakeholders ens ON en.id_nrc = ens.eionet_nrc_id
                        JOIN reporting.stakeholders s ON ens.stakeholder_id = s.id
                        LEFT JOIN reporting.stakeholder_translations st_lang ON s.id = st_lang.stakeholder_id AND st_lang.language_code = :lang
                        LEFT JOIN reporting.stakeholder_translations st_en ON s.id = st_en.stakeholder_id AND st_en.language_code = 'en'
                        JOIN reporting.eionet_nrcs_eionet_groups eneg ON en.id_nrc = eneg.eionet_nrc_id
                        JOIN reporting.eionet_groups eg ON eneg.eionet_group_id = eg.id_group
                        WHERE eg.group_type = 'Reporter' AND s.level IN ('FBiH', 'RS', 'BD')
                        ORDER BY enor.obligations_id, s.level, en.name
                    ";
					$stmt_nrcs = $pdo->prepare($sql_nrcs);
					$stmt_nrcs->execute([':lang' => $current_lang]);
					foreach ($stmt_nrcs->fetchAll() as $row) {
					    $nrc_map[$row['obligations_id']][$row['level']][] = [
					        'name' => $row['nrc_name'],
					        'stakeholder' => $row['stakeholder_name']
					    ];
					}

					$level_order = ['FBiH' => t('level_fbih'), 'RS' => t('level_rs'), 'BD' => t('level_bd')];
					?>

			<div class="matrix-container">
				<table class="matrix-table" id="reportersMatrix">
					<thead>
						<tr class="entity-group-header-row">
							<th class="obligation-header">
								<?php echo t('obligation_name'); ?>
							</th>
							<?php foreach ($level_order as $level_key => $level_name): ?>
							<th class="level-header">
								<?php echo e($level_name); ?>
							</th>
							<?php endforeach; ?>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($obligations as $rowIndex => $obligation): ?>
						<tr class="row-h-<?php echo $rowIndex; ?>">
							<th class="obligation-header"
								title="<?php echo e($obligation['name']); ?>">
								<a
									href="index.php?page=comprehensive_obligation&id=<?php echo e($obligation['id']); ?>">
									<?php echo e($obligation['name']); ?>
								</a>
							</th>
							<?php foreach ($level_order as $level_key => $level_name): ?>
							<td class="level-cell" style="vertical-align: top;">
								<?php
					            $nrcs = $nrc_map[$obligation['id']][$level_key] ?? [];
							    if (!empty($nrcs)): ?>
								<div class="nrc-cards" style="display: flex; flex-direction: column; gap: 8px;">
									<?php foreach ($nrcs as $nrc): ?>
									<div class="nrc-card small"
										style="border: 1px solid #dee2e6; border-radius: 4px; padding: 8px; background: #f8f9fa;">
										<div class="nrc-name" style="font-weight: bold; color: #495057;">
											<?php echo e(bosnianToSerbianCyrillic($nrc['name'], $current_lang)); ?>
										</div>
										<div class="nrc-stakeholder"
											style="font-size: 0.875em; color: #6c757d; margin-top: 2px;">
											<?php echo e($nrc['stakeholder']); ?>
										</div>
									</div>
									<?php endforeach; ?>
								</div>
								<?php endif; ?>
							</td>
							<?php endforeach; ?>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
	</div>
</div>