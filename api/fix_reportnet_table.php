<?php
/**
 * fix_reportnet_table.php
 *
 * Script to update existing records in hermes_reportnet_delivery table
 * to use the maximum dateReleased from reportingDatasets as deadline_date,
 * with fallback to deadlineDate if no valid dateReleased exists.
 *
 * This script should be run once to update existing database records
 * after the reportnet_sync.php logic has been updated.
 */

declare(strict_types=1);

// Set database connection parameters manually for CLI execution
// These match the Apache environment variables set in the server configuration
$_SERVER['DB_HOST'] = 'localhost';
$_SERVER['DB_PORT'] = '5432';
$_SERVER['DB_DATABASE'] = 'envir';
$_SERVER['DB_USERNAME'] = 'envir_user';
$_SERVER['DB_PASSWORD'] = 'jasam';

// Include database connection
require_once __DIR__.'/../db.php';

// Check if we're in CLI mode
if (php_sapi_name() !== 'cli') {
    die("This script must be run from the command line.\n");
}

echo "Starting fix_reportnet_table.php...\n";

// Initialize database connection using the global $pdo variable
// The DB class is defined in db.php but is not directly accessible in this context
// Instead, we use the global $pdo that is created by db.php
global $pdo;
if (!$pdo) {
    die("Could not establish database connection.\n");
}

$pdo->exec('SET search_path TO reporting, public'); // Ensure reporting schema is used

// Get all records from hermes_reportnet_delivery
echo "Fetching all records from hermes_reportnet_delivery...\n";
$stmt = $pdo->prepare('SELECT id, dataflow_id, country, deadline_date FROM hermes_reportnet_delivery');
$stmt->execute();
$records = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "Found " . count($records) . " records to process.\n";

// Counter for updates
$updatedCount = 0;
$noChangeCount = 0;
$errorCount = 0;

// Process each record
foreach ($records as $record) {
    $id = $record['id'];
    $dataflowId = $record['dataflow_id'];
    $country = $record['country'];
    $currentDeadlineDate = $record['deadline_date'];

    echo "Processing record ID: $id, dataflow_id: $dataflowId, country: $country\n";

    try {
        // Fetch the dataflow from ReportNet API
        $apiData = getApiDataForDataflow($dataflowId, $country);
        
        if ($apiData === null) {
            echo "  Warning: No API data found for dataflow_id $dataflowId and country $country. Using current deadline_date.\n";
            $newDeadlineDate = $currentDeadlineDate;
        } else {
            // Extract maximum dateReleased from reportingDatasets
            $maxDateReleased = extractMaxDateReleased($apiData);
            $newDeadlineDate = $maxDateReleased !== null
                ? date('Y-m-d H:i:s', (int) floor($maxDateReleased / 1000))
                : (isset($apiData['deadlineDate']) && $apiData['deadlineDate'] > 0
                    ? date('Y-m-d H:i:s', (int) floor($apiData['deadlineDate'] / 1000))
                    : null);
        }
        
        // Compare with current value
        if ($newDeadlineDate !== $currentDeadlineDate) {
            // Update the record
            $updateStmt = $pdo->prepare('UPDATE hermes_reportnet_delivery SET deadline_date = ? WHERE id = ?');
            $updateStmt->execute([$newDeadlineDate, $id]);
            $updatedCount++;
            echo "  Updated deadline_date from '$currentDeadlineDate' to '$newDeadlineDate'\n";
        } else {
            $noChangeCount++;
            echo "  No change needed (current: $currentDeadlineDate, new: $newDeadlineDate)\n";
        }
        
    } catch (Exception $e) {
        echo "  Error processing record $id: " . $e->getMessage() . "\n";
        $errorCount++;
    }
}

echo "\nSummary:\n";
echo "Updated records: $updatedCount\n";
echo "No change needed: $noChangeCount\n";
echo "Errors: $errorCount\n";

if ($errorCount > 0) {
    echo "WARNING: Errors occurred during processing. Please check the logs.\n";
} else {
    echo "Success: All records processed.\n";
}

/**
 * Fetch API data for a specific dataflow_id and country
 * This function uses the same ReportNetClient class as reportnet_sync.php
 * to fetch data directly from the ReportNet API.
 */
function getApiDataForDataflow(int $dataflowId, string $country): ?array
{
    // Initialize the ReportNetClient
    $client = new ReportNetClient();
    
    // Fetch all dataflows for the country
    $apiResult = $client->fetchAll($country);
    
    if (!$apiResult || !isset($apiResult['dataflows'])) {
        return null;
    }
    
    // Find the specific dataflow by dataflow_id
    foreach ($apiResult['dataflows'] as $dataflow) {
        if (isset($dataflow['id']) && $dataflow['id'] == $dataflowId) {
            return $dataflow;
        }
    }
    
    return null;
}

/**
 * Extract the maximum dateReleased from reportingDatasets array
 * This is the same logic as in reportnet_sync.php
 */
function extractMaxDateReleased(array $raw): ?int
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

/**
 * ReportNetClient class copied from reportnet_sync.php
 * This class handles HTTP requests to the ReportNet API.
 */
class ReportNetClient
{
    /** @var string[] */
    private array $errors = [];

    public function fetchAll(string $country, int $pageSize = 100): array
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
            'https://api.reportnet.europa.eu/dataflow/public/country/%s?asc=false&pageNum=%d&pageSize=%d&sortField=name',
            strtoupper($country),
            $page,
            min($pageSize, 100)
        );

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_TIMEOUT => 30,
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