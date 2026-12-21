<?php

declare(strict_types=1);

/**
 * RG Boosting — shared helper functions: JSON responses, escaping,
 * timezone display conversion, trusted proxy / HTTPS / client IP resolution,
 * security headers, and redacted structured logging.
 */

function rg_json_response(int $statusCode, array $payload): never
{
    if (!headers_sent()) {
        http_response_code($statusCode);
        rg_remove_exposed_headers();
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function rg_json_error(int $statusCode, string $message, array $errors = [], string $code = 'error'): never
{
    $payload = [
        'success' => false,
        'code' => $code,
        'message' => $message,
    ];
    if ($errors !== []) {
        $payload['errors'] = $errors;
    }
    rg_json_response($statusCode, $payload);
}

function rg_json_success(array $data = [], int $statusCode = 200, string $message = ''): never
{
    $payload = ['success' => true];
    if ($message !== '') {
        $payload['message'] = $message;
    }
    foreach ($data as $key => $value) {
        $payload[$key] = $value;
    }
    rg_json_response($statusCode, $payload);
}

/**
 * Read and decode a JSON request body.
 * Returns null when the body is not valid JSON or not an object.
 */
function rg_read_json_body(): ?array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return null;
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return null;
    }
    return $decoded;
}

/**
 * Require the request to use a specific HTTP method; otherwise emit 405.
 */
function rg_require_method(string $method): void
{
    $actual = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if ($actual !== strtoupper($method)) {
        if (!headers_sent()) {
            header('Allow: ' . strtoupper($method));
        }
        rg_json_error(405, 'Method not allowed.', [], 'method_not_allowed');
    }
}

/**
 * HTML-escape a value for safe output in templates.
 */
function rg_e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Per-request CSP nonce for inline <script nonce="..."> tags.
 */
function rg_csp_nonce(): string
{
    static $nonce = null;
    if ($nonce === null) {
        $nonce = base64_encode(random_bytes(16));
    }
    return $nonce;
}

/**
 * Remove PHP version exposure headers where permitted.
 */
function rg_remove_exposed_headers(): void
{
    if (!headers_sent() && function_exists('header_remove')) {
        header_remove('X-Powered-By');
    }
}

/**
 * Send hardened HTTP security headers compatible with the existing frontend.
 * HSTS is emitted ONLY for production HTTPS requests.
 */
function rg_send_security_headers(bool $isApi = false): void
{
    if (headers_sent()) {
        return;
    }

    rg_remove_exposed_headers();

    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header('Cross-Origin-Opener-Policy: same-origin');

    if ($isApi) {
        header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'; base-uri 'none'");
    } else {
        $nonce = rg_csp_nonce();
        $csp = implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
            "font-src 'self' https://fonts.gstatic.com",
            "img-src 'self' data:",
            "connect-src 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
            "base-uri 'self'",
            "object-src 'none'",
        ]);
        header('Content-Security-Policy: ' . $csp);
    }

    $appEnv = strtolower((string) rg_env('APP_ENV', 'local'));
    $hstsEnabled = rg_env_bool('HSTS_ENABLED', $appEnv === 'production');
    if ($hstsEnabled && $appEnv === 'production' && rg_is_https()) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

/**
 * Return the configured display timezone (falls back to UTC if invalid).
 */
function rg_display_timezone(): DateTimeZone
{
    static $tz = null;
    if ($tz instanceof DateTimeZone) {
        return $tz;
    }

    $name = trim((string) rg_env('APP_TIMEZONE', 'Asia/Manila'));
    try {
        $tz = new DateTimeZone($name !== '' ? $name : 'UTC');
    } catch (Throwable) {
        $tz = new DateTimeZone('UTC');
    }
    return $tz;
}

/**
 * Parse a UTC database timestamp and format it in APP_TIMEZONE for display.
 */
function rg_format_datetime(?string $utcDatetime, string $format = 'M j, Y · g:i A', string $fallback = '—'): string
{
    if ($utcDatetime === null || trim($utcDatetime) === '') {
        return $fallback;
    }

    try {
        $dt = new DateTimeImmutable($utcDatetime, new DateTimeZone('UTC'));
        return $dt->setTimezone(rg_display_timezone())->format($format);
    } catch (Throwable) {
        return $fallback;
    }
}

/**
 * Return configured trusted proxy IPs/CIDRs from TRUSTED_PROXIES (empty by default).
 *
 * @return list<string>
 */
function rg_trusted_proxies(): array
{
    $raw = (string) rg_env('TRUSTED_PROXIES', '');
    if (trim($raw) === '') {
        return [];
    }

    $proxies = [];
    foreach (explode(',', $raw) as $entry) {
        $trimmed = trim($entry);
        if ($trimmed !== '') {
            $proxies[] = $trimmed;
        }
    }
    return $proxies;
}

/**
 * Check whether an IP address matches an exact IP or CIDR range (IPv4 or IPv6).
 */
