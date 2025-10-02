<?php
// admin/login.php
session_start();
require_once 'database.php';
require_once 'includes/functions.php';

// Handle language switching
if (isset($_GET['admin_lang'])) {
    if (set_admin_language($_GET['admin_lang'])) {
        // Redirect to login page without language parameter
        header("Location: login.php");
        exit();
    }
}

// Get current language and available languages
$current_admin_lang = get_current_admin_language();

// Initialize session language from cookie if session is empty but cookie exists
if (!isset($_SESSION['admin_lang']) && isset($_COOKIE['admin_lang'])) {
    $available_langs = ['en', 'hr', 'bs', 'sr'];
    if (in_array($_COOKIE['admin_lang'], $available_langs)) {
        $_SESSION['admin_lang'] = $_COOKIE['admin_lang'];
    }
}

$available_admin_languages = get_available_admin_languages();

// If user is already logged in, redirect to dashboard
if (is_logged_in()) {
    header("Location: index.php");
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = t('admin_username_password_required');
    } else {
        try {
            $pdo = get_db_connection();
            $stmt = $pdo->prepare("SELECT id, username, password_hash, role FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                // Password is correct, start session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['user_role'] = $user['role'];
                // Language preference is already set in the session via set_admin_language
                header("Location: index.php");
                exit();
            } else {
                $error = t('admin_invalid_username_password');
            }
        } catch (PDOException $e) {
            $error = t('admin_login_error_occurred');
            // In a real app, log the error: error_log($e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('admin_login_title'); ?> - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center align-items-center vh-100">
            <div class="col-md-6 col-lg-4">
                <!-- Language Selector -->
                <div class="mb-3 text-center">
                    <div class="dropdown">
                        <button class="btn btn-outline-secondary dropdown-toggle" type="button" id="languageDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-translate me-2"></i>
                            <?php echo e($available_admin_languages[$current_admin_lang]); ?>
                        </button>
                        <ul class="dropdown-menu" aria-labelledby="languageDropdown">
                            <?php foreach ($available_admin_languages as $lang_code => $lang_name): ?>
                                <?php 
                                // Build the URL with the new language
                                $lang_url = '?admin_lang=' . $lang_code;
                                ?>
                                <li>
                                    <a class="dropdown-item <?php echo $current_admin_lang === $lang_code ? 'active' : ''; ?>" 
                                       href="<?php echo e($lang_url); ?>">
                                        <i class="bi bi-<?php echo $lang_code === $current_admin_lang ? 'check-circle' : 'circle'; ?> me-2"></i>
                                        <?php echo e($lang_name); ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
                
                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <h2 class="card-title text-center mb-4"><?php echo t('admin_login_title'); ?></h2>
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo e($error); ?></div>
                        <?php endif; ?>
                        <form action="login.php" method="post">
                            <div class="mb-3">
                                <label for="username" class="form-label"><?php echo t('admin_username'); ?></label>
                                <input type="text" class="form-control" id="username" name="username" required>
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label"><?php echo t('admin_password'); ?></label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100"><?php echo t('admin_login_button'); ?></button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>