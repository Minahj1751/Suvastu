<?php
// GET|PATCH|DELETE /api/v1/admin/testimonials/item.php?id=123
// POST is accepted for full updates because PHP only parses multipart bodies on POST.
// PATCH accepts quick updates ({status} / {is_active} / {display_order}).
require_once dirname(__DIR__, 5) . '/app/bootstrap.php';

$admin = Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER]);
$method = request_method();
$id = (int)($_GET['id'] ?? input('id', 0));
if ($id <= 0) json_error('Testimonial id is required.', 422);

$existing = TestimonialRepository::find($id);
if (!$existing) json_error('Testimonial not found.', 404);

if ($method === 'GET') {
    json_ok(['testimonial' => $existing]);
}

if ($method === 'DELETE') {
    Csrf::verifyApiOrFail();
    TestimonialRepository::delete($id);
    AuditService::log('testimonial_deleted', 'testimonial', $id, ['name' => $existing['client_name']]);
    json_ok([], 'Testimonial deleted.');
}

if ($method === 'PATCH') {
    Csrf::verifyApiOrFail();
    $in = request_input();
    $quick = array_intersect_key($in, array_flip(['status', 'is_active', 'display_order']));
    if ($quick !== [] && !isset($in['client_name']) && !isset($in['review_text'])) {
        TestimonialRepository::quickUpdate($id, $quick);
        AuditService::log('testimonial_updated', 'testimonial', $id, ['quick' => $quick]);
        json_ok(['id' => $id], 'Testimonial updated.');
    }
}

if ($method === 'POST' || $method === 'PUT' || $method === 'PATCH') {
    Csrf::verifyApiOrFail();
    reject_oversized_upload();
    [$data, $errors] = TestimonialInput::validate(request_input());
    if ($errors) json_error('Validation failed.', 422, $errors);

    $photoPath = null;
    $removePhoto = !empty(input('remove_photo'));
    if (!empty($_FILES['photo']) && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $up = UploadService::storeImage($_FILES['photo'], 'testimonials');
        if (!$up['ok']) json_error($up['error'], 422, ['photo' => $up['error']]);
        $photoPath = $up['path'];
    }

    TestimonialRepository::update($id, $data, $photoPath, $removePhoto);
    // Remove the replaced file only after the new one is safely stored.
    if ($photoPath !== null && !empty($existing['client_photo'])) {
        UploadService::delete((string)$existing['client_photo']);
    } elseif ($removePhoto && !empty($existing['client_photo'])) {
        UploadService::delete((string)$existing['client_photo']);
    }

    AuditService::log('testimonial_updated', 'testimonial', $id, ['name' => $data['client_name']]);
    json_ok(['id' => $id], 'Testimonial updated.');
}

json_error('Method not allowed.', 405);
