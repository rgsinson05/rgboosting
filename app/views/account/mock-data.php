<?php

declare(strict_types=1);

/**
 * RG Boosting — My Account & Settings frontend-only mock data provider.
 * No SQL queries, database mutations, or backend API calls are performed.
 * Ready to be replaced with a verified backend account service later.
 */

if (!function_exists('rg_generate_initials')) {
    function rg_generate_initials(string $username): string
    {
        $cleaned = trim($username);
        if ($cleaned === '') {
            return 'RG';
        }

        $parts = preg_split('/[\s._-]+/', $cleaned, -1, PREG_SPLIT_NO_EMPTY);
        if (is_array($parts) && count($parts) >= 2) {
            if (function_exists('mb_substr') && function_exists('mb_strtoupper')) {
                return mb_strtoupper(
                    mb_substr($parts[0], 0, 1, 'UTF-8') . mb_substr($parts[1], 0, 1, 'UTF-8'),
                    'UTF-8'
                );
            }
            return strtoupper(substr($parts[0], 0, 1) . substr($parts[1], 0, 1));
        }

        if (function_exists('mb_substr') && function_exists('mb_strtoupper') && function_exists('mb_strlen')) {
            $len = min(2, mb_strlen($cleaned, 'UTF-8'));
            return mb_strtoupper(mb_substr($cleaned, 0, $len, 'UTF-8'), 'UTF-8');
        }

        return strtoupper(substr($cleaned, 0, 2));
    }
}

if (!function_exists('rg_account_mock_data')) {
    /**
     * @param array<string, mixed> $user
     * @return array{username: string, email: string, memberSince: string, initials: string}
     */
    function rg_account_mock_data(array $user): array
    {
        $username = trim((string) ($user['username'] ?? ''));
        if ($username === '') {
            $username = 'rgclient';
        }

        $email = trim((string) ($user['email'] ?? ''));
        if ($email === '') {
            $email = 'client@rgboosting.example';
        }

        // Sample member-since date for frontend-only display
        $memberSince = 'January 15, 2026';

        return [
            'username' => $username,
            'email' => $email,
            'memberSince' => $memberSince,
            'initials' => rg_generate_initials($username),
        ];
    }
}
