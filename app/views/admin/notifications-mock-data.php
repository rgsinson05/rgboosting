<?php

declare(strict_types=1);

/**
 * RG Boosting — Admin Notifications Mock Data Provider.
 *
 * FRONTEND-ONLY MOCK DATA:
 * These records are illustrative sample notifications generated strictly for
 * frontend UI/UX preview. They do NOT represent real provider API events.
 *
 * Replace rg_admin_notifications_mock_data() with a backend repository/API
 * response when notification persistence and provider monitoring are built.
 *
 * Preserved domain guarantees:
 * - Permanent history (no automatic deletion or expiration).
 * - Grouped provider events (one record per batch event, not per service/order).
 * - Separate incident and recovery notification records.
 * - Immutable historical price snapshots (latestCurrentPrice stored separately).
 * - Priority supplied directly by each record (never inferred in the frontend).
 */

if (!function_exists('rg_admin_notifications_iso_offset')) {
    /**
     * Build an ISO-8601 UTC timestamp offset from the current request time.
     */
    function rg_admin_notifications_iso_offset(int $secondsAgo): string
    {
        $ts = time() - max(0, $secondsAgo);
        return gmdate('Y-m-d\TH:i:s\Z', $ts);
    }
}

if (!function_exists('rg_admin_notifications_categories')) {
    /**
     * @return list<array{key: string, label: string, icon: string}>
     */
    function rg_admin_notifications_categories(): array
    {
        return [
            ['key' => 'price_change', 'label' => 'Price Changes', 'icon' => 'trending-up'],
            ['key' => 'connection', 'label' => 'Connection', 'icon' => 'server'],
            ['key' => 'availability', 'label' => 'Availability', 'icon' => 'layers'],
            ['key' => 'import_activity', 'label' => 'Import Activity', 'icon' => 'database'],
            ['key' => 'order_sync', 'label' => 'Order Sync', 'icon' => 'refresh-cw'],
        ];
    }
}

if (!function_exists('rg_admin_notifications_providers')) {
    /**
     * Dynamically derive available connected providers from existing admin data
     * merged with providers present in the notification records.
     *
     * @param list<array<string, mixed>> $notifications
     * @return list<array{id: string, name: string}>
     */
    function rg_admin_notifications_providers(array $notifications): array
    {
        $providersById = [];

        // Pull existing connected mock providers when the orders mock provider is available.
        if (function_exists('rg_admin_orders_mock_data')) {
            $ordersData = rg_admin_orders_mock_data();
            $existing = $ordersData['providers'] ?? [];
            if (is_array($existing)) {
                foreach ($existing as $provider) {
                    $name = trim((string) ($provider['label'] ?? $provider['key'] ?? ''));
                    if ($name === '') {
                        continue;
                    }
                    $id = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name) ?? $name);
                    $id = trim($id, '-');
                    $providersById[$id] = ['id' => $id, 'name' => $name];
                }
            }
        }

        // Merge any providers referenced by notification records.
        foreach ($notifications as $item) {
            $id = trim((string) ($item['providerId'] ?? ''));
            $name = trim((string) ($item['providerName'] ?? ''));
            if ($id !== '' && $name !== '') {
                $providersById[$id] = ['id' => $id, 'name' => $name];
            }
        }

        $providers = array_values($providersById);
        usort(
            $providers,
            static fn(array $a, array $b): int => strcasecmp($a['name'], $b['name'])
        );

        return $providers;
    }
}

