<?php

/**
 * CDR (Central Data Repository) Sync Service.
 *
 * Crawls CDR pages, compares envelopes with database,
 * stores new/changed records, and returns structured output.
 *
 * Usage:
 *   CLI:  php cdr_sync.php [country] [depth]                     → sync
 *   CLI:  php cdr_sync.php rod:856                               → query obligation 856 (all)
 *   CLI:  php cdr_sync.php rod:856:new BA                        → query obligation 856 (new, country=BA)
 *   Web:  http://localhost:8080/reportnet/cdr/cdr_sync.php?country=BA&depth=2      → sync
 *   Web:  http://localhost:8080/reportnet/cdr/cdr_sync.php?id_rod=856             → query (all)
 *   Web:  http://localhost:8080/reportnet/cdr/cdr_sync.php?id_rod=856&status=new  → query (new)
 *   Web:  http://localhost:8080/reportnet/cdr/cdr_sync.php?id_rod=856&country=BA  → query + country filter
 */

declare(strict_types=1);

// ── Configuration ──────────────────────────────────────────────────────────
require_once __DIR__.'/../../db.php';
const DEFAULT_COUNTRY = 'BA';
const DEFAULT_DEPTH = 4;
const MAX_DEPTH = 6;
const CACHE_DIR = __DIR__.'/cache';
const CACHE_TTL = 3600;
const TIMEOUT_SECONDS = 30;
const USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.0.0 Safari/537.36';

// ── Database Connection ────────────────────────────────────────────────────
// Uses obligations-webapp's db.php for connection
class CdrDB
{
    private static ?PDO $instance = null;

