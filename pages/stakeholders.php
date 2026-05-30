<div class="container mt-4">
	<div class="card shadow-sm">
		<div class="card-header bg-white sticky-header">
			<div class="d-flex justify-content-between align-items-center">
				<div>
					<h1><?php echo t('stakeholders'); ?>
					</h1>
					<p class="text-muted">
						<?php echo t('stakeholder_description'); ?>
					</p>
				</div>
			</div>
		</div>
		<div class="card-body has-sticky-header-noscroll">


			<?php
            // Fetches all necessary data, including aggregated obligations and two types of contact lists
            $sql = "
                SELECT
                    s.id, s.level, s.stakeholder_level, s.\"NFP\", s.entity_type, s.role_slug, s.additional_role_slug,
                    COALESCE(st_lang.name, st_en.name) AS name, s.link,
                    (
                        SELECT STRING_AGG(os.obligation_id::text || ':::' || ot.name, '|||')
                        FROM reporting.obligations_stakeholders os
                        JOIN reporting.obligation_translations ot ON os.obligation_id = ot.obligation_id
                        WHERE os.stakeholder_id = s.id AND ot.language_code = :lang AND os.obligation_id BETWEEN 1 AND 37
                    ) AS obligations,
                    (
                        SELECT STRING_AGG(
                            en.name || ':::' || COALESCE((
                                SELECT STRING_AGG(COALESCE(egt_lang.group_name, egt_en.group_name) || ' (' || eg.group_type || ')', ', ')
                                FROM reporting.eionet_nrcs_eionet_groups eneg
                                JOIN reporting.eionet_groups eg ON eneg.eionet_group_id = eg.id_group
                                LEFT JOIN reporting.eionet_groups_translations egt_lang ON eneg.eionet_group_id = egt_lang.eionet_group_id AND egt_lang.language_code = :lang
                                LEFT JOIN reporting.eionet_groups_translations egt_en ON eneg.eionet_group_id = egt_en.eionet_group_id AND egt_en.language_code = 'en'
                                WHERE eneg.eionet_nrc_id = en.id_nrc
                            ), 'N/A'),
                            '|||'
                        )
                        FROM reporting.eionet_nrcs en
                        JOIN reporting.eionet_nrcs_stakeholders ens ON en.id_nrc = ens.eionet_nrc_id
                        WHERE ens.stakeholder_id = s.id
                    ) AS nrc_contacts_by_person,
                    (
                        SELECT STRING_AGG(T.group_info, '|||')
                        FROM (
                            SELECT
                                (COALESCE(egt_lang.group_name, egt_en.group_name) || ' (' || eg.group_type || ')' || ':::' || STRING_AGG(en.name, ', ')) as group_info
                            FROM
                                reporting.eionet_nrcs en
                            JOIN
                                reporting.eionet_nrcs_stakeholders ens ON en.id_nrc = ens.eionet_nrc_id
                            JOIN
                                reporting.eionet_nrcs_eionet_groups eneg ON en.id_nrc = eneg.eionet_nrc_id
                            JOIN
                                reporting.eionet_groups eg ON eneg.eionet_group_id = eg.id_group
                            LEFT JOIN
                                reporting.eionet_groups_translations egt_lang ON eneg.eionet_group_id = egt_lang.eionet_group_id AND egt_lang.language_code = :lang
                            LEFT JOIN
                                reporting.eionet_groups_translations egt_en ON eneg.eionet_group_id = egt_en.eionet_group_id AND egt_en.language_code = 'en'
                            WHERE
                                ens.stakeholder_id = s.id
                            GROUP BY
                                eneg.eionet_group_id, COALESCE(egt_lang.group_name, egt_en.group_name), eg.group_type
                            ORDER BY
                                COALESCE(egt_lang.group_name, egt_en.group_name)
                        ) AS T
                    ) AS nrc_contacts_by_group
                FROM reporting.stakeholders s
                LEFT JOIN reporting.stakeholder_translations st_lang ON s.id = st_lang.stakeholder_id AND st_lang.language_code = :lang
                LEFT JOIN reporting.stakeholder_translations st_en ON s.id = st_en.stakeholder_id AND st_en.language_code = 'en'
                WHERE s.stakeholder_level IS NOT NULL
                ORDER BY s.stakeholder_level, s.level, s.id
            ";
					$stmt = $pdo->prepare($sql);
					$stmt->execute([':lang' => $current_lang]);
					$stakeholders_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

					// Grouping logic
					$grouped_stakeholders = [];
					foreach ($stakeholders_data as $stakeholder) {
					    $tier = 'tier'.$stakeholder['stakeholder_level'];
					    $level = strtolower($stakeholder['level']);
					    $grouped_stakeholders[$tier][$level][] = $stakeholder;
					}

					// --- Complete Helper Function ---
					function render_stakeholder_card($stakeholder, $tier_class, $language)
					{
					    $id = $stakeholder['id'];
					    $shape_class = (2 == $stakeholder['entity_type']) ? ' entity-type-2' : '';

					    echo '<div class="stakeholder-card '.$tier_class.$shape_class.'" data-id="'.$id.'">';

					    echo '<div class="card-content-wrapper">';
					    if (!empty($stakeholder['role_slug'])) {
					        echo '<div class="role-badge top">'.e(t($stakeholder['role_slug'])).'</div>';
					    }
					    if ($stakeholder['NFP']) {
					        echo '<div class="nfp-badge">'.t('nfp_badge').'</div>';
					    }

					    echo '<div class="card-body">'.e($stakeholder['name']);
					    if (!empty($stakeholder['link'])) {
					        echo '&nbsp;<a href="'.$stakeholder['link'].'" target="_blank" rel="noopener noreferrer"><i class="bi bi-box-arrow-up-right"></i></a>';
					    }
					    echo '</div>';

					    if (!empty($stakeholder['additional_role_slug'])) {
					        echo '<div class="role-badge bottom">'.e(t($stakeholder['additional_role_slug'])).'</div>';
					    }
					    echo '</div>'; // End card-content-wrapper

					    // --- Tabbed Footer ---
					    $has_obligations = !empty($stakeholder['obligations']);
					    $has_contacts_by_person = !empty($stakeholder['nrc_contacts_by_person']);
					    $has_contacts_by_group = !empty($stakeholder['nrc_contacts_by_group']);

					    if ($has_obligations || $has_contacts_by_person || $has_contacts_by_group) {
					        echo '<div class="card-footer">';

					        // Nav Tabs
					        echo '<ul class="nav nav-tabs nav-fill" role="tablist">';
					        if ($has_obligations) {
					            echo '<li class="nav-item" role="presentation">';
					            echo '<button class="nav-link" id="obligations-tab-'.$id.'" data-bs-toggle="tab" data-bs-target="#obligations-pane-'.$id.'" type="button" role="tab">'.t('eionet_obligations').'</button>';
					            echo '</li>';
					        }
					        if ($has_contacts_by_person) {
					            echo '<li class="nav-item" role="presentation">';
					            echo '<button class="nav-link" id="person-contacts-tab-'.$id.'" data-bs-toggle="tab" data-bs-target="#person-contacts-pane-'.$id.'" type="button" role="tab">'.t('nrc_contacts').'</button>';
					            echo '</li>';
					        }
					        if ($has_contacts_by_group) {
					            echo '<li class="nav-item" role="presentation">';
					            echo '<button class="nav-link" id="group-contacts-tab-'.$id.'" data-bs-toggle="tab" data-bs-target="#group-contacts-pane-'.$id.'" type="button" role="tab">'.t('eionet_groups').'</button>';
					            echo '</li>';
					        }
					        echo '</ul>';

					        // Tab Content
					        echo '<div class="tab-content">';
					        if ($has_obligations) {
					            $obligations_array = explode('|||', $stakeholder['obligations']);
					            echo '<div class="tab-pane fade" id="obligations-pane-'.$id.'" role="tabpanel">';
					            echo '<ul class="list-unstyled text-start p-2">';
					            foreach ($obligations_array as $obligation_string) {
					                list($ob_id, $ob_name) = explode(':::', $obligation_string, 2);
					                echo '<li><a href="index.php?page=comprehensive_obligation&id='.e($ob_id).'">'.e($ob_name).'</a></li>';
					            }
					            echo '</ul></div>';
					        }
					        if ($has_contacts_by_person) {
					            $contacts_array = explode('|||', $stakeholder['nrc_contacts_by_person']);
					            echo '<div class="tab-pane fade" id="person-contacts-pane-'.$id.'" role="tabpanel">';
					            echo '<ul class="list-unstyled text-start p-2">';
					            foreach ($contacts_array as $contact_string) {
					                list($contact_name, $contact_groups) = explode(':::', $contact_string, 2);
					                echo '<li><strong>'.e(bosnianToSerbianCyrillic($contact_name, $language)).'</strong><br><small>'.t('groups_prefix').e($contact_groups).'</small></li>';
					            }
					            echo '</ul></div>';
					        }
					        if ($has_contacts_by_group) {
					            $groups_array = explode('|||', $stakeholder['nrc_contacts_by_group']);
					            echo '<div class="tab-pane fade" id="group-contacts-pane-'.$id.'" role="tabpanel">';
					            echo '<ul class="list-unstyled text-start p-2">';
					            foreach ($groups_array as $group_string) {
					                list($group_name, $group_members) = explode(':::', $group_string, 2);
					                $translated_members = array_map(function ($name) use ($language) {
					                    return bosnianToSerbianCyrillic(trim($name), $language);
					                }, explode(', ', $group_members));
					                $translated_members_string = implode(', ', $translated_members);
					                echo '<li><strong>'.e($group_name).'</strong><br><small>'.t('members_prefix').e($translated_members_string).'</small></li>';
					            }
					            echo '</ul></div>';
					        }
					        echo '</div>'; // End tab-content

					        echo '</div>'; // End card-footer
					    }
					    echo '</div>'; // End stakeholder-card
					}
					?>

			<div class="stakeholder-diagram">
				<h3 class="tier-label">
					<?php echo t('tier_1_title'); ?>
				</h3>
				<div class="row g-4">
					<div class="col-lg-12">
						<div class="entity-group">
							<h3 class="entity-label">
								<?php echo t('level_state'); ?>
							</h3>
							<div class="row justify-content-center g-3">
								<?php foreach ($grouped_stakeholders['tier1']['state'] ?? [] as $stakeholder) {
								    echo '<div class="col-md-8">';
								    render_stakeholder_card($stakeholder, 'card-tier-1', $current_lang);
								    echo '</div>';
								} ?>
							</div>
						</div>
					</div>
					<div class="col-lg-4 col-md-6">
						<div class="entity-group">
							<h3 class="entity-label">
								<?php echo t('level_fbih'); ?>
							</h3>
							<div class="row g-3">
								<?php foreach ($grouped_stakeholders['tier1']['fbih'] ?? [] as $stakeholder) {
								    echo '<div class="col-12">';
								    render_stakeholder_card($stakeholder, 'card-tier-1', $current_lang);
								    echo '</div>';
								} ?>
							</div>
						</div>
					</div>
					<div class="col-lg-4 col-md-6">
						<div class="entity-group">
							<h3 class="entity-label">
								<?php echo t('level_bd_long'); ?>
							</h3>
							<div class="row g-3">
								<?php foreach ($grouped_stakeholders['tier1']['bd'] ?? [] as $stakeholder) {
								    echo '<div class="col-12">';
								    render_stakeholder_card($stakeholder, 'card-tier-1', $current_lang);
								    echo '</div>';
								} ?>
							</div>
						</div>
					</div>
					<div class="col-lg-4 col-md-6">
						<div class="entity-group">
							<h3 class="entity-label">
								<?php echo t('level_rs'); ?>
							</h3>
							<div class="row g-3">
								<?php foreach ($grouped_stakeholders['tier1']['rs'] ?? [] as $stakeholder) {
								    echo '<div class="col-12">';
								    render_stakeholder_card($stakeholder, 'card-tier-1', $current_lang);
								    echo '</div>';
								} ?>
							</div>
						</div>
					</div>
				</div>

				<h3 class="tier-label">
					<?php echo t('tier_2_title'); ?>
				</h3>
				<div class="row g-4">
					<div class="col-lg-6">
						<div class="entity-group">
							<h3 class="entity-label">
								<?php echo t('level_fbih'); ?>
							</h3>
							<div class="row g-3">
								<?php foreach ($grouped_stakeholders['tier2']['fbih'] ?? [] as $stakeholder) {
								    echo '<div class="col-12">';
								    render_stakeholder_card($stakeholder, 'card-tier-2', $current_lang);
								    echo '</div>';
								} ?>
							</div>
						</div>
					</div>
					<div class="col-lg-6">
						<div class="entity-group">
							<h3 class="entity-label">
								<?php echo t('level_rs'); ?>
							</h3>
							<div class="row g-3">
								<?php foreach ($grouped_stakeholders['tier2']['rs'] ?? [] as $stakeholder) {
								    echo '<div class="col-12">';
								    render_stakeholder_card($stakeholder, 'card-tier-2', $current_lang);
								    echo '</div>';
								} ?>
							</div>
						</div>
					</div>
				</div>

				<h3 class="tier-label">
					<?php echo t('tier_3_title'); ?>
				</h3>
				<div class="row g-4">
					<div class="col-lg-6">
						<div class="entity-group">
							<h3 class="entity-label">
								<?php echo t('level_fbih'); ?>
							</h3>
							<div class="row g-3">
								<?php foreach ($grouped_stakeholders['tier3']['fbih'] ?? [] as $stakeholder) {
								    echo '<div class="col-12">';
								    render_stakeholder_card($stakeholder, 'card-tier-3', $current_lang);
								    echo '</div>';
								} ?>
							</div>
						</div>
					</div>
					<div class="col-lg-6">
						<div class="entity-group">
							<h3 class="entity-label">
								<?php echo t('level_rs'); ?>
							</h3>
							<div class="row g-3">
								<?php foreach ($grouped_stakeholders['tier3']['rs'] ?? [] as $stakeholder) {
								    echo '<div class="col-12">';
								    render_stakeholder_card($stakeholder, 'card-tier-3', $current_lang);
								    echo '</div>';
								} ?>
							</div>
						</div>
					</div>
				</div>

				<h3 class="tier-label">
					<?php echo t('tier_4_title'); ?>
				</h3>
				<div class="row g-4">
					<div class="col-lg-12">
						<div class="entity-group">
							<h3 class="entity-label">
								<?php echo t('level_state'); ?>
							</h3>
							<div class="row justify-content-center g-3">
								<?php foreach ($grouped_stakeholders['tier4']['state'] ?? [] as $stakeholder) {
								    echo '<div class="col-md-6">';
								    render_stakeholder_card($stakeholder, 'card-tier-4', $current_lang);
								    echo '</div>';
								} ?>
							</div>
						</div>
					</div>
					<div class="col-lg-6">
						<div class="entity-group">
							<h3 class="entity-label">
								<?php echo t('level_fbih'); ?>
							</h3>
							<div class="row g-3">
								<?php foreach ($grouped_stakeholders['tier4']['fbih'] ?? [] as $stakeholder) {
								    echo '<div class="col-12">';
								    render_stakeholder_card($stakeholder, 'card-tier-4', $current_lang);
								    echo '</div>';
								} ?>
							</div>
						</div>
					</div>
					<div class="col-lg-6">
						<div class="entity-group">
							<h3 class="entity-label">
								<?php echo t('level_rs'); ?>
							</h3>
							<div class="row g-3">
								<?php foreach ($grouped_stakeholders['tier4']['rs'] ?? [] as $stakeholder) {
								    echo '<div class="col-12">';
								    render_stakeholder_card($stakeholder, 'card-tier-4', $current_lang);
								    echo '</div>';
								} ?>
							</div>
						</div>
					</div>
				</div>

				<h3 class="tier-label">
					<?php echo t('tier_5_title'); ?>
				</h3>
				<div class="row g-4">
					<div class="col-lg-12">
						<div class="entity-group">
							<h3 class="entity-label">
								<?php echo t('level_state'); ?>
							</h3>
							<div class="row justify-content-center g-3">
								<?php foreach ($grouped_stakeholders['tier5']['state'] ?? [] as $stakeholder) {
								    echo '<div class="col-md-6">';
								    render_stakeholder_card($stakeholder, 'card-tier-5', $current_lang);
								    echo '</div>';
								} ?>
							</div>
						</div>
					</div>
					<div class="col-lg-6">
						<div class="entity-group">
							<h3 class="entity-label">
								<?php echo t('level_fbih'); ?>
							</h3>
							<div class="row g-3">
								<?php foreach ($grouped_stakeholders['tier5']['fbih'] ?? [] as $stakeholder) {
								    echo '<div class="col-12">';
								    render_stakeholder_card($stakeholder, 'card-tier-5', $current_lang);
								    echo '</div>';
								} ?>
							</div>
						</div>
					</div>
					<div class="col-lg-6">
						<div class="entity-group">
							<h3 class="entity-label">
								<?php echo t('level_rs'); ?>
							</h3>
							<div class="row g-3">
								<?php foreach ($grouped_stakeholders['tier5']['rs'] ?? [] as $stakeholder) {
								    echo '<div class="col-12">';
								    render_stakeholder_card($stakeholder, 'card-tier-5', $current_lang);
								    echo '</div>';
								} ?>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>