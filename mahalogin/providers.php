<?php
namespace Mahamir\Login;

defined('ABSPATH') || exit;

/**
 * Providers accept a normalized Iranian phone and an ASCII code, returning true or WP_Error.
 * Register additional adapters through the mahalogin_sms_providers filter.
 */
function sms_providers(): array {
    return (array) apply_filters('mahalogin_sms_providers', [
        'kavenegar' => ['label' => 'کاوه‌نگار', 'send' => __NAMESPACE__ . '\\send_kavenegar'],
    ]);
}

function send_kavenegar(string $phone, string $code) {
    $key = secret('sms_key');
    if (!preg_match('/^[a-zA-Z0-9]{16,180}$/D', $key)) {
        return new \WP_Error('sms_configuration');
    }
    $result = wp_safe_remote_post('https://api.kavenegar.com/v1/' . rawurlencode($key) . '/verify/lookup.json/', [
        'timeout' => 8, 'redirection' => 0, 'limit_response_size' => 32768,
        'body' => ['receptor' => $phone, 'token' => $code, 'template' => settings()['sms_template'], 'type' => 'sms'],
    ]);
    if (is_wp_error($result)) {
        return new \WP_Error('sms_transport');
    }
    $body = json_decode(wp_remote_retrieve_body($result), true);
    $status = $body['return']['status'] ?? null;
    if (!is_int($status) && !(is_string($status) && preg_match('/^[0-9]{3}$/D', $status))) {
        return new \WP_Error('sms_protocol');
    }
    $status = (int) $status;
    if ($status === 200 && wp_remote_retrieve_response_code($result) === 200) {
        return true;
    }
    return new \WP_Error('sms_rejected', '', $status);
}

function sms_result(string $phone, string $code) {
    $provider = sms_providers()[settings()['provider']]['send'] ?? null;
    if (!is_callable($provider) || missing_configuration('sms')) {
        return new \WP_Error('sms_configuration');
    }
    $result = $provider($phone, $code);
    return $result === true || is_wp_error($result) ? $result : new \WP_Error('sms_rejected');
}

function send_sms(string $phone, string $code): bool {
    return sms_result($phone, $code) === true;
}

function google_response(string $url, array $args, bool $post = false): array {
    $args += ['timeout' => 8, 'redirection' => 0, 'limit_response_size' => 32768];
    $response = $post ? wp_safe_remote_post($url, $args) : wp_safe_remote_get($url, $args);
    if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
        return [];
    }
    $data = json_decode(wp_remote_retrieve_body($response), true);
    return is_array($data) ? $data : [];
}

function google_start(): never {
    guard('google');
    if (!ready('google') || !quota('google_start', ip(), 30, 600)) {
        redirect('google', 'unavailable');
    }
    $uid = get_current_user_id();
    if ($uid && !visitor_account(wp_get_current_user())) {
        redirect('', 'denied');
    }
    $state = token();
    $verifier = token();
    $session = $uid ? wp_get_session_token() : '';
    if (!set_transient(key_for('google', $state), [$verifier, $uid, $session], 600)) {
        redirect('google', 'unavailable');
    }
    cookie('google', $state, 600);
    $url = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
        'client_id' => settings()['google_id'], 'redirect_uri' => endpoint('google_callback'),
        'response_type' => 'code', 'scope' => 'openid email', 'prompt' => 'select_account',
        'state' => $state, 'code_challenge_method' => 'S256',
        'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
    ], '', '&', PHP_QUERY_RFC3986);
    wp_redirect($url, 303, 'MahaLogin');
    exit;
}

function google_callback(): never {
    nocache_headers();
    header('Referrer-Policy: no-referrer');
    $state = input($_GET, 'state', 64);
    if (!ready('google') || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' ||
        $state === '' || !hash_equals(browser_token('google'), $state)) {
        redirect('google', 'invalid');
    }
    cookie('google', '', 0);
    $key = key_for('google', $state);
    $flow = locked($key, static function () use ($key) {
        $data = get_transient($key);
        return delete_transient($key) ? $data : false;
    });
    $code = input($_GET, 'code', 2048);
    if (!is_array($flow) || $code === '' || $flow[1] !== get_current_user_id() ||
        ($flow[1] && !hash_equals($flow[2], wp_get_session_token()))) {
        redirect('google', 'invalid');
    }
    $tokens = google_response('https://oauth2.googleapis.com/token', ['body' => [
        'code' => $code, 'client_id' => settings()['google_id'], 'client_secret' => secret('google_secret'),
        'redirect_uri' => endpoint('google_callback'), 'grant_type' => 'authorization_code',
        'code_verifier' => $flow[0],
    ]], true);
    $access = $tokens['access_token'] ?? '';
    if (!is_string($access) || !preg_match('/^[A-Za-z0-9._~+\/=\-]{20,2048}$/D', $access)) {
        redirect('google', 'unavailable');
    }
    // Use the official UserInfo endpoint with the access token from our server-side exchange.
    $profile = google_response('https://openidconnect.googleapis.com/v1/userinfo', [
        'headers' => ['Authorization' => 'Bearer ' . $access],
    ]);
    $sub = $profile['sub'] ?? '';
    $email = strtolower((string) ($profile['email'] ?? ''));
    if (!is_string($sub) || !preg_match('/^[0-9]{1,128}$/D', $sub) || !is_email($email) ||
        ($profile['email_verified'] ?? null) !== true) {
        redirect('google', 'invalid');
    }
    $result = locked('identity', static function () use ($sub, $email, $flow) {
        $owner = find_identity('google', $sub);
        if (is_wp_error($owner)) {
            return $owner;
        }
        if ($flow[1]) {
            $user = wp_get_current_user();
            $previous = get_user_meta($user->ID, '_mahalogin_google', true);
            if (!visitor_account($user) || ($owner && $owner->ID !== $user->ID) || ($previous && $previous !== $sub)) {
                return new \WP_Error('conflict');
            }
            $by_email = get_user_by('email', $email);
            if ($by_email && $by_email->ID !== $user->ID) {
                return new \WP_Error('conflict');
            }
            if (!store_identity($user->ID, 'google', $sub)) {
                return new \WP_Error('unavailable');
            }
            return $user;
        }
        if ($owner) {
            return $owner;
        }
        // Google is the email authority for Gmail. Other emails can be linked from an authenticated account.
        if (!str_ends_with($email, '@gmail.com') || email_exists($email) || !settings()['signup']) {
            return new \WP_Error('conflict');
        }
        $id = create_user($email, '');
        return activate_identity($id, 'google', $sub);
    });
    if (!$result instanceof \WP_User || !visitor_account($result)) {
        redirect('google', 'conflict');
    }
    if ($flow[1]) {
        redirect('', 'linked');
    }
    finish($result);
}

function store_identity(int $id, string $type, string $value): bool {
    $key = '_mahalogin_' . $type;
    return get_user_meta($id, $key, true) === $value || false !== update_user_meta($id, $key, $value);
}

function activate_identity($id, string $type, string $value) {
    if (is_wp_error($id)) {
        return $id;
    }
    if (!store_identity($id, $type, $value)) {
        require_once ABSPATH . 'wp-admin/includes/user.php';
        wp_delete_user($id);
        return new \WP_Error('unavailable');
    }
    return get_user_by('id', $id);
}
