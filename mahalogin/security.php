<?php
namespace Mahamir\Login;

defined('ABSPATH') || exit;

function input(array $source, string $name, int $max = 512): string {
    $value = $source[$name] ?? '';
    if (!is_string($value)) {
        return '';
    }
    $value = wp_unslash($value);
    return strlen($value) <= $max ? $value : '';
}

function token(): string {
    return bin2hex(random_bytes(32));
}

function key_for(string $purpose, string $value): string {
    return 'mhl_' . $purpose . '_' . hash_hmac('sha256', $value, wp_salt('auth'));
}

function cookie(string $key, string $value, int $ttl): void {
    setcookie('mhl_' . $key, $value, [
        'expires' => $ttl ? time() + $ttl : time() - HOUR_IN_SECONDS,
        'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax',
    ]);
}

function browser_token(string $key): string {
    $value = input($_COOKIE, 'mhl_' . $key, 64);
    return preg_match('/^[a-f0-9]{64}$/D', $value) ? $value : '';
}

function origin_of(string $url): string {
    $parts = wp_parse_url($url);
    if (!isset($parts['scheme'], $parts['host'])) {
        return '';
    }
    $scheme = strtolower($parts['scheme']);
    $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);
    return $scheme . '://' . strtolower($parts['host']) . ':' . $port;
}

function guard(string $action): void {
    nocache_headers();
    header('Referrer-Policy: same-origin');
    $origin = input($_SERVER, 'HTTP_ORIGIN', 2048) ?: input($_SERVER, 'HTTP_REFERER', 4096);
    if (!is_ssl() || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' ||
        origin_of($origin) !== origin_of(admin_url()) ||
        !wp_verify_nonce(input($_POST, '_mhl_nonce'), 'mhl_' . $action)) {
        wp_die('درخواست معتبر نیست. صفحه حساب کاربری را دوباره باز کنید.', '', ['response' => 403]);
    }
}

// The options table's unique index serializes changes across PHP workers.
function locked(string $scope, callable $operation) {
    global $wpdb;
    $name = 'mahalogin_lock_' . hash('sha256', $scope);
    $lease = time() + 120;
    $wpdb->query($wpdb->prepare(
        "DELETE FROM {$wpdb->options} WHERE option_name = %s AND CAST(option_value AS UNSIGNED) < %d",
        $name, time()
    ));
    $inserted = $wpdb->query($wpdb->prepare(
        "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')",
        $name, $lease
    ));
    if ($inserted !== 1) {
        return new \WP_Error('busy');
    }
    try {
        return $operation();
    } finally {
        $wpdb->delete($wpdb->options, ['option_name' => $name, 'option_value' => (string) $lease]);
    }
}

function quota(string $purpose, string $subject, int $max, int $window): bool {
    $key = key_for($purpose, $subject);
    return true === locked($key, static function () use ($key, $max, $window) {
        $now = time();
        $bucket = get_transient($key);
        if (!is_array($bucket) || $bucket['until'] <= $now) {
            $bucket = ['until' => $now + $window, 'count' => 0];
        }
        if ($bucket['count'] >= $max) {
            return false;
        }
        ++$bucket['count'];
        return set_transient($key, $bucket, max(1, $bucket['until'] - $now));
    });
}

function ip(): string {
    $raw = input($_SERVER, 'REMOTE_ADDR', 64);
    return filter_var($raw, FILTER_VALIDATE_IP) ? $raw : 'unknown';
}

function phone(string $value): string {
    $value = strtr($value, array_combine(
        preg_split('//u', '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩', -1, PREG_SPLIT_NO_EMPTY),
        str_split('01234567890123456789')
    ));
    $value = preg_replace('/[\s()-]+/u', '', trim($value)) ?? '';
    return preg_match('/^(?:0|\+98|0098|98)?(9[0-9]{9})$/D', $value, $match) ? '0' . $match[1] : '';
}

function visitor_account(\WP_User $user): bool {
    return $user->exists() && !is_super_admin($user->ID) && !empty($user->roles) &&
        !array_diff($user->roles, ['subscriber', 'customer']) &&
        !array_diff_key(array_filter($user->allcaps), array_fill_keys([
            'read', 'level_0', 'subscriber', 'customer',
        ], true));
}

function find_identity(string $kind, string $value) {
    $users = get_users([
        'meta_key' => '_mahalogin_' . $kind, 'meta_value' => $value,
        'number' => 2, 'count_total' => false,
    ]);
    return count($users) > 1 ? new \WP_Error('duplicate') : ($users[0] ?? null);
}

function create_user(string $email, string $mobile, string $password = '') {
    $login = $email ?: $mobile;
    if ($email && (strlen($login) > 60 || username_exists($login) ||
        sanitize_user($login, true) !== $login)) {
        $login = 'mhl_' . substr(hash_hmac('sha256', $email, wp_salt('auth')), 0, 32);
    }
    if (!$email && username_exists($login)) {
        return new \WP_Error('duplicate');
    }
    $user = wp_insert_user([
        'user_login' => $login, 'user_email' => $email,
        'user_pass' => $password ?: wp_generate_password(48, true, true),
        'user_nicename' => 'member-' . substr(token(), 0, 24),
        'nickname' => 'عضو مهامیر', 'display_name' => 'عضو مهامیر',
        'role' => class_exists('WooCommerce') && get_role('customer') ? 'customer' : 'subscriber',
    ]);
    if (!is_wp_error($user) && $email) {
        update_user_meta($user, '_mahalogin_email_verified', time());
    }
    return $user;
}
