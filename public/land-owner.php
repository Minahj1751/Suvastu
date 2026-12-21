<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
$settings = SettingsRepository::all();
$siteName = $settings['site_name'] ?? 'Suvastu Real Estate';
$pageTitle = 'Land Owner';
$pageDescription = 'Partner with ' . $siteName . ' — submit your land information for residential and commercial development.';
$pageScripts = ['js/landowner.js'];
include __DIR__ . '/includes/site-header.php';
?>

<section class="page-intro split-onview">
    <div class="wrap">
        <p class="eyebrow"><span>( 05 )</span><span class="rule" aria-hidden="true"></span>Land Owner</p>
        <h1><span data-split>Your land,</span> <span class="accent" data-split>our craft.</span></h1>
        <p class="lead reveal"><?= e($settings['landowner_intro'] ?? 'Partner with Suvastu to develop your land into a landmark property.') ?></p>
    </div>
</section>

<section class="section-tight" style="padding-top:0">
    <div class="wrap contact-grid" style="padding-bottom:96px">
        <div class="contact-info-col">
            <div class="reveal">
                <p class="eyebrow" style="color:var(--primary)">How it works</p>
                <ol class="process-list" style="margin-top:24px">
                    <li><span class="step-n">1.</span><div><h3>Submit your land details</h3><p>Location, size and a Google Maps link using the form.</p></div></li>
                    <li><span class="step-n">2.</span><div><h3>We review</h3><p>Our team verifies the details and feasibility.</p></div></li>
                    <li><span class="step-n">3.</span><div><h3>We contact you</h3><p>To discuss partnership terms and next steps.</p></div></li>
                    <li><span class="step-n">4.</span><div><h3>Project planning</h3><p>Begins once terms are agreed.</p></div></li>
                </ol>
            </div>
            <div class="notice reveal">Your information is stored securely and used only to respond to your enquiry.</div>
        </div>
        <div class="contact-form-col">
            <form id="landownerForm" class="enquiry-form" novalidate>
                <div class="fields two">
                    <div class="field">
                        <input type="text" id="fName" name="name" required maxlength="120" autocomplete="name" placeholder=" ">
                        <label for="fName">Your Name *</label>
                    </div>
                    <div class="field">
                        <input type="tel" id="fPhone" name="phone" required maxlength="40" autocomplete="tel" placeholder=" ">
                        <label for="fPhone">Phone Number *</label>
                    </div>
                </div>
                <div class="fields">
                    <div class="field">
                        <input type="email" id="fEmail" name="email" required maxlength="190" autocomplete="email" placeholder=" ">
                        <label for="fEmail">Your Email *</label>
                    </div>
                </div>
                <div class="fields">
                    <div class="field">
                        <input type="text" id="fLocation" name="location_name" required maxlength="190" placeholder=" ">
                        <label for="fLocation">Location Name *</label>
                    </div>
                </div>
                <div class="fields two">
                    <div class="field">
                        <input type="number" id="fSize" name="land_size" required min="0.01" step="0.01" placeholder=" ">
                        <label for="fSize">Land Size *</label>
                    </div>
                    <div class="field">
                        <select id="fUnit" name="land_unit" required>
                            <option value="">Select unit…</option>
                            <option value="katha">Katha</option>
                            <option value="bigha">Bigha</option>
                            <option value="square_feet">Square Feet</option>
                        </select>
                        <label for="fUnit">Unit *</label>
                    </div>
                </div>
                <div class="fields">
                    <div class="field">
                        <input type="text" id="fMap" name="map_location" maxlength="500" placeholder=" ">
                        <label for="fMap">Google Maps Location (optional)</label>
                    </div>
                </div>
                <div class="fields">
                    <div class="field">
                        <select id="fOwner" name="ownership_type" required>
                            <option value="">Ownership type…</option>
                            <option value="owner">Land Owner</option>
                            <option value="on_behalf">On Behalf of Land Owner</option>
                        </select>
                        <label for="fOwner">Ownership Type *</label>
                    </div>
                </div>
                <div class="fields">
                    <div class="field">
                        <textarea id="fMessage" name="message" rows="3" maxlength="2000" placeholder=" "></textarea>
                        <label for="fMessage">Additional Message</label>
                    </div>
                </div>
                <div class="hp-field" aria-hidden="true">
                    <label for="fWebsite">Website</label>
                    <input type="text" id="fWebsite" name="website" tabindex="-1" autocomplete="off">
                </div>
                <button type="submit" class="btn btn-block" id="landownerSubmit" style="margin-top:16px">
                    <span>Submit Land Information</span><span aria-hidden="true">&rarr;</span>
                </button>
                <div id="landownerStatus" role="status" aria-live="polite"></div>
            </form>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/site-footer.php'; ?>
