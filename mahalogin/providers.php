<?php
namespace Mahamir\Login;

defined('ABSPATH') || exit;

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
    guard('google', is_user_logged_in());
    if (!google_ready() || !quota('google_start', ip(), 30, 600)) {
        redirect('google', 'unavailable');
    }
    $uid = get_current_user_id();
    if ($uid && !visitor_account(wp_get_current_user())) {
        redirect('', 'denied');
    }
    $state = token();
    $verifier = token();
    $session = $uid ? wp_get_session_token() : '';
    $return = shop_return(input($_POST, 'mh_return', 24));
    if (!set_transient(key_for('google', $state), [$verifier, $uid, $session, $return], 600)) {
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
    if (!google_ready() || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' ||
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
    $email = is_string($profile['email'] ?? null) ? strtolower($profile['email']) : '';
    if (!is_string($sub) || !preg_match('/^[0-9]{1,128}$/D', $sub) || !is_email($email) ||
        ($profile['email_verified'] ?? null) !== true) {
        redirect('google', 'invalid');
    }
    // A verified third-party email alone does not establish current mailbox ownership.
    $domain = substr(strrchr($email, '@'), 1);
    $hosted_domain = $profile['hd'] ?? '';
    $authoritative_email = $domain === 'gmail.com' ||
        (is_string($hosted_domain) && $hosted_domain !== '' && strtolower($hosted_domain) === $domain);
    $result = locked('identity', static function () use ($sub, $email, $flow, $authoritative_email) {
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
        return resolve_google_guest($sub, $email, $authoritative_email);
    });
    if (!$result instanceof \WP_User || !visitor_account($result)) {
        $temporary_error = is_wp_error($result) && in_array($result->get_error_code(), ['unavailable', 'busy'], true);
        redirect('google', $temporary_error ? 'unavailable' : 'conflict');
    }
    if ($flow[1]) {
        redirect('', 'linked');
    }
    finish($result, $flow[3] ?? '');
}

function resolve_google_guest(string $sub, string $email, bool $authoritative_email) {
    if (!$authoritative_email) {
        return new \WP_Error('conflict');
    }
    $user = get_user_by('email', $email);
    if ($user) {
        if (!visitor_account($user) || get_user_meta($user->ID, '_mahalogin_google', true) ||
            !get_user_meta($user->ID, '_mahalogin_email_verified', true)) {
            return new \WP_Error('conflict');
        }
        return store_identity($user->ID, 'google', $sub) ? $user : new \WP_Error('unavailable');
    }
    if (!settings()['signup']) {
        return new \WP_Error('conflict');
    }
    return activate_identity(create_user($email), 'google', $sub);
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
