<?php
declare(strict_types=1);
$includeMap = $includeMap ?? false;
?>
</main>
<footer class="site-footer">
    <div class="container footer-inner">
        <p>© <?= date('Y') ?> Δημοτική Βιβλιοθήκη — Σύστημα Διαχείρισης Βιβλιοθήκης</p>
    </div>
</footer>

<?php if ($includeMap): ?>
    <script
        src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        crossorigin=""
    ></script>
<?php endif; ?>
<script src="<?= BASE_PATH ?>/assets/js/validation.js"></script>
<script src="<?= BASE_PATH ?>/assets/js/app.js"></script>
</body>
</html>
