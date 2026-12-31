<?php
/**
 * Plugin Name: MahaLogin | مهالاگین
 * Description: ورود و ثبت‌نام کاربران مهامیر با حساب گوگل.
 * Version: 1.4.1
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
require_once __DIR__ . '/interface.php';
require_once __DIR__ . '/pages.php';
require_once __DIR__ . '/header.php';
require_once __DIR__ . '/site-login.php';

const SETTINGS = 'mahalogin_settings';
const VERSION = '1.4.1';

function settings(): array {
    return wp_parse_args(get_option(SETTINGS, []), [
        'signup' => 1, 'destination' => 0, 'page' => 0, 'shortcut' => 1, 'layout' => 'auto',
        'brand_title' => '', 'welcome_title' => '', 'login_title' => '',
        'shortcut_guest' => '', 'shortcut_member' => '', 'google_id' => '', 'google_secret' => '', 'logo' => 0,
    ]);
}

function secret(string $key): string {
    $constant = 'MAHALOGIN_' . strtoupper($key);
    return defined($constant) ? (string) constant($constant) : (string) settings()[$key];
}

function missing_google_configuration(): array {
    $missing = [];
    if (!preg_match('/^[A-Za-z0-9_-]+\.apps\.googleusercontent\.com$/D', settings()['google_id'])) {
        $missing[] = 'Google Client ID معتبر';
    }
    if (secret('google_secret') === '') {
        $missing[] = 'Google Client Secret';
    }
    return $missing;
}

function google_ready(): bool {
    return is_ssl() && !missing_google_configuration();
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

function finish(\WP_User $user, string $return = ''): never {
    wp_set_current_user($user->ID);
    wp_set_auth_cookie($user->ID, false, true);
    do_action('wp_login', $user->user_login, $user);
    after_login($return);
}

function after_login(string $return = ''): never {
    $id = settings()['destination'];
    $target = $id && get_post_status($id) === 'publish' ? get_permalink($id) : account_url();
    if ($return === 'checkout' && function_exists('wc_get_checkout_url')) {
        $target = wc_get_checkout_url() ?: $target;
    } elseif ($return === 'shop_account' && function_exists('wc_get_page_permalink')) {
        $target = wc_get_page_permalink('myaccount') ?: $target;
    }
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
