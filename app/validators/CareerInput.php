<?php
/** Validation for career post create/update payloads. */
final class CareerInput
{
    /**
     * @return array{0:array,1:array} [normalized data, field errors]
     */
    public static function validate(array $in, ?array $existing = null): array
    {
        $errors = [];
        $d = [];

        $d['job_title'] = Validators::str($in['job_title'] ?? null, 160);
        if (!$d['job_title']) $errors['job_title'] = 'Job title is required.';

        $d['department'] = Validators::str($in['department'] ?? null, 120);
        $d['employment_type'] = Validators::in($in['employment_type'] ?? null, CareerRepository::EMPLOYMENT_TYPES);
        if (!empty($in['employment_type']) && !$d['employment_type']) $errors['employment_type'] = 'Invalid employment type.';
        $d['location'] = Validators::str($in['location'] ?? null, 120);

        $vac = $in['vacancies'] ?? null;
        $d['vacancies'] = ($vac === null || $vac === '') ? null : (ctype_digit((string)$vac) ? (int)$vac : null);
        if ($vac !== null && $vac !== '' && $d['vacancies'] === null) $errors['vacancies'] = 'Vacancies must be a whole number.';

        $d['short_description'] = Validators::str($in['short_description'] ?? null, 500);
        $d['salary'] = Validators::str($in['salary'] ?? null, 190);

        foreach (['full_description', 'responsibilities', 'education_requirements',
                  'experience_requirements', 'additional_requirements', 'benefits'] as $f) {
            $d[$f] = Validators::text($in[$f] ?? null, 60000);
        }

        $d['application_email'] = Validators::email($in['application_email'] ?? null);
        if (!$d['application_email']) $errors['application_email'] = 'A valid application email is required.';

        $deadline = Validators::str($in['application_deadline'] ?? null, 20);
        if (!$deadline || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $deadline) || !strtotime($deadline)) {
            $errors['application_deadline'] = 'A valid application deadline (YYYY-MM-DD) is required.';
            $d['application_deadline'] = $existing['application_deadline'] ?? date('Y-m-d', strtotime('+30 days'));
        } else {
            $d['application_deadline'] = $deadline;
        }

        $status = Validators::in($in['publication_status'] ?? null, CareerRepository::STATUSES);
        if ($status) {
            $d['publication_status'] = $status;
        } else {
            $d['publication_status'] = $existing['publication_status'] ?? 'draft';
        }
        // An expired post stays expired until the admin deliberately republishes it.
        if ($d['publication_status'] === 'published'
            && !empty($existing) && $existing['publication_status'] === 'expired'
            && $d['application_deadline'] <= date('Y-m-d')) {
            $d['publication_status'] = 'expired';
        }

        $active = $in['is_active'] ?? null;
        $d['is_active'] = $active === null ? (int)($existing['is_active'] ?? 1) : (in_array($active, [1, '1', true, 'true', 'on'], true) ? 1 : 0);

        return [$d, $errors];
    }
}
