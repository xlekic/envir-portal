<?php

/**
 * ReportNet Sync Service.
 *
 * Fetches data from ReportNet API, compares with database,
 * stores changes, and returns structured output.
 *
 * Usage:
 *   CLI:  php reportnet_sync.php [country]                          → sync
 *   CLI:  php reportnet_sync.php rod:856                           → query obligation 856 (all)
 *   CLI:  php reportnet_sync.php rod:856:new                       → query obligation 856 (new only)
 *   Web:  http://localhost:8080/reportnet/reportnet_sync.php?country=BA         → sync
 *   Web:  http://localhost:8080/reportnet/reportnet_sync.php?id_rod=856         → query (all)
 *   Web:  http://localhost:8080/reportnet/reportnet_sync.php?id_rod=856&status=new → query (new)
 *   Web:  http://localhost:8080/reportnet/reportnet_sync.php?id_rod=856&country=BA → query + country filter
 */

declare(strict_types=1);

// ── Configuration ──────────────────────────────────────────────────────────
const API_BASE_URL = 'https://api.reportnet.europa.eu/dataflow/public/country';
const DEFAULT_COUNTRY = 'BA';
const MAX_PAGE_SIZE = 100;
const TIMEOUT_SECONDS = 30;

// ── Database Connection ────────────────────────────────────────────────────
// Uses obligations-webapp's db.php for connection
require_once __DIR__.'/../db.php';

class DB
{
    private static ?PDO $instance = null;

    public static function connection(): PDO
    {
        if (null === self::$instance) {
            // Use the existing $pdo from db.php
            global $pdo;
            if (null === $pdo) {
                $pdo = getDbConnection();
            }
            // Set search_path to include reporting schema
            $pdo->exec('SET search_path TO reporting, public');
            self::$instance = $pdo;
        }

        return self::$instance;
    }
}

// ── API Client ─────────────────────────────────────────────────────────────
class ReportNetClient
{
    /** @var string[] */
    private array $errors = [];

    public function fetchAll(string $country, int $pageSize = MAX_PAGE_SIZE): array
    {
        $this->errors = [];
        $allDataflows = [];
        $page = 0;
        $pagesFetched = 0;
        $totalRecords = 0;
        $consecutiveFails = 0;
        $maxConsecutiveFails = 3;

        while (true) {
            $result = $this->fetchPage($country, $page, $pageSize);

            if (!$result) {
                ++$consecutiveFails;
                $this->errors[] = "Page $page failed for country=$country";
                ++$page;
                ++$pagesFetched;

                if ($consecutiveFails >= $maxConsecutiveFails) {
                    $this->errors[] = "Too many consecutive failures ($maxConsecutiveFails)";
                    break;
                }
                usleep(500000);
                continue;
            }

            $consecutiveFails = 0;
            $allDataflows = array_merge($allDataflows, $result['dataflows']);
            $totalRecords = max($totalRecords, $result['totalRecords']);
            ++$page;
            ++$pagesFetched;

            if (count($allDataflows) >= $result['totalRecords']) {
                break;
            }

            if ($pagesFetched > 50) {
                $this->errors[] = 'Safety limit of 50 pages';
                break;
            }
        }

        return [
            'dataflows' => $allDataflows,
            'totalRecords' => $totalRecords,
            'pages' => $pagesFetched,
            'errors' => $this->errors,
        ];
    }

    private function fetchPage(string $country, int $page, int $pageSize): ?array
    {
        $url = sprintf(
            '%s/%s?asc=false&pageNum=%d&pageSize=%d&sortField=name',
            API_BASE_URL,
            strtoupper($country),
            $page,
            min($pageSize, MAX_PAGE_SIZE)
        );

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_TIMEOUT => TIMEOUT_SECONDS,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => 'ReportNet-Sync/1.0',
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($curlErr) {
            $this->errors[] = "cURL error: $curlErr";

            return null;
        }

        if (200 !== $httpCode) {
            $this->errors[] = "HTTP $httpCode";

            return null;
        }

        $decoded = json_decode($response, true);
        if (!$decoded) {
            $this->errors[] = 'JSON decode failed';

            return null;
        }

        return [
            'dataflows' => $decoded['dataflows'] ?? [],
            'totalRecords' => $decoded['totalRecords'] ?? 0,
            'filteredRecords' => $decoded['filteredRecords'] ?? 0,
        ];
    }
}

