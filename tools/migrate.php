<?php
/** Run DB migrations (CLI only): applies schema.sql on fresh installs, then
 *  applies database/migrations/upgrade-*.sql files. Idempotent: existing tables are kept,
 *  duplicate-column ALTERs are skipped. Never deletes data. */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only.'); }
require_once dirname(__DIR__) . '/app/bootstrap.php';

$pdo = Database::pdo();

function applySqlFile(string $file): void
{
    global $pdo;
    $sql = file_get_contents($file);
    if ($sql === false) { fwrite(STDERR, "not found: $file\n"); return; }
    // Strip comments BEFORE splitting on ';' — a semicolon inside a comment
    // must not cut a statement in half.
    $sql = (string)preg_replace('#/\*.*?\*/#s', '', $sql);
    $sql = (string)preg_replace('/^\s*--[^\n]*(\n|$)/m', '', $sql);
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
        // Skip pure-comment chunks
        $code = preg_replace('/^--.*$/m', '', $stmt);
        if (trim($code) === '') continue;
        try {
            $pdo->exec($stmt);
        } catch (PDOException $e) {
            // 1050 table exists / 1060 duplicate column / 1061 duplicate key — safe to skip
            if (in_array($e->errorInfo[1] ?? 0, [1050, 1060, 1061], true)) {
                echo "  skip (exists): " . substr(preg_replace('/\s+/', ' ', $stmt), 0, 70) . "\n";
                continue;
            }
            fwrite(STDERR, "ERROR in $file: " . $e->getMessage() . "\n$stmt: " . substr($stmt, 0, 120) . "\n");
        }
    }
    echo "Applied: " . basename($file) . "\n";
}

// Fresh install: base schema first
if (!Database::one("SHOW TABLES LIKE 'admins'")) {
    applySqlFile(SUVASTU_ROOT . '/database/schema.sql');
} else {
    echo "Base schema already present.\n";
}

// Versioned upgrades (alphabetical)
foreach (glob(SUVASTU_ROOT . '/database/migrations/upgrade-*.sql') ?: [] as $f) {
    applySqlFile($f);
}

echo "Migrations complete.\n";
