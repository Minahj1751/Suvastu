<?php
final class QueryRepository
{
    public static function create(array $d): int
    {
        return (int)Database::insert(
            'INSERT INTO landowner_queries
                (name, phone, email, location_name, land_size, land_unit, map_location,
                 ownership_type, message, query_status, ip_hash)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, "new", ?)',
            [$d['name'], $d['phone'], $d['email'], $d['location_name'], $d['land_size'],
             $d['land_unit'], $d['map_location'], $d['ownership_type'], $d['message'],
             hash('sha256', client_ip() . Config::get('JWT_SECRET', 'suvastu'))]
        );
    }

    public static function adminList(array $filters, int $page, int $perPage): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['status'])) {
            $where[] = 'query_status = ?'; $params[] = $filters['status'];
        }
        if (!empty($filters['q'])) {
            $where[] = '(name LIKE ? OR phone LIKE ? OR email LIKE ? OR location_name LIKE ?)';
            $like = '%' . $filters['q'] . '%';
            array_push($params, $like, $like, $like, $like);
        }
        $w = implode(' AND ', $where);
        $total = (int)(Database::one("SELECT COUNT(*) c FROM landowner_queries WHERE $w", $params)['c'] ?? 0);
        $offset = ($page - 1) * $perPage;
        $rows = Database::all(
            "SELECT id, name, phone, email, location_name, land_size, land_unit,
                    ownership_type, query_status, created_at
             FROM landowner_queries WHERE $w ORDER BY id DESC LIMIT ? OFFSET ?",
            array_merge($params, [$perPage, $offset])
        );
        return ['items' => $rows, 'total' => $total, 'page' => $page, 'per_page' => $perPage];
    }

    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM landowner_queries WHERE id = ?', [$id]);
    }

    public static function updateStatus(int $id, string $status): bool
    {
        $allowed = ['new', 'contacted', 'in_progress', 'closed'];
        if (!in_array($status, $allowed, true)) return false;
        Database::run('UPDATE landowner_queries SET query_status = ? WHERE id = ?', [$status, $id]);
        return true;
    }

    public static function counts(): array
    {
        return Database::all('SELECT query_status, COUNT(*) c FROM landowner_queries GROUP BY query_status');
    }

    public static function total(): int
    {
        return (int)(Database::one('SELECT COUNT(*) c FROM landowner_queries')['c'] ?? 0);
    }
}
