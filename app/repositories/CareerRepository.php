<?php
/** Career page settings, job circulars (career_posts) and job applications. */
final class CareerRepository
{
    public const EMPLOYMENT_TYPES = ['full_time', 'part_time', 'contractual', 'internship', 'temporary'];
    public const STATUSES = ['draft', 'published', 'expired'];
    public const APP_STATUSES = ['new', 'under_review', 'shortlisted', 'rejected', 'hired'];
    public const EMAIL_STATUSES = ['pending', 'sent', 'failed'];

    private const LONG_FIELDS = [
        'full_description', 'responsibilities', 'education_requirements',
        'experience_requirements', 'additional_requirements', 'benefits',
    ];

    /* ---------------- Career page switch ---------------- */

    public static function enabled(): bool
    {
        try {
            $row = Database::one('SELECT is_enabled FROM career_settings WHERE id = 1');
            return $row ? (int)$row['is_enabled'] === 1 : true;
        } catch (Throwable $e) {
            return true; // table missing (migration not run yet): keep the page reachable
        }
    }

    public static function setEnabled(bool $on, int $adminId): void
    {
        Database::run(
            'INSERT INTO career_settings (id, is_enabled, updated_by) VALUES (1, ?, ?)
             ON DUPLICATE KEY UPDATE is_enabled = VALUES(is_enabled), updated_by = VALUES(updated_by)',
            [$on ? 1 : 0, $adminId]
        );
    }

    /* ---------------- Expiration ---------------- */

    /** Flip published posts whose deadline has passed to 'expired'. Cheap; safe to call often. */
    public static function expireOverdue(): void
    {
        Database::run(
            "UPDATE career_posts SET publication_status = 'expired'
             WHERE publication_status = 'published' AND application_deadline < CURDATE()"
        );
    }

    /** Effective status for display: draft | published | inactive | expired. */
    public static function displayStatus(array $p): string
    {
        if ($p['publication_status'] === 'draft') return 'draft';
        if ($p['publication_status'] === 'expired'
            || ($p['publication_status'] === 'published' && $p['application_deadline'] < date('Y-m-d'))) {
            return 'expired';
        }
        return !empty($p['is_active']) ? 'published' : 'inactive';
    }

    /* ---------------- Public side ---------------- */

    /** Jobs visible on /career: published, active, deadline not passed. */
    public static function publicList(): array
    {
        self::expireOverdue();
        return Database::all(
            "SELECT * FROM career_posts
             WHERE publication_status = 'published' AND is_active = 1 AND application_deadline >= CURDATE()
             ORDER BY application_deadline ASC, created_at DESC"
        );
    }

    /** One post for the public detail modal; null when not publicly visible. */
    public static function findPublic(int $id): ?array
    {
        self::expireOverdue();
        return Database::one(
            "SELECT * FROM career_posts
             WHERE id = ? AND publication_status = 'published' AND is_active = 1 AND application_deadline >= CURDATE()",
            [$id]
        );
    }

    /* ---------------- Admin: posts ---------------- */

