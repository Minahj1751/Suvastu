<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
$settings = SettingsRepository::all();
$siteName = $settings['site_name'] ?? 'Suvastu Real Estate';
$pageTitle = 'Contact';
$pageDescription = 'Visit ' . $siteName . ' or send us an enquiry about residential and commercial projects in Dhaka.';
$preselectProject = trim((string)($_GET['project'] ?? ''));
$preselectInterest = trim((string)($_GET['interest'] ?? ''));
$projects = ProjectRepository::publicList([], 1, 50)['items'] ?? [];
$phone = $settings['contact_phone'] ?? '';
$email = $settings['contact_email'] ?? '';
$address = $settings['company_address'] ?? '';
if (!$address) $address = $settings['contact_address'] ?? '';
$addressLines = array_values(array_filter(array_map('trim', explode("\n", $address))));
$hours = $settings['office_hours'] ?? 'Saturday – Thursday, 9:00 – 18:00';
$whatsapp = $settings['whatsapp_number'] ?? '';
$mapSrc = $settings['map_embed_url'] ?? 'https://www.google.com/maps?q=Suvastu+Imam+Square,+65+Gulshan+Avenue,+Dhaka&output=embed';
$pageScripts = ['js/contact.js'];
include __DIR__ . '/includes/site-header.php';
?>

<section class="page-intro split-onview">
    <div class="wrap">
        <p class="eyebrow"><span>( 04 )</span><span class="rule" aria-hidden="true"></span>Contact</p>
        <h1><span data-split>Come and see</span> <span class="accent" data-split>for yourself.</span></h1>
    </div>
</section>

<section class="contact-grid wrap" style="padding-bottom:0">
    <div class="contact-info-col">
        <div class="contact-block reveal">
            <p class="eyebrow">Head office</p>
            <address>
                <?php foreach ($addressLines as $line): ?><span class="line" style="display:block"><?= e($line) ?></span><?php endforeach; ?>
                <?php if (!$addressLines): ?><span class="line">Address available on request</span><?php endif; ?>
            </address>
        </div>
        <div class="contact-block reveal">
            <p class="eyebrow">Call</p>
            <?php if ($phone): ?>
            <a class="big-link" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $phone)) ?>"><?= e($phone) ?></a>
            <?php if ($whatsapp): ?><a class="big-link" style="font-size:.95rem;font-family:var(--font-sans)" href="https://wa.me/<?= e(preg_replace('/[^0-9]/', '', $whatsapp)) ?>" target="_blank" rel="noopener noreferrer">WhatsApp us <small><?= e($whatsapp) ?></small></a><?php endif; ?>
            <?php else: ?><span class="muted">Phone: [To be updated]</span><?php endif; ?>
        </div>
        <div class="contact-block reveal">
            <p class="eyebrow">Write</p>
            <?php if ($email): ?>
            <a class="big-link" style="font-size:1.125rem;word-break:break-all" href="mailto:<?= e($email) ?>"><?= e($email) ?></a>
            <?php else: ?><span class="muted">Email: [To be updated]</span><?php endif; ?>
        </div>
        <div class="contact-block reveal">
            <p class="eyebrow">Hours</p>
            <p style="margin-top:16px;font-size:1.125rem"><?= e($hours) ?></p>
        </div>
    </div>

    <div class="contact-form-col">
        <form class="enquiry-form sales-form" id="enquiryForm" novalidate>
            <div class="sf-grid">
                <div class="sf-field">
                    <label for="enqName">Your Name</label>
                    <input id="enqName" name="name" required autocomplete="name" placeholder="e.g. Rahim Uddin" maxlength="120">
                </div>
                <div class="sf-field">
                    <label for="enqPhone">Phone Number</label>
                    <input id="enqPhone" name="phone" type="tel" required autocomplete="tel" inputmode="tel" placeholder="01XXXXXXXXX" maxlength="14">
                </div>
                <div class="sf-field">
                    <label for="enqEmail">Your Email</label>
                    <input id="enqEmail" name="email" type="email" autocomplete="email" placeholder="you@example.com" maxlength="190">
                </div>
                <div class="sf-field">
                    <label for="enqArea">Preferred Area or Location</label>
                    <input id="enqArea" name="area" placeholder="e.g. Gulshan, Banani, Dhanmondi…" maxlength="190">
                </div>
                <div class="sf-field sf-full">
                    <span class="sf-label" id="ptypeLabel">Property Type</span>
                    <div class="ptype-pills" role="radiogroup" aria-labelledby="ptypeLabel">
                        <label class="ptype-pill p-apartment"><input type="radio" name="property_type" value="apartment"><span>Apartment</span></label>
                        <label class="ptype-pill p-commercial"><input type="radio" name="property_type" value="commercial"><span>Commercial Space</span></label>
                        <label class="ptype-pill p-duplex"><input type="radio" name="property_type" value="duplex"><span>Duplex / Penthouse</span></label>
                        <label class="ptype-pill p-office"><input type="radio" name="property_type" value="office"><span>Office Space</span></label>
                    </div>
                </div>
                <div class="sf-field">
                    <label for="enqBudget">Budget (BDT)</label>
                    <div class="sf-affix"><span aria-hidden="true">BDT</span><input id="enqBudget" name="budget" inputmode="numeric" placeholder="e.g. 80,00,000" maxlength="60"></div>
                </div>
                <div class="sf-field">
                    <span class="sf-label" id="parkLabel">Parking Needed?</span>
                    <div class="ptype-pills" role="radiogroup" aria-labelledby="parkLabel">
                        <label class="ptype-pill p-yes"><input type="radio" name="parking" value="yes"><span>Yes</span></label>
                        <label class="ptype-pill p-no"><input type="radio" name="parking" value="no"><span>No</span></label>
                    </div>
                </div>
            </div>

            <input type="hidden" id="enqProject" name="project" value="<?= e($preselectProject) ?>">

            <div class="hp-field" aria-hidden="true">
                <label for="enqWebsite">Website</label>
                <input type="text" id="enqWebsite" name="website" tabindex="-1" autocomplete="off">
            </div>

            <button type="submit" class="btn btn-block" id="enqSubmit" style="margin-top:16px">
                <span>Submit sales inquiry</span><span aria-hidden="true">&rarr;</span>
            </button>
            <p class="form-note">We respond within one working day. Your details are never shared.</p>
            <div id="enqStatus" role="status" aria-live="polite"></div>
        </form>

        <div class="form-success" id="enqSuccess" hidden>
            <h3>Thank you. <em>We'll be in touch.</em></h3>
            <p>A member of our sales team will call you within one working day.</p>
            <button type="button" id="enqAgain">Send another enquiry</button>
        </div>
    </div>
</section>

<div class="map-embed">
    <iframe title="Map showing <?= e($siteName) ?> office" src="<?= e($mapSrc) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
</div>

<?php include __DIR__ . '/includes/site-footer.php'; ?>
