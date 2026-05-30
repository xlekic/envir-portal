<?php

/**
 * scripts/sync_id_mapping.php
 * Unified ID mapping and delivery sync using the new query_service.php infrastructure.
 *
 * Replaces the old adapter-based sync with the new ReportNet + CDR engines.
 *
 * Usage:
 *   CLI:  php sync_id_mapping.php [all|reportnet|cdr] [country]
 *
 * Modes:
 *   all       - Sync both ReportNet and CDR for all countries (default)
 *   reportnet - Sync only ReportNet
 *   cdr       - Sync only CDR
 *
 * Run from project root:
 *   cd obligations-webapp && php scripts/sync_id_mapping.php all BA
 */

declare(strict_types=1);

require_once __DIR__.'/../db.php';

// ── Configuration ──────────────────────────────────────────────────────────────
const SCRIPT_DIR = __DIR__.'/../api';
const QUERY_SERVICE = SCRIPT_DIR.'/query_service.php';
const REPORTNET_SYNC = SCRIPT_DIR.'/reportnet_sync.php';
const CDR_SYNC = SCRIPT_DIR.'/cdr/cdr_sync.php';

set_time_limit(600); // 10 minutes
ini_set('memory_limit', '512M');

// ── CLI Router ─────────────────────────────────────────────────────────────────
$mode = $_SERVER['argv'][1] ?? 'all';
$country = $_SERVER['argv'][2] ?? null; // null = all countries from DB

echo "========================================\n";
echo "Unified ID Mapping Sync\n";
echo "Mode: {$mode} | Country: ".($country ?? 'ALL')."\n";
echo "========================================\n\n";

// Get all distinct countries from the database
$countries = [];
if (!$country) {
    $stmt = $pdo->query('SELECT DISTINCT country FROM reporting.hermes_reportnet_delivery WHERE country IS NOT NULL ORDER BY country');
    $countries = array_column($stmt->fetchAll(), 'country');
    if (empty($countries)) {
        $countries = ['BA']; // Default
    }
    echo 'Found '.count($countries).' countries in database: '.implode(', ', $countries)."\n\n";
} else {
    $countries = [$country];
}

$startTime = microtime(true);
$summary = [
    'started_at' => date('Y-m-d H:i:s'),
    'mode' => $mode,
    'countries' => [],
    'errors' => [],
];

foreach ($countries as $c) {
    $countryResult = [
        'reportnet' => null,
        'cdr' => null,
    ];

    // ── ReportNet sync ───────────────────────────────────────────────────────
    if ('reportnet' === $mode || 'all' === $mode) {
        $rnCmd = sprintf(
            'cd %s && php %s %s 2>&1',
            escapeshellarg(SCRIPT_DIR),
            escapeshellarg(REPORTNET_SYNC),
            escapeshellarg($c)
        );
        exec($rnCmd, $rnOut, $rnCode);
        $rnOutput = implode("\n", $rnOut);

        $rnTotal = 0;
        $rnNew = 0;
        foreach ($rnOut as $line) {
            if (preg_match('/Total Records:\s*(\d+)/', $line, $m)) {
                $rnTotal = (int) $m[1];
            }
            if (preg_match('/NEW DELIVERIES\s*\((\d+)\)/', $line, $m)) {
                $rnNew = (int) $m[1];
            }
        }

        $countryResult['reportnet'] = [
            'status' => 0 === $rnCode ? 'success' : 'failed',
            'total' => $rnTotal,
            'new' => $rnNew,
            'exit_code' => $rnCode,
        ];

        if (0 !== $rnCode) {
            $summary['errors'][] = "$c ReportNet exit code: $rnCode";
        }
    }

    // ── CDR sync ─────────────────────────────────────────────────────────────
    if ('cdr' === $mode || 'all' === $mode) {
        $cdrCmd = sprintf(
            'cd %s && php %s %s 4 2>&1',
            escapeshellarg(SCRIPT_DIR),
            escapeshellarg(CDR_SYNC),
            escapeshellarg($c)
        );
        exec($cdrCmd, $cdrOut, $cdrCode);
        $cdrOutput = implode("\n", $cdrOut);

        $cdrTotal = 0;
        $cdrNew = 0;
        foreach ($cdrOut as $line) {
            if (preg_match('/Envelopes:\s*(\d+)/', $line, $m)) {
                $cdrTotal = (int) $m[1];
            }
            if (preg_match('/NEW ENVELOPES\s*\((\d+)\)/', $line, $m)) {
                $cdrNew = (int) $m[1];
            }
        }

        $countryResult['cdr'] = [
            'status' => 0 === $cdrCode ? 'success' : 'failed',
            'total' => $cdrTotal,
            'new' => $cdrNew,
            'exit_code' => $cdrCode,
        ];

        if (0 !== $cdrCode) {
            $summary['errors'][] = "$c CDR exit code: $cdrCode";
        }
    }

    $summary['countries'][$c] = $countryResult;
}

// ── Summary ──────────────────────────────────────────────────────────────────
$elapsed = round((microtime(true) - $startTime) * 1000, 2);
$summary['completed_at'] = date('Y-m-d H:i:s');
$summary['execution_ms'] = $elapsed;
$summary['status'] = empty($summary['errors']) ? 'success' : 'partial';

echo json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n";
