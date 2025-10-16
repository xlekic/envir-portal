<?php
// =============== db.php ===============
// This file handles the connection to the PostgreSQL database.

function getDbConnection() {


// --- Validate Environment Variables ---
    // Ensure all required environment variables are set to mimic Docker environment behavior.
    $requiredVars = [
        'DB_HOST' => 'Database host',
        'DB_PORT' => 'Database port',
        'DB_DATABASE' => 'Database name',
        'DB_USERNAME' => 'Database username',
        'DB_PASSWORD' => 'Database password'
    ];

    foreach ($requiredVars as $key => $description) {
        if (getenv($key) === false) {
            error_log("Missing environment variable: $description ($key)");
            die("Could not connect to the database. Missing configuration: $description.");
        }
    }

    // --- Retrieve Environment Variables ---
    // Fetch database connection parameters from environment variables.
    $host = getenv('DB_HOST');
    $port = getenv('DB_PORT');
    $dbname = getenv('DB_DATABASE');
    $user = getenv('DB_USERNAME');
    $password = getenv('DB_PASSWORD');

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
        return $pdo;
    } catch (PDOException $e) {
        // --- Error Handling ---
        // If the connection attempt fails, a PDOException is caught.
        // The script is terminated, and an error message is displayed.
        // In a live production environment, you should log this error to a file
        // and show a generic, user-friendly error message instead of the technical details.
        error_log("Database Connection Error: " . $e->getMessage());
		echo $e->getMessage();
        die("Could not connect to the database. Please try again later.");
    }
}

// --- Global Connection Object ---
// This line calls the function to create a database connection object ($pdo)
// that can be included and used by other PHP scripts in the portal (index.php, api.php, etc.).
$pdo = getDbConnection();

?>
