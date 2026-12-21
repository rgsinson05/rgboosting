<?php

declare(strict_types=1);

/**
 * RG Boosting — Client Dashboard Overview sample data provider.
 * Frontend-only mock dataset (no SQL or provider API calls).
 */

if (!function_exists('rg_dashboard_mock_data')) {
    /**
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    function rg_dashboard_mock_data(array $user): array
    {
        $rawUsername = trim((string) ($user['username'] ?? 'Client'));
        $displayName = $rawUsername !== '' ? ucfirst($rawUsername) : 'Client';
        $initial = strtoupper(substr($displayName, 0, 1));

        $role = match ((string) ($user['role'] ?? 'user')) {
            'admin' => 'Administrator',
            default => 'Client Account',
        };

        $orders = [
            [
                'id' => '#RG10281',
                'service' => 'Instagram Followers',
                'platform' => 'Instagram',
                'category' => 'Followers · High Retention',
                'quantity' => 1000,
                'amount' => 20.00,
                'amountFormatted' => '₱20.00',
                'status' => 'processing',
                'statusLabel' => 'Processing',
                'date' => 'Dec 22, 2026 · 06:30 AM',
                'link' => 'https://instagram.com/rg.creator.ph',
                'startCount' => '4,820',
                'remains' => '340',
            ],
            [
                'id' => '#RG10280',
                'service' => 'Facebook Likes',
                'platform' => 'Facebook',
                'category' => 'Post Reactions · PH Mix',
                'quantity' => 2000,
                'amount' => 40.00,
                'amountFormatted' => '₱40.00',
                'status' => 'completed',
                'statusLabel' => 'Completed',
                'date' => 'Dec 21, 2026 · 09:15 PM',
                'link' => 'https://facebook.com/rgboosting.official/posts/98412',
                'startCount' => '1,150',
                'remains' => '0',
            ],
            [
                'id' => '#RG10279',
                'service' => 'TikTok Views',
                'platform' => 'TikTok',
                'category' => 'Video Views · Instant Start',
                'quantity' => 5000,
                'amount' => 15.00,
                'amountFormatted' => '₱15.00',
                'status' => 'cancelled',
                'statusLabel' => 'Cancelled',
                'date' => 'Dec 21, 2026 · 04:40 PM',
                'link' => 'https://tiktok.com/@rgboosting/video/744189021',
                'startCount' => '0',
                'remains' => '5,000',
            ],
            [
                'id' => '#RG10278',
                'service' => 'YouTube Subscribers',
                'platform' => 'YouTube',
                'category' => 'Channel Growth · Non-Drop',
                'quantity' => 500,
                'amount' => 85.00,
                'amountFormatted' => '₱85.00',
                'status' => 'pending',
                'statusLabel' => 'Pending',
                'date' => 'Dec 21, 2026 · 01:12 PM',
                'link' => 'https://youtube.com/@rgboostingph',
                'startCount' => '2,310',
                'remains' => '500',
            ],
            [
                'id' => '#RG10277',
                'service' => 'Instagram Likes',
                'platform' => 'Instagram',
                'category' => 'Post Likes · Real Speed',
                'quantity' => 1500,
                'amount' => 18.00,
                'amountFormatted' => '₱18.00',
                'status' => 'completed',
                'statusLabel' => 'Completed',
                'date' => 'Dec 20, 2026 · 07:50 PM',
                'link' => 'https://instagram.com/p/DC8kL2xP9qA',
                'startCount' => '640',
                'remains' => '0',
            ],
        ];

        $stats = [
            [
                'key' => 'all',
                'label' => 'Total Orders',
                'value' => 128,
                'hint' => 'All time orders',
                'icon' => 'layers',
                'tone' => 'blue',
            ],
            [
                'key' => 'processing',
                'label' => 'In Progress',
                'value' => 12,
                'hint' => 'Active deliveries',
                'icon' => 'zap',
                'tone' => 'cyan',
            ],
            [
                'key' => 'completed',
                'label' => 'Completed',
                'value' => 106,
                'hint' => 'Successfully delivered',
                'icon' => 'check-circle-2',
                'tone' => 'success',
            ],
            [
                'key' => 'cancelled',
                'label' => 'Cancelled',
                'value' => 10,
                'hint' => 'Refunded to wallet',
                'icon' => 'x-circle',
                'tone' => 'danger',
            ],
        ];

        $notifications = [
            [
                'id' => 'notif-1',
                'title' => 'Order #RG10281 in progress',
                'message' => 'Instagram Followers (1,000) is actively delivering.',
                'time' => '12m ago',
                'unread' => true,
                'tone' => 'info',
            ],
            [
                'id' => 'notif-2',
                'title' => 'Order #RG10280 completed',
                'message' => '2,000 Facebook Likes delivered cleanly.',
                'time' => '3h ago',
                'unread' => true,
                'tone' => 'success',
            ],
            [
                'id' => 'notif-3',
                'title' => 'Order #RG10279 refunded',
                'message' => '₱15.00 returned to your wallet balance.',
                'time' => 'Yesterday',
                'unread' => false,
                'tone' => 'warning',
            ],
        ];

        return [
            'customer' => [
                'displayName' => $displayName,
                'username' => $rawUsername !== '' ? $rawUsername : 'client',
                'email' => (string) ($user['email'] ?? ''),
                'initial' => $initial !== '' ? $initial : 'R',
                'roleLabel' => $role,
            ],
            'balance' => [
                'amount' => 1250.00,
                'formatted' => '₱1,250.00',
            ],
            'stats' => $stats,
            'orders' => $orders,
            'notifications' => $notifications,
        ];
    }
}
