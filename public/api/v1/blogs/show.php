<?php
// GET /api/v1/blogs/show.php?slug=modern-architecture
// Public, published blogs only.
define('SUVASTU_NO_SESSION', true);
require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

if (request_method() !== 'GET') json_error('Method not allowed.', 405);

$slug = mb_substr(trim((string)($_GET['slug'] ?? '')), 0, 220);
$post = $slug !== '' ? BlogRepository::findPublicBySlug($slug) : null;
if (!$post) json_error('Blog post not found.', 404);

json_ok([
    'blog'     => $post,
    'related'  => BlogRepository::related($post, 3),
]);
