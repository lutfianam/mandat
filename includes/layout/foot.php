<?php if (!$page['bare']) {
    require INC . '/layout/footer.php';
    require INC . '/layout/tabbar.php';
} ?>
</div>
<script src="<?= asset('js/app.js') ?>" defer></script>
<script src="<?= asset('js/pwa.js') ?>" defer></script>
<script src="<?= asset('js/petugas-menu.js') ?>" defer></script>
<?php foreach ($page['js'] as $js): ?>
<script src="<?= asset('js/' . $js . '.js') ?>" defer></script>
<?php endforeach; ?>
</body>
</html>
