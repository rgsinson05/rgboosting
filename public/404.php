<?php

declare(strict_types=1);

$errorConfig = [
    'status' => 404,
    'badge' => '404 · Not Found',
    'title' => 'Page Not Found',
    'description' => 'The page you are looking for may have been moved, removed, or the link might be incorrect.',
    'showHome' => true,
    'showDashboard' => true,
];

require dirname(__DIR__) . '/app/views/errors/page.php';
