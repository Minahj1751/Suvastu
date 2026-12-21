<?php
// About page → static About Us page.
require_once dirname(__DIR__) . '/app/bootstrap.php';
header('Location: ' . url('about.html'), true, 301);
exit;
