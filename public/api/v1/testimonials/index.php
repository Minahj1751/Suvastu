<?php
// GET /api/v1/testimonials — published + active testimonials for the homepage.
define('SUVASTU_NO_SESSION', true);
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

if (request_method() !== 'GET') json_error('Method not allowed.', 405);

json_ok(['testimonials' => TestimonialRepository::publicList()]);
