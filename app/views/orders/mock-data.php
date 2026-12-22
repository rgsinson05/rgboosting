<?php

declare(strict_types=1);

/**
 * RG Boosting — My Orders page mock data provider.
 * Frontend-only sample dataset (no SQL, no database mutations, no API calls).
 *
 * Statuses allowed on My Orders:
 *   pending | in_progress | completed | partial | cancelled
 */

if (!function_exists('rg_orders_format_php')) {
    function rg_orders_format_php(float $amount): string
    {
        return '₱' . number_format($amount, 2);
    }
}

if (!function_exists('rg_orders_format_date')) {
    function rg_orders_format_date(string $iso): string
    {
        $ts = strtotime($iso);
        if ($ts === false) {
            return $iso;
        }
        return date('M j, Y · g:i A', $ts);
    }
}

if (!function_exists('rg_orders_shorten_link')) {
    function rg_orders_shorten_link(string $url, int $maxLength = 34): string
    {
        $clean = preg_replace('#^https?://(www\.)?#i', '', trim($url));
        $clean = is_string($clean) ? rtrim($clean, '/') : $url;

        if (mb_strlen($clean) <= $maxLength) {
            return $clean;
        }

        $head = (int) floor(($maxLength - 1) * 0.68);
        $tail = $maxLength - 1 - $head;
        return mb_substr($clean, 0, $head) . '…' . mb_substr($clean, -$tail);
    }
}

if (!function_exists('rg_orders_status_meta')) {
    /**
     * @return array<string, array{label: string, tone: string}>
     */
    function rg_orders_status_meta(): array
    {
        return [
            'pending' => ['label' => 'Pending', 'tone' => 'gray'],
            'in_progress' => ['label' => 'In Progress', 'tone' => 'purple'],
            'completed' => ['label' => 'Completed', 'tone' => 'green'],
            'partial' => ['label' => 'Partial', 'tone' => 'orange'],
            'cancelled' => ['label' => 'Cancelled', 'tone' => 'red'],
        ];
    }
}

if (!function_exists('rg_orders_build_timeline')) {
    /**
     * Build a vertical timeline strictly from real event data.
     * Never invent timestamps or descriptions for unreached stages.
     *
     * @param string $status
     * @param array<string, array{timestamp: string, description: string}> $events
     * @return list<array{stage: string, label: string, state: string, timestamp: ?string, description: ?string}>
     */
    function rg_orders_build_timeline(string $status, array $events): array
    {
        if ($status === 'partial') {
            $stages = [
                ['stage' => 'placed', 'label' => 'Order Placed'],
                ['stage' => 'pending', 'label' => 'Pending'],
                ['stage' => 'in_progress', 'label' => 'In Progress'],
                ['stage' => 'partial', 'label' => 'Partial'],
            ];
            $currentIndex = 3;
        } elseif ($status === 'cancelled') {
            $stages = [
                ['stage' => 'placed', 'label' => 'Order Placed'],
                ['stage' => 'pending', 'label' => 'Pending'],
            ];
            if (isset($events['in_progress'])) {
                $stages[] = ['stage' => 'in_progress', 'label' => 'In Progress'];
            }
            $stages[] = ['stage' => 'cancelled', 'label' => 'Cancelled'];
            $currentIndex = count($stages) - 1;
        } else {
            $stages = [
                ['stage' => 'placed', 'label' => 'Order Placed'],
                ['stage' => 'pending', 'label' => 'Pending'],
                ['stage' => 'in_progress', 'label' => 'In Progress'],
                ['stage' => 'completed', 'label' => 'Completed'],
            ];
            $currentIndex = match ($status) {
                'pending' => 1,
                'in_progress' => 2,
                'completed' => 3,
                default => 0,
            };
        }

        $timeline = [];
        foreach ($stages as $index => $meta) {
            $stageKey = $meta['stage'];
            $event = $events[$stageKey] ?? null;
            $hasEvent = is_array($event);

            if ($index < $currentIndex) {
                $state = 'completed';
            } elseif ($index === $currentIndex) {
                $state = 'current';
            } else {
                $state = 'upcoming';
            }

            $timeline[] = [
                'stage' => $stageKey,
                'label' => $meta['label'],
                'state' => $state,
                'timestamp' => $hasEvent ? rg_orders_format_date($event['timestamp']) : null,
                'description' => $hasEvent ? $event['description'] : null,
            ];
        }

        return $timeline;
    }
}

