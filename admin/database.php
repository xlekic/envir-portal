<?php
// admin/database.php
require_once 'config.php';

function get_db_connection($schema = null) {
    static $connections = [];
    
    // Use default schema if none specified
    if ($schema === null) {
        $schema = DB_SCHEMA;
    }
    
    // Return existing connection if already created
    if (isset($connections[$schema])) {
        return $connections[$schema];
    }

    $dsn = sprintf("pgsql:host=%s;port=%s;dbname=%s", DB_HOST, DB_PORT, DB_NAME);
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        // Set the schema for the connection
        $pdo->exec("SET search_path TO $schema, public");
        
        // Cache the connection
        $connections[$schema] = $pdo;
        return $pdo;
    } catch (PDOException $e) {
        // In a real app, log this error instead of echoing
        die("Database connection failed: " . $e->getMessage());
    }
}

// Helper function to get reporting schema connection
function get_reporting_db_connection() {
    return get_db_connection('reporting');
}

// Helper function to get both schemas connection
function get_multi_schema_db_connection() {
    return get_db_connection('reporting, cms');
}
?>