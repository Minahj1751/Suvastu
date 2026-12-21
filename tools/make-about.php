<?php
// Generate public/about.html from studio.html (reuses inlined CSS/JS shell),
// swapping title/meta/body page id, the <main> content, and dropping the
// studio-specific script block.
$root = dirname(__DIR__);
$public = $root . '/public';

$html = file_get_contents($public . '/studio.html');
if ($html === false) { fwrite(STDERR, "studio.html not found\n"); exit(1); }

$html = str_replace('<title>Suvastu Real Estate</title>', '<title>About Us — Suvastu Real Estate</title>', $html);
$html = str_replace(
    'content="Suvastu Real Estate Ltd. has shaped modern, functional and valuable addresses across Dhaka since 1994." data-setting="meta_description_home"',
    'content="Learn about Suvastu Real Estate — three decades of building Dhaka, our leadership, principles and approach."',
    $html
);
$html = str_replace('<body data-page="studio">', '<body data-page="about">', $html);

$main = <<<'HTML'
<main id="main">
    <section class="page-intro split-onview">
        <div class="wrap">
            <p class="eyebrow"><span>( 05 )</span><span class="rule" aria-hidden="true"></span>About us</p>
            <h1><span data-split>Three decades of</span> <span class="accent" data-split>keeping promises.</span></h1>
            <p class="lead reveal">Suvastu Real Estate Ltd. was founded in <span data-setting="founded_year">1994</span> with a simple conviction — that a well-made building is a long-term promise to the people who live in it and the street it stands on.</p>
        </div>
    </section>

    <!-- ============ MD MESSAGE ============ -->
    <section class="section" style="padding-top:0">
        <div class="wrap">
            <div class="about-md">
                <div class="md-media reveal">
                    <img id="mdPhoto" src="assets/img/md.jpg" alt="Managing Director — Suvastu Real Estate" loading="lazy"
                         onerror="this.style.display='none';document.getElementById('mdFallback').classList.add('on')">
                    <div class="md-fallback" id="mdFallback"><img src="assets/img/suvastu_logo.webp" alt="Suvastu Real Estate"></div>
                </div>
                <div class="md-copy">
                    <p class="eyebrow reveal" style="color:var(--primary)">Leadership</p>
                    <h2 class="reveal d1">A word from our <em style="font-style:italic">Managing Director</em></h2>
                    <p class="reveal d2 md-message" data-setting-html="about_md_message">We do not just build buildings — we build addresses that become part of people's lives.</p>
                    <p class="md-sign reveal d3">
                        <strong data-setting="about_md_name">Managing Director</strong>
                        <span data-setting="about_md_designation">Suvastu Real Estate Ltd.</span>
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- ============ PRINCIPLES CARDS ============ -->
    <section class="section section-alt">
        <div class="wrap">
            <p class="eyebrow reveal" style="color:var(--primary);margin-bottom:28px">What drives us</p>
            <div class="about-cards">
                <article class="about-card reveal">
                    <span class="about-card-n">01</span>
                    <h3>Our story</h3>
                    <p data-setting-html="about_intro">Since 1994, Suvastu Real Estate has shaped modern, functional and valuable addresses across Dhaka.</p>
                </article>
                <article class="about-card reveal d1">
                    <span class="about-card-n">02</span>
                    <h3>What we do</h3>
                    <p data-setting-html="about_what_we_do">From land assembly and feasibility to architecture, approvals and construction, we handle every stage in-house.</p>
                </article>
                <article class="about-card reveal d2">
                    <span class="about-card-n">03</span>
                    <h3>How we build</h3>
                    <p data-setting-html="about_approach">We begin with the ground and end with a handshake — transparent agreements and quality-controlled construction.</p>
                </article>
            </div>
        </div>
    </section>

    <!-- ============ CTA ============ -->
    <section class="section-tight" style="padding-bottom:0">
        <div class="wrap">
            <div class="stats-grid" style="grid-template-columns:1fr">
                <div>
                    <p class="eyebrow" style="color:var(--primary)">Work with us</p>
                    <h2 class="reveal" style="margin-top:16px;font-family:var(--font-serif);font-size:clamp(32px,5vw,52px);line-height:1.05">
                        Have a plot of land?<br><em style="font-style:italic;color:var(--muted-foreground)">Let's talk.</em>
                    </h2>
                    <a class="btn reveal d1" style="margin-top:28px" href="land-owner.html">Partner with us <span aria-hidden="true">&rarr;</span></a>
                </div>
            </div>
        </div>
    </section>
</main>
HTML;

$html = preg_replace('~<main id="main">.*?</main>~s', $main, $html, 1);
// Drop the studio-specific inlined script block
$html = preg_replace('~<script>\s*// Static studio page:.*?</script>~s', '', $html, 1);

file_put_contents($public . '/about.html', $html);
echo "about.html written\n";
