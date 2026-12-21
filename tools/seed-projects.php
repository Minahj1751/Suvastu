<?php
/** Seed the 9 showcase projects from the approved Next.js design into the DB.
 *  Idempotent: skips slugs that already exist. CLI only.
 *  Usage: php tools/seed-projects.php */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only.'); }
require_once dirname(__DIR__) . '/app/bootstrap.php';

$admin = Database::one("SELECT id FROM admins ORDER BY id LIMIT 1");
$adminId = $admin ? (int)$admin['id'] : null;

$projects = [
    ['akber-center', 'Akber Center', 'Dhanmondi', 'commercial', 'ongoing', 'assets/img/akber-center.webp',
     'Maximum exposure. Maximum opportunity.',
     'A modern commercial destination in the heart of a high-traffic business zone, designed to offer maximum visibility, smart layouts and strong investment potential for growing brands.', '2,498 SFT office space'],
    ['aminul-palace', 'Aminul Palace', 'Jolshiri Abashan', 'residential', 'ongoing', 'assets/img/aminul-palace.webp',
     'A peaceful address in a green paradise.',
     'Generous terraces, planted balconies and a calm, landscaped arrival — a residence that opens itself to the trees and light of Jolshiri.', null],
    ['bashanto-bilash', 'Bashanto Bilash', 'New Eskaton', 'residential_commercial', 'ongoing', 'assets/img/bashanto-bilash.webp',
     'Where every brick tells a story.',
     'A mixed-use tower rising over New Eskaton, pairing a commercial podium with homes framed by deep, shaded balconies.', '1,816 / 1,863 / 1,865 SFT'],
    ['skyline-avenue', 'Skyline Avenue', 'Gulshan', 'commercial', 'ongoing', 'assets/img/skyline-avenue.webp',
     'The ultimate business address in Gulshan.',
     'A 32-storied commercial building on Gulshan Avenue with flexible office spaces and extensive basement parking.', null, 32],
    ['khadiza-villa', 'Khadiza Villa', 'Mohakhali DOHS', 'residential', 'ongoing', 'assets/img/khadiza-villa.png',
     'Quiet living, close to everything.',
     'A measured residential building in the leafy grid of Mohakhali DOHS, planned around light, privacy and cross-ventilation.', null],
    ['mir-house', 'Mir House', 'Bashundhara', 'residential', 'ongoing', 'assets/img/mir-house.png',
     'Redefining your standard of living.',
     'Clean lines and generous glazing in Bashundhara — homes that feel open, bright and made for the way families live today.', null],
    ['mona-panorama', 'Mona Panorama', 'Bashundhara', 'residential', 'ongoing', 'assets/img/mona-panorama.png',
     'A wider view of home.',
     'Corner living rooms and wraparound balconies frame long views across Bashundhara, from morning light to evening glow.', null],
    ['tripty-nir', 'Tripty Nir', 'Lalmatia', 'residential', 'ongoing', 'assets/img/tripty-nir.png',
     'A nest in the heart of Lalmatia.',
     'Brick, shade and greenery come together in a boutique residence tuned to the scale and character of old Lalmatia.', null],
    ['zafar-garden', 'Zafar Garden', 'Bashundhara', 'residential', 'ongoing', 'assets/img/zafar-garden.png',
     'Life among terraces and trees.',
     'Stacked garden terraces give every home a piece of open sky — a green, breathing address in Bashundhara.', null],
];

$inserted = 0; $skipped = 0;
foreach ($projects as $i => $p) {
    [$slug, $name, $loc, $cat, $status, $img, $tagline, $summary, $sizes, $storeys] = array_pad($p, 10, null);
    if (Database::one('SELECT id FROM projects WHERE slug = ?', [$slug])) { $skipped++; echo "skip $slug (exists)\n"; continue; }

    $cols = 'name, slug, category, status, location_name, short_description, description, cover_image, is_published, created_by';
    $vals = [$name, $slug, $cat, $status, $loc, $tagline, $summary, $img, 1, $adminId];
    // Optional columns if upgrade ran
    try {
        Database::insert(
            "INSERT INTO projects ($cols, tagline, unit_sizes, storeys, is_featured, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            array_merge($vals, [$tagline, $sizes, $storeys, $i === 0 ? 1 : 0, $i])
        );
    } catch (Throwable $e) {
        Database::insert(
            "INSERT INTO projects ($cols) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            $vals
        );
    }
    $inserted++;
    echo "added $slug\n";
}
echo "Done: $inserted inserted, $skipped skipped.\n";