if (!function_exists('rg_orders_compute_counts')) {
    /**
     * @param list<array<string, mixed>> $orders
     * @return array<string, int>
     */
    function rg_orders_compute_counts(array $orders): array
    {
        $counts = [
            'all' => 0,
            'pending' => 0,
            'in_progress' => 0,
            'completed' => 0,
            'partial' => 0,
            'cancelled' => 0,
        ];

        foreach ($orders as $order) {
            $status = (string) ($order['status'] ?? '');
            $counts['all']++;
            if (array_key_exists($status, $counts)) {
                $counts[$status]++;
            }
        }

        return $counts;
    }
}

if (!function_exists('rg_orders_mock_data')) {
    /**
     * Returns 24 mock orders matching:
     * Total: 24 | Pending: 3 | In Progress: 8 | Completed: 9 | Partial: 2 | Cancelled: 2
     *
     * @return array{orders: list<array<string, mixed>>, counts: array<string, int>, statusMeta: array<string, array{label: string, tone: string}>}
     */
    function rg_orders_mock_data(): array
    {
        $statusMeta = rg_orders_status_meta();

        $rawOrders = [
            [
                'id' => '#RG20424',
                'service' => 'Instagram Followers · Real Mix',
                'platform' => 'Instagram',
                'link' => 'https://www.instagram.com/rg.studio.ph/',
                'quantity' => 2500,
                'ratePer1000' => 22.00,
                'status' => 'pending',
                'createdAt' => '2026-12-22T11:45:00+08:00',
                'updatedAt' => '2026-12-22T11:46:00+08:00',
                'startCount' => null,
                'remains' => 2500,
                'events' => [
                    'placed' => [
                        'timestamp' => '2026-12-22T11:45:00+08:00',
                        'description' => 'Order received and verified for delivery queue.',
                    ],
                    'pending' => [
                        'timestamp' => '2026-12-22T11:46:00+08:00',
                        'description' => 'Waiting in line for provider slot assignment.',
                    ],
                ],
            ],
            [
                'id' => '#RG20423',
                'service' => 'TikTok Video Views · Instant',
                'platform' => 'TikTok',
                'link' => 'https://www.tiktok.com/@rgboosting.ph/video/7450129843120981254',
                'quantity' => 15000,
                'ratePer1000' => 3.00,
                'status' => 'pending',
                'createdAt' => '2026-12-22T10:18:00+08:00',
                'updatedAt' => '2026-12-22T10:19:00+08:00',
                'startCount' => null,
                'remains' => 15000,
                'events' => [
                    'placed' => [
                        'timestamp' => '2026-12-22T10:18:00+08:00',
                        'description' => 'Order submitted with target video link.',
                    ],
                    'pending' => [
                        'timestamp' => '2026-12-22T10:19:00+08:00',
                        'description' => 'Queued for initial start-count snapshot.',
                    ],
                ],
            ],
            [
                'id' => '#RG20422',
                'service' => 'YouTube Watch Hours · High Retention',
                'platform' => 'YouTube',
                'link' => 'https://www.youtube.com/watch?v=kJ8xLmN2pQ4',
                'quantity' => 1000,
                'ratePer1000' => 185.00,
                'status' => 'in_progress',
                'createdAt' => '2026-12-22T08:05:00+08:00',
                'updatedAt' => '2026-12-22T11:30:00+08:00',
                'startCount' => 312,
                'remains' => 640,
                'events' => [
                    'placed' => [
                        'timestamp' => '2026-12-22T08:05:00+08:00',
                        'description' => 'Order placed for high-retention watch hours.',
                    ],
                    'pending' => [
                        'timestamp' => '2026-12-22T08:08:00+08:00',
                        'description' => 'Validated public video availability.',
                    ],
                    'in_progress' => [
                        'timestamp' => '2026-12-22T08:32:00+08:00',
                        'description' => 'Steady delivery underway (360 delivered so far).',
                    ],
                ],
            ],
            [
                'id' => '#RG20421',
                'service' => 'Telegram Channel Members · Global',
                'platform' => 'Telegram',
                'link' => 'https://t.me/rgboosting_updates',
                'quantity' => 1000,
                'ratePer1000' => 45.00,
                'status' => 'pending',
                'createdAt' => '2026-12-21T23:12:00+08:00',
                'updatedAt' => '2026-12-21T23:13:00+08:00',
                'startCount' => null,
                'remains' => null,
                'events' => [
                    'placed' => [
                        'timestamp' => '2026-12-21T23:12:00+08:00',
                        'description' => 'Order received and logged.',
                    ],
                    'pending' => [
                        'timestamp' => '2026-12-21T23:13:00+08:00',
                        'description' => 'Pending initial channel check.',
                    ],
                ],
            ],
            [
                'id' => '#RG20420',
                'service' => 'Facebook Page Followers · PH Mix',
                'platform' => 'Facebook',
                'link' => 'https://www.facebook.com/rgboosting.official',
                'quantity' => 3000,
                'ratePer1000' => 38.00,
                'status' => 'in_progress',
                'createdAt' => '2026-12-21T19:40:00+08:00',
                'updatedAt' => '2026-12-22T10:55:00+08:00',
                'startCount' => 4210,
                'remains' => 1120,
                'events' => [
                    'placed' => [
                        'timestamp' => '2026-12-21T19:40:00+08:00',
                        'description' => 'Order placed for page follower campaign.',
                    ],
                    'pending' => [
                        'timestamp' => '2026-12-21T19:42:00+08:00',
                        'description' => 'Page verified as public and eligible.',
                    ],
                    'in_progress' => [
                        'timestamp' => '2026-12-21T20:10:00+08:00',
                        'description' => 'Delivery running smoothly within target speed.',
                    ],
                ],
            ],
            [
                'id' => '#RG20419',
                'service' => 'Instagram Reels Views · Fast',
                'platform' => 'Instagram',
                'link' => 'https://www.instagram.com/reel/DD9kP2xLm8W/',
                'quantity' => 10000,
                'ratePer1000' => 4.50,
                'status' => 'in_progress',
                'createdAt' => '2026-12-21T17:20:00+08:00',
                'updatedAt' => '2026-12-22T09:40:00+08:00',
                'startCount' => 1840,
                'remains' => 2600,
                'events' => [
                    'placed' => [
                        'timestamp' => '2026-12-21T17:20:00+08:00',
                        'description' => 'Order confirmed for Instagram Reel.',
                    ],
                    'pending' => [
                        'timestamp' => '2026-12-21T17:21:00+08:00',
                        'description' => 'Queued on fast views node.',
                    ],
                    'in_progress' => [
                        'timestamp' => '2026-12-21T17:35:00+08:00',
                        'description' => 'Actively delivering Reel views.',
                    ],
                ],
            ],
            [
                'id' => '#RG20418',
                'service' => 'Facebook Post Likes · Reactions',
                'platform' => 'Facebook',
                'link' => 'https://www.facebook.com/rgboosting.official/posts/102938475',
                'quantity' => 2000,
                'ratePer1000' => 18.00,
                'status' => 'completed',
                'createdAt' => '2026-12-21T14:15:00+08:00',
                'updatedAt' => '2026-12-21T18:22:00+08:00',
                'startCount' => 415,
                'remains' => 0,
                'events' => [
                    'placed' => [
                        'timestamp' => '2026-12-21T14:15:00+08:00',
                        'description' => 'Order placed for post reactions.',
                    ],
                    'pending' => [
                        'timestamp' => '2026-12-21T14:17:00+08:00',
                        'description' => 'Initial reaction count recorded.',
                    ],
                    'in_progress' => [
                        'timestamp' => '2026-12-21T14:40:00+08:00',
                        'description' => 'Reactions delivery started.',
                    ],
                    'completed' => [
                        'timestamp' => '2026-12-21T18:22:00+08:00',
                        'description' => 'Full quantity delivered successfully.',
                    ],
                ],
            ],
            [
                'id' => '#RG20417',
                'service' => 'TikTok Followers · Non-Drop',
                'platform' => 'TikTok',
                'link' => 'https://www.tiktok.com/@rg.creator.daily',
                'quantity' => 2000,
                'ratePer1000' => 52.00,
                'status' => 'in_progress',
                'createdAt' => '2026-12-21T11:08:00+08:00',
                'updatedAt' => '2026-12-22T08:15:00+08:00',
                'startCount' => 8920,
                'remains' => 750,
                'events' => [
                    'placed' => [
                        'timestamp' => '2026-12-21T11:08:00+08:00',
                        'description' => 'Order submitted for non-drop followers.',
                    ],
                    'pending' => [
                        'timestamp' => '2026-12-21T11:10:00+08:00',
                        'description' => 'Account verified and queued.',
                    ],
                    'in_progress' => [
                        'timestamp' => '2026-12-21T11:45:00+08:00',
                        'description' => 'Gradual delivery active (62.5% complete).',
                    ],
                ],
            ],
            [
                'id' => '#RG20416',
                'service' => 'Instagram Post Likes · High Speed',
                'platform' => 'Instagram',
                'link' => 'https://www.instagram.com/p/DC8kL2xP9qA/',
                'quantity' => 1500,
                'ratePer1000' => 12.00,
                'status' => 'completed',
                'createdAt' => '2026-12-20T21:30:00+08:00',
                'updatedAt' => '2026-12-21T00:08:00+08:00',
                'startCount' => 640,
                'remains' => 0,
                'events' => [
                    'placed' => [
                        'timestamp' => '2026-12-20T21:30:00+08:00',
                        'description' => 'Order placed for post likes.',
                    ],
                    'pending' => [
                        'timestamp' => '2026-12-20T21:31:00+08:00',
                        'description' => 'Target post checked and ready.',
                    ],
                    'in_progress' => [
                        'timestamp' => '2026-12-20T21:44:00+08:00',
                        'description' => 'Likes delivery began at steady pace.',
                    ],
                    'completed' => [
                        'timestamp' => '2026-12-21T00:08:00+08:00',
                        'description' => 'All 1,500 likes completed.',
                    ],
                ],
            ],
            [
                'id' => '#RG20415',
                'service' => 'YouTube Subscribers · Gradual',
                'platform' => 'YouTube',
                'link' => 'https://www.youtube.com/@rgboostingph',
                'quantity' => 500,
                'ratePer1000' => 170.00,
                'status' => 'in_progress',
                'createdAt' => '2026-12-20T16:50:00+08:00',
                'updatedAt' => '2026-12-22T06:20:00+08:00',
                'startCount' => 2310,
                'remains' => 185,
                'events' => [
                    'placed' => [
                        'timestamp' => '2026-12-20T16:50:00+08:00',
                        'description' => 'Channel subscriber growth order received.',
                    ],
                    'pending' => [
                        'timestamp' => '2026-12-20T16:55:00+08:00',
                        'description' => 'Channel subscriber count confirmed.',
                    ],
                    'in_progress' => [
                        'timestamp' => '2026-12-20T18:10:00+08:00',
                        'description' => 'Drip delivery progressing smoothly.',
                    ],
                ],
            ],
            [
                'id' => '#RG20414',
                'service' => 'X (Twitter) Impressions · Boost',
                'platform' => 'X (Twitter)',
                'link' => 'https://x.com/rgboosting/status/1870492184912304128',
                'quantity' => 8000,
                'ratePer1000' => 5.50,
                'status' => 'in_progress',
                'createdAt' => '2026-12-20T12:10:00+08:00',
                'updatedAt' => '2026-12-21T22:05:00+08:00',
                'startCount' => 920,
                'remains' => 2400,
                'events' => [
                    'placed' => [
                        'timestamp' => '2026-12-20T12:10:00+08:00',
                        'description' => 'Order placed for post impressions.',
                    ],
                    'pending' => [
                        'timestamp' => '2026-12-20T12:12:00+08:00',
                        'description' => 'Post URL verified.',
                    ],
                    'in_progress' => [
                        'timestamp' => '2026-12-20T12:40:00+08:00',
                        'description' => 'Impressions actively rolling in.',
                    ],
                ],
            ],
            [
                'id' => '#RG20413',
                'service' => 'TikTok Likes · Real Profiles',
                'platform' => 'TikTok',
                'link' => 'https://www.tiktok.com/@rgboosting.ph/video/7448912041128391042',
                'quantity' => 3000,
                'ratePer1000' => 14.00,
                'status' => 'completed',
                'createdAt' => '2026-12-19T20:05:00+08:00',
                'updatedAt' => '2026-12-20T01:40:00+08:00',
                'startCount' => 1245,
                'remains' => 0,
                'events' => [
                    'placed' => [
                        'timestamp' => '2026-12-19T20:05:00+08:00',
                        'description' => 'Order submitted for video likes.',
                    ],
                    'pending' => [
                        'timestamp' => '2026-12-19T20:07:00+08:00',
                        'description' => 'Queued with instant dispatch.',
                    ],
                    'in_progress' => [
                        'timestamp' => '2026-12-19T20:21:00+08:00',
                        'description' => 'Likes delivery started.',
                    ],
                    'completed' => [
                        'timestamp' => '2026-12-20T01:40:00+08:00',
                        'description' => '3,000 likes delivered cleanly.',
                    ],
                ],
            ],
            [
                'id' => '#RG20412',
                'service' => 'Instagram Story Views · All Stories',
                'platform' => 'Instagram',
                'link' => 'https://www.instagram.com/stories/rg.studio.ph/',
                'quantity' => 5000,
                'ratePer1000' => 6.00,
                'status' => 'in_progress',
                'createdAt' => '2026-12-19T16:40:00+08:00',
                'updatedAt' => '2026-12-21T15:10:00+08:00',
                'startCount' => 380,
                'remains' => 1450,
                'events' => [
                    'placed' => [
                        'timestamp' => '2026-12-19T16:40:00+08:00',
                        'description' => 'Order logged for active stories.',
                    ],
                    'pending' => [
                        'timestamp' => '2026-12-19T16:41:00+08:00',
                        'description' => 'Active story frames detected.',
                    ],
                    'in_progress' => [
                        'timestamp' => '2026-12-19T17:02:00+08:00',
                        'description' => 'Story views delivering across frames.',
                    ],
                ],
            ],
            [
                'id' => '#RG20411',
                'service' => 'Telegram Post Views · Last 5 Posts',
                'platform' => 'Telegram',
                'link' => 'https://t.me/rgboosting_updates/148',
                'quantity' => 10000,
                'ratePer1000' => 2.50,
                'status' => 'completed',
                'createdAt' => '2026-12-19T11:25:00+08:00',
                'updatedAt' => '2026-12-19T14:02:00+08:00',
                'startCount' => 510,
                'remains' => 0,
                'events' => [
                    'placed' => [
                        'timestamp' => '2026-12-19T11:25:00+08:00',
                        'description' => 'Order received for Telegram post views.',
                    ],
                    'pending' => [
                        'timestamp' => '2026-12-19T11:26:00+08:00',
                        'description' => 'Channel post checked.',
                    ],
                    'in_progress' => [
                        'timestamp' => '2026-12-19T11:38:00+08:00',
                        'description' => 'Views distributed across posts.',
                    ],
                    'completed' => [
                        'timestamp' => '2026-12-19T14:02:00+08:00',
                        'description' => 'Order completed with zero shortfall.',
                    ],
                ],
            ],
            [
                'id' => '#RG20410',
                'service' => 'Facebook Reel Views · Bonus Reach',
                'platform' => 'Facebook',
                'link' => 'https://www.facebook.com/reel/918273645019283',
                'quantity' => 12000,
                'ratePer1000' => 3.75,
                'status' => 'in_progress',
                'createdAt' => '2026-12-18T19:15:00+08:00',
                'updatedAt' => '2026-12-21T09:20:00+08:00',
                'startCount' => 2100,
                'remains' => 3800,
                'events' => [
                    'placed' => [
                        'timestamp' => '2026-12-18T19:15:00+08:00',
                        'description' => 'Order placed for Facebook Reel views.',
                    ],
                    'pending' => [
                        'timestamp' => '2026-12-18T19:18:00+08:00',
                        'description' => 'Reel link verified public.',
                    ],
                    'in_progress' => [
                        'timestamp' => '2026-12-18T19:50:00+08:00',
                        'description' => 'Delivery active — 8,200 views added.',
                    ],
                ],
            ],
            [
                'id' => '#RG20409',
                'service' => 'Instagram Followers · Targeted PH',
                'platform' => 'Instagram',
                'link' => 'https://www.instagram.com/mnl.drops.co/',
                'quantity' => 2000,
                'ratePer1000' => 48.00,
                'status' => 'partial',
                'createdAt' => '2026-12-18T13:30:00+08:00',
                'updatedAt' => '2026-12-19T19:45:00+08:00',
                'startCount' => 1950,
                'remains' => 620,
                'events' => [
                    'placed' => [
                        'timestamp' => '2026-12-18T13:30:00+08:00',
                        'description' => 'Order placed for targeted PH followers.',
                    ],
                    'pending' => [
                        'timestamp' => '2026-12-18T13:34:00+08:00',
                        'description' => 'Account verified and queued.',
                    ],
                    'in_progress' => [
                        'timestamp' => '2026-12-18T14:15:00+08:00',
                        'description' => 'Delivered 1,380 of 2,000 followers.',
                    ],
                    'partial' => [
                        'timestamp' => '2026-12-19T19:45:00+08:00',
                        'description' => 'Delivery stopped early with 620 remaining.',
                    ],
                ],
            ],
            [
                'id' => '#RG20408',
                'service' => 'YouTube Video Likes · Fast Start',
                'platform' => 'YouTube',
                'link' => 'https://www.youtube.com/watch?v=rT4vWmX9nK2',
                'quantity' => 1000,
                'ratePer1000' => 28.00,
                'status' => 'completed',
                'createdAt' => '2026-12-17T22:10:00+08:00',
                'updatedAt' => '2026-12-18T02:35:00+08:00',
                'startCount' => 198,
                'remains' => 0,
                'events' => [
                    'placed' => [
                        'timestamp' => '2026-12-17T22:10:00+08:00',
                        'description' => 'Order created for YouTube video likes.',
                    ],
                    'pending' => [
                        'timestamp' => '2026-12-17T22:12:00+08:00',
                        'description' => 'Start count captured.',
                    ],
                    'in_progress' => [
                        'timestamp' => '2026-12-17T22:30:00+08:00',
                        'description' => 'Delivery actively running.',
                    ],
                    'completed' => [
                        'timestamp' => '2026-12-18T02:35:00+08:00',
                        'description' => 'Full 1,000 likes delivered.',
                    ],
                ],
            ],
            [
                'id' => '#RG20407',
                'service' => 'TikTok Shares · Viral Pack',
                'platform' => 'TikTok',
                'link' => 'https://www.tiktok.com/@rgboosting.ph/video/7445109283746152910',
                'quantity' => 4000,
                'ratePer1000' => 9.50,
                'status' => 'cancelled',
                'createdAt' => '2026-12-17T15:05:00+08:00',
                'updatedAt' => '2026-12-17T15:42:00+08:00',
                'startCount' => null,
                'remains' => null,
                'events' => [
                    'placed' => [
                        'timestamp' => '2026-12-17T15:05:00+08:00',
                        'description' => 'Order submitted for TikTok shares.',
                    ],
                    'pending' => [
                        'timestamp' => '2026-12-17T15:08:00+08:00',
                        'description' => 'Queued pending link accessibility check.',
                    ],
                    'cancelled' => [
                        'timestamp' => '2026-12-17T15:42:00+08:00',
                        'description' => 'Target video was set to private before start.',
                    ],
                ],
            ],
            [
                'id' => '#RG20406',
                'service' => 'Instagram Saves · Explore Boost',
                'platform' => 'Instagram',
                'link' => 'https://www.instagram.com/p/DC3mN7vK2rX/',
                'quantity' => 1200,
                'ratePer1000' => 15.00,
                'status' => 'completed',
                'createdAt' => '2026-12-16T18:50:00+08:00',
                'updatedAt' => '2026-12-16T22:18:00+08:00',
                'startCount' => 84,
                'remains' => 0,
                'events' => [
                    'placed' => [
                        'timestamp' => '2026-12-16T18:50:00+08:00',
                        'description' => 'Order placed for post saves.',
                    ],
                    'pending' => [
                        'timestamp' => '2026-12-16T18:52:00+08:00',
                        'description' => 'Post verified and queued.',
                    ],
                    'in_progress' => [
                        'timestamp' => '2026-12-16T19:12:00+08:00',
                        'description' => 'Saves actively added.',
                    ],
                    'completed' => [
                        'timestamp' => '2026-12-16T22:18:00+08:00',
                        'description' => 'All 1,200 saves delivered.',
                    ],
                ],
            ],
            [
                'id' => '#RG20405',
                'service' => 'X (Twitter) Followers · Clean Mix',
                'platform' => 'X (Twitter)',
                'link' => 'https://x.com/rgboosting',
                'quantity' => 800,
                'ratePer1000' => 55.00,
                'status' => 'completed',
                'createdAt' => '2026-12-16T10:12:00+08:00',
                'updatedAt' => '2026-12-17T06:40:00+08:00',
                'startCount' => 760,
                'remains' => 0,
                'events' => [
                    'placed' => [
                        'timestamp' => '2026-12-16T10:12:00+08:00',
                        'description' => 'Order submitted for profile followers.',
                    ],
                    'pending' => [
                        'timestamp' => '2026-12-16T10:15:00+08:00',
                        'description' => 'Profile check completed.',
                    ],
                    'in_progress' => [
                        'timestamp' => '2026-12-16T11:00:00+08:00',
                        'description' => 'Gradual delivery started.',
                    ],
                    'completed' => [
                        'timestamp' => '2026-12-17T06:40:00+08:00',
                        'description' => 'Completed with all 800 followers added.',
                    ],
                ],
            ],
            [
                'id' => '#RG20404',
                'service' => 'YouTube Shorts Views · Retention',
                'platform' => 'YouTube',
                'link' => 'https://www.youtube.com/shorts/pL9xQzM4bV1',
                'quantity' => 6000,
                'ratePer1000' => 11.00,
                'status' => 'partial',
                'createdAt' => '2026-12-15T17:20:00+08:00',
                'updatedAt' => '2026-12-16T09:15:00+08:00',
                'startCount' => 420,
                'remains' => 1850,
                'events' => [
                    'placed' => [
                        'timestamp' => '2026-12-15T17:20:00+08:00',
                        'description' => 'Order placed for Shorts views.',
                    ],
                    'pending' => [
                        'timestamp' => '2026-12-15T17:23:00+08:00',
                        'description' => 'Queued on retention server.',
                    ],
                    'in_progress' => [
                        'timestamp' => '2026-12-15T18:00:00+08:00',
                        'description' => 'Delivered 4,150 views before cap reached.',
                    ],
                    'partial' => [
                        'timestamp' => '2026-12-16T09:15:00+08:00',
                        'description' => 'Closed as partial with 1,850 views remaining.',
                    ],
                ],
            ],
            [
                'id' => '#RG20403',
                'service' => 'Facebook Post Shares · Active',
                'platform' => 'Facebook',
                'link' => 'https://www.facebook.com/rgboosting.official/posts/102811209',
                'quantity' => 500,
                'ratePer1000' => 30.00,
                'status' => 'completed',
                'createdAt' => '2026-12-15T09:05:00+08:00',
                'updatedAt' => '2026-12-15T12:48:00+08:00',
                'startCount' => 42,
                'remains' => 0,
                'events' => [
                    'placed' => [
                        'timestamp' => '2026-12-15T09:05:00+08:00',
                        'description' => 'Order submitted for post shares.',
                    ],
                    'pending' => [
                        'timestamp' => '2026-12-15T09:06:00+08:00',
                        'description' => 'Post visibility confirmed.',
                    ],
                    'in_progress' => [
                        'timestamp' => '2026-12-15T09:24:00+08:00',
                        'description' => 'Shares rolling out cleanly.',
                    ],
                    'completed' => [
                        'timestamp' => '2026-12-15T12:48:00+08:00',
                        'description' => 'All 500 shares delivered.',
                    ],
                ],
            ],
            [
                'id' => '#RG20402',
                'service' => 'Instagram Comments · Custom Emoji',
                'platform' => 'Instagram',
                'link' => 'https://www.instagram.com/p/DC1aF4pQ8mT/',
                'quantity' => 1000,
                'ratePer1000' => 65.00,
                'status' => 'cancelled',
                'createdAt' => '2026-12-14T20:40:00+08:00',
                'updatedAt' => '2026-12-14T23:10:00+08:00',
                'startCount' => 1420,
                'remains' => 800,
                'events' => [
                    'placed' => [
                        'timestamp' => '2026-12-14T20:40:00+08:00',
                        'description' => 'Order placed for custom emoji comments.',
                    ],
                    'pending' => [
                        'timestamp' => '2026-12-14T20:42:00+08:00',
                        'description' => 'Post checked and approved for delivery.',
                    ],
                    'in_progress' => [
                        'timestamp' => '2026-12-14T21:05:00+08:00',
                        'description' => 'Initial comments delivered before interruption.',
                    ],
                    'cancelled' => [
                        'timestamp' => '2026-12-14T23:10:00+08:00',
                        'description' => 'Comments were disabled on target post; order cancelled.',
                    ],
                ],
            ],
            [
                'id' => '#RG20401',
                'service' => 'TikTok Video Views · Standard',
                'platform' => 'TikTok',
                'link' => 'https://www.tiktok.com/@rg.creator.daily/video/7440192837465102914',
                'quantity' => 20000,
                'ratePer1000' => 2.25,
                'status' => 'completed',
                'createdAt' => '2026-12-14T08:15:00+08:00',
                'updatedAt' => '2026-12-14T11:50:00+08:00',
                'startCount' => 980,
                'remains' => 0,
                'events' => [
                    'placed' => [
                        'timestamp' => '2026-12-14T08:15:00+08:00',
                        'description' => 'Order received for TikTok views.',
                    ],
                    'pending' => [
                        'timestamp' => '2026-12-14T08:17:00+08:00',
                        'description' => 'Link validated and queued.',
                    ],
                    'in_progress' => [
                        'timestamp' => '2026-12-14T08:29:00+08:00',
                        'description' => 'Views delivery started immediately.',
                    ],
                    'completed' => [
                        'timestamp' => '2026-12-14T11:50:00+08:00',
                        'description' => 'All 20,000 views delivered successfully.',
                    ],
                ],
            ],
        ];

        $orders = [];
        foreach ($rawOrders as $item) {
            $status = (string) $item['status'];
            $meta = $statusMeta[$status] ?? ['label' => ucfirst($status), 'tone' => 'gray'];
            $quantity = (int) $item['quantity'];
            $rate = (float) $item['ratePer1000'];
            $charge = round(($quantity / 1000) * $rate, 2);

            $orders[] = [
                'id' => (string) $item['id'],
                'service' => (string) $item['service'],
                'platform' => (string) $item['platform'],
                'link' => (string) $item['link'],
                'linkShort' => rg_orders_shorten_link((string) $item['link']),
                'quantity' => $quantity,
                'ratePer1000' => $rate,
                'rateFormatted' => rg_orders_format_php($rate),
                'charge' => $charge,
                'chargeFormatted' => rg_orders_format_php($charge),
                'status' => $status,
                'statusLabel' => $meta['label'],
                'createdAt' => (string) $item['createdAt'],
                'dateFormatted' => rg_orders_format_date((string) $item['createdAt']),
                'updatedAt' => (string) $item['updatedAt'],
                'updatedFormatted' => rg_orders_format_date((string) $item['updatedAt']),
                'startCount' => $item['startCount'] !== null ? (int) $item['startCount'] : null,
                'remains' => $item['remains'] !== null ? (int) $item['remains'] : null,
                'timeline' => rg_orders_build_timeline($status, $item['events']),
            ];
        }

        // Enforce default Newest First sorting by creation timestamp
        usort($orders, static function (array $a, array $b): int {
            return strcmp($b['createdAt'], $a['createdAt']);
        });

        return [
            'orders' => $orders,
            'counts' => rg_orders_compute_counts($orders),
            'statusMeta' => $statusMeta,
        ];
    }
}
