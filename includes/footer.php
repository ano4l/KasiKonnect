    </div>
</main>

<?php if (empty($hideSiteFooter)): ?>
<footer class="site-footer">
    <div class="container footer-inner">
        <div class="footer-col">
            <h4>KasiKonnect</h4>
            <p>Buy, sell, swap, and book through a structured C2C marketplace for South Africa's informal economy.</p>
        </div>
        <div class="footer-col">
            <h4>Explore</h4>
            <a href="<?= BASE_URL ?>/browse.php">All listings</a>
            <a href="<?= BASE_URL ?>/bartering.php">Bartering</a>
            <a href="<?= BASE_URL ?>/browse.php?type=TIME_SERVICE">Services</a>
            <a href="<?= BASE_URL ?>/register.php">Create account</a>
        </div>
        <div class="footer-col">
            <h4>Trust</h4>
            <a href="<?= BASE_URL ?>/report.php">Report an issue</a>
            <a href="<?= BASE_URL ?>/login.php">Member login</a>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?= date('Y') ?> KasiKonnect. Academic project - not a real marketplace.</p>
        </div>
    </div>
</footer>
<?php endif; ?>

<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
