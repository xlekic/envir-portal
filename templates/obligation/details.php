<?php
// templates/obligation/details.php
// This template is included from pages/obligation.php
// and expects the $obligation variable to be set.
?>
<h6 class="card-subtitle mb-2 text-muted"><?php echo t('details'); ?></h6>
<ul class="list-group list-group-flush">
    <li class="list-group-item d-flex justify-content-between align-items-center">
        <?php echo t('data_flow_type'); ?>
        <span class="badge bg-secondary"><?php echo safe_htmlspecialchars($obligation['data_flow_type']); ?></span>
    </li>
    <li class="list-group-item d-flex justify-content-between align-items-center">
        <?php echo t('priority'); ?>
        <span>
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
                    $priorityText = safe_htmlspecialchars($obligation['priority']);
                    break;
            }
            ?>
            <span class="badge <?php echo $priorityClass; ?>"><?php echo $priorityText; ?></span>
        </span>
    </li>
    <li class="list-group-item d-flex justify-content-between align-items-center">
        <?php echo t('status'); ?>
        <span>
            <?php switch ($obligation['status']) {
                case 'Pending':
                    echo t('status_pending');
                    break;
                case 'Active':
                    echo t('status_active');
                    break;
                case 'Obsolete':
                    echo t('status_obsolete');
                    break;
                default:
                    echo safe_htmlspecialchars($obligation['status']);
                    break;
            } ?>
        </span>
    </li>
    <li class="list-group-item d-flex justify-content-between align-items-center">
        <?php echo t('scoring'); ?>
        <span>
            <?php switch ($obligation['scoring']) {
                case 'YES':
                    echo t('scoring_yes');
                    break;
                case 'NO':
                    echo t('scoring_no');
                    break;
                case 'YES if available':
                    echo t('scoring_yes_if_available');
                    break;
                case 'YES (prerequisite)':
                    echo t('scoring_yes_prerequisite');
                    break;
                default:
                    echo safe_htmlspecialchars($obligation['scoring']);
                    break;
            } ?>
        </span>
    </li>
    <li class="list-group-item d-flex justify-content-between align-items-center">
        <?php echo t('frequency'); ?>
        <span>
            <?php echo safe_htmlspecialchars($obligation['frequency']); ?>
        </span>
    </li>
    <li class="list-group-item d-flex justify-content-between align-items-center">
        <?php echo t('deadline'); ?>
        <span>
            <?php echo safe_htmlspecialchars($obligation['deadline']); ?>
        </span>
    </li>
    <li class="list-group-item d-flex justify-content-between align-items-center">
        <?php echo t('reporting_body'); ?>
        <span>
            <?php if (!empty($obligation['reporting_body_url'])): ?>
            <a href="<?php echo safe_htmlspecialchars($obligation['reporting_body_url']); ?>"
                target="_blank" rel="noopener noreferrer">
                <?php echo safe_htmlspecialchars($obligation['reporting_body']); ?>
                <i class="bi bi-box-arrow-up-right"></i>
            </a>
            <?php else: ?>
            <?php echo safe_htmlspecialchars($obligation['reporting_body']); ?>
            <?php endif; ?>
        </span>
    </li>
</ul>
