<?php
// Shared public site footer — approved Next.js design port.
$settings = SettingsRepository::all();
$siteName = $settings['site_name'] ?? 'Suvastu Real Estate';
$year = date('Y');
$phone = $settings['contact_phone'] ?? '';
$email = $settings['contact_email'] ?? '';
$address = $settings['company_address'] ?? ($settings['contact_address'] ?? '');
$hours = $settings['office_hours'] ?? '';
$whatsapp = $settings['whatsapp_number'] ?? '';
$founded = $settings['founded_year'] ?? '1994';
$indexLinks = [
    ['about.php', 'About'], ['studio.php', 'Studio'], ['projects.php', 'Projects'],
    ['landmark.php', 'Landmark'], ['contact.php', 'Contact'],
];
?>
</main>
<footer class="site-footer">
    <div class="wrap footer-cta">
        <p class="eyebrow reveal">Start a conversation</p>
        <a class="big-cta reveal" href="<?= url('contact.php') ?>">
            <span>Let's build the next</span>
            <em>landmark.</em>
            <span class="circle" aria-hidden="true">&#8599;</span>
        </a>
    </div>
    <div class="wrap">
        <div class="footer-grid">
            <div class="footer-col footer-brand">
                <a class="footer-logo" href="<?= url('index.php') ?>" aria-label="<?= e($siteName) ?> home">
                    <img src="<?= asset('img/suvastu_logo.webp') ?>" alt="<?= e($siteName) ?>" height="30">
                </a>
                <p class="eyebrow">Index</p>
                <ul>
                    <?php foreach ($indexLinks as [$href, $label]): ?>
                        <li><a href="<?= url($href) ?>"><?= e($label) ?></a></li>
                    <?php endforeach; ?>
                    <li><a href="<?= url('land-owner.php') ?>">Land Owner</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <p class="eyebrow">Head office</p>
                <address>
                    <?php foreach (array_filter(array_map('trim', explode("\n", $address))) as $line): ?>
                        <span class="line"><?= e($line) ?></span>
                    <?php endforeach; ?>
                    <?php if (!$address): ?><span class="line muted"><?= e($settings['contact_address'] ?? '') ?: 'Address available on request' ?></span><?php endif; ?>
                </address>
            </div>
            <div class="footer-col">
                <p class="eyebrow">Direct</p>
                <?php
                $icTel = '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/></svg>';
                $icMail = '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>';
                $icWa = '<svg class="ic" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>';
                if ($phone): ?>
                    <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $phone)) ?>"><?= $icTel ?><?= e($phone) ?></a>
                <?php endif; ?>
                <?php if ($email): ?>
                    <a href="mailto:<?= e($email) ?>"><?= $icMail ?><?= e($email) ?></a>
                <?php endif; ?>
                <?php if ($whatsapp): ?>
                    <a href="https://wa.me/<?= e(preg_replace('/[^0-9]/', '', $whatsapp)) ?>" rel="noopener noreferrer" target="_blank"><?= $icWa ?>WhatsApp</a>
                <?php endif; ?>
                <?php if ($hours): ?><span class="line"><?= e($hours) ?></span><?php endif; ?>
            </div>
        </div>
        <p class="footer-word" aria-hidden="true">Suvastu Real Estate</p>
        <div class="footer-bottom">
            <p>&copy; <?= $year ?> <?= e($siteName) ?>. Building legacy since <?= e($founded) ?>.</p>
            <p class="socials">
                <?php foreach (['social_facebook' => 'Facebook', 'social_instagram' => 'Instagram', 'social_youtube' => 'YouTube', 'social_linkedin' => 'LinkedIn'] as $k => $label): ?>
                    <?php if (!empty($settings[$k])): ?>
                        <a href="<?= e($settings[$k]) ?>" rel="noopener noreferrer" target="_blank"><?= e($label) ?></a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </p>
            <p class="ft-credit">Developed by <strong>Opencomm Studio</strong></p>
        </div>
    </div>
</footer>
<?php
$waNum = preg_replace('/[^0-9]/', '', $whatsapp ?: '8801730077331');
if ($waNum) {
    echo '<a class="wa-float" href="https://wa.me/' . e($waNum) . '" target="_blank" rel="noopener noreferrer" aria-label="Chat with us on WhatsApp">'
        . '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>'
        . '<span class="wa-tip">Chat with us</span></a>';
}
?>
<script>window.SUVASTU_PUBLIC_API = <?= json_encode(url('api/v1')) ?>;</script>
<script src="<?= asset('js/site.js') ?>" defer></script>
<?php if (!empty($pageScripts)): foreach ((array)$pageScripts as $s): ?>
<script src="<?= asset($s) ?>" defer></script>
<?php endforeach; endif; ?>
</body>
</html>
