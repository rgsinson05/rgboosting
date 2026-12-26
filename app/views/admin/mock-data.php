<?php

declare(strict_types=1);

/**
 * RG Boosting — Admin Dashboard Overview Mock Data Provider.
 *
 * FRONTEND-ONLY MOCK DATA:
 * No database queries, API calls, provider integrations, or auth logic.
 * Ready to be replaced with backend service responses in a future phase.
 */

if (!function_exists('rg_admin_nav_items')) {
    /**
     * Exact finalized Admin Dashboard sidebar navigation items.
     *
     * @return list<array{key: string, label: string, icon: string, href: ?string, comingSoon: ?string}>
     */
    function rg_admin_nav_items(): array
    {
        return [
            ['key' => 'overview', 'label' => 'Overview', 'icon' => 'layout-dashboard', 'href' => '/admin/index.php', 'comingSoon' => null],
            ['key' => 'orders', 'label' => 'Orders', 'icon' => 'shopping-bag', 'href' => '/admin/orders.php', 'comingSoon' => null],
            ['key' => 'notifications', 'label' => 'Notifications', 'icon' => 'bell', 'href' => '/admin/notifications.php', 'comingSoon' => null],
            ['key' => 'background-jobs', 'label' => 'Background Jobs', 'icon' => 'workflow', 'href' => '/admin/background-jobs.php', 'comingSoon' => null],
            ['key' => 'users', 'label' => 'Users', 'icon' => 'users', 'href' => '/admin/users.php', 'comingSoon' => null],
            ['key' => 'services', 'label' => 'Services', 'icon' => 'sparkles', 'href' => null, 'comingSoon' => 'Services management page is not yet implemented.'],
            ['key' => 'providers', 'label' => 'Providers', 'icon' => 'server', 'href' => '/admin/providers.php', 'comingSoon' => null],
            ['key' => 'transactions', 'label' => 'Transactions', 'icon' => 'receipt', 'href' => null, 'comingSoon' => 'Transactions page is not yet implemented.'],
            ['key' => 'support', 'label' => 'Support', 'icon' => 'life-buoy', 'href' => null, 'comingSoon' => 'Support center page is not yet implemented.'],
            ['key' => 'reports', 'label' => 'Reports', 'icon' => 'bar-chart-3', 'href' => null, 'comingSoon' => 'Reports page is not yet implemented.'],
            ['key' => 'api-management', 'label' => 'API Management', 'icon' => 'key-round', 'href' => null, 'comingSoon' => 'API Management page is not yet implemented.'],
            ['key' => 'settings', 'label' => 'Settings', 'icon' => 'settings', 'href' => null, 'comingSoon' => 'Admin Settings page is not yet implemented.'],
        ];
    }
}

if (!function_exists('rg_admin_profile_mock')) {
    /**
     * @return array{name: string, role: string, initial: string, email: string}
     */
    function rg_admin_profile_mock(): array
    {
        return [
            'name' => 'RG Admin',
            'role' => 'Administrator',
            'initial' => 'A',
            'email' => 'admin@rgboosting.example',
        ];
    }
}

