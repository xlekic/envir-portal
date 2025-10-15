<?php
// =============== templates/footer.php (Refactored for AJAX) ===============

// Fetch the footer navigation menu for the current language
$footerMenu = getMenuBySlug($pdo, 'footer-links', $current_lang);
?>
<!-- The closing </main> tag is removed. The main router (index.php) will now handle this. -->
<footer class="site-footer mt-5 py-4">
    <div class="container">
        <nav class="footer-nav mb-3">
            <ul class="nav justify-content-center">
                <?php foreach ($footerMenu as $item): ?>
                <li class="nav-item">
                    <a href="<?php echo safe_htmlspecialchars($item['url']); ?>"
                        class="nav-link px-2 text-muted"><?php echo safe_htmlspecialchars($item['title']); ?></a>
                </li>
                <?php endforeach; ?>
            </ul>
        </nav>

        <p class="mb-1 text-center">
            <a class="navbar-brand" href="index.php?page=home">
                <img src="assets/images/logo.png" alt="BiH Environmental Reporting Portal Logo" class="header-logo-img">
            </a>
        </p>
        <p class="mb-1 text-center">&copy;
            <?php echo date('Y'); ?>
        </p>
        <p class="mb-1 text-center">
            <?php echo t('site_title'); ?>
        </p>
        <p class="mb-0 text-muted small text-center header-logo-eu">
            <img src="https://flagcdn.com/48x36/eu.png" alt="European Union Flag">
        </p>
        <p class="mb-0 text-muted small text-center">
            <?php echo t('project_funded_by'); ?>
        </p>
    </div>
</footer>

<!-- DataTables JS -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="assets/script.js"></script>
<script src="assets/ripple.js"></script>
</body>

</html>