<?php

// =============== db.php ===============
// This file handles the connection to the PostgreSQL database.

function getDbConnection()
{
    // --- Validate Environment Variables ---
    // Ensure all required environment variables are set to mimic Docker environment behavior.
    // Try in order: $_SERVER (Apache SetEnv) → $_ENV (CLI child) → getenv() (CLI) → .env file
    $requiredVars = [
        'DB_HOST' => 'Database host',
        'DB_PORT' => 'Database port',
        'DB_DATABASE' => 'Database name',
        'DB_USERNAME' => 'Database username',
        'DB_PASSWORD' => 'Database password',
    ];

    // Load .env file as fallback (for CLI on Windows, or any environment without SetEnv)
    $envFile = __DIR__.'/.env';
    if (file_exists($envFile)) {
        foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            if (false !== strpos($line, '=')) {
                list($key, $value) = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value, " '\"");
                $_ENV[$key] = $value;
                putenv("$key=$value");
            }
        }
    }

    foreach ($requiredVars as $key => $description) {
        // Check $_SERVER first (Apache), then $_ENV, then getenv (CLI), then .env
        $value = $_SERVER[$key] ?? ($_ENV[$key] ?? getenv($key));
        if (false === $value || '' === $value) {
            error_log("Missing environment variable: $description ($key)");
            exit("Could not connect to the database. Missing configuration: $description.");
        }
        // Store in $_SERVER for downstream code
        $_SERVER[$key] = $value;
    }

    // --- Retrieve Environment Variables ---
    // Fetch database connection parameters from environment variables.
    $host = $_SERVER['DB_HOST'];
    $port = $_SERVER['DB_PORT'];
    $dbname = $_SERVER['DB_DATABASE'];
    $user = $_SERVER['DB_USERNAME'];
    $password = $_SERVER['DB_PASSWORD'];

    // Connection string.
    $dsn = "pgsql:host=$host;port=$port;dbname=$dbname";

    try {
        // --- Create PDO Instance ---
        // A new PDO object is created to handle the database connection.
        // We pass the DSN, username, and password.
        // An array of options is included to configure the connection:
        // - ATTR_ERRMODE: Sets the error mode to throw exceptions, making errors easier to catch.
        // - ATTR_DEFAULT_FETCH_MODE: Sets the default fetch mode to associative array.
        // - ATTR_EMULATE_PREPARES: Disables emulation of prepared statements for security.
        $pdo = new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        // Ensure reporting schema is in search_path
        $pdo->exec('SET search_path TO reporting, public');

        return $pdo;
    } catch (PDOException $e) {
        // --- Error Handling ---
        // If the connection attempt fails, a PDOException is caught.
        // The script is terminated, and an error message is displayed.
        // In a live production environment, you should log this error to a file
        // and show a generic, user-friendly error message instead of the technical details.
        error_log('Database Connection Error: '.$e->getMessage());
        echo $e->getMessage();
        exit('Could not connect to the database. Please try again later.');
    }
}

// --- Global Connection Object ---
// This line calls the function to create a database connection object ($pdo)
// that can be included and used by other PHP scripts in the portal (index.php, api.php, etc.).
$pdo = getDbConnection();
