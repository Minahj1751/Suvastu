<?php
/** Validation for testimonial create/update payloads. */
final class TestimonialInput
{
    /**
     * @return array{0:array,1:array} [clean data, field errors]
     */
    public static function validate(array $in, ?array $existing = null): array
    {
        $data = [];
        $errors = [];

        $name = Validators::str($in['client_name'] ?? null, 120);
        if (!$name) $errors['client_name'] = 'Client name is required.';
        $data['client_name'] = $name;

        $data['client_designation'] = Validators::str($in['client_designation'] ?? null, 160);

        $pid = (int)($in['project_id'] ?? 0);
        if ($pid > 0 && !Database::one('SELECT id FROM projects WHERE id = ?', [$pid])) {
            $errors['project_id'] = 'Selected project does not exist.';
        }
        $data['project_id'] = $pid > 0 ? $pid : null;

        $text = Validators::text($in['review_text'] ?? null, 5000);
        if (!$text) $errors['review_text'] = 'Review text is required.';
        $data['review_text'] = $text;

        $rating = (int)($in['rating'] ?? 5);
        if ($rating < 1 || $rating > 5) $errors['rating'] = 'Rating must be between 1 and 5.';
        $data['rating'] = $rating;

        $rd = Validators::str($in['review_date'] ?? null, 10);
        if ($rd !== null && $rd !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $rd)) {
            $errors['review_date'] = 'Invalid date.';
            $rd = null;
        }
        $data['review_date'] = $rd ?: null;

        $data['display_order'] = (int)($in['display_order'] ?? 0);

        $status = Validators::in($in['status'] ?? null, TestimonialRepository::STATUSES);
        if (!$status) $errors['status'] = 'Invalid status.';
        $data['status'] = $status ?: 'draft';

        $data['is_active'] = !empty($in['is_active']) ? 1 : 0;

        return [$data, $errors];
    }
}
