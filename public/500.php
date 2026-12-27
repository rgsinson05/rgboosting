<?php

declare(strict_types=1);

$errorConfig = [
    'status' => 500,
    'badge' => '500 · Server Error',
    'title' => 'Something Went Wrong',
    'description' => 'We ran into an unexpected problem while loading this page. Please try again in a few moments.',
    'showHome' => true,
    'showDashboard' => true,
];

require dirname(__DIR__) . '/app/views/errors/page.php';
