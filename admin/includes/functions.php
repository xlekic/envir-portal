<?php

// admin/includes/functions.php

// Debug mode for testing database operations without executing them
define('DEBUG_MODE', false); // Set to true to enable debug mode

function is_logged_in()
{
    return isset($_SESSION['user_id']);
}

function require_login()
{
    if (!is_logged_in()) {
        header("Location: login.php");
        exit();
    }
}

function check_role($required_role)
{
    if (!is_logged_in() || $_SESSION['user_role'] !== $required_role) {
        // You can redirect or show an error
        die("Access Denied: You do not have permission to view this page.");
    }
}

function get_user_role()
{
    return is_logged_in() ? $_SESSION['user_role'] : null;
}

// A simple function to sanitize output
function e($string)
{
    return safe_htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

// Language functions for admin panel
function get_current_admin_language()
{
    $available_langs = ['en', 'hr', 'bs', 'sr'];
    $default_lang = 'en';

    // First check session
    if (isset($_SESSION['admin_lang']) && in_array($_SESSION['admin_lang'], $available_langs)) {
        return $_SESSION['admin_lang'];
    }

    // Fallback to cookie if session is not available
    if (isset($_COOKIE['admin_lang']) && in_array($_COOKIE['admin_lang'], $available_langs)) {
        return $_COOKIE['admin_lang'];
    }

    return $default_lang;
}

function set_admin_language($lang)
{
    $available_langs = ['en', 'hr', 'bs', 'sr'];

    if (in_array($lang, $available_langs)) {
        $_SESSION['admin_lang'] = $lang;
        // Set cookie for 30 days to persist language preference after logout
        setcookie('admin_lang', $lang, time() + (30 * 24 * 60 * 60), '/', '', false, true);
        return true;
    }

    return false;
}

function get_available_admin_languages()
{
    return [
        'en' => 'English',
        'hr' => 'Hrvatski',
        'bs' => 'Bosanski',
        'sr' => 'Српски'
    ];
}

// Function to get current page URL without language parameter
function get_current_page_url()
{
    $queryParams = $_GET;
    unset($queryParams['admin_lang']); // Remove admin_lang to prevent conflicts

    $queryString = http_build_query($queryParams);
    $path = $_SERVER['SCRIPT_NAME'];

    if (!empty($queryString)) {
        $path .= '?' . $queryString;
    }

    return $path;
}

// Helper function to get translations for admin panel
function get_admin_translation($entity_type, $entity_id, $field = 'name')
{
    $current_lang = get_current_admin_language();

    try {
        $pdo = get_db_connection('reporting');

        // Map entity types to their translation table names
        $translation_tables = [
            'stakeholder' => 'stakeholder_translations',
            'obligation' => 'obligation_translations',
            'topic' => 'topic_translations',
            'data_flow_type' => 'data_flow_type_translations',
            'frequency' => 'frequency_translations',
            'reporting_body' => 'reporting_body_translations',
            'eionet_group' => 'eionet_groups_translations'
        ];

        if (!isset($translation_tables[$entity_type])) {
            return null;
        }

        $table = $translation_tables[$entity_type];
        $id_field = $entity_type . '_id';

        // Special case for eionet_groups
        if ($entity_type === 'eionet_group') {
            $id_field = 'eionet_group_id';
            $field = 'group_name';
        }

        // First try to get translation in current language
        $sql = "SELECT {$field} FROM {$table} WHERE {$id_field} = ? AND language_code = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$entity_id, $current_lang]);
        $result = $stmt->fetchColumn();

        if ($result) {
            return $result;
        }

        // Fallback to English if current language not found
        if ($current_lang !== 'en') {
            $stmt->execute([$entity_id, 'en']);
            $result = $stmt->fetchColumn();

            if ($result) {
                return $result;
            }
        }

        return null;

    } catch (PDOException $e) {
        error_log("Translation fetch error: " . $e->getMessage());
        return null;
    }
}

// Translation function for admin panel UI strings
function t($key, $replacements = null, $default = null)
{
    static $translations = null;

    if ($translations === null) {
        $lang = get_current_admin_language();
        $lang_file = __DIR__ . '/../../lang/' . $lang . '.php';

        if (file_exists($lang_file)) {
            $translations = require $lang_file;
        } else {
            $translations = [];
        }
    }

    $translation = isset($translations[$key]) ? $translations[$key] : ($default !== null ? $default : $key);

    // Handle placeholder replacements
    if ($replacements !== null && is_array($replacements)) {
        foreach ($replacements as $placeholder => $value) {
            $translation = str_replace('{' . $placeholder . '}', $value, $translation);
        }
    }

    return $translation;
}

// Debug helper functions for testing database operations without executing them
function debug_execute($stmt, $params = [], $sql = null)
{
    if (DEBUG_MODE) {
        // Use provided SQL or try to get it from the statement
        $query = $sql ?: (isset($stmt->queryString) ? $stmt->queryString : 'SQL not available');

        // Build the actual query with parameters substituted
        $paramIndex = 0;
        $query = preg_replace_callback('/\?/', function ($match) use ($params, &$paramIndex) {
            if (isset($params[$paramIndex])) {
                $value = $params[$paramIndex];
                $paramIndex++;
                if (is_string($value)) {
                    return "'" . addslashes($value) . "'";
                } elseif (is_null($value)) {
                    return 'NULL';
                } elseif (is_bool($value)) {
                    return $value ? '1' : '0';
                } else {
                    return (string)$value;
                }
            }
            return '?';
        }, $query);

        echo "<div class='alert alert-info'><strong>DEBUG: Query to execute:</strong><br>";
        echo "<code>" . safe_htmlspecialchars($query) . "</code><br>";
        echo "</div>";
        return true; // Indicate successful "execution" for debug mode
    } else {
        return $stmt->execute($params);
    }
}

function debug_commit($pdo)
{
    if (DEBUG_MODE) {
        echo "<div class='alert alert-success'><strong>DEBUG: Would commit transaction</strong></div>";
        return true;
    } else {
        return $pdo->commit();
    }
}

function debug_rollback($pdo)
{
    if (DEBUG_MODE) {
        echo "<div class='alert alert-warning'><strong>DEBUG: Would rollback transaction</strong></div>";
        return true;
    } else {
        return $pdo->rollBack();
    }
}

// Safe htmlspecialchars wrapper function
if (!function_exists('safe_htmlspecialchars')) {
    function safe_htmlspecialchars($string, $flags = ENT_QUOTES | ENT_SUBSTITUTE, $encoding = 'UTF-8', $double_encode = true) {
        return htmlspecialchars($string ?? '', $flags, $encoding, $double_encode);
    }
}