if (!function_exists('rg_admin_notifications_mock_data')) {
    /**
     * Return 26 illustrative mock notifications spanning all 5 categories,
     * all 3 priority levels, multiple providers, read & unread states,
     * and realistic recent/older timestamps for pagination & filtering.
     *
     * Note: Deliberately includes newer Info/Warning records above older
     * Critical records so chronological "Newest First" sorting is verifiable.
     *
     * @return array{
     *   isMockData: bool,
     *   timezone: string,
     *   categories: list<array{key: string, label: string, icon: string}>,
     *   providers: list<array{id: string, name: string}>,
     *   notifications: list<array<string, mixed>>
     * }
     */
    function rg_admin_notifications_mock_data(): array
    {
        $t = static fn(int $minutesAgo): string => rg_admin_notifications_iso_offset($minutesAgo * 60);

        $notifications = [
            // 1. Recent INFO (newest — sits above older Critical events)
            [
                'id' => 'notif-1026',
                'providerId' => 'bulkprovider',
                'providerName' => 'BulkProvider',
                'title' => 'Service Import Completed',
                'description' => 'Scheduled catalog import finished cleanly with 18 new services added and 5 duplicates skipped.',
                'category' => 'import_activity',
                'priority' => 'info',
                'status' => 'unread',
                'createdAt' => $t(1),
                'details' => [
                    'importedAt' => $t(1),
                    'importedCount' => 18,
                    'skippedCount' => 5,
                    'failedCount' => 0,
                    'summaryNote' => 'All newly imported services are ready for review before enabling or pricing.',
                ],
            ],
            // 2. Recent WARNING — Grouped Price Change (with latest current price shifted)
            [
                'id' => 'notif-1025',
                'providerId' => 'bulkprovider',
                'providerName' => 'BulkProvider',
                'title' => 'Service Price Changes Detected',
                'description' => 'Several Instagram and Facebook services from BulkProvider updated their provider cost per 1,000 units.',
                'category' => 'price_change',
                'priority' => 'warning',
                'status' => 'unread',
                'createdAt' => $t(14),
                'details' => [
                    'currency' => 'PHP',
                    'unitLabel' => 'per 1,000',
                    'services' => [
                        [
                            'providerServiceId' => 'BP-4012',
                            'name' => 'Facebook Followers HQ',
                            'previousPrice' => 25.00,
                            'newPrice' => 30.00,
                            'latestCurrentPrice' => 32.00,
                        ],
                        [
                            'providerServiceId' => 'BP-4018',
                            'name' => 'Facebook Followers Premium',
                            'previousPrice' => 40.00,
                            'newPrice' => 45.00,
                            'latestCurrentPrice' => 45.00,
                        ],
                        [
                            'providerServiceId' => 'BP-4029',
                            'name' => 'Facebook Followers Real',
                            'previousPrice' => 50.00,
                            'newPrice' => 55.00,
                            'latestCurrentPrice' => 55.00,
                        ],
                        [
                            'providerServiceId' => 'BP-4110',
                            'name' => 'Instagram Followers · High Retention',
                            'previousPrice' => 68.00,
                            'newPrice' => 74.50,
                            'latestCurrentPrice' => 74.50,
                        ],
                        [
                            'providerServiceId' => 'BP-4119',
                            'name' => 'Instagram Reels Views · Instant',
                            'previousPrice' => 14.00,
                            'newPrice' => 12.50,
                            'latestCurrentPrice' => 12.50,
                        ],
                    ],
                ],
            ],
            // 3. CRITICAL — Major Order Sync disruption
            [
                'id' => 'notif-1024',
                'providerId' => 'bulkprovider',
                'providerName' => 'BulkProvider',
                'title' => 'Order Synchronization Disruption',
                'description' => 'Bulk status polling timed out for multiple active customer orders. Existing order statuses remain unchanged.',
                'category' => 'order_sync',
                'priority' => 'critical',
                'status' => 'unread',
                'createdAt' => $t(38),
                'details' => [
                    'eventType' => 'incident',
                    'eventLabel' => 'Sync Disruption',
                    'orderIds' => ['#RG-20485', '#RG-20482', '#RG-20479', '#RG-20476', '#RG-20473'],
                    'errorInfo' => 'HTTP 504 Gateway Timeout returned from BulkProvider /api/v2/status endpoint after 3 retry attempts.',
                    'eventTimestamp' => $t(38),
                    'recoveryDetails' => null,
                ],
            ],
            // 4. INFO — Connection Recovery (separate from earlier incident!)
            [
                'id' => 'notif-1023',
                'providerId' => 'provider-b',
                'providerName' => 'Provider B',
                'title' => 'API Connection Restored',
                'description' => 'Connectivity to Provider B has returned to normal latency across consecutive health checks.',
                'category' => 'connection',
                'priority' => 'info',
                'status' => 'unread',
                'createdAt' => $t(72),
                'details' => [
                    'eventType' => 'recovery',
                    'eventLabel' => 'Connection Restored',
                    'eventTimestamp' => $t(72),
                    'errorInfo' => null,
                    'recoveryNote' => 'Average response time stabilized at 240 ms after the previous connectivity interruption.',
                ],
            ],
            // 5. CRITICAL — Provider API Outage (earlier than recovery above)
            [
                'id' => 'notif-1022',
                'providerId' => 'provider-b',
                'providerName' => 'Provider B',
                'title' => 'Provider API Outage Detected',
                'description' => 'Requests to Provider B failed repeatedly during scheduled polling. No customer orders were marked as failed.',
                'category' => 'connection',
                'priority' => 'critical',
                'status' => 'unread',
                'createdAt' => $t(108),
                'details' => [
                    'eventType' => 'incident',
                    'eventLabel' => 'API Outage',
                    'eventTimestamp' => $t(108),
                    'errorInfo' => 'HTTP 503 Service Unavailable — upstream gateway unreachable across 5 consecutive checks.',
                    'recoveryNote' => null,
                ],
            ],
            // 6. WARNING — Grouped Service Unavailability
            [
                'id' => 'notif-1021',
                'providerId' => 'provider-c',
                'providerName' => 'Provider C',
                'title' => 'Services Marked Unavailable by Provider',
                'description' => 'Four services from Provider C are currently reported unavailable in the provider catalog.',
                'category' => 'availability',
                'priority' => 'warning',
                'status' => 'unread',
                'createdAt' => $t(165),
                'details' => [
                    'eventType' => 'unavailable',
                    'eventLabel' => 'Services Unavailable',
                    'eventTimestamp' => $t(165),
                    'services' => [
                        ['providerServiceId' => 'PC-7102', 'name' => 'TikTok Likes · Active Global'],
                        ['providerServiceId' => 'PC-7140', 'name' => 'Facebook Page Likes · PH Mix'],
                        ['providerServiceId' => 'PC-7188', 'name' => 'Instagram Reels Views · HQ'],
                        ['providerServiceId' => 'PC-7204', 'name' => 'Instagram Followers · High Retention'],
                    ],
                ],
            ],
            // 7. WARNING — Import Activity with partial failures
            [
                'id' => 'notif-1020',
                'providerId' => 'provider-d',
                'providerName' => 'Provider D',
                'title' => 'Service Import Completed with Issues',
                'description' => 'Catalog import finished for Provider D, but 2 entries could not be imported due to missing rate metadata.',
                'category' => 'import_activity',
                'priority' => 'warning',
                'status' => 'unread',
                'createdAt' => $t(245),
                'details' => [
                    'importedAt' => $t(245),
                    'importedCount' => 15,
                    'skippedCount' => 4,
                    'failedCount' => 2,
                    'summaryNote' => 'Two rows were skipped because the provider payload omitted minimum quantity and valid cost values.',
                ],
            ],
            // 8. INFO — Service Availability Recovery
            [
                'id' => 'notif-1019',
                'providerId' => 'provider-b',
                'providerName' => 'Provider B',
                'title' => 'Services Back Online',
                'description' => 'Previously unavailable TikTok and YouTube services from Provider B are available again in the provider catalog.',
                'category' => 'availability',
                'priority' => 'info',
                'status' => 'read',
                'createdAt' => $t(340),
                'details' => [
                    'eventType' => 'recovered',
                    'eventLabel' => 'Availability Restored',
                    'eventTimestamp' => $t(340),
                    'services' => [
                        ['providerServiceId' => 'PB-3011', 'name' => 'TikTok Views · Instant Start'],
                        ['providerServiceId' => 'PB-3056', 'name' => 'YouTube Watch Hours · 1,000 hrs'],
                    ],
                ],
            ],
            // 9. WARNING — Order Sync Issue (smaller scope -> Warning, not Critical)
            [
                'id' => 'notif-1018',
                'providerId' => 'provider-c',
                'providerName' => 'Provider C',
                'title' => 'Order Synchronization Issue',
                'description' => 'Status updates could not be retrieved for 3 orders from Provider C during the last polling window.',
                'category' => 'order_sync',
                'priority' => 'warning',
                'status' => 'unread',
                'createdAt' => $t(430),
                'details' => [
                    'eventType' => 'incident',
                    'eventLabel' => 'Sync Issue',
                    'orderIds' => ['#RG-20483', '#RG-20480', '#RG-20477'],
                    'errorInfo' => 'HTTP 429 Too Many Requests — rate limit reached while checking order statuses.',
                    'eventTimestamp' => $t(430),
                    'recoveryDetails' => null,
                ],
            ],
            // 10. WARNING — Intermittent Connection Latency (NOT Critical!)
            [
                'id' => 'notif-1017',
                'providerId' => 'provider-d',
                'providerName' => 'Provider D',
                'title' => 'Intermittent Connection Latency',
                'description' => 'Provider D responded slowly during two polling attempts. API remains reachable with elevated response times.',
                'category' => 'connection',
                'priority' => 'warning',
                'status' => 'read',
                'createdAt' => $t(620),
                'details' => [
                    'eventType' => 'incident',
                    'eventLabel' => 'Connection Warning',
                    'eventTimestamp' => $t(620),
                    'errorInfo' => 'Observed response times between 4.8s and 6.2s (normal threshold: 1.5s).',
                    'recoveryNote' => null,
                ],
            ],
            // 11. INFO — Order Sync Recovery
            [
                'id' => 'notif-1016',
                'providerId' => 'provider-c',
                'providerName' => 'Provider C',
                'title' => 'Order Synchronization Recovered',
                'description' => 'All previously affected Provider C orders successfully resumed automatic status synchronization.',
                'category' => 'order_sync',
                'priority' => 'info',
                'status' => 'read',
                'createdAt' => $t(1380),
                'details' => [
                    'eventType' => 'recovery',
                    'eventLabel' => 'Sync Recovered',
                    'orderIds' => ['#RG-20483', '#RG-20480', '#RG-20477'],
                    'errorInfo' => null,
                    'eventTimestamp' => $t(1380),
                    'recoveryDetails' => 'Subsequent status poll returned HTTP 200 and refreshed reliable status timestamps for all 3 orders.',
                ],
            ],
            // 12. WARNING — Older Price Change (demonstrating immutable snapshot vs latest current price!)
            [
                'id' => 'notif-1015',
                'providerId' => 'provider-b',
                'providerName' => 'Provider B',
                'title' => 'Service Price Adjustments',
                'description' => 'Three TikTok and Instagram services from Provider B recorded provider price adjustments yesterday.',
                'category' => 'price_change',
                'priority' => 'warning',
                'status' => 'read',
                'createdAt' => $t(1520),
                'details' => [
                    'currency' => 'PHP',
                    'unitLabel' => 'per 1,000',
                    'services' => [
                        [
                            'providerServiceId' => 'PB-3011',
                            'name' => 'TikTok Views · Instant Start',
                            'previousPrice' => 8.50,
                            'newPrice' => 10.00,
                            'latestCurrentPrice' => 11.20,
                        ],
                        [
                            'providerServiceId' => 'PB-3044',
                            'name' => 'Instagram Post Likes · Fast Delivery',
                            'previousPrice' => 18.00,
                            'newPrice' => 16.50,
                            'latestCurrentPrice' => 16.50,
                        ],
                        [
                            'providerServiceId' => 'PB-3089',
                            'name' => 'Facebook Post Shares · Instant',
                            'previousPrice' => 22.00,
                            'newPrice' => 26.00,
                            'latestCurrentPrice' => 24.50,
                        ],
                    ],
                ],
            ],
            // 13. WARNING — Service Unavailability (Provider B)
            [
                'id' => 'notif-1014',
                'providerId' => 'provider-b',
                'providerName' => 'Provider B',
                'title' => 'Services Temporarily Unavailable',
                'description' => 'Two high-demand services were removed from Provider B availability list pending maintenance.',
                'category' => 'availability',
                'priority' => 'warning',
                'status' => 'read',
                'createdAt' => $t(1860),
                'details' => [
                    'eventType' => 'unavailable',
                    'eventLabel' => 'Services Unavailable',
                    'eventTimestamp' => $t(1860),
                    'services' => [
                        ['providerServiceId' => 'PB-3011', 'name' => 'TikTok Views · Instant Start'],
                        ['providerServiceId' => 'PB-3056', 'name' => 'YouTube Watch Hours · 1,000 hrs'],
                    ],
                ],
            ],
            // 14. INFO — Service Import Completed (Provider C)
            [
                'id' => 'notif-1013',
                'providerId' => 'provider-c',
                'providerName' => 'Provider C',
                'title' => 'Service Import Completed',
                'description' => 'Manual import completed successfully for Provider C catalog services.',
                'category' => 'import_activity',
                'priority' => 'info',
                'status' => 'read',
                'createdAt' => $t(2140),
                'details' => [
                    'importedAt' => $t(2140),
                    'importedCount' => 24,
                    'skippedCount' => 11,
                    'failedCount' => 0,
                    'summaryNote' => 'Existing RGBoosting selling prices and active flags were left untouched.',
                ],
            ],
            // 15. WARNING — Price Change (Provider C)
            [
                'id' => 'notif-1012',
                'providerId' => 'provider-c',
                'providerName' => 'Provider C',
                'title' => 'Provider Cost Update',
                'description' => 'Two YouTube and Telegram packages from Provider C changed provider rates.',
                'category' => 'price_change',
                'priority' => 'warning',
                'status' => 'unread',
                'createdAt' => $t(2950),
                'details' => [
                    'currency' => 'PHP',
                    'unitLabel' => 'per 1,000',
                    'services' => [
                        [
                            'providerServiceId' => 'PC-7022',
                            'name' => 'YouTube Subscribers · Gradual',
                            'previousPrice' => 140.00,
                            'newPrice' => 155.00,
                            'latestCurrentPrice' => 155.00,
                        ],
                        [
                            'providerServiceId' => 'PC-7099',
                            'name' => 'Telegram Channel Members · Real',
                            'previousPrice' => 55.00,
                            'newPrice' => 60.00,
                            'latestCurrentPrice' => 58.00,
                        ],
                    ],
                ],
            ],
            // 16. INFO — Connection Recovery (Provider D)
            [
                'id' => 'notif-1011',
                'providerId' => 'provider-d',
                'providerName' => 'Provider D',
                'title' => 'Connection Latency Normalized',
                'description' => 'Provider D API response times have returned within normal operating limits.',
                'category' => 'connection',
                'priority' => 'info',
                'status' => 'read',
                'createdAt' => $t(3400),
                'details' => [
                    'eventType' => 'recovery',
                    'eventLabel' => 'Connection Restored',
                    'eventTimestamp' => $t(3400),
                    'errorInfo' => null,
                    'recoveryNote' => 'Endpoint responded in under 450 ms across 10 consecutive probes.',
                ],
            ],
            // 17. WARNING — Order Sync Issue (Provider B)
            [
                'id' => 'notif-1010',
                'providerId' => 'provider-b',
                'providerName' => 'Provider B',
                'title' => 'Partial Order Sync Timeout',
                'description' => 'Four Provider B orders experienced delayed status synchronization and will be retried automatically.',
                'category' => 'order_sync',
                'priority' => 'warning',
                'status' => 'read',
                'createdAt' => $t(4320),
                'details' => [
                    'eventType' => 'incident',
                    'eventLabel' => 'Sync Issue',
                    'orderIds' => ['#RG-20484', '#RG-20481', '#RG-20478', '#RG-20475'],
                    'errorInfo' => 'Connection reset while reading response stream from Provider B status endpoint.',
                    'eventTimestamp' => $t(4320),
                    'recoveryDetails' => null,
                ],
            ],
            // 18. INFO — Service Import Completed (Provider B)
            [
                'id' => 'notif-1009',
                'providerId' => 'provider-b',
                'providerName' => 'Provider B',
                'title' => 'Service Import Completed',
                'description' => 'Routine import added 9 new TikTok services and skipped 3 duplicates.',
                'category' => 'import_activity',
                'priority' => 'info',
                'status' => 'read',
                'createdAt' => $t(5180),
                'details' => [
                    'importedAt' => $t(5180),
                    'importedCount' => 9,
                    'skippedCount' => 3,
                    'failedCount' => 0,
                    'summaryNote' => 'Imported successfully with zero schema or rate errors.',
                ],
            ],
            // 19. CRITICAL — Older API Outage (tests Newest First sorting vs priority)
            [
                'id' => 'notif-1008',
                'providerId' => 'bulkprovider',
                'providerName' => 'BulkProvider',
                'title' => 'Extended API Outage',
                'description' => 'BulkProvider returned authentication gateway failures across scheduled checks before later recovering.',
                'category' => 'connection',
                'priority' => 'critical',
                'status' => 'read',
                'createdAt' => $t(6400),
                'details' => [
                    'eventType' => 'incident',
                    'eventLabel' => 'API Outage',
                    'eventTimestamp' => $t(6400),
                    'errorInfo' => 'HTTP 502 Bad Gateway reported from BulkProvider primary API edge.',
                    'recoveryNote' => null,
                ],
            ],
            // 20. INFO — Connection Recovery for #1008
            [
                'id' => 'notif-1007',
                'providerId' => 'bulkprovider',
                'providerName' => 'BulkProvider',
                'title' => 'API Connection Restored',
                'description' => 'BulkProvider API connectivity was restored following the edge gateway maintenance.',
                'category' => 'connection',
                'priority' => 'info',
                'status' => 'read',
                'createdAt' => $t(6310),
                'details' => [
                    'eventType' => 'recovery',
                    'eventLabel' => 'Connection Restored',
                    'eventTimestamp' => $t(6310),
                    'errorInfo' => null,
                    'recoveryNote' => 'Primary API edge returned healthy responses continuously for 15 minutes.',
                ],
            ],
            // --- Page 2 Records (default pageSize = 20) ---
            // 21. WARNING — Price Change (BulkProvider historical)
            [
                'id' => 'notif-1006',
                'providerId' => 'bulkprovider',
                'providerName' => 'BulkProvider',
                'title' => 'Bulk Price Revision',
                'description' => 'Provider rates decreased for two Telegram packages and increased for one Facebook package.',
                'category' => 'price_change',
                'priority' => 'warning',
                'status' => 'read',
                'createdAt' => $t(7800),
                'details' => [
                    'currency' => 'PHP',
                    'unitLabel' => 'per 1,000',
                    'services' => [
                        [
                            'providerServiceId' => 'BP-4201',
                            'name' => 'Telegram Channel Members · Real',
                            'previousPrice' => 62.00,
                            'newPrice' => 54.00,
                            'latestCurrentPrice' => 54.00,
                        ],
                        [
                            'providerServiceId' => 'BP-4208',
                            'name' => 'Telegram Post Views · Instant',
                            'previousPrice' => 6.00,
                            'newPrice' => 5.20,
                            'latestCurrentPrice' => 5.20,
                        ],
                        [
                            'providerServiceId' => 'BP-4255',
                            'name' => 'Facebook Page Likes · PH Mix',
                            'previousPrice' => 88.00,
                            'newPrice' => 96.00,
                            'latestCurrentPrice' => 98.50,
                        ],
                    ],
                ],
            ],
            // 22. INFO — Availability Recovery (Provider C)
            [
                'id' => 'notif-1005',
                'providerId' => 'provider-c',
                'providerName' => 'Provider C',
                'title' => 'Services Available Again',
                'description' => 'Provider C restored availability for two previously paused Instagram packages.',
                'category' => 'availability',
                'priority' => 'info',
                'status' => 'read',
                'createdAt' => $t(8900),
                'details' => [
                    'eventType' => 'recovered',
                    'eventLabel' => 'Availability Restored',
                    'eventTimestamp' => $t(8900),
                    'services' => [
                        ['providerServiceId' => 'PC-7012', 'name' => 'Instagram Story Views · Fast'],
                        ['providerServiceId' => 'PC-7045', 'name' => 'Instagram Saves · Global'],
                    ],
                ],
            ],
            // 23. WARNING — Availability Unavailable (Provider C earlier)
            [
                'id' => 'notif-1004',
                'providerId' => 'provider-c',
                'providerName' => 'Provider C',
                'title' => 'Instagram Packages Unavailable',
                'description' => 'Provider C reported temporary unavailability on two Instagram engagement services.',
                'category' => 'availability',
                'priority' => 'warning',
                'status' => 'read',
                'createdAt' => $t(9400),
                'details' => [
                    'eventType' => 'unavailable',
                    'eventLabel' => 'Services Unavailable',
                    'eventTimestamp' => $t(9400),
                    'services' => [
                        ['providerServiceId' => 'PC-7012', 'name' => 'Instagram Story Views · Fast'],
                        ['providerServiceId' => 'PC-7045', 'name' => 'Instagram Saves · Global'],
                    ],
                ],
            ],
            // 24. INFO — Order Sync Recovery (Provider B)
            [
                'id' => 'notif-1003',
                'providerId' => 'provider-b',
                'providerName' => 'Provider B',
                'title' => 'Order Synchronization Recovered',
                'description' => 'Synchronization resumed for previously timed-out Provider B orders.',
                'category' => 'order_sync',
                'priority' => 'info',
                'status' => 'read',
                'createdAt' => $t(10900),
                'details' => [
                    'eventType' => 'recovery',
                    'eventLabel' => 'Sync Recovered',
                    'orderIds' => ['#RG-20472', '#RG-20463'],
                    'errorInfo' => null,
                    'eventTimestamp' => $t(10900),
                    'recoveryDetails' => 'Provider B status checks completed normally with zero errors.',
                ],
            ],
            // 25. WARNING — Import Activity with 1 failure (BulkProvider)
            [
                'id' => 'notif-1002',
                'providerId' => 'bulkprovider',
                'providerName' => 'BulkProvider',
                'title' => 'Service Import Completed',
                'description' => 'BulkProvider import completed with 15 imported, 4 duplicates skipped, and 1 failed entry.',
                'category' => 'import_activity',
                'priority' => 'warning',
                'status' => 'read',
                'createdAt' => $t(12600),
                'details' => [
                    'importedAt' => $t(12600),
                    'importedCount' => 15,
                    'skippedCount' => 4,
                    'failedCount' => 1,
                    'summaryNote' => 'One service row failed validation due to an unsupported currency code in the mock import payload.',
                ],
            ],
            // 26. INFO — Price Change (Provider D)
            [
                'id' => 'notif-1001',
                'providerId' => 'provider-d',
                'providerName' => 'Provider D',
                'title' => 'Service Price Decrease',
                'description' => 'Provider D reduced cost rates on two promotional TikTok services.',
                'category' => 'price_change',
                'priority' => 'info',
                'status' => 'read',
                'createdAt' => $t(14800),
                'details' => [
                    'currency' => 'PHP',
                    'unitLabel' => 'per 1,000',
                    'services' => [
                        [
                            'providerServiceId' => 'PD-1102',
                            'name' => 'TikTok Followers · Refill Guaranteed',
                            'previousPrice' => 92.00,
                            'newPrice' => 84.00,
                            'latestCurrentPrice' => 84.00,
                        ],
                        [
                            'providerServiceId' => 'PD-1114',
                            'name' => 'TikTok Shares · Fast',
                            'previousPrice' => 15.00,
                            'newPrice' => 12.00,
                            'latestCurrentPrice' => 12.00,
                        ],
                    ],
                ],
            ],
        ];

        // Guarantee strict Newest First chronological ordering regardless of array order.
        usort(
            $notifications,
            static fn(array $a, array $b): int => strcmp((string) $b['createdAt'], (string) $a['createdAt'])
        );

        return [
            'isMockData' => true,
            'timezone' => rg_display_timezone()->getName(),
            'categories' => rg_admin_notifications_categories(),
            'providers' => rg_admin_notifications_providers($notifications),
            'notifications' => $notifications,
        ];
    }
}
