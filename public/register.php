<?php

declare(strict_types=1);

/**
 * RG Boosting — /register.php
 * Routes visitors to the combined authentication page with the Sign Up view.
 */

$allowedViews = ['login', 'signup', 'forgot'];
$targetView = 'signup';
if (isset($_GET['view']) && is_string($_GET['view']) && in_array(strtolower(trim($_GET['view'])), $allowedViews, true)) {
    $targetView = strtolower(trim($_GET['view']));
}

header('Location: /login.php?view=' . $targetView, true, 302);
exit;
