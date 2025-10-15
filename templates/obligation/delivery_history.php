<?php
// templates/obligation/delivery_history.php
// This template is included from pages/obligation.php
// and expects $obligation, $pdo, and $obligation_id to be set.

$eionet_timeline = null;
$eurostat_timeline = null;
$convention_timeline = null;

switch ($obligation['data_flow_slug']) {
    case 'Eionet':
    case 'Eionet WB':
        $timeline_stmt = $pdo->prepare("SELECT * FROM reporting.eionet_dataflows_timeline WHERE obligation_id = :id ORDER BY delivery_cicle DESC");
        $timeline_stmt->execute([':id' => $obligation_id]);
        $eionet_timeline = $timeline_stmt->fetchAll(PDO::FETCH_ASSOC);
        break;
    case 'Eurostat':
        $timeline_stmt = $pdo->prepare("SELECT * FROM reporting.eurostat_dataflows_timeline WHERE obligation_id = :id ORDER BY delivery_year DESC");
        $timeline_stmt->execute([':id' => $obligation_id]);
        $eurostat_timeline = $timeline_stmt->fetchAll(PDO::FETCH_ASSOC);
        break;
    case 'Convention':
        $timeline_stmt = $pdo->prepare("SELECT * FROM reporting.convention_dataflows_timeline WHERE obligation_id = :id ORDER BY delivery_date DESC");
        $timeline_stmt->execute([':id' => $obligation_id]);
        $convention_timeline = $timeline_stmt->fetchAll(PDO::FETCH_ASSOC);
        break;
}

?>

<?php if ($eionet_timeline || $eurostat_timeline || $convention_timeline): ?>
    <h6 class="card-subtitle mt-3 mb-2 text-muted"><?php echo t('delivery_history'); ?></h6>
    <div class="table-responsive delivery-history-table-container">
        <table class="table table-sm table-bordered">
            <?php if ($eionet_timeline): ?>
                <thead class="table-light">
                    <tr>
                        <th><?php echo t('cycle'); ?></th>
                        <th><?php echo t('scope'); ?></th>
                        <th><?php echo t('score'); ?></th>
                        <th><?php echo t('link'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($eionet_timeline as $item): ?>
                        <tr>
                            <td><?php echo safe_htmlspecialchars($item['delivery_cicle']); ?></td>
                            <td><?php echo safe_htmlspecialchars($item['period_scope']); ?></td>
                            <td><?php echo safe_htmlspecialchars($item['eionet_score_new']); ?></td>
                            <td>
                                <?php if (!empty($item['link_to_delivery'])): ?>
                                    <a href="<?php echo safe_htmlspecialchars($item['link_to_delivery']); ?>" target="_blank" rel="noopener noreferrer">
                                        <?php echo t('view_delivery'); ?> <i class="bi bi-box-arrow-up-right"></i>
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            <?php elseif ($eurostat_timeline): ?>
                <thead class="table-light">
                    <tr>
                        <th><?php echo t('delivery_year'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($eurostat_timeline as $item): ?>
                        <tr>
                            <td><?php echo safe_htmlspecialchars($item['delivery_year']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            <?php elseif ($convention_timeline): ?>
                <thead class="table-light">
                    <tr>
                        <th><?php echo t('delivery_date'); ?></th>
                        <th><?php echo t('document_title'); ?></th>
                        <th><?php echo t('link'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($convention_timeline as $item): ?>
                        <tr>
                            <td><?php echo safe_htmlspecialchars($item['delivery_date']); ?></td>
                            <td><?php echo safe_htmlspecialchars($item['document_title']); ?></td>
                            <td>
                                <?php if (!empty($item['link_to_delivery'])): ?>
                                    <a href="<?php echo safe_htmlspecialchars($item['link_to_delivery']); ?>" target="_blank" rel="noopener noreferrer">
                                        <?php echo t('view_delivery'); ?> <i class="bi bi-box-arrow-up-right"></i>
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            <?php endif; ?>
        </table>
    </div>
<?php else: ?>
    <div class="alert alert-info"><?php echo t('no_delivery_history_available'); ?></div>
<?php endif; ?>