// ── Sync Engine ────────────────────────────────────────────────────────────
class ReportNetSync
{
    private PDO $db;
    private string $country;
    private string $runId;

    public function __construct(string $country)
    {
        $this->db = DB::connection();
        $this->country = strtoupper($country);
        $this->runId = bin2hex(random_bytes(16));
    }

    /**
     * Main sync method.
     * Fetches all dataflows, compares with DB, stores new/changed records.
     *
     * @return array{
     *   summary: string,
     *   json: array
     * }
     */
    public function sync(): array
    {
        $apiResult = $this->fetchFromAPI();
        $results = $this->processDataflows($apiResult['dataflows']);
        $this->storeSnapshot($apiResult);
        $this->storeSyncLog($results);

        // Trace log for verification
        /*
        $traceMsg = sprintf(
            "[%s] [REPORTNET] items_found: %d | total_records: %d | pages: %d | errors: %d",
            date('Y-m-d H:i:s'),
            count($apiResult['dataflows']),
            $apiResult['totalRecords'] ?? 0,
            $apiResult['pages'] ?? 0,
            count($apiResult['errors'] ?? [])
        );
        file_put_contents(__DIR__ . '/../api/sync_trace.log', $traceMsg . PHP_EOL, FILE_APPEND);
        */

        return $this->buildOutput($apiResult, $results);
    }

    private function fetchFromAPI(): array
    {
        $client = new ReportNetClient();

        return $client->fetchAll($this->country);
    }

