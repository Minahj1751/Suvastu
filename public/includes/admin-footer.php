    </main>
</div>
<script>
window.SUVASTU = {
    baseUrl: '<?= rtrim(base_url(), "/") ?>',
    csrfToken: '<?= e($_SESSION['_csrf'] ?? '') ?>',
    api: '<?= url('api/v1/') ?>'
};
</script>
<script src="<?= asset('js/admin.js') ?>"></script>
<?php if (!empty($pageScripts)): foreach ((array)$pageScripts as $s): ?>
<script src="<?= asset($s) ?>" defer></script>
<?php endforeach; endif; ?>
</body>
</html>