if (!function_exists('rg_admin_overview_mock_data')) {
    /**
     * Illustrative mock metrics keyed by date range filter.
     * Default range is "last_30_days", displaying the finalized sample figures.
     *
     * @return array<string, mixed>
     */
    function rg_admin_overview_mock_data(): array
    {
        $dateFilters = [
            ['key' => 'today', 'label' => 'Today', 'subtitle' => 'Showing activity for today'],
            ['key' => 'last_7_days', 'label' => 'Last 7 Days', 'subtitle' => 'Showing activity for the past 7 days'],
            ['key' => 'last_30_days', 'label' => 'Last 30 Days', 'subtitle' => 'Showing activity for the past 30 days'],
            ['key' => 'this_month', 'label' => 'This Month', 'subtitle' => 'Showing month-to-date activity'],
            ['key' => 'last_month', 'label' => 'Last Month', 'subtitle' => 'Showing previous calendar month'],
            ['key' => 'all_time', 'label' => 'All Time', 'subtitle' => 'Showing cumulative platform totals'],
            ['key' => 'custom', 'label' => 'Custom Range', 'subtitle' => 'Select a start and end date'],
        ];

        $metricsByRange = [
            'today' => [
                'rangeLabel' => 'Today',
                'periodHint' => 'vs. yesterday',
                'stats' => [
                    'totalOrders' => ['value' => '46', 'delta' => '+8.2%', 'trend' => 'up', 'note' => 'vs. yesterday'],
                    'totalRevenue' => ['value' => '₱1,840', 'delta' => '+6.4%', 'trend' => 'up', 'note' => 'vs. yesterday'],
                    'estimatedProfit' => ['value' => '₱710', 'delta' => '+5.1%', 'trend' => 'up', 'note' => '38.6% est. margin'],
                    'totalUsers' => ['value' => '856', 'delta' => '+4 new', 'trend' => 'up', 'note' => 'Registered accounts'],
                ],
                'orderMonitoring' => [
                    'pending' => 6,
                    'in_progress' => 14,
                    'completed' => 24,
                    'cancelled' => 2,
                ],
            ],
            'last_7_days' => [
                'rangeLabel' => 'Last 7 Days',
                'periodHint' => 'vs. prior 7 days',
                'stats' => [
                    'totalOrders' => ['value' => '312', 'delta' => '+11.4%', 'trend' => 'up', 'note' => 'vs. prior 7 days'],
                    'totalRevenue' => ['value' => '₱12,480', 'delta' => '+9.8%', 'trend' => 'up', 'note' => 'vs. prior 7 days'],
                    'estimatedProfit' => ['value' => '₱4,790', 'delta' => '+7.6%', 'trend' => 'up', 'note' => '38.4% est. margin'],
                    'totalUsers' => ['value' => '856', 'delta' => '+29 new', 'trend' => 'up', 'note' => 'Registered accounts'],
                ],
                'orderMonitoring' => [
                    'pending' => 11,
                    'in_progress' => 38,
                    'completed' => 251,
                    'cancelled' => 12,
                ],
            ],
            'last_30_days' => [
                'rangeLabel' => 'Last 30 Days',
                'periodHint' => 'vs. prior 30 days',
                'stats' => [
                    'totalOrders' => ['value' => '1,284', 'delta' => '+14.2%', 'trend' => 'up', 'note' => 'vs. prior 30 days'],
                    'totalRevenue' => ['value' => '₱48,250', 'delta' => '+12.6%', 'trend' => 'up', 'note' => 'vs. prior 30 days'],
                    'estimatedProfit' => ['value' => '₱18,450', 'delta' => '+10.3%', 'trend' => 'up', 'note' => '38.2% est. margin'],
                    'totalUsers' => ['value' => '856', 'delta' => '+68 new', 'trend' => 'up', 'note' => 'Registered accounts'],
                ],
                'orderMonitoring' => [
                    'pending' => 24,
                    'in_progress' => 86,
                    'completed' => 1120,
                    'cancelled' => 54,
                ],
            ],
            'this_month' => [
                'rangeLabel' => 'This Month',
                'periodHint' => 'Month-to-date',
                'stats' => [
                    'totalOrders' => ['value' => '948', 'delta' => '+9.1%', 'trend' => 'up', 'note' => 'vs. same pace last month'],
                    'totalRevenue' => ['value' => '₱36,120', 'delta' => '+8.5%', 'trend' => 'up', 'note' => 'vs. same pace last month'],
                    'estimatedProfit' => ['value' => '₱13,780', 'delta' => '+7.9%', 'trend' => 'up', 'note' => '38.2% est. margin'],
                    'totalUsers' => ['value' => '856', 'delta' => '+51 new', 'trend' => 'up', 'note' => 'Registered accounts'],
                ],
                'orderMonitoring' => [
                    'pending' => 21,
                    'in_progress' => 72,
                    'completed' => 816,
                    'cancelled' => 39,
                ],
            ],
            'last_month' => [
                'rangeLabel' => 'Last Month',
                'periodHint' => 'Previous calendar month',
                'stats' => [
                    'totalOrders' => ['value' => '1,124', 'delta' => '-2.4%', 'trend' => 'down', 'note' => 'vs. preceding month'],
                    'totalRevenue' => ['value' => '₱42,860', 'delta' => '+4.1%', 'trend' => 'up', 'note' => 'vs. preceding month'],
                    'estimatedProfit' => ['value' => '₱16,190', 'delta' => '+3.2%', 'trend' => 'up', 'note' => '37.8% est. margin'],
                    'totalUsers' => ['value' => '788', 'delta' => '+54 new', 'trend' => 'up', 'note' => 'End of last month'],
                ],
                'orderMonitoring' => [
                    'pending' => 8,
                    'in_progress' => 19,
                    'completed' => 1049,
                    'cancelled' => 48,
                ],
            ],
            'all_time' => [
                'rangeLabel' => 'All Time',
                'periodHint' => 'Cumulative total',
                'stats' => [
                    'totalOrders' => ['value' => '8,462', 'delta' => 'Lifetime', 'trend' => 'neutral', 'note' => 'Total orders processed'],
                    'totalRevenue' => ['value' => '₱318,940', 'delta' => 'Lifetime', 'trend' => 'neutral', 'note' => 'Gross order revenue'],
                    'estimatedProfit' => ['value' => '₱121,650', 'delta' => '38.1%', 'trend' => 'neutral', 'note' => 'Avg. est. profit margin'],
                    'totalUsers' => ['value' => '856', 'delta' => 'Active', 'trend' => 'neutral', 'note' => 'Total registered users'],
                ],
                'orderMonitoring' => [
                    'pending' => 24,
                    'in_progress' => 86,
                    'completed' => 7984,
                    'cancelled' => 368,
                ],
            ],
        ];

        $statCardsMeta = [
            [
                'key' => 'totalOrders',
                'label' => 'Total Orders',
                'icon' => 'shopping-bag',
                'tone' => 'blue',
            ],
            [
                'key' => 'totalRevenue',
                'label' => 'Total Revenue',
                'icon' => 'banknote',
                'tone' => 'cyan',
            ],
            [
                'key' => 'estimatedProfit',
                'label' => 'Estimated Profit',
                'icon' => 'trending-up',
                'tone' => 'success',
            ],
            [
                'key' => 'totalUsers',
                'label' => 'Total Users',
                'icon' => 'users',
                'tone' => 'purple',
            ],
        ];

        $orderMonitoringMeta = [
            [
                'key' => 'pending',
                'label' => 'Pending',
                'description' => 'Awaiting processing',
                'icon' => 'clock',
                'tone' => 'pending',
                'href' => '/admin/orders.php?status=pending',
            ],
            [
                'key' => 'in_progress',
                'label' => 'In Progress',
                'description' => 'Currently delivering',
                'icon' => 'loader',
                'tone' => 'in_progress',
                'href' => '/admin/orders.php?status=in_progress',
            ],
            [
                'key' => 'completed',
                'label' => 'Completed',
                'description' => 'Successfully delivered',
                'icon' => 'check-circle-2',
                'tone' => 'completed',
                'href' => '/admin/orders.php?status=completed',
            ],
            [
                'key' => 'cancelled',
                'label' => 'Cancelled',
                'description' => 'Stopped or refunded',
                'icon' => 'x-circle',
                'tone' => 'cancelled',
                'href' => '/admin/orders.php?status=cancelled',
            ],
        ];

        // Strictly latest 5 orders for read-only display.
        $recentOrders = [
            [
                'id' => '#RG-20485',
                'username' => 'miguel_santos',
                'service' => 'Instagram Followers · High Retention',
                'amount' => '₱320.00',
                'status' => 'in_progress',
                'statusLabel' => 'In Progress',
                'date' => 'Dec 22, 2026 · 09:18 PM',
            ],
            [
                'id' => '#RG-20484',
                'username' => 'claire.media',
                'service' => 'TikTok Views · Instant Start',
                'amount' => '₱145.00',
                'status' => 'pending',
                'statusLabel' => 'Pending',
                'date' => 'Dec 22, 2026 · 08:42 PM',
            ],
            [
                'id' => '#RG-20483',
                'username' => 'kyle_builds',
                'service' => 'Facebook Page Likes · PH Mix',
                'amount' => '₱580.00',
                'status' => 'completed',
                'statusLabel' => 'Completed',
                'date' => 'Dec 22, 2026 · 07:05 PM',
            ],
            [
                'id' => '#RG-20482',
                'username' => 'sofia.creates',
                'service' => 'YouTube Watch Hours · 1,000 hrs',
                'amount' => '₱1,250.00',
                'status' => 'completed',
                'statusLabel' => 'Completed',
                'date' => 'Dec 22, 2026 · 05:31 PM',
            ],
            [
                'id' => '#RG-20481',
                'username' => 'jomar_dev',
                'service' => 'Instagram Post Likes · Fast Delivery',
                'amount' => '₱95.00',
                'status' => 'cancelled',
                'statusLabel' => 'Cancelled',
                'date' => 'Dec 22, 2026 · 03:49 PM',
            ],
        ];

        return [
            'defaultRange' => 'last_30_days',
            'dateFilters' => $dateFilters,
            'metricsByRange' => $metricsByRange,
            'statCardsMeta' => $statCardsMeta,
            'orderMonitoringMeta' => $orderMonitoringMeta,
            'recentOrders' => $recentOrders,
        ];
    }
}
