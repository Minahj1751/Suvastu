<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
$settings = SettingsRepository::all();
$pageTitle = 'Projects';
$pageDescription = 'Ongoing residential and commercial projects by Suvastu across Gulshan, Dhanmondi, Bashundhara and more.';

// Filters (GET, server-rendered)
$categoryMap = ['' => 'All', 'residential' => 'Residential', 'commercial' => 'Commercial', 'residential_commercial' => 'Mixed use'];
$statusMap = ['' => 'All statuses', 'ongoing' => 'Ongoing', 'upcoming' => 'Upcoming', 'completed' => 'Completed'];
$category = $_GET['category'] ?? '';
$status = $_GET['status'] ?? '';
$location = trim((string)($_GET['location'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;

$result = ProjectRepository::publicList(
    ['category' => $category, 'status' => $status, 'location' => $location],
    $page, $perPage
);
$projects = $result['items'];
$total = $result['total'];
$pages = max(1, (int)ceil($total / $perPage));
$baseIndex = ($page - 1) * $perPage;

// Counts per type for pill badges
$countRows = Database::all(
    "SELECT category, COUNT(*) c FROM projects WHERE is_published = 1 GROUP BY category"
);
$counts = [];
foreach ($countRows as $r) $counts[$r['category']] = (int)$r['c'];
$totalCount = array_sum($counts);

include __DIR__ . '/includes/site-header.php';
?>

<section class="page-intro split-onview">
    <div class="wrap">
        <p class="eyebrow"><span>( 02 )</span><span class="rule" aria-hidden="true"></span>Projects</p>
        <h1><span data-split>Addresses,</span> <span class="accent" data-split>rising now.</span></h1>
        <p class="lead reveal">Residential and commercial buildings across Dhaka's most considered neighbourhoods<?= $location ? ' — filtered by “' . e($location) . '”' : '' ?>.</p>
    </div>
</section>

<section class="section-tight" style="padding-top:0" aria-label="Project list">
    <div class="wrap">
        <div class="filter-bar">
            <div class="filter-pills" role="group" aria-label="Filter by type">
                <a href="<?= url('projects.php' . ($status || $location ? '?' . http_build_query(array_filter(['status' => $status, 'location' => $location])) : '')) ?>"
                   class="<?= $category === '' ? 'active' : '' ?>">All <sup><?= $totalCount ?></sup></a>
                <?php foreach (['residential' => 'Residential', 'commercial' => 'Commercial', 'residential_commercial' => 'Mixed use'] as $cat => $label): ?>
                <a href="<?= url('projects.php?' . http_build_query(array_filter(['category' => $cat, 'status' => $status, 'location' => $location]))) ?>"
                   class="<?= $category === $cat ? 'active' : '' ?>"><?= e($label) ?> <sup><?= $counts[$cat] ?? 0 ?></sup></a>
                <?php endforeach; ?>
            </div>
            <form class="search-form" method="get" action="<?= url('projects.php') ?>" role="search">
                <?php if ($category): ?><input type="hidden" name="category" value="<?= e($category) ?>"><?php endif; ?>
                <?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
                <input type="search" name="location" value="<?= e($location) ?>" placeholder="Search location…" maxlength="100" aria-label="Search by location">
                <button type="submit" class="btn btn-ghost" style="padding:10px 18px">Search</button>
            </form>
            <p class="filter-count">Showing <?= str_pad((string)$total, 2, '0', STR_PAD_LEFT) ?> projects</p>
        </div>

        <div class="filter-pills" role="group" aria-label="Filter by status" style="margin-bottom:40px">
            <?php foreach ($statusMap as $st => $label): ?>
            <a href="<?= url('projects.php?' . http_build_query(array_filter(['category' => $category, 'status' => $st, 'location' => $location]))) ?>"
               class="<?= $status === $st ? 'active' : '' ?>" style="padding:6px 12px;font-size:.8125rem"><?= e($label) ?></a>
            <?php endforeach; ?>
        </div>

        <?php if ($projects): ?>
        <div class="card-grid cols-3">
            <?php foreach ($projects as $i => $p): $p['_index'] = $baseIndex + $i; include __DIR__ . '/includes/project-card.php'; endforeach; ?>
        </div>
        <?php else: ?>
        <p class="empty-state">No projects found<?= $location ? ' for “' . e($location) . '”' : '' ?>. Try a different search.</p>
        <?php endif; ?>

        <?php if ($pages > 1): ?>
        <nav class="pager" aria-label="Pagination" style="display:flex;gap:8px;justify-content:center;margin-top:64px">
            <?php for ($i = 1; $i <= $pages; $i++): ?>
            <a href="<?= url('projects.php?' . http_build_query(array_filter(['category' => $category, 'status' => $status, 'location' => $location, 'page' => $i > 1 ? $i : null]))) ?>"
               class="btn <?= $i === $page ? 'btn-primary' : 'btn-ghost' ?>" style="padding:10px 16px;min-width:44px;justify-content:center"><?= $i ?></a>
            <?php endfor; ?>
        </nav>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/site-footer.php'; ?>
