<?php
/** Lead CRM repository — leads, notes, follow-ups. */
final class LeadRepository
{
    public const STATUSES = ['new', 'contacted', 'interested', 'follow_up', 'site_visit', 'negotiation', 'converted', 'lost', 'on_hold'];
    public const SOURCES = ['website', 'contact', 'project_inquiry', 'unit_inquiry', 'career', 'whatsapp', 'manual', 'campaign', 'landowner'];

    public static function statusLabel(string $s): string
    {
        return ['new' => 'New', 'contacted' => 'Contacted', 'interested' => 'Interested',
            'follow_up' => 'Follow-up', 'site_visit' => 'Site Visit Scheduled',
            'negotiation' => 'Negotiation', 'converted' => 'Converted',
            'lost' => 'Lost', 'on_hold' => 'On Hold'][$s] ?? $s;
    }

    public static function create(array $d): int
    {
        return (int)Database::insert(
            'INSERT INTO leads (full_name, phone, email, interest, project_id, project_slug, unit_id,
                message, source, lead_status, assigned_to, utm_source, utm_medium, utm_campaign,
                utm_term, utm_content, landing_page, ip_hash)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$d['full_name'], $d['phone'], $d['email'] ?? null, $d['interest'] ?? null,
             $d['project_id'] ?? null, $d['project_slug'] ?? null, $d['unit_id'] ?? null,
             $d['message'] ?? null, $d['source'] ?? 'website', $d['lead_status'] ?? 'new',
             $d['assigned_to'] ?? null, $d['utm_source'] ?? null, $d['utm_medium'] ?? null,
             $d['utm_campaign'] ?? null, $d['utm_term'] ?? null, $d['utm_content'] ?? null,
             $d['landing_page'] ?? null, $d['ip_hash'] ?? null]
        );
    }

    public static function list(array $f, int $page = 1, int $perPage = 25): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($f['status']) && in_array($f['status'], self::STATUSES, true)) {
            $where[] = 'l.lead_status = ?'; $params[] = $f['status'];
        }
        if (!empty($f['source']) && in_array($f['source'], self::SOURCES, true)) {
            $where[] = 'l.source = ?'; $params[] = $f['source'];
        }
        if (!empty($f['q'])) {
            $where[] = '(l.full_name LIKE ? OR l.phone LIKE ? OR l.email LIKE ?)';
            $like = '%' . $f['q'] . '%';
            array_push($params, $like, $like, $like);
        }
        if (!empty($f['assigned'])) {
            $where[] = 'l.assigned_to = ?'; $params[] = (int)$f['assigned'];
        }
        $w = implode(' AND ', $where);
        $total = (int)(Database::one("SELECT COUNT(*) c FROM leads l WHERE $w", $params)['c'] ?? 0);
        $offset = ($page - 1) * $perPage;
        $rows = Database::all(
            "SELECT l.*, p.name AS project_name, a.name AS assignee_name
             FROM leads l
             LEFT JOIN projects p ON p.id = l.project_id
             LEFT JOIN admins a ON a.id = l.assigned_to
             WHERE $w ORDER BY l.created_at DESC, l.id DESC LIMIT ? OFFSET ?",
            array_merge($params, [$perPage, $offset])
        );
        return ['items' => $rows, 'total' => $total, 'page' => $page, 'per_page' => $perPage];
    }

    public static function find(int $id): ?array
    {
        $l = Database::one(
            'SELECT l.*, p.name AS project_name, a.name AS assignee_name
             FROM leads l
             LEFT JOIN projects p ON p.id = l.project_id
             LEFT JOIN admins a ON a.id = l.assigned_to
             WHERE l.id = ?',
            [$id]
        );
        if (!$l) return null;
        $l['notes'] = Database::all(
            'SELECT n.*, a.name AS admin_name FROM lead_notes n
             LEFT JOIN admins a ON a.id = n.admin_id
             WHERE n.lead_id = ? ORDER BY n.created_at DESC', [$id]);
        $l['followups'] = Database::all(
            'SELECT f.*, a.name AS admin_name FROM lead_followups f
             LEFT JOIN admins a ON a.id = f.admin_id
             WHERE f.lead_id = ? ORDER BY f.followup_at IS NULL, f.followup_at ASC', [$id]);
        return $l;
    }

    public static function updateStatus(int $id, string $status): bool
    {
        if (!in_array($status, self::STATUSES, true)) return false;
        Database::run('UPDATE leads SET lead_status = ? WHERE id = ?', [$status, $id]);
        return true;
    }

    public static function assign(int $id, ?int $adminId): void
    {
        Database::run('UPDATE leads SET assigned_to = ? WHERE id = ?', [$adminId ?: null, $id]);
    }

    public static function addNote(int $leadId, int $adminId, string $note): void
    {
        Database::run('INSERT INTO lead_notes (lead_id, admin_id, note) VALUES (?, ?, ?)', [$leadId, $adminId, $note]);
    }

    public static function addFollowup(int $leadId, int $adminId, ?string $note, ?string $at): void
    {
        Database::run(
            'INSERT INTO lead_followups (lead_id, admin_id, note, followup_at) VALUES (?, ?, ?, ?)',
            [$leadId, $adminId, $note, $at ?: null]
        );
    }

    public static function completeFollowup(int $id): void
    {
        Database::run('UPDATE lead_followups SET done_at = NOW() WHERE id = ?', [$id]);
    }

    public static function stats(): array
    {
        $row = Database::one(
            "SELECT COUNT(*) total,
                    SUM(lead_status = 'new') new_leads,
                    SUM(lead_status IN ('contacted','interested')) in_progress,
                    SUM(lead_status = 'converted') converted,
                    SUM(lead_status = 'lost') lost,
                    SUM(created_at >= CURDATE()) today
             FROM leads"
        ) ?: [];
        return $row;
    }

    /** All leads for CSV export (bounded). */
    public static function allForExport(array $f): array
    {
        [$where, $params] = self::whereClause($f);
        return Database::all(
            "SELECT l.*, p.name AS project_name FROM leads l
             LEFT JOIN projects p ON p.id = l.project_id
             WHERE $where ORDER BY l.created_at DESC LIMIT 10000",
            $params
        );
    }

    private static function whereClause(array $f): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($f['status']) && in_array($f['status'], self::STATUSES, true)) { $where[] = 'l.lead_status = ?'; $params[] = $f['status']; }
        if (!empty($f['source']) && in_array($f['source'], self::SOURCES, true)) { $where[] = 'l.source = ?'; $params[] = $f['source']; }
        if (!empty($f['q'])) {
            $where[] = '(l.full_name LIKE ? OR l.phone LIKE ? OR l.email LIKE ?)';
            $like = '%' . $f['q'] . '%'; array_push($params, $like, $like, $like);
        }
        return [implode(' AND ', $where), $params];
    }
}
