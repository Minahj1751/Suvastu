    </main>
</div>
<script>
window.SUVASTU = {
    baseUrl: '<?= rtrim(base_url(), "/") ?>',
    csrfToken: '<?= e(Csrf::token()) ?>',
    api: '<?= url('api/v1/') ?>',
    adminId: <?= (int)($_SESSION['admin_id'] ?? 0) ?>
};
</script>
<script src="<?= asset('js/admin.js') ?>"></script>
<?php if (!empty($pageScripts)): foreach ((array)$pageScripts as $s): ?>
<script src="<?= asset($s) ?>" defer></script>
<?php endforeach; endif; ?>
</body>
</html>
