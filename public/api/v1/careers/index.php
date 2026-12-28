<?php
// GET /api/v1/careers/index.php — public job circulars for the Career page.
// Returns only published, active posts whose deadline has not passed.
define('SUVASTU_NO_SESSION', true);
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

if (request_method() !== 'GET') json_error('Method not allowed.', 405);

if (!CareerRepository::enabled()) {
    json_ok(['enabled' => false, 'jobs' => []]);
}

$jobs = array_map(static function (array $p): array {
    return [
        'id'                      => (int)$p['id'],
        'job_title'               => $p['job_title'],
        'department'              => $p['department'],
        'employment_type'         => $p['employment_type'],
        'location'                => $p['location'],
        'vacancies'               => $p['vacancies'] !== null ? (int)$p['vacancies'] : null,
        'short_description'       => $p['short_description'],
        'full_description'        => $p['full_description'],
        'responsibilities'        => $p['responsibilities'],
        'education_requirements'  => $p['education_requirements'],
        'experience_requirements' => $p['experience_requirements'],
        'additional_requirements' => $p['additional_requirements'],
        'salary'                  => $p['salary'],
        'benefits'                => $p['benefits'],
        'application_deadline'    => $p['application_deadline'],
        'published_at'            => $p['created_at'],
        'is_open'                 => true,
    ];
}, CareerRepository::publicList());

json_ok(['enabled' => true, 'jobs' => $jobs]);
