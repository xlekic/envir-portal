<?php

/**
 * Unified Query Service - Class-based delivery query engine.
 *
 * Provides a class that can be included from PHP (web) or invoked via CLI.
 * Eliminates the need for exec()/shell execution.
 *
 * CLI Usage:
 *   php query_service.php 856                      → query obligation 856 (all statuses)
 *   php query_service.php 856 BA                   → query + country filter
 *   php query_service.php 856 BA new               → query obligation 856, NEW only
 *   php query_service.php 856 all BA                → explicit status
 *
 * Web Usage (include):
 *   require_once 'api/query_service.php';
 *   $svc = new DeliveryQueryService($pdo);
 *   $result = $svc->query(673, 'all', 'BA');
 */

declare(strict_types=1);

// ── Class definition (always loaded, regardless of how this file is invoked) ──
class DeliveryQueryService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    /**
     * Main entry point - query deliveries for a given id_rod.
     */
    public function query(int $idRod, string $status, string $country): array
    {
        $startTime = microtime(true);

        $response = [
            'id_rod' => $idRod,
            'status' => $status,
            'country' => $country,
            'timestamp' => date('Y-m-d H:i:s P'),
            'sources' => [
                'reportnet' => null,
                'cdr' => null,
            ],
            'summary' => [
                'reportnet_count' => 0,
                'cdr_count' => 0,
                'total_count' => 0,
            ],
            'errors' => [],
            'execution' => [],
        ];

        // ── Query ReportNet ────────────────────────────────────────────────────
        $reportnetResult = $this->queryReportNet($idRod, $status, $country);
        if (null !== $reportnetResult) {
            $response['sources']['reportnet'] = $reportnetResult;
            $response['summary']['reportnet_count'] = $reportnetResult['count'] ?? 0;
            $response['summary']['total_count'] += $reportnetResult['count'] ?? 0;
        }

        // ── Query CDR ──────────────────────────────────────────────────────────
        $cdrResult = $this->queryCdr($idRod, $status, $country);
        if (null !== $cdrResult) {
            $response['sources']['cdr'] = $cdrResult;
            $response['summary']['cdr_count'] = $cdrResult['count'] ?? 0;
            $response['summary']['total_count'] += $cdrResult['count'] ?? 0;
        }

        // ── Execution Time ─────────────────────────────────────────────────────
        $elapsed = round((microtime(true) - $startTime) * 1000, 2);
        $response['execution']['total_ms'] = $elapsed;

        return $response;
    }

    /**
     * Query ReportNet deliveries directly from the database.
     */
    private function queryReportNet(int $idRod, string $status, string $country): ?array
    {
        try {
            // Check if delivery exists for this rod_id
            $sql = 'SELECT * FROM reporting.hermes_reportnet_delivery 
                    WHERE rod_id = :rod_id 
                      AND (country = :country OR country IS NULL)
                    ORDER BY deadline_date DESC';

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':rod_id' => $idRod,
                ':country' => $country,
            ]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($rows)) {
                return ['mode' => 'query', 'id_rod' => $idRod, 'count' => 0, 'deliveries' => []];
            }

            // Transform rows into delivery objects
            $deliveries = array_map(function ($row) {
                return [
                    'id' => $row['id'] ?? null,
                    'name' => $row['name'] ?? 'N/A',
                    'delivery_status' => $row['delivery_status'] ?? 'Unknown',
                    'dataflow_id' => $row['dataflow_id'] ?? 'N/A',
                    'deadline_date' => $row['deadline_date'] ?? 'N/A',
                    'document_count' => $row['document_count'] ?? 0,
                    'weblink_count' => $row['weblink_count'] ?? 0,
                    'reporting_dataset_count' => $row['reporting_dataset_count'] ?? 0,
                ];
            }, $rows);

            return [
                'mode' => 'query',
                'id_rod' => $idRod,
                'count' => count($deliveries),
                'deliveries' => $deliveries,
            ];
        } catch (PDOException $e) {
            error_log('ReportNet query failed: '.$e->getMessage());

            return null;
        }
    }

    /**
     * Query CDR envelopes directly from the database.
     */
    private function queryCdr(int $idRod, string $status, string $country): ?array
    {
        try {
            // Check if envelope exists for this rod_id
            $sql = 'SELECT * FROM reporting.hermes_cdr_envelope WHERE rod_id = :rod_id';
            $params = [':rod_id' => $idRod];

            if ($country) {
                $sql .= ' AND country = :country';
                $params[':country'] = strtoupper($country);
            }

            if ($status === 'new') {
                $sql .= " AND status = 'NEW'";
            }

            $sql .= ' ORDER BY CAST(period AS DATE) DESC';

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($rows)) {
                return ['mode' => 'query', 'id_rod' => $idRod, 'count' => 0, 'deliveries' => []];
            }

            // Transform rows into envelope objects
            $deliveries = array_map(function ($row) {
                return [
                    'id' => $row['id'] ?? null,
                    'envelope_name' => $row['envelope_name'] ?? 'Unknown',
                    'envelope_url' => $row['envelope_url'] ?? '#',
                    'status' => $row['status'] ?? 'Unknown',
                    'period' => $row['period'] ?? null,
                    'coverage' => $row['coverage'] ?? null,
                    'file_count' => $row['file_count'] ?? 0,
                    'created_at' => $row['last_seen'] ?? null,
                ];
            }, $rows);

            return [
                'mode' => 'query',
                'id_rod' => $idRod,
                'count' => count($deliveries),
                'deliveries' => $deliveries,
            ];
        } catch (PDOException $e) {
            error_log('CDR query failed: '.$e->getMessage());

            return null;
        }
    }
}

// ── CLI Entry Point (only runs when file is executed directly, NOT when required) ──
$isDirectCli = 'cli' === php_sapi_name()
    && isset($argv[0])
    && 'query_service.php' === basename($argv[0]);

if ($isDirectCli) {
    $args = $argv;
    $idRod = isset($args[1]) ? (int) $args[1] : 0;
    $status = isset($args[2]) ? strtolower($args[2]) : 'all';
    $country = $args[3] ?? 'BA';

    if ($idRod <= 0) {
        fwrite(STDERR, "Usage: php query_service.php <id_rod> [status] [country]\n");
        fwrite(STDERR, "  status: all (default) or new\n");
        fwrite(STDERR, "  country: BA (default)\n");
        exit(1);
    }

    // Load db.php for PDO connection
    $dbFile = __DIR__.'/../db.php';
    if (!file_exists($dbFile)) {
        fwrite(STDERR, "Error: db.php not found at $dbFile\n");
        exit(1);
    }

    // Include db.php to get $pdo
    include $dbFile;

    if (!isset($pdo)) {
        fwrite(STDERR, "Error: PDO connection not available after including db.php\n");
        exit(1);
    }

    $svc = new DeliveryQueryService($pdo);
    $result = $svc->query($idRod, $status, $country);

    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n";
    exit(0);
}
