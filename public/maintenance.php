<?php

declare(strict_types=1);

$errorConfig = [
    'status' => 503,
    'badge' => 'Maintenance',
    'title' => 'Scheduled Maintenance',
    'description' => 'RG Boosting is currently undergoing brief maintenance to improve reliability. Please check back shortly.',
    'showHome' => true,
    'showDashboard' => false,
];

require dirname(__DIR__) . '/app/views/errors/page.php';
