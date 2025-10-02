<?php
// admin/logout.php
session_start();
require_once 'includes/functions.php';

// Preserve language preference in cookie before session destruction
if (isset($_SESSION['admin_lang'])) {
    setcookie('admin_lang', $_SESSION['admin_lang'], time() + (30 * 24 * 60 * 60), '/', '', false, true);
}

session_unset();
session_destroy();
header("Location: login.php");
exit();
?>