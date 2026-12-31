<?php
/**
 * Plugin Name: MahaLogin | مهالاگین
 * Description: ورود و عضویت مهامیر با ایمیل، گوگل و کد پیامکی.
 * Version: 1.3.0
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * Author: Mahamir Digital Agency
 * Author URI: https://mahamir.com/
 * License: GPL-2.0-or-later
 * Text Domain: mahalogin
 */
namespace Mahamir\Login;

defined('ABSPATH') || exit;

require_once __DIR__ . '/security.php';
require_once __DIR__ . '/providers.php';
require_once __DIR__ . '/flows.php';
require_once __DIR__ . '/recovery.php';
require_once __DIR__ . '/interface.php';
require_once __DIR__ . '/pages.php';

const SETTINGS = 'mahalogin_settings';
const VERSION = '1.3.0';

function settings(): array {
    return wp_parse_args(get_option(SETTINGS, []), [
        'email' => 1, 'google' => 0, 'sms' => 0, 'signup' => 1, 'destination' => 0,
        'page' => 0, 'shortcut' => 1, 'show_unavailable' => 1, 'layout' => 'auto',
        'motion' => 1, 'brand_title' => '', 'welcome_title' => '',
        'login_title' => '', 'email_label' => '', 'google_label' => '', 'sms_label' => '',
        'shortcut_guest' => '', 'shortcut_member' => '', 'google_id' => '', 'google_secret' => '', 'sms_key' => '',
        'sms_template' => '', 'provider' => 'kavenegar', 'logo' => 0, 'otp_length' => 6,
        'otp_ttl' => 300, 'otp_attempts' => 5, 'otp_delay' => 60,
    ]);
}

function secret(string $key): string {
    $constant = 'MAHALOGIN_' . strtoupper($key);
    return defined($constant) ? (string) constant($constant) : (string) settings()[$key];
}

function missing_configuration(string $method): array {
    $s = settings();
    if ($method === 'google') {
        $missing = [];
        if (!preg_match('/^[A-Za-z0-9_-]+\.apps\.googleusercontent\.com$/D', $s['google_id'])) {
            $missing[] = 'Google Client ID معتبر';
        }
        if (secret('google_secret') === '') {
            $missing[] = 'Google Client Secret';
        }
        return $missing;
    }
    if ($method === 'sms') {
        if (!is_callable(sms_providers()[$s['provider']]['send'] ?? null)) {
            return ['درگاه پیامکی معتبر'];
        }
        if ($s['provider'] === 'kavenegar') {
            $missing = [];
            if (!preg_match('/^[a-zA-Z0-9]{16,180}$/D', secret('sms_key'))) {
                $missing[] = 'کلید API کاوه‌نگار';
            }
            if ($s['sms_template'] === '') {
                $missing[] = 'نام الگوی VerifyLookup';
            }
            return $missing;
        }
    }
    return [];
}

function ready(string $method): bool {
    return is_ssl() && !empty(settings()[$method]) && !missing_configuration($method);
}

function custom_text(string $key, string $default): string {
    return settings()[$key] ?: $default;
}

function account_url(array $args = []): string {
    $id = settings()['page'];
    $url = $id && get_post_status($id) === 'publish' ? get_permalink($id) : home_url('/');
    return add_query_arg($args, $url);
}

function endpoint(string $action): string {
    return add_query_arg('action', 'mahalogin_' . $action, admin_url('admin-post.php'));
}

function redirect(string $mode = '', string $notice = ''): never {
    $url = account_url(array_filter(['mh_view' => $mode, 'mh_notice' => $notice]));
    wp_safe_redirect($url, 303);
    exit;
}

function finish(\WP_User $user): never {
    wp_set_current_user($user->ID);
    wp_set_auth_cookie($user->ID, false, true);
    do_action('wp_login', $user->user_login, $user);
    after_login();
}

function after_login(): never {
    $id = settings()['destination'];
    $target = $id && get_post_status($id) === 'publish' ? get_permalink($id) : account_url();
    wp_safe_redirect($target, 303);
    exit;
}

register_activation_hook(__FILE__, static function ($network) {
    if ($network) {
        wp_die('مهالاگین را در پیشخوان هر سایت جداگانه فعال کنید.');
    }
    install_default_pages();
    if (!wp_next_scheduled('mahalogin_cleanup')) {
        wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', 'mahalogin_cleanup');
    }
});
register_deactivation_hook(__FILE__, static function () {
    wp_clear_scheduled_hook('mahalogin_cleanup');
});

add_action('mahalogin_cleanup', static function () {
    global $wpdb;
    $wpdb->query($wpdb->prepare(
        "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s AND CAST(option_value AS UNSIGNED) < %d",
        $wpdb->esc_like('mahalogin_lock_') . '%', time()
    ));
});

add_action('template_redirect', static function () {
    if (settings()['page'] && is_page((int) settings()['page'])) {
        nocache_headers();
        header('Referrer-Policy: same-origin');
    }
});