    /**
     * Process each dataflow: insert new, update changed.
     * Returns array with counts and details.
     */
    private function processDataflows(array $dataflows): array
    {
        $newRecords = [];
        $changedRecords = [];

        // Get all existing dataflow IDs for this country
        $stmt = $this->db->prepare('SELECT dataflow_id FROM hermes_reportnet_delivery WHERE country = :country');
        $stmt->execute([':country' => $this->country]);
        $existingIds = array_column($stmt->fetchAll(), 'dataflow_id');

        foreach ($dataflows as $raw) {
            $dataflowId = $raw['id'] ?? 0;

            // Check if delivery_status changed (new delivery)
            $deliveryStatus = $this->extractDeliveryStatus($raw);
            $name = $raw['name'] ?? '';

            // Check if this dataflow already exists
            $stmt = $this->db->prepare('
                SELECT id, delivery_status, last_seen 
                FROM hermes_reportnet_delivery 
                WHERE country = :country AND dataflow_id = :dataflow_id
            ');
            $stmt->execute([
                ':country' => $this->country,
                ':dataflow_id' => $dataflowId,
            ]);
            $existing = $stmt->fetch();

            // Extract maximum dateReleased from reportingDatasets, fallback to deadlineDate
            $maxDateReleased = $this->extractMaxDateReleased($raw);
            $deadlineDate = $maxDateReleased !== null
                ? date('Y-m-d H:i:s', (int) floor($maxDateReleased / 1000))
                : (isset($raw['deadlineDate']) && $raw['deadlineDate'] > 0
                    ? date('Y-m-d H:i:s', (int) floor($raw['deadlineDate'] / 1000))
                    : null);

            $record = [
                'dataflow_id' => $dataflowId,
                'name' => $name,
                'rod_id' => $raw['obligation']['obligationId'] ?? null,
                'obligation_name' => $raw['obligation']['oblTitle'] ?? '',
                'legal_instrument' => $raw['obligation']['legalInstrument']['sourceTitle'] ?? '',
                'deadline_date' => $deadlineDate,
                'status' => $raw['status'] ?? 'DRAFT',
                'delivery_status' => $deliveryStatus,
                'document_count' => count($raw['documents'] ?? []),
                'weblink_count' => count($raw['weblinks'] ?? []),
                'reporting_dataset_count' => count($raw['reportingDatasets'] ?? []),
                'reference_dataset_count' => count($raw['referenceDatasets'] ?? []),
            ];

            $isNew = !in_array($dataflowId, $existingIds);
            $hasChanged = $existing && $deliveryStatus !== $existing['delivery_status'];

            if ($isNew) {
                // INSERT new record
                $stmt = $this->db->prepare('
                    INSERT INTO hermes_reportnet_delivery (
                        run_id, country, dataflow_id, name, rod_id, obligation_name,
                        legal_instrument, deadline_date, status, delivery_status,
                        document_count, weblink_count, reporting_dataset_count,
                        reference_dataset_count, first_seen, last_seen
                    ) VALUES (
                        :run_id, :country, :dataflow_id, :name, :rod_id, :obligation_name,
                        :legal_instrument, :deadline_date, :status, :delivery_status,
                        :document_count, :weblink_count, :reporting_dataset_count,
                        :reference_dataset_count, NOW(), NOW()
                    )
                ');
                $stmt->execute([
                    ':run_id' => $this->runId,
                    ':country' => $this->country,
                    ':dataflow_id' => $dataflowId,
                    ':name' => $name,
                    ':rod_id' => $record['rod_id'],
                    ':obligation_name' => $record['obligation_name'],
                    ':legal_instrument' => $record['legal_instrument'],
                    ':deadline_date' => $record['deadline_date'],
                    ':status' => $record['status'],
                    ':delivery_status' => $deliveryStatus,
                    ':document_count' => $record['document_count'],
                    ':weblink_count' => $record['weblink_count'],
                    ':reporting_dataset_count' => $record['reporting_dataset_count'],
                    ':reference_dataset_count' => $record['reference_dataset_count'],
                ]);

                $newRecords[] = [
                    'dataflow_id' => $dataflowId,
                    'name' => $name,
                    'obligation' => $record['obligation_name'],
                    'delivery_status' => $deliveryStatus,
                    'deadline' => $record['deadline_date'],
                    'first_seen' => date('Y-m-d H:i:s'),
                ];
            } elseif ($hasChanged) {
                // UPDATE changed record
                $stmt = $this->db->prepare('
                    UPDATE hermes_reportnet_delivery
                    SET delivery_status = :delivery_status,
                        status = :status,
                        deadline_date = :deadline_date,
                        document_count = :document_count,
                        weblink_count = :weblink_count,
                        reporting_dataset_count = :reporting_dataset_count,
                        reference_dataset_count = :reference_dataset_count,
                        last_seen = NOW()
                    WHERE country = :country AND dataflow_id = :dataflow_id
                ');
                $stmt->execute([
                    ':delivery_status' => $deliveryStatus,
                    ':status' => $record['status'],
                    ':deadline_date' => $record['deadline_date'],
                    ':document_count' => $record['document_count'],
                    ':weblink_count' => $record['weblink_count'],
                    ':reporting_dataset_count' => $record['reporting_dataset_count'],
                    ':reference_dataset_count' => $record['reference_dataset_count'],
                    ':country' => $this->country,
                    ':dataflow_id' => $dataflowId,
                ]);

                $changedRecords[] = [
                    'dataflow_id' => $dataflowId,
                    'name' => $name,
                    'delivery_status_from' => $existing['delivery_status'],
                    'delivery_status_to' => $deliveryStatus,
                ];
            } else {
                // Just update last_seen for unchanged records
                $stmt = $this->db->prepare('
                    UPDATE hermes_reportnet_delivery
                    SET last_seen = NOW()
                    WHERE country = :country AND dataflow_id = :dataflow_id
                ');
                $stmt->execute([
                    ':country' => $this->country,
                    ':dataflow_id' => $dataflowId,
                ]);
            }
        }

        // Clean up: remove dataflows no longer in API (archive, not delete)
        $placeholders = array_map(fn ($i) => ":id$i", range(0, count($dataflows) - 1));
        $query = 'SELECT dataflow_id, name FROM hermes_reportnet_delivery WHERE country = :country AND dataflow_id NOT IN ('.implode(',', $placeholders).')';
        $params = ['country' => $this->country];
        foreach (array_column($dataflows, 'id') as $i => $id) {
            $params["id$i"] = $id;
        }
        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        $archived = $stmt->fetchAll();

        return [
            'new' => $newRecords,
            'changed' => $changedRecords,
            'archived' => $archived,
            'total_in_api' => count($dataflows),
        ];
    }

    private function extractDeliveryStatus(array $raw): string
    {
        // Extract from reportingDatasets
        foreach ($raw['reportingDatasets'] ?? [] as $ds) {
            $status = $ds['status'] ?? '';
            if ('NOT_STARTED' !== $status && '' !== $status) {
                return $status;
            }
        }

        return 'NOT_STARTED';
    }

    /**
     * Extract the maximum dateReleased from reportingDatasets array.
     * Returns Unix timestamp in milliseconds or null if none found.
     * Fallback to deadlineDate if no valid dateReleased exists.
     */
    private function extractMaxDateReleased(array $raw): ?int
    {
        $reportingDatasets = $raw['reportingDatasets'] ?? [];
        $maxDateReleased = null;

        foreach ($reportingDatasets as $dataset) {
            $dateReleased = $dataset['dateReleased'] ?? null;
            if ($dateReleased !== null && is_numeric($dateReleased) && $dateReleased > 0) {
                if ($maxDateReleased === null || $dateReleased > $maxDateReleased) {
                    $maxDateReleased = $dateReleased;
                }
            }
        }

        return $maxDateReleased;
    }

    private function storeSnapshot(array $apiResult): void
    {
        // Status breakdown
        $statusCounts = [];
        $typeCounts = [];
        foreach ($apiResult['dataflows'] as $df) {
            $statusCounts[$df['status'] ?? 'UNKNOWN'] = ($statusCounts[$df['status'] ?? 'UNKNOWN'] ?? 0) + 1;
            $typeCounts[$df['type'] ?? 'UNKNOWN'] = ($typeCounts[$df['type'] ?? 'UNKNOWN'] ?? 0) + 1;
        }

        $stmt = $this->db->prepare('
            INSERT INTO hermes_reportnet_snapshot (
                run_id, country, total_records, pages_fetched,
                status_counts, type_counts, errors
            ) VALUES (
                :run_id, :country, :total_records, :pages_fetched,
                :status_counts, :type_counts, :errors
            )
        ');
        $stmt->execute([
            ':run_id' => $this->runId,
            ':country' => $this->country,
            ':total_records' => $apiResult['totalRecords'],
            ':pages_fetched' => $apiResult['pages'],
            ':status_counts' => json_encode($statusCounts),
            ':type_counts' => json_encode($typeCounts),
            ':errors' => implode(', ', $apiResult['errors']),
        ]);
    }

    private function storeSyncLog(array $results): void
    {
        $isSuccess = empty($this->getErrors());
        $status = $isSuccess ? 'success' : 'partial';

        $stmt = $this->db->prepare('
            INSERT INTO hermes_sync_logs (
                source, country, status, records_fetched,
                new_records, changed_records, errors
            ) VALUES (
                :source, :country, :status, :records_fetched,
                :new_records, :changed_records, :errors
            )
        ');
        $stmt->execute([
            ':source' => 'reportnet',
            ':country' => $this->country,
            ':status' => $status,
            ':records_fetched' => count($results['new']) + count($results['changed']),
            ':new_records' => count($results['new']),
            ':changed_records' => count($results['changed']),
            ':errors' => implode(', ', $this->getErrors()),
        ]);
    }

    private function getErrors(): array
    {
        // Errors are stored in the last snapshot
        $stmt = $this->db->prepare('
            SELECT errors FROM hermes_reportnet_snapshot
            WHERE run_id = :run_id
            ORDER BY id DESC LIMIT 1
        ');
        $stmt->execute([':run_id' => $this->runId]);
        $row = $stmt->fetch();

        return $row && $row['errors'] ? explode(', ', $row['errors']) : [];
    }

    /**
     * Query deliveries by obligation ID (id_rod).
     * Supports filtering by status: 'all' or 'new'.
     *
     * @return array{mode: string, id_rod: int, count: int, deliveries: array}
     */
    public function queryDeliveries(int $idRod, string $status = 'all', ?string $country = null): array
    {
        $conditions = ['rod_id = ?'];
        $params = [$idRod];

        if ($country) {
            $conditions[] = 'country = ?';
            $params[] = strtoupper($country);
        }

        if ('new' === $status) {
            $conditions[] = "delivery_status = 'NEW'";
        }

        $baseQuery = 'SELECT id, country, dataflow_id, name, rod_id, obligation_name,
                              legal_instrument, deadline_date, status, delivery_status,
                              document_count, weblink_count, reporting_dataset_count,
                              reference_dataset_count, first_seen, last_seen
                       FROM hermes_reportnet_delivery
                       WHERE '.implode(' AND ', $conditions);

        $stmt = $this->db->prepare($baseQuery);
        $stmt->execute($params);
        $deliveries = $stmt->fetchAll();

        // Sort by deadline_date descending (soonest deadline first / newest first)
        usort($deliveries, function ($a, $b) {
            $dateA = strtotime($a['deadline_date'] ?? '');
            $dateB = strtotime($b['deadline_date'] ?? '');
            if (false === $dateA && false === $dateB) {
                return 0;
            }
            if (false === $dateA) {
                return 1;
            }
            if (false === $dateB) {
                return -1;
            }

            return $dateA <=> $dateB; // ascending = soonest first
        });

        return [
            'mode' => 'query',
            'id_rod' => $idRod,
            'count' => count($deliveries),
            'deliveries' => $deliveries,
        ];
    }

    /**
     * Build final output with both summary and JSON.
     */
    private function buildOutput(array $apiResult, array $results): array
    {
        // Summary text
        $summary = "========================================\n";
        $summary .= "  ReportNet Sync: {$this->country}\n";
        $summary .= "  Total Records:     {$apiResult['totalRecords']}\n";
        $summary .= "  Pages Fetched:     {$apiResult['pages']}\n";
        $summary .= '  Dataflows Retrieved: '.count($apiResult['dataflows'])."\n";
        $summary .= "========================================\n\n";

        if (!empty($results['new'])) {
            $summary .= '🆕 NEW DELIVERIES ('.count($results['new'])."):\n";
            foreach ($results['new'] as $rec) {
                $deadline = $rec['deadline'] ?? 'N/A';
                $summary .= sprintf("  • #%d %s (delivery: %s, deadline: %s)\n",
                    $rec['dataflow_id'],
                    $rec['name'],
                    $rec['delivery_status'],
                    $deadline
                );
            }
            $summary .= "\n";
        }

        if (!empty($results['changed'])) {
            $summary .= '📝 CHANGED DELIVERIES ('.count($results['changed'])."):\n";
            foreach ($results['changed'] as $rec) {
                $summary .= sprintf("  • #%d %s: %s → %s\n",
                    $rec['dataflow_id'],
                    $rec['name'],
                    $rec['delivery_status_from'],
                    $rec['delivery_status_to']
                );
            }
            $summary .= "\n";
        }

        if (!empty($results['archived'])) {
            $summary .= '⚠️ ARCHIVED ('.count($results['archived'])."):\n";
            foreach ($results['archived'] as $rec) {
                $summary .= "  • #{$rec['dataflow_id']} {$rec['name']}\n";
            }
            $summary .= "\n";
        }

        if (!empty($apiResult['errors'])) {
            $summary .= "ERRORS:\n";
            foreach ($apiResult['errors'] as $err) {
                $summary .= "  ⚠ $err\n";
            }
        }

        // JSON structured output
        $json = [
            'country' => $this->country,
            'run_id' => $this->runId,
            'total_records' => $apiResult['totalRecords'],
            'pages_fetched' => $apiResult['pages'],
            'dataflows_retrieved' => count($apiResult['dataflows']),
            'new_deliveries' => $results['new'],
            'changed_deliveries' => $results['changed'],
            'archived_deliveries' => $results['archived'],
            'errors' => $apiResult['errors'],
            'status_counts' => $this->getStatusCounts($apiResult['dataflows']),
            'type_counts' => $this->getTypeCounts($apiResult['dataflows']),
        ];

        return [
            'summary' => $summary,
            'json' => $json,
        ];
    }

    private function getStatusCounts(array $dataflows): array
    {
        $counts = [];
        foreach ($dataflows as $df) {
            $status = $df['status'] ?? 'UNKNOWN';
            $counts[$status] = ($counts[$status] ?? 0) + 1;
        }

        return $counts;
    }

    private function getTypeCounts(array $dataflows): array
    {
        $counts = [];
        foreach ($dataflows as $df) {
            $type = $df['type'] ?? 'UNKNOWN';
            $counts[$type] = ($counts[$type] ?? 0) + 1;
        }

        return $counts;
    }
}

// ── Router ─────────────────────────────────────────────────────────────────
function runCli(): void
{
    $args = $GLOBALS['argv'];
    $arg1 = $args[1] ?? '';

    // Query mode: rod:ID[:status]
    if (0 === strpos($arg1, 'rod:')) {
        $parts = explode(':', $arg1);
        $idRod = (int) $parts[1];
        $status = $parts[2] ?? 'all';

        $sync = new ReportNetSync(DEFAULT_COUNTRY);
        $result = $sync->queryDeliveries($idRod, $status);

        echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n";

        return;
    }

    // Sync mode (existing behavior)
    $country = $arg1 ?: DEFAULT_COUNTRY;

    $sync = new ReportNetSync($country);
    $result = $sync->sync();

    echo $result['summary'];

    // Also output JSON to stderr for parsing
    echo json_encode($result['json'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n";
}

function runWeb(): void
{
    header('Content-Type: application/json; charset=utf-8');
    $db = DB::connection();

    $country = $_GET['country'] ?? DEFAULT_COUNTRY;

    // ── Resolve id_rod (the ROD ID) from input ──
    $resolvedRodId = null;
    if (isset($_GET['id_rod'])) {
        $resolvedRodId = (int) $_GET['id_rod'];
    } elseif (isset($_GET['id'])) {
        // Map internal ID to id_rod (obligations.id_rod)
        $stmt = $db->prepare('SELECT id_rod FROM reporting.obligations WHERE id = ?');
        $stmt->execute([(int) $_GET['id']]);
        $resolvedRodId = $stmt->fetchColumn() ?: null;
    }

    // ── Query Mode ──
    if (null !== $resolvedRodId) {
        $status = $_GET['status'] ?? 'all';
        $sync = new ReportNetSync($country);

        // Trigger sync if requested
        if (isset($_GET['sync']) && '1' == $_GET['sync']) {
            set_time_limit(0); // Remove limit for sync tasks
            $sync->sync();
        }

        $result = $sync->queryDeliveries((int) $resolvedRodId, $status, $country);
        echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    } else {
        // ── Default Sync Mode ──
        $sync = new ReportNetSync($country);
        $result = $sync->sync();
        echo json_encode($result['json'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}

if (!defined('SKIP_ROUTER')) {
    if ('cli' === php_sapi_name()) {
        runCli();
    } else {
        runWeb();
    }
}