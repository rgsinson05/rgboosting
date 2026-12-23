<?php

declare(strict_types=1);

/**
 * RG Boosting — Shared Admin Notifications Data Bootstrap.
 *
 * Ensures every admin page sharing the sidebar/topbar receives the exact
 * same notification payload and provider metadata for:
 *   1. Persistent sidebar unread count badge
 *   2. Global header notification bell badge & preview dropdown
 *   3. Reusable Notification Details Modal
 *   4. Dedicated Notifications Page (/admin/notifications.php)
 *
 * Uses existing mock data provider until backend API endpoints are added.
 */

if (!defined('RG_APP')) {
    throw new RuntimeException('RG_APP must be defined before loading notifications-bootstrap.php.');
}

if (!function_exists('rg_admin_orders_mock_data')) {
    require_once RG_APP . '/views/admin/orders-mock-data.php';
}

if (!function_exists('rg_admin_notifications_mock_data')) {
    require_once RG_APP . '/views/admin/notifications-mock-data.php';
}

if (!isset($rgAdminNotificationsPayload) || !is_array($rgAdminNotificationsPayload)) {
    $rgAdminNotificationsPayload = rg_admin_notifications_mock_data();
}
