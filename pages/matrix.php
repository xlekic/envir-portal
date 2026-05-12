<div class="container mt-4">
    <div class="card shadow-sm">
        <div class="card-header bg-white sticky-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1><?php echo t('data_responsibility_matrix'); ?>
                    </h1>
                    <p class="text-muted">
                        <?php echo t('data_responsibility_matrix_desc'); ?>
                    </p>
                </div>
            </div>
        </div>
        <div class="card-body has-sticky-header">


            <?php
            // The PHP logic for fetching and preparing data remains the same
            $sql_stakeholders = "SELECT DISTINCT s.id, s.level, COALESCE(st_lang.name, st_en.name) AS name
                FROM reporting.stakeholders s
                JOIN reporting.obligations_stakeholders os ON s.id = os.stakeholder_id
                LEFT JOIN reporting.stakeholder_translations st_lang ON s.id = st_lang.stakeholder_id AND st_lang.language_code = :lang
                LEFT JOIN reporting.stakeholder_translations st_en ON s.id = st_en.stakeholder_id AND st_en.language_code = 'en'
                WHERE os.obligation_id BETWEEN 1 AND 48
                ORDER BY s.level, s.id ASC";
            $stmt_stakeholders = $pdo->prepare($sql_stakeholders);
            $stmt_stakeholders->execute([':lang' => $current_lang]);
            $stakeholders_list = $stmt_stakeholders->fetchAll();
            $grouped_stakeholders = [];
            foreach ($stakeholders_list as $stakeholder) {
                $grouped_stakeholders[$stakeholder['level']][] = $stakeholder;
            }
            $sql_obligations = "SELECT 
                o.id, 
                COALESCE(ot_lang.name, ot_en.name) AS name,
                (
                    SELECT STRING_AGG(COALESCE(tt_lang.name, tt_en.name), ', ')
                    FROM reporting.obligation_topics obt
                    LEFT JOIN reporting.topic_translations tt_lang ON obt.topic_id = tt_lang.topic_id AND tt_lang.language_code = :lang
                    LEFT JOIN reporting.topic_translations tt_en ON obt.topic_id = tt_en.topic_id AND tt_en.language_code = 'en'
                    WHERE obt.obligation_id = o.id
                ) AS topics
            FROM reporting.obligations o 
            LEFT JOIN reporting.obligation_translations ot_lang ON o.id = ot_lang.obligation_id AND ot_lang.language_code = :lang 
            LEFT JOIN reporting.obligation_translations ot_en ON o.id = ot_en.obligation_id AND ot_en.language_code = 'en' 
            WHERE o.id BETWEEN 1 AND 48 
            ORDER BY o.id";
            $stmt_obligations = $pdo->prepare($sql_obligations);
            $stmt_obligations->execute([':lang' => $current_lang]);
            $obligations = $stmt_obligations->fetchAll();
            $stmt_links = $pdo->query("SELECT obligation_id, stakeholder_id FROM reporting.obligations_stakeholders WHERE obligation_id BETWEEN 1 AND 48");
            $links_map = [];
            foreach ($stmt_links->fetchAll() as $link) {
                $links_map[$link['stakeholder_id']][$link['obligation_id']] = true;
            }
            $group_order = ['level_state' => t('level_state'), 'level_fbih' => t('level_fbih'), 'level_rs' => t('level_rs'), 'level_bd' => t('level_bd'), 'level_eu' => t('level_eu')];
            $group_keys = ['State Level' => 'level_state', 'FBiH' => 'level_fbih', 'RS' => 'level_rs', 'BD' => 'level_bd', 'EU' => 'level_eu'];
            ?>

            <div class="matrix-container">
                <table class="matrix-table" id="responsibilityMatrix">
                    <thead>
                        <tr class="entity-group-header-row">
                            <th class="obligation-header" rowspan="2">
                                <?php echo t('obligation_name'); ?>
                            </th>
                            <?php
                            $col_idx = 1;
                            foreach ($grouped_stakeholders as $group_key => $stakeholders):
                                if (!empty($stakeholders)):
                                    $col_span = count($stakeholders);
                                    $class_string = '';
                                    for ($i = 0; $i < $col_span; $i++) {
                                        $class_string .= ' col-h-' . ($col_idx + $i);
                                    }
                                    echo '<th colspan="' . $col_span . '" class="' . trim($class_string) . '">' . e($group_order[$group_keys[$group_key]]) . '</th>';
                                    $col_idx += $col_span;
                                endif;
                            endforeach; ?>
                        </tr>
                        <tr class="stakeholder-header-row">
                            <?php foreach ($stakeholders_list as $index => $stakeholder): ?>
                                <th class="stakeholder-header col-h-<?php echo $index + 1; ?>"
                                    title="<?php echo e($stakeholder['name']); ?>">
                                    <?php echo e($stakeholder['name']); ?>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($obligations as $rowIndex => $obligation): ?>
                            <tr class="row-h-<?php echo $rowIndex; ?>">
                                <th class="obligation-header" title="<?php echo e($obligation['name']); ?>">
                                    <a
                                        href="index.php?page=comprehensive_obligation&id=<?php echo e($obligation['id']); ?>">
                                        <?php echo e($obligation['name']); ?>
                                    </a>
                                    <?php if (!empty($obligation['topics'])): ?>
                                        <div class="obligation-topics">
                                            <?php echo e($obligation['topics']); ?>
                                        </div>
                                    <?php endif; ?>
                                </th>
                                <?php foreach ($stakeholders_list as $colIndex => $stakeholder): ?>
                                    <td class="col-h-<?php echo $colIndex + 1; ?>">
                                        <?php if (isset($links_map[$stakeholder['id']][$obligation['id']])): ?>
                                            <span class="matrix-check">✔</span>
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