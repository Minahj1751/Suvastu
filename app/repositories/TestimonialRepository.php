<?php
/** Client testimonials: public listing + admin CRUD. */
final class TestimonialRepository
{
    public const STATUSES = ['draft', 'published'];

    /* ---------------- Public ---------------- */

    /** Published + active testimonials for the homepage carousel. */
    public static function publicList(): array
    {
        return array_map([self::class, 'withUrls'], Database::all(
            "SELECT t.*, p.name AS project_name
             FROM testimonials t
             LEFT JOIN projects p ON p.id = t.project_id
             WHERE t.status = 'published' AND t.is_active = 1
             ORDER BY t.display_order ASC, t.id ASC
             LIMIT 50"
        ));
    }

    /* ---------------- Admin ---------------- */

    public static function adminList(array $f): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($f['q'])) {
            $where[] = '(t.client_name LIKE ? OR t.client_designation LIKE ? OR t.review_text LIKE ?)';
            $like = '%' . $f['q'] . '%';
            array_push($params, $like, $like, $like);
        }
        if (!empty($f['status']) && in_array($f['status'], self::STATUSES, true)) {
            $where[] = 't.status = ?';
            $params[] = $f['status'];
        }
        if (!empty($f['active']) && in_array($f['active'], ['0', '1'], true)) {
            $where[] = 't.is_active = ?';
            $params[] = (int)$f['active'];
        }
        $rows = Database::all(
            'SELECT t.*, p.name AS project_name
             FROM testimonials t
             LEFT JOIN projects p ON p.id = t.project_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY t.display_order ASC, t.id DESC
             LIMIT 300',
            $params
        );
        return array_map([self::class, 'withUrls'], $rows);
    }

    public static function find(int $id): ?array
    {
        $t = Database::one(
            'SELECT t.*, p.name AS project_name FROM testimonials t
             LEFT JOIN projects p ON p.id = t.project_id WHERE t.id = ?',
            [$id]
        );
        return $t ? self::withUrls($t) : null;
    }

    public static function create(array $d, ?string $photoPath, int $adminId): int
    {
        return (int)Database::insert(
            'INSERT INTO testimonials
             (client_name, client_designation, client_photo, project_id, review_text,
              rating, review_date, display_order, status, is_active, created_by)
             VALUES (?,?,?,?,?,?,?,?,?,?,?)',
            [$d['client_name'], $d['client_designation'], $photoPath, $d['project_id'],
             $d['review_text'], $d['rating'], $d['review_date'], $d['display_order'],
             $d['status'], $d['is_active'], $adminId]
        );
    }

    /** @param string|null $photoPath new photo path, or 'keep' marker handled by caller */
    public static function update(int $id, array $d, ?string $photoPath, bool $removePhoto): void
    {
        $sets = 'client_name=?, client_designation=?, project_id=?, review_text=?, rating=?, review_date=?, display_order=?, status=?, is_active=?';
        $params = [$d['client_name'], $d['client_designation'], $d['project_id'], $d['review_text'],
                   $d['rating'], $d['review_date'], $d['display_order'], $d['status'], $d['is_active']];
        if ($photoPath !== null) { $sets .= ', client_photo=?'; $params[] = $photoPath; }
        elseif ($removePhoto) { $sets .= ', client_photo=NULL'; }
        $params[] = $id;
        Database::run("UPDATE testimonials SET $sets WHERE id = ?", $params);
    }

    public static function delete(int $id): void
    {
        $t = Database::one('SELECT client_photo FROM testimonials WHERE id = ?', [$id]);
        Database::run('DELETE FROM testimonials WHERE id = ?', [$id]);
        if ($t && !empty($t['client_photo'])) UploadService::delete((string)$t['client_photo']);
    }

    /** Quick status/active/order updates from the list. */
    public static function quickUpdate(int $id, array $fields): void
    {
        $allowed = ['status' => self::STATUSES, 'is_active' => null, 'display_order' => null];
        $sets = [];
        $params = [];
        foreach ($fields as $k => $v) {
            if (!array_key_exists($k, $allowed)) continue;
            if ($k === 'status') {
                $v = Validators::in($v, self::STATUSES);
                if (!$v) continue;
            } elseif ($k === 'is_active') {
                $v = in_array($v, [1, '1', true, 'true', 'on'], true) ? 1 : 0;
            } else {
                $v = (int)$v;
            }
            $sets[] = "$k = ?";
            $params[] = $v;
        }
        if (!$sets) return;
        $params[] = $id;
        Database::run('UPDATE testimonials SET ' . implode(', ', $sets) . ' WHERE id = ?', $params);
    }

    /* ---------------- Helpers ---------------- */

    /** Attach public URLs for photos (480w WebP variant when available). */
    private static function withUrls(array $t): array
    {
        $t['photo_url'] = !empty($t['client_photo']) ? ImageService::url($t['client_photo'], 480) : null;
        $t['photo_path'] = $t['client_photo'] ?? null;
        return $t;
    }

    public static function sanitize(array $d): array
    {
        $d['client_name'] = Validators::str($d['client_name'] ?? null, 120);
        $d['client_designation'] = Validators::str($d['client_designation'] ?? null, 160);
        $pid = (int)($d['project_id'] ?? 0);
        $d['project_id'] = $pid > 0 ? $pid : null;
        $d['review_text'] = Validators::text($d['review_text'] ?? null, 5000);
        $d['rating'] = max(1, min(5, (int)($d['rating'] ?? 5)));
        $rd = Validators::str($d['review_date'] ?? null, 10);
        $d['review_date'] = ($rd && preg_match('/^\d{4}-\d{2}-\d{2}$/', $rd)) ? $rd : null;
        $d['display_order'] = (int)($d['display_order'] ?? 0);
        $d['status'] = in_array($d['status'] ?? '', self::STATUSES, true) ? $d['status'] : 'draft';
        $d['is_active'] = !empty($d['is_active']) ? 1 : 0;
        return $d;
    }
}
