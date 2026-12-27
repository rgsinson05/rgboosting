<?php

declare(strict_types=1);

$errorConfig = [
    'status' => 403,
    'badge' => '403 · Forbidden',
    'title' => 'Access Denied',
    'description' => 'You do not have permission to view this page or resource. Return to the home page to continue.',
    'showHome' => true,
    'showDashboard' => true,
];

require dirname(__DIR__) . '/app/views/errors/page.php';