    public static function adminList(array $f, int $page = 1, int $perPage = 20): array
    {
        self::expireOverdue();
        $where = [];
        $params = [];
        if (!empty($f['q'])) {
            $where[] = '(job_title LIKE ? OR department LIKE ? OR location LIKE ? OR application_email LIKE ?)';
            $like = '%' . $f['q'] . '%';
            array_push($params, $like, $like, $like, $like);
        }
        if (!empty($f['status']) && in_array($f['status'], ['draft', 'published', 'expired', 'inactive'], true)) {
            if ($f['status'] === 'inactive') {
                $where[] = "publication_status <> 'draft' AND is_active = 0";
            } elseif ($f['status'] === 'expired') {
                $where[] = "(publication_status = 'expired' OR (publication_status = 'published' AND application_deadline < CURDATE()))";
            } else {
                $where[] = 'publication_status = ? AND is_active = 1';
                $params[] = $f['status'];
            }
        }
        if (!empty($f['department'])) {
            $where[] = 'department = ?';
            $params[] = $f['department'];
        }
        $sql = 'FROM career_posts' . ($where ? ' WHERE ' . implode(' AND ', $where) : '');
        $total = (int)(Database::one('SELECT COUNT(*) c ' . $sql, $params)['c'] ?? 0);
        $rows = Database::all(
            'SELECT career_posts.*, (SELECT COUNT(*) FROM job_applications ja WHERE ja.career_post_id = career_posts.id) AS app_count ' . $sql . ' ORDER BY created_at DESC LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage),
            $params
        );
        return ['items' => $rows, 'total' => $total, 'page' => $page, 'per_page' => $perPage];
    }

    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM career_posts WHERE id = ?', [$id]);
    }

    public static function departments(): array
    {
        return array_column(Database::all(
            "SELECT DISTINCT department FROM career_posts WHERE department IS NOT NULL AND department <> '' ORDER BY department"
        ), 'department');
    }

    public static function create(array $d, int $adminId): string
    {
        return Database::insert(
            'INSERT INTO career_posts
             (job_title, department, employment_type, location, vacancies, short_description,
              full_description, responsibilities, education_requirements, experience_requirements,
              additional_requirements, salary, benefits, application_email, application_deadline,
              publication_status, is_active, created_by)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
            [
                $d['job_title'], $d['department'], $d['employment_type'], $d['location'], $d['vacancies'],
                $d['short_description'], $d['full_description'], $d['responsibilities'],
                $d['education_requirements'], $d['experience_requirements'], $d['additional_requirements'],
                $d['salary'], $d['benefits'], $d['application_email'], $d['application_deadline'],
                $d['publication_status'], $d['is_active'], $adminId,
            ]
        );
    }

    public static function update(int $id, array $d): void
    {
        Database::run(
            'UPDATE career_posts SET
                job_title=?, department=?, employment_type=?, location=?, vacancies=?, short_description=?,
                full_description=?, responsibilities=?, education_requirements=?, experience_requirements=?,
                additional_requirements=?, salary=?, benefits=?, application_email=?, application_deadline=?,
                publication_status=?, is_active=?
             WHERE id=?',
            [
                $d['job_title'], $d['department'], $d['employment_type'], $d['location'], $d['vacancies'],
                $d['short_description'], $d['full_description'], $d['responsibilities'],
                $d['education_requirements'], $d['experience_requirements'], $d['additional_requirements'],
                $d['salary'], $d['benefits'], $d['application_email'], $d['application_deadline'],
                $d['publication_status'], $d['is_active'], $id,
            ]
        );
    }

    /** Delete a post and every CV file its applications point to. */
    public static function delete(int $id): void
    {
        $paths = array_filter(array_column(
            Database::all('SELECT cv_storage_path FROM job_applications WHERE career_post_id = ?', [$id]),
            'cv_storage_path'
        ));
        Database::run('DELETE FROM career_posts WHERE id = ?', [$id]); // applications cascade
        foreach ($paths as $p) {
            $real = UploadService::resolve((string)$p);
            if ($real) @unlink($real);
        }
    }

    /** Sanitize the HTML long-form fields of a validated post array. */
    public static function sanitize(array $d): array
    {
        foreach (self::LONG_FIELDS as $f) {
            if (isset($d[$f])) $d[$f] = HtmlSanitizer::clean((string)$d[$f]);
        }
        return $d;
    }

    /* ---------------- Admin: applications ---------------- */

    public static function createApplication(int $postId, string $name, string $email, string $cvPath, string $cvName): string
    {
        return Database::insert(
            'INSERT INTO job_applications
             (career_post_id, candidate_name, candidate_email, cv_file_name, cv_storage_path,
              application_status, email_delivery_status)
             VALUES (?,?,?,?,?,\'new\',\'pending\')',
            [$postId, $name, $email, $cvName, $cvPath]
        );
    }

    /**
     * Filtered application query shared by the list and ZIP downloads.
     * @return array{where:string,params:array}
     */
    public static function applicationWhere(array $f): array
    {
        $where = [];
        $params = [];
        if (!empty($f['post_id'])) { $where[] = 'a.career_post_id = ?'; $params[] = (int)$f['post_id']; }
        if (!empty($f['status']) && in_array($f['status'], self::APP_STATUSES, true)) {
            $where[] = 'a.application_status = ?'; $params[] = $f['status'];
        }
        if (!empty($f['email_status']) && in_array($f['email_status'], self::EMAIL_STATUSES, true)) {
            $where[] = 'a.email_delivery_status = ?'; $params[] = $f['email_status'];
        }
        if (!empty($f['from'])) { $where[] = 'a.created_at >= ?'; $params[] = $f['from'] . ' 00:00:00'; }
        if (!empty($f['to']))   { $where[] = 'a.created_at <= ?'; $params[] = $f['to'] . ' 23:59:59'; }
        if (!empty($f['q'])) {
            $where[] = '(a.candidate_name LIKE ? OR a.candidate_email LIKE ?)';
            $like = '%' . $f['q'] . '%';
            array_push($params, $like, $like);
        }
        return ['where' => $where ? 'WHERE ' . implode(' AND ', $where) : '', 'params' => $params];
    }

    private static function appSelect(): string
    {
        return 'SELECT a.*, p.job_title, p.application_email
                FROM job_applications a
                LEFT JOIN career_posts p ON p.id = a.career_post_id ';
    }

    public static function applicationList(array $f, int $page = 1, int $perPage = 20): array
    {
        $w = self::applicationWhere($f);
        $total = (int)(Database::one('SELECT COUNT(*) c ' . self::appSelect() . $w['where'], $w['params'])['c'] ?? 0);
        $rows = Database::all(
            self::appSelect() . $w['where'] . ' ORDER BY a.created_at DESC LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage),
            $w['params']
        );
        return ['items' => $rows, 'total' => $total, 'page' => $page, 'per_page' => $perPage];
    }

    public static function findApplication(int $id): ?array
    {
        return Database::one(self::appSelect() . 'WHERE a.id = ?', [$id]);
    }

    /** Applications matching filters and/or an explicit id list (for ZIP downloads). */
    public static function applicationsForDownload(array $f, array $ids = []): array
    {
        $w = self::applicationWhere($f);
        if ($ids) {
            $in = implode(',', array_map('intval', $ids));
            $w['where'] .= ($w['where'] ? ' AND ' : 'WHERE ') . "a.id IN ($in)";
        }
        return Database::all(self::appSelect() . $w['where'] . ' ORDER BY a.created_at DESC LIMIT 500', $w['params']);
    }

    public static function updateApplicationStatus(int $id, string $status): void
    {
        Database::run('UPDATE job_applications SET application_status = ? WHERE id = ?', [$status, $id]);
    }

    public static function markEmailSent(int $id): void
    {
        Database::run(
            "UPDATE job_applications SET email_delivery_status = 'sent', email_sent_at = NOW(), email_last_error = NULL WHERE id = ?",
            [$id]
        );
    }

    public static function markEmailFailed(int $id, string $error): void
    {
        Database::run(
            "UPDATE job_applications SET email_delivery_status = 'failed', email_last_error = ? WHERE id = ?",
            [mb_substr($error, 0, 500), $id]
        );
    }

    public static function stats(): array
    {
        $row = Database::one(
            "SELECT COUNT(*) total,
                    SUM(application_status = 'new') new_count,
                    SUM(email_delivery_status = 'failed') failed_emails
             FROM job_applications"
        ) ?: ['total' => 0, 'new_count' => 0, 'failed_emails' => 0];
        $posts = Database::one(
            "SELECT COUNT(*) total,
                    SUM(publication_status = 'published' AND is_active = 1 AND application_deadline >= CURDATE()) open_count
             FROM career_posts"
        ) ?: ['total' => 0, 'open_count' => 0];
        return [
            'applications' => (int)$row['total'],
            'new_applications' => (int)$row['new_count'],
            'failed_emails' => (int)$row['failed_emails'],
            'posts' => (int)$posts['total'],
            'open_posts' => (int)$posts['open_count'],
        ];
    }

    /** Resolve a stored CV path to an absolute file path (blocks traversal). */
    public static function cvPath(array $app): ?string
    {
        $rel = (string)($app['cv_storage_path'] ?? '');
        if ($rel === '') return null;
        return UploadService::resolve($rel);
    }
}
