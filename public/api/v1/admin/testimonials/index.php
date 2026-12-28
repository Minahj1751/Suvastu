<?php
// GET  /api/v1/admin/testimonials?q=&status=&active=   — list all testimonials
// POST /api/v1/admin/testimonials                     — create (multipart: fields + optional photo)
require_once dirname(__DIR__, 5) . '/app/bootstrap.php';

$admin = Auth::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_SUPER]);
$method = request_method();

if ($method === 'GET') {
    $f = [
        'q'      => Validators::str($_GET['q'] ?? null, 120),
        'status' => Validators::in($_GET['status'] ?? null, TestimonialRepository::STATUSES),
        'active' => $_GET['active'] ?? null,
    ];
    json_ok([
        'testimonials' => TestimonialRepository::adminList($f),
        'statuses'     => TestimonialRepository::STATUSES,
    ]);
}

if ($method === 'POST') {
    Csrf::verifyApiOrFail();
    reject_oversized_upload();
    [$data, $errors] = TestimonialInput::validate(request_input());
    if ($errors) json_error('Validation failed.', 422, $errors);

    $photoPath = null;
    if (!empty($_FILES['photo']) && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $up = UploadService::storeImage($_FILES['photo'], 'testimonials');
        if (!$up['ok']) json_error($up['error'], 422, ['photo' => $up['error']]);
        $photoPath = $up['path'];
    }

    $id = TestimonialRepository::create($data, $photoPath, (int)$admin['id']);
    AuditService::log('testimonial_created', 'testimonial', $id, ['name' => $data['client_name']]);
    json_ok(['id' => $id], 'Testimonial created.', 201);
}

json_error('Method not allowed.', 405);
