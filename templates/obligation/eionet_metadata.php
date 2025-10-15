<?php
// templates/obligation/eionet_metadata.php
// This template is included from pages/obligation.php
// and expects the variables $obligation, $eionet_details,
// $eurostat_details, and $convention_details to be set.

if ($obligation['id_rod']) {
    $rod_link = 'https://rod.eionet.europa.eu/obligations/' . $obligation['id_rod'];
}
?>

<!-- Data Flow Specific Section -->
<?php if ($eionet_details || $eurostat_details || $convention_details): ?>
<h6 class="card-subtitle mb-3 text-muted">
    <?php
    if ($eionet_details) {
        echo t('eionet_details');
    } elseif ($eurostat_details) {
        echo t('eurostat_details');
    } elseif ($convention_details) {
        echo t('convention_details');
    }
    ?>
</h6>

<!-- Eionet Details -->
<?php if ($eionet_details): ?>
<div class="row">
    <div class="col-md-6">
        <p><strong><?php echo t('obligation_type'); ?>:</strong>
            <?php
            $obligation_type_text = '';
            switch ($eionet_details['obligation_type']) {
                case 'Core Data Flow':
                    $obligation_type_text = t('obligation_type_core_data_flow');
                    break;
                case 'New Data Flow Cooperating Country':
                    $obligation_type_text = t('obligation_type_new_cooperating');
                    break;
                case 'EU/EEA Member State & Cooperating Country Data Flow':
                    $obligation_type_text = t('obligation_type_eu_member_cooperating');
                    break;
                case 'EU/EEA Member Data Flow':
                    $obligation_type_text = t('obligation_type_eu_member');
                    break;
                default:
                    $obligation_type_text = safe_htmlspecialchars($eionet_details['obligation_type']);
                    break;
            }
            echo $obligation_type_text;
            ?>
        </p>
    </div>
    <div class="col-md-6">
        <p><strong><?php echo t('reporting_platform'); ?>:</strong>
            <?php echo safe_htmlspecialchars($eionet_details['reporting_platform']); ?>
        </p>
    </div>
</div>
<?php endif; ?>

<!-- Eurostat Details -->
<?php if ($eurostat_details): ?>
<div class="row">
    <div class="col-md-6">
        <p><strong><?php echo t('year_start'); ?>:</strong>
            <?php echo safe_htmlspecialchars($eurostat_details['year_start']); ?>
        </p>
        <p><strong><?php echo t('year_end'); ?>:</strong>
            <?php echo safe_htmlspecialchars($eurostat_details['year_end']); ?>
        </p>
    </div>
    <div class="col-md-6">
        <?php if (!empty($eurostat_details['eurostat_metadata_link'])): ?>
        <p><strong><?php echo t('metadata'); ?>:</strong>
            <a href="<?php echo safe_htmlspecialchars($eurostat_details['eurostat_metadata_link']); ?>"
                target="_blank"
                rel="noopener noreferrer"><?php echo t('view_metadata'); ?>
                <i class="bi bi-box-arrow-up-right"></i></a></p>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<!-- Convention Details -->
<?php if ($convention_details): ?>
<p><strong><?php echo t('responsible_body'); ?>:</strong>
    <?php echo safe_htmlspecialchars($convention_details['responsible_body']); ?>
</p>
<p><strong><?php echo t('ratification_status'); ?>:</strong>
    <?php echo $convention_details['ratification_status'] ? t('ratified') : t('not_ratified'); ?>
</p>
<?php endif; ?>
<hr class="my-3">
<?php endif; ?>


<?php if ($obligation['id_rod']): ?>
<h6 class="card-subtitle mb-2 text-muted"><?php echo t('data_flow'); ?></h6>
<p class="card-text small">
    <a href="<?php echo safe_htmlspecialchars($rod_link); ?>" target="_blank" rel="noopener noreferrer">
        <?php echo t('view_dataflow_in_rod'); ?> <i class="bi bi-box-arrow-up-right"></i>
    </a>
</p>
<hr class="my-2">
<?php endif; ?>

<h6 class="card-subtitle mb-2 text-muted"><?php echo t('legal_instrument'); ?></h6>
<div class="card-text small">
    <?php
    $legal_instrument_text = $obligation['legal_instrument_rod'];
    $legal_instrument_link = $obligation['url_rod']; // Default link
    if ($eionet_details && !empty($eionet_details['eu_link_to_legal_instrument'])) {
        $legal_instrument_link = $eionet_details['eu_link_to_legal_instrument'];
    } elseif ($convention_details && !empty($convention_details['link_to_convention'])) {
        $legal_instrument_link = $convention_details['link_to_convention'];
    }

    if (!empty($legal_instrument_link)) {
        echo '<a href="' . safe_htmlspecialchars($legal_instrument_link) . '" target="_blank" rel="noopener noreferrer">' . safe_htmlspecialchars($legal_instrument_text) . ' <i class="bi bi-box-arrow-up-right"></i></a>';
    } else {
        echo safe_htmlspecialchars($legal_instrument_text);
    }
    ?>
</div>
<hr class="my-2">

<h6 class="card-subtitle mt-3 mb-2 text-muted"><?php echo t('description'); ?></h6>
<div class="card-text small">
    <?php echo renderExpandableText($obligation['description_rod']); ?>
</div>