function rg_ip_in_cidr(string $ip, string $cidr): bool
{
    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
        return false;
    }

    if (!str_contains($cidr, '/')) {
        return filter_var($cidr, FILTER_VALIDATE_IP) !== false
            && inet_pton($ip) === inet_pton($cidr);
    }

    [$subnet, $prefixStr] = explode('/', $cidr, 2);
    if (!filter_var($subnet, FILTER_VALIDATE_IP) || !ctype_digit($prefixStr)) {
        return false;
    }

    $ipBin = inet_pton($ip);
    $subnetBin = inet_pton($subnet);
    if ($ipBin === false || $subnetBin === false || strlen($ipBin) !== strlen($subnetBin)) {
        return false;
    }

    $maxBits = strlen($ipBin) * 8;
    $prefix = (int) $prefixStr;
    if ($prefix < 0 || $prefix > $maxBits) {
        return false;
    }

    $fullBytes = intdiv($prefix, 8);
    $remainderBits = $prefix % 8;

    if ($fullBytes > 0 && substr($ipBin, 0, $fullBytes) !== substr($subnetBin, 0, $fullBytes)) {
        return false;
    }

    if ($remainderBits > 0) {
        $mask = (0xFF << (8 - $remainderBits)) & 0xFF;
        if ((ord($ipBin[$fullBytes]) & $mask) !== (ord($subnetBin[$fullBytes]) & $mask)) {
            return false;
        }
    }

    return true;
}

/**
 * Determine whether the immediate connecting address is a configured trusted proxy.
 */
function rg_is_trusted_proxy(string $ip): bool
{
    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
        return false;
    }

    foreach (rg_trusted_proxies() as $proxy) {
        if (rg_ip_in_cidr($ip, $proxy)) {
            return true;
        }
    }
    return false;
}

/**
 * Determine whether the current request is served over HTTPS.
 * Only trusts X-Forwarded-Proto when REMOTE_ADDR is a configured trusted proxy.
 */
function rg_is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
        return true;
    }

    $remoteAddr = is_string($_SERVER['REMOTE_ADDR'] ?? null) ? trim($_SERVER['REMOTE_ADDR']) : '';
    if ($remoteAddr !== '' && rg_is_trusted_proxy($remoteAddr)) {
        $forwardedProto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';
        if (is_string($forwardedProto) && $forwardedProto !== '') {
            $firstProto = strtolower(trim(explode(',', $forwardedProto)[0]));
            if ($firstProto === 'https') {
                return true;
            }
        }
    }

    return false;
}

/**
 * Whether session cookies must carry the Secure attribute.
 */
function rg_cookie_is_secure(): bool
{
    return rg_env_bool('SESSION_COOKIE_SECURE', false) || rg_is_https();
}

/**
 * Resolve client IP from server-derived REMOTE_ADDR.
 * X-Forwarded-For is ignored unless REMOTE_ADDR matches a configured trusted proxy.
 */
function rg_client_ip(): string
{
    $remoteAddr = is_string($_SERVER['REMOTE_ADDR'] ?? null) ? trim($_SERVER['REMOTE_ADDR']) : '';
    if ($remoteAddr === '' || !filter_var($remoteAddr, FILTER_VALIDATE_IP)) {
        return '0.0.0.0';
    }

    if (!rg_is_trusted_proxy($remoteAddr)) {
        return $remoteAddr;
    }

    $forwardedFor = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
    if (!is_string($forwardedFor) || trim($forwardedFor) === '') {
        return $remoteAddr;
    }

    // Walk right-to-left skipping trusted proxy hops to pick the closest untrusted client IP.
    $hops = array_reverse(array_map('trim', explode(',', $forwardedFor)));
    foreach ($hops as $hop) {
        if (!filter_var($hop, FILTER_VALIDATE_IP)) {
            continue;
        }
        if (!rg_is_trusted_proxy($hop)) {
            return $hop;
        }
    }

    return $remoteAddr;
}

/**
 * Recursively redact sensitive keys and credential-like values before logging.
 */
function rg_redact_log_context(mixed $value, string $key = ''): mixed
{
    $sensitiveKeyPattern = '/password|passwd|pwd|secret|token|csrf|session|cookie|authorization|api_?key|credential|passphrase|dsn|db_pass|private_?key/i';
    if ($key !== '' && preg_match($sensitiveKeyPattern, $key)) {
        return '[REDACTED]';
    }

    if (is_array($value)) {
        $sanitized = [];
        foreach ($value as $k => $v) {
            $sanitized[$k] = rg_redact_log_context($v, is_string($k) ? $k : '');
        }
        return $sanitized;
    }

    if (is_string($value)) {
        // Mask raw password hashes, Bearer tokens, or session cookie strings if accidentally passed.
        if (preg_match('/\$(?:2[axy]|argon2(?:i|id))\$/i', $value)) {
            return '[REDACTED_HASH]';
        }
        $value = (string) preg_replace('/Bearer\s+[A-Za-z0-9._\-~+\/=]+/i', 'Bearer [REDACTED]', $value);
        $value = (string) preg_replace('/(PHPSESSID|rgboosting_session)=[^;\s&]+/i', '$1=[REDACTED]', $value);
        return $value;
    }

    return $value;
}

/**
 * Structured server-side log in UTC (redacts sensitive fields automatically).
 */
function rg_log(string $channel, string $message, array $context = []): void
{
    $safeChannel = (string) preg_replace('/[^A-Za-z0-9_\-]/', '', $channel);
    if ($safeChannel === '') {
        $safeChannel = 'app';
    }
    $safeMessage = str_replace(["\r", "\n"], ' ', $message);
    $safeContext = $context === [] ? [] : rg_redact_log_context($context);

    $line = sprintf(
        '[%s] [%s] %s %s',
        gmdate('c'),
        $safeChannel,
        $safeMessage,
        $safeContext === [] ? '' : json_encode($safeContext, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
    );
    error_log(trim($line));
}
