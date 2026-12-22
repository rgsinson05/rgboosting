<?php

declare(strict_types=1);

/**
 * RG Boosting — Add Funds page isolated mock data module.
 *
 * IMPORTANT: FRONTEND-ONLY PLACEHOLDER DATA.
 * Replace these values from the backend/config layer during future integration.
 * Do not duplicate or hardcode these values across templates or scripts.
 */

if (!function_exists('rg_add_funds_format_php')) {
    /**
     * Format a numeric amount in Philippine Pesos (consistent across balance & table).
     */
    function rg_add_funds_format_php(float $amount): string
    {
        return '₱' . number_format($amount, 2);
    }
}

if (!function_exists('rg_add_funds_mock_data')) {
    /**
     * @return array<string, mixed>
     */
    function rg_add_funds_mock_data(): array
    {
        $walletBalance = 1250.00;

        $rawTransactions = [
            [
                'amount' => 500.00,
                'dateTime' => 'Dec 22, 2026 · 09:41 AM',
                'reference' => 'GC20261222094183726451',
                'status' => 'completed',
                'statusLabel' => 'Completed',
            ],
            [
                'amount' => 1200.00,
                'dateTime' => 'Dec 21, 2026 · 07:18 PM',
                'reference' => 'GC20261221191844029318',
                'status' => 'completed',
                'statusLabel' => 'Completed',
            ],
            [
                'amount' => 300.00,
                'dateTime' => 'Dec 20, 2026 · 04:05 PM',
                'reference' => 'GC20261220160591283746',
                'status' => 'completed',
                'statusLabel' => 'Completed',
            ],
            [
                'amount' => 750.00,
                'dateTime' => 'Dec 19, 2026 · 11:27 AM',
                'reference' => 'GC20261219112756391042',
                'status' => 'completed',
                'statusLabel' => 'Completed',
            ],
            [
                'amount' => 2000.00,
                'dateTime' => 'Dec 18, 2026 · 08:52 PM',
                'reference' => 'GC20261218205218472609',
                'status' => 'completed',
                'statusLabel' => 'Completed',
            ],
            [
                'amount' => 150.00,
                'dateTime' => 'Dec 17, 2026 · 02:34 PM',
                'reference' => 'GC20261217143467209184',
                'status' => 'completed',
                'statusLabel' => 'Completed',
            ],
            [
                'amount' => 1000.00,
                'dateTime' => 'Dec 16, 2026 · 10:15 AM',
                'reference' => 'GC20261216101539841275',
                'status' => 'completed',
                'statusLabel' => 'Completed',
            ],
            [
                'amount' => 450.00,
                'dateTime' => 'Dec 14, 2026 · 06:49 PM',
                'reference' => 'GC20261214184972503619',
                'status' => 'completed',
                'statusLabel' => 'Completed',
            ],
            [
                'amount' => 800.00,
                'dateTime' => 'Dec 12, 2026 · 01:08 PM',
                'reference' => 'GC20261212130824918537',
                'status' => 'completed',
                'statusLabel' => 'Completed',
            ],
            [
                'amount' => 250.00,
                'dateTime' => 'Dec 10, 2026 · 08:23 AM',
                'reference' => 'GC20261210082361047823',
                'status' => 'completed',
                'statusLabel' => 'Completed',
            ],
        ];

        $transactions = array_map(
            static fn (array $tx): array => [
                'amount' => $tx['amount'],
                'amountFormatted' => rg_add_funds_format_php((float) $tx['amount']),
                'dateTime' => $tx['dateTime'],
                'reference' => $tx['reference'],
                'status' => $tx['status'],
                'statusLabel' => $tx['statusLabel'],
            ],
            $rawTransactions
        );

        return [
            'wallet' => [
                'amount' => $walletBalance,
                'currency' => 'PHP',
                'formatted' => rg_add_funds_format_php($walletBalance),
                'label' => 'Available Balance',
                'caption' => 'Mock wallet balance for frontend preview. Updated manually after Telegram verification.',
            ],
            'gcash' => [
                'providerLabel' => 'GCash',
                'accountName' => 'Juan D. Cruz',
                'mobileNumber' => '0917 000 0000',
                'mobileNumberCopy' => '09170000000',
                'qrImage' => '/assets/images/gcash-qr-placeholder.svg',
                'qrAlt' => 'GCash QR placeholder image — not a valid payment QR code. Replace with the official GCash QR asset.',
                'qrNotice' => 'Placeholder QR preview — replace with official GCash QR asset.',
                'isPlaceholder' => true,
            ],
            'telegram' => [
                'groupUrl' => 'https://t.me/rgboosting_official_placeholder',
                'buttonLabel' => 'Join Our Telegram Group',
                'helperText' => 'Send your payment screen recording in the official GC for verification.',
                'isPlaceholder' => true,
            ],
            'instructions' => [
                [
                    'step' => 1,
                    'text' => 'Scan the GCash QR code or copy the number.',
                ],
                [
                    'step' => 2,
                    'text' => 'Send your desired amount.',
                ],
                [
                    'step' => 3,
                    'text' => 'Save your payment screen recording.',
                ],
                [
                    'step' => 4,
                    'text' => 'Send your payment proof in the official Telegram GC.',
                ],
            ],
            'transactions' => $transactions,
        ];
    }
}