    public static function connection(): PDO
    {
        if (null === self::$instance) {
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

// ── CDR Crawler ────────────────────────────────────────────────────────────
class CDRCrawler
{
    private string $cacheDir;
    private int $cacheTtl;

    public function __construct(?string $cacheDir = null, ?int $cacheTtl = null)
    {
        $this->cacheDir = $cacheDir ?? CACHE_DIR;
        $this->cacheTtl = $cacheTtl ?? CACHE_TTL;
        if (!is_dir($this->cacheDir)) {
            mkdir($this->cacheDir, 0755, true);
        }
    }

    private function fetchPage(string $url): ?string
    {
        $cacheFile = $this->cacheDir.'/'.hash('md5', $url).'.html';
        if (file_exists($cacheFile) && (time() - filemtime($cacheFile) < $this->cacheTtl)) {
            return file_get_contents($cacheFile);
        }

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => TIMEOUT_SECONDS,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_USERAGENT => USER_AGENT,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYPEER => false, // Bypass local issuer certificate check
            CURLOPT_SSL_VERIFYHOST => 0,     // Skip host verification
        ]);

        $html = curl_exec($ch);
        $err = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($err || 200 !== $httpCode || !is_string($html) || strlen($html) < 100) {
            error_log("CDR Sync Fetch Error: URL=$url | cURL_Err=$err | HTTP=$httpCode");

            return null;
        }

        file_put_contents($cacheFile, $html);

        return $html;
    }

    /**
     * Parse envelopes from HTML.
     * HTML structure: <tr><td><img alt="Envelope"/></td><td><a href="...">name</a></td><td>status</td><td>date</td></tr>.
     */
    private function parseEnvelopes(string $html): array
    {
        $envs = [];

        // Use strpos in loop to avoid duplicates
        $pattern = '/<img[^>]*alt=["\']Envelope["\'][^>]*>/i';
        $pos = 0;

        while (true) {
            $match = preg_match($pattern, $html, $matches, PREG_OFFSET_CAPTURE, $pos);
            if (!$match) {
                break;
            }

            $imgTag = $matches[0][0];
            $imgPos = $matches[0][1];
            $pos = $imgPos + strlen($imgTag);

            // Look forward from imgPos to find the closing </tr>
            $remaining = substr($html, $imgPos);
            if (!preg_match('/<img[^>]*alt=["\']Envelope["\'][^>]*>.*?<\/tr>/si', $remaining, $trMatch)) {
                continue;
            }

            $row = $trMatch[0];

            // Extract href
            if (!preg_match('/<a[^>]+href="([^"]+)"[^>]*>/i', $row, $hrefMatch)) {
                continue;
            }
            $href = $hrefMatch[1];

            // Extract name (text inside the anchor)
            if (!preg_match('/<a[^>]+href="[^"]*"[^>]*>\s*(.*?)\s*<\/a>/si', $row, $nameMatch)) {
                continue;
            }
            $name = trim(html_entity_decode($nameMatch[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));

            // Extract status (span inside additional-env-info)
            $status = '';
            if (preg_match('/<span>([^<]*)<\/span>/', $row, $statusMatch)) {
                $status = trim($statusMatch[1]);
            }

            // Extract date (last td with date-like content)
            $date = '';
            if (preg_match('/<td[^>]*>\s*([0-9]{1,2}\s+(Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)\w*\s+\d{2,4})\s*<\/td>/s', $row, $dateMatch)) {
                $date = trim($dateMatch[1]);
            }

            $envs[] = [
                'href' => $href,
                'name' => $name,
                'status' => $status,
                'date' => $date,
            ];
        }

        return $envs;
    }

    /**
     * Parse collections from HTML.
     * HTML structure: <tr><td><img alt="Collection"/></td><td><a href="...">name</a></td><td>date</td></tr>.
     */
    private function parseCollections(string $html): array
    {
        $cols = [];

        // Use strpos in loop to avoid duplicates
        $pattern = '/<img[^>]*alt=["\']Collection["\'][^>]*>/i';
        $pos = 0;

        while (true) {
            $match = preg_match($pattern, $html, $matches, PREG_OFFSET_CAPTURE, $pos);
            if (!$match) {
                break;
            }

            $imgTag = $matches[0][0];
            $imgPos = $matches[0][1];
            $pos = $imgPos + strlen($imgTag);

            // Look forward from imgPos to find the closing </tr>
            $remaining = substr($html, $imgPos);
            if (!preg_match('/<img[^>]*alt=["\']Collection["\'][^>]*>.*?<\/tr>/si', $remaining, $trMatch)) {
                continue;
            }

            $row = $trMatch[0];

            // Extract href
            if (!preg_match('/<a[^>]+href="([^"]+)"[^>]*>/i', $row, $hrefMatch)) {
                continue;
            }
            $href = $hrefMatch[1];

            // Extract name
            if (!preg_match('/<a[^>]+href="[^"]*"[^>]*>\s*(.*?)\s*<\/a>/si', $row, $nameMatch)) {
                continue;
            }
            $name = trim(html_entity_decode($nameMatch[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));

            // Extract date
            $date = '';
            if (preg_match('/<td[^>]*>\s*([0-9]{1,2}\s+(Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)\w*\s+\d{2,4})\s*<\/td>/s', $row, $dateMatch)) {
                $date = trim($dateMatch[1]);
            }

            $cols[] = [
                'href' => $href,
                'name' => $name,
                'date' => $date,
            ];
        }

        return $cols;
    }

    /**
     * Resolve a relative URL against the base URL of the page.
     */
    private function resolveUrl(string $baseUrl, string $href): string
    {
        $baseUrl = rtrim($baseUrl, '/');

        // Absolute URL
        if (preg_match('/^https?:\/\//', $href)) {
            return $href;
        }

        // Protocol-relative URL
        if (0 === strpos($href, '//')) {
            return 'https:'.$href;
        }

        // Root-relative URL
        if (0 === strpos($href, '/')) {
            $parsed = parse_url($baseUrl);

            return $parsed['scheme'].'://'.$parsed['host'].$href;
        }

        // Relative URL - append href to base URL
        // Base URL always has trailing slash from <base> tag or crawler logic
        return rtrim($baseUrl, '/').'/'.ltrim($href, '/');
    }

    /**
     * Recursively crawl pages to find all envelopes.
     */
    private function crawlPage(string $pageUrl, int $depth, int $maxDepth, string $parentName = ''): array
    {
        $envelopes = [];
        $errors = [];
        $stats = [
            'total_nodes' => 0,
            'collections' => 0,
            'envelopes' => 0,
            'errors' => 0,
        ];

        $html = $this->fetchPage($pageUrl);
        if (!$html) {
            $errors[] = "Failed to fetch page: $pageUrl";
            ++$stats['errors'];

            return ['envelopes' => [], 'stats' => $stats, 'errors' => $errors];
        }

        ++$stats['total_nodes'];

        // Try to parse envelopes first
        $envs = $this->parseEnvelopes($html);
        foreach ($envs as $env) {
            $envUrl = $this->resolveUrl($pageUrl, $env['href']);
            $envelopes[] = [
                'url' => $envUrl,
                'name' => $env['name'],
                'status' => $env['status'],
                'date' => $env['date'],
                'obligation' => $parentName ?: 'Unknown',
            ];
            ++$stats['envelopes'];
        }

        // Continue crawling collections even if envelopes were found on this level
        if ($depth < $maxDepth) {
            $cols = $this->parseCollections($html);
            foreach ($cols as $col) {
                $colUrl = $this->resolveUrl($pageUrl, $col['href']);
                $colName = $col['name'];

                ++$stats['collections'];
                ++$stats['total_nodes'];

                $result = $this->crawlPage($colUrl, $depth + 1, $maxDepth, $parentName ? "$parentName -> $colName" : $colName);
                $envelopes = array_merge($envelopes, $result['envelopes']);
                $errors = array_merge($errors, $result['errors']);
                $stats['envelopes'] += $result['stats']['envelopes'];
                $stats['errors'] += $result['stats']['errors'];
            }
        }

        return ['envelopes' => $envelopes, 'stats' => $stats, 'errors' => $errors];
    }

    /**
     * Crawl from root, return all envelope URLs and their metadata.
     */
    public function crawlAll(string $countryCode, int $maxDepth = MAX_DEPTH): array
    {
        $baseUrl = 'https://cdr.eionet.europa.eu/'.strtolower($countryCode);

        $result = $this->crawlPage($baseUrl, 0, $maxDepth);

        // Count collections at top level (from the root page)
        $rootHtml = $this->fetchPage($baseUrl);
        if ($rootHtml) {
            $rootCols = $this->parseCollections($rootHtml);
            $result['stats']['top_level_collections'] = count($rootCols);
        }

        return $result;
    }
}

// ── Sync Engine ────────────────────────────────────────────────────────────
class CdrSync
{
    private PDO $db;
    private string $country;
    private int $depth;
    private string $runId;

    public function __construct(?string $country = null, int $depth = DEFAULT_DEPTH)
    {
        $this->db = CdrDB::connection();
        $this->country = strtoupper($country ?? DEFAULT_COUNTRY);
        $this->depth = min($depth, MAX_DEPTH);
        $this->runId = bin2hex(random_bytes(16));
    }

    public function sync(): array
    {
        $crawlResult = $this->crawlCDR();
        $results = $this->processEnvelopes($crawlResult['envelopes']);
        $this->storeSnapshot($crawlResult);
        $this->storeSyncLog($results, $crawlResult);

        // Trace log for verification
        /*
        $traceMsg = sprintf(
            "[%s] [CDR] items_found: %d | total_nodes: %d | collections: %d | errors: %d",
            date('Y-m-d H:i:s'),
            count($crawlResult['envelopes']),
            $crawlResult['stats']['total_nodes'] ?? 0,
            $crawlResult['stats']['collections'] ?? 0,
            count($crawlResult['errors'] ?? [])
        );
        file_put_contents(__DIR__ . '/../api/sync_trace.log', $traceMsg . PHP_EOL, FILE_APPEND);
        */

        return $this->buildOutput($crawlResult, $results);
    }

    private function crawlCDR(): array
    {
        $crawler = new CDRCrawler();

        return $crawler->crawlAll($this->country, $this->depth);
    }

    private function processEnvelopes(array $envelopes): array
    {
        $newRecords = [];
        $changedRecords = [];

        // Get all existing envelope URLs for this country
        $stmt = $this->db->prepare(
            'SELECT envelope_url FROM hermes_cdr_envelope WHERE country = :country'
        );
        $stmt->execute([':country' => $this->country]);
        $existingUrls = array_column($stmt->fetchAll(), 'envelope_url');

        foreach ($envelopes as $raw) {
            $url = $raw['url'];
            $status = $raw['status'] ?? '';

            // Check if this envelope already exists
            $stmt = $this->db->prepare(
                'SELECT id, status, last_seen, envelope_name FROM hermes_cdr_envelope
                 WHERE country = :country AND envelope_url = :url'
            );
            $stmt->execute([':country' => $this->country, ':url' => $url]);
            $existing = $stmt->fetch();

            $record = [
                'envelope_url' => $url,
                'envelope_name' => $raw['name'] ?? '',
                'period' => $raw['date'] ?? '',
                'coverage' => '',
                'obligation' => $raw['obligation'] ?? '',
                'rod_id' => $this->resolveRodId($raw['obligation'] ?? ''),
                'status' => $status,
                'file_count' => 0,
            ];

            $isNew = !in_array($url, $existingUrls);
            $hasChanged = $existing && $status !== $existing['status'];

            if ($isNew) {
                $stmt = $this->db->prepare(
                    'INSERT INTO hermes_cdr_envelope (
                        run_id, country, envelope_url, envelope_name, period,
                        coverage, obligation, rod_id, status, file_count, first_seen, last_seen
                    ) VALUES (
                        :run_id, :country, :envelope_url, :envelope_name, :period,
                        :coverage, :obligation, :rod_id, :status, :file_count, NOW(), NOW()
                    )'
                );
                $stmt->execute([
                    ':run_id' => $this->runId,
                    ':country' => $this->country,
                    ':envelope_url' => $url,
                    ':envelope_name' => $record['envelope_name'],
                    ':period' => $record['period'],
                    ':coverage' => $record['coverage'],
                    ':obligation' => $record['obligation'],
                    ':rod_id' => $record['rod_id'],
                    ':status' => $record['status'],
                    ':file_count' => $record['file_count'],
                ]);

                $newRecords[] = [
                    'envelope_url' => $url,
                    'envelope_name' => $record['envelope_name'],
                    'obligation' => $record['obligation'],
                    'status' => $status,
                    'period' => $record['period'],
                    'first_seen' => date('Y-m-d H:i:s'),
                ];
            } elseif ($hasChanged) {
                $stmt = $this->db->prepare(
                    'UPDATE hermes_cdr_envelope
                     SET status = :status, last_seen = NOW()
                     WHERE country = :country AND envelope_url = :url'
                );
                $stmt->execute([
                    ':status' => $status,
                    ':country' => $this->country,
                    ':url' => $url,
                ]);

                $changedRecords[] = [
                    'envelope_url' => $url,
                    'envelope_name' => $record['envelope_name'],
                    'status_from' => $existing['status'],
                    'status_to' => $status,
                ];
            } else {
                // Just update last_seen for unchanged records
                $stmt = $this->db->prepare(
                    'UPDATE hermes_cdr_envelope
                     SET last_seen = NOW()
                     WHERE country = :country AND envelope_url = :url'
                );
                $stmt->execute([':country' => $this->country, ':url' => $url]);
            }
        }

        // Find archived envelopes (exist in DB but not in API)
        $archived = $this->findArchived($envelopes);

        return [
            'new' => $newRecords,
            'changed' => $changedRecords,
            'archived' => $archived,
            'total_in_api' => count($envelopes),
        ];
    }

    /**
     * Find envelopes that exist in DB but not in the crawled list.
     */
    private function findArchived(array $envelopes): array
    {
        // Get all existing envelopes for this country
        $stmt = $this->db->prepare(
            'SELECT envelope_url, envelope_name FROM hermes_cdr_envelope
             WHERE country = :country'
        );
        $stmt->execute([':country' => $this->country]);
        $allExisting = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        $crawledUrls = array_column($envelopes, 'url');
        $archivedUrls = array_values(array_diff(array_keys($allExisting), $crawledUrls));

        if (empty($archivedUrls)) {
            return [];
        }

        // Get archived records
        $placeholders = array_map(fn ($i) => ":arch$i", range(0, count($archivedUrls) - 1));
        $query = 'SELECT envelope_url, envelope_name FROM hermes_cdr_envelope
                  WHERE country = :country AND envelope_url IN ('
                  .implode(',', $placeholders).')';
        $params = ['country' => $this->country];
        foreach ($archivedUrls as $i => $url) {
            $params["arch$i"] = $url;
        }

        $stmt = $this->db->prepare($query);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    private function storeSnapshot(array $crawlResult): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO hermes_cdr_snapshot (
                run_id, country, total_nodes, collections,
                obligation_pages, total_envelopes, roots, total_files,
                max_depth, errors
            ) VALUES (
                :run_id, :country, :total_nodes, :collections,
                :obligation_pages, :total_envelopes, :roots, :total_files,
                :max_depth, :errors
            )'
        );
        $stmt->execute([
            ':run_id' => $this->runId,
            ':country' => $this->country,
            ':total_nodes' => $crawlResult['stats']['total_nodes'],
            ':collections' => $crawlResult['stats']['collections'] ?? 0,
            ':obligation_pages' => $crawlResult['stats']['obligation_pages'] ?? 0,
            ':total_envelopes' => $crawlResult['stats']['envelopes'],
            ':roots' => 1,
            ':total_files' => 0,
            ':max_depth' => $this->depth,
            ':errors' => count($crawlResult['errors']),
        ]);
    }

    private function storeSyncLog(array $results, array $crawlResult): void
    {
        $status = empty($crawlResult['errors']) ? 'success' : 'partial';

        $stmt = $this->db->prepare(
            'INSERT INTO hermes_sync_logs (
                source, country, status, records_fetched,
                new_records, changed_records, errors
            ) VALUES (
                :source, :country, :status, :records_fetched,
                :new_records, :changed_records, :errors
            )'
        );
        $stmt->execute([
            ':source' => 'cdr',
            ':country' => $this->country,
            ':status' => $status,
            ':records_fetched' => count($results['new']) + count($results['changed']),
            ':new_records' => count($results['new']),
            ':changed_records' => count($results['changed']),
            ':errors' => implode(', ', $crawlResult['errors']),
        ]);
    }

    private function buildOutput(array $crawlResult, array $results): array
    {
        $summary = "========================================\n";
        $summary .= "  CDR Sync: {$this->country}\n";
        $summary .= "  Total Nodes:     {$crawlResult['stats']['total_nodes']}\n";
        $summary .= "  Envelopes:       {$crawlResult['stats']['envelopes']}\n";
        $summary .= '  Collections:     '.($crawlResult['stats']['collections'] ?? 0)."\n";
        $summary .= "========================================\n\n";

        if (!empty($results['new'])) {
            $summary .= '🆕 NEW ENVELOPES ('.count($results['new'])."):\n";
            foreach ($results['new'] as $rec) {
                $summary .= sprintf(
                    "  • %s [%s] (obligation: %s, period: %s)\n",
                    $rec['envelope_name'],
                    $rec['status'],
                    $rec['obligation'],
                    $rec['period']
                );
            }
            $summary .= "\n";
        }

        if (!empty($results['changed'])) {
            $summary .= '📝 CHANGED ENVELOPES ('.count($results['changed'])."):\n";
            foreach ($results['changed'] as $rec) {
                $summary .= sprintf(
                    "  • %s: %s → %s\n",
                    $rec['envelope_name'],
                    $rec['status_from'],
                    $rec['status_to']
                );
            }
            $summary .= "\n";
        }

        if (!empty($results['archived'])) {
            $summary .= '⚠️ ARCHIVED ('.count($results['archived'])."):\n";
            foreach ($results['archived'] as $rec) {
                $summary .= "  • {$rec['envelope_name']}\n";
            }
            $summary .= "\n";
        }

        if (!empty($crawlResult['errors'])) {
            $summary .= "ERRORS:\n";
            foreach ($crawlResult['errors'] as $err) {
                $summary .= "  ⚠ $err\n";
            }
        }

        $json = [
            'country' => $this->country,
            'depth' => $this->depth,
            'run_id' => $this->runId,
            'total_envelopes' => $crawlResult['stats']['envelopes'],
            'total_nodes' => $crawlResult['stats']['total_nodes'],
            'new_envelopes' => $results['new'],
            'changed_envelopes' => $results['changed'],
            'archived_envelopes' => $results['archived'],
            'stats' => $crawlResult['stats'],
            'errors' => $crawlResult['errors'],
            'status_breakdown' => $this->getStatusBreakdown($results['new']),
        ];

        return [
            'summary' => $summary,
            'json' => $json,
        ];
    }

    private function getStatusBreakdown(array $records): array
    {
        $counts = [];
        foreach ($records as $rec) {
            $status = $rec['status'] ?? 'UNKNOWN';
            $counts[$status] = ($counts[$status] ?? 0) + 1;
        }

        return $counts;
    }

    /**
     * Resolve rod_id from obligation text using the rod_obligation_mapping table.
     */
    private function resolveRodId(string $obligation): ?int
    {
        // Match obligation text against patterns, return rod_id of most specific match (longest pattern)
        $stmt = $this->db->prepare(
            "SELECT rod_id FROM reporting.rod_obligation_mapping
             WHERE LOWER(CAST(? AS TEXT)) LIKE '%' || LOWER(pattern) || '%'
             ORDER BY LENGTH(pattern) DESC
             LIMIT 1"
        );
        $stmt->execute([$obligation]);
        $row = $stmt->fetch();

        return $row ? (int) $row['rod_id'] : null;
    }

    /**
     * Query envelopes by obligation (id_rod).
     * Matches on the numeric rod_id column for precise matching.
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
            $conditions[] = "status = 'NEW'";
        }

        $baseQuery = 'SELECT id, country, envelope_url, envelope_name, rod_id, period, coverage,
                              obligation, status, file_count, first_seen, last_seen
                       FROM hermes_cdr_envelope
                       WHERE '.implode(' AND ', $conditions);

        $stmt = $this->db->prepare($baseQuery);
        $stmt->execute($params);
        $envelopes = $stmt->fetchAll();

        // Sort by period date descending (newest first)
        usort($envelopes, function ($a, $b) {
            $dateA = strtotime($a['period'] ?? '');
            $dateB = strtotime($b['period'] ?? '');
            if (false === $dateA && false === $dateB) {
                return 0;
            }
            if (false === $dateA) {
                return 1;
            }
            if (false === $dateB) {
                return -1;
            }

            return $dateB <=> $dateA; // descending
        });

        return [
            'mode' => 'query',
            'id_rod' => $idRod,
            'count' => count($envelopes),
            'deliveries' => $envelopes,
        ];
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
        $country = $args[2] ?? DEFAULT_COUNTRY;

        $sync = new CdrSync($country, DEFAULT_DEPTH);
        $result = $sync->queryDeliveries($idRod, $status);

        echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n";

        return;
    }

    // Sync mode (existing behavior)
    $country = $arg1 ?: DEFAULT_COUNTRY;
    $depth = (int) ($args[2] ?? DEFAULT_DEPTH);

    $sync = new CdrSync($country, $depth);
    $result = $sync->sync();

    echo $result['summary'];
    echo json_encode($result['json'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n";
}

function runWeb(): void
{
    header('Content-Type: application/json; charset=utf-8');
    $db = CdrDB::connection();

    $country = $_GET['country'] ?? DEFAULT_COUNTRY;
    $depth = isset($_GET['depth']) ? min((int) $_GET['depth'], MAX_DEPTH) : DEFAULT_DEPTH;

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
        $sync = new CdrSync($country, $depth);

        // Trigger sync if requested
        if (isset($_GET['sync']) && '1' == $_GET['sync']) {
            // Increase time limit for deep crawling
            set_time_limit(0); // Remove limit for sync tasks
            $sync->sync();
        }

        $result = $sync->queryDeliveries((int) $resolvedRodId, $status, $country);
        echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    } else {
        // ── Default Sync Mode ──
        $sync = new CdrSync($country, $depth);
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
