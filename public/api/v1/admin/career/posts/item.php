<?php
// GET|PATCH|DELETE /api/v1/admin/career/posts/item.php?id=123
// PATCH accepts partial updates ({publication_status} or {is_active}) or a full
// post payload (merged over the existing row before validation).
require_once dirname(__DIR__, 6) . '/app/bootstrap.php';

$admin = Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER]);
$method = request_method();
$id = (int)($_GET['id'] ?? input('id', 0));
if ($id <= 0) json_error('Post id is required.', 422);

$existing = CareerRepository::find($id);
if (!$existing) json_error('Job post not found.', 404);

if ($method === 'GET') {
    $existing['display_status'] = CareerRepository::displayStatus($existing);
    json_ok(['post' => $existing]);
}

if ($method === 'DELETE') {
    Csrf::verifyApiOrFail();
    CareerRepository::delete($id);
    AuditService::log('career_post_deleted', 'career_post', $id, ['title' => $existing['job_title']]);
    json_ok([], 'Job post deleted.');
}

if ($method === 'PATCH' || $method === 'POST' || $method === 'PUT') {
    Csrf::verifyApiOrFail();
    $in = request_input();

    // Quick actions: only status/active flags changed.
    $quick = array_intersect_key($in, array_flip(['publication_status', 'is_active']));
    $isQuick = $quick !== [] && !isset($in['job_title']);
    if ($isQuick) {
        if (isset($quick['publication_status'])) {
            $st = Validators::in($quick['publication_status'], CareerRepository::STATUSES);
            if (!$st) json_error('Invalid status.', 422);
            // Cannot publish into the past; an expired post needs a new deadline first.
            if ($st === 'published' && $existing['application_deadline'] < date('Y-m-d')) {
                json_error('Extend the application deadline before publishing this post.', 422);
            }
            if ($st === 'expired' && $existing['publication_status'] === 'draft') {
                json_error('Draft posts cannot be marked expired.', 422);
            }
            Database::run('UPDATE career_posts SET publication_status = ? WHERE id = ?', [$st, $id]);
        }
        if (array_key_exists('is_active', $quick)) {
            $active = in_array($quick['is_active'], [1, '1', true, 'true', 'on'], true) ? 1 : 0;
            // Re-enabling is only allowed while the deadline has not passed.
            if ($active === 1 && $existing['publication_status'] === 'published' && $existing['application_deadline'] < date('Y-m-d')) {
                json_error('This post has expired. Extend the deadline first.', 422);
            }
            Database::run('UPDATE career_posts SET is_active = ? WHERE id = ?', [$active, $id]);
        }
        AuditService::log('career_post_updated', 'career_post', $id, ['quick' => $quick]);
        json_ok(['id' => $id], 'Job post updated.');
    }

    [$data, $errors] = CareerInput::validate($in, $existing);
    if ($errors) json_error('Validation failed.', 422, $errors);
    $data = CareerRepository::sanitize($data);
    if ($data['publication_status'] === 'published' && $data['application_deadline'] < date('Y-m-d')) {
        $data['publication_status'] = 'expired';
    }
    CareerRepository::update($id, $data);
    AuditService::log('career_post_updated', 'career_post', $id, ['title' => $data['job_title']]);
    json_ok(['id' => $id], 'Job post updated.');
}

json_error('Method not allowed.', 405);
