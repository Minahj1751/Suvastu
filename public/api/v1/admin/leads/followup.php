<?php
// POST  /api/v1/admin/leads/followup.php       {lead_id, note?, followup_at?}
// Shares its handler with note.php.
$leadAction = 'followup.php';
require __DIR__ . '/note.php';
