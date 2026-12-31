<?php
namespace Mahamir\Login;

defined('ABSPATH') || exit;

// Keep WordPress staff and administrative sign-in available.
add_filter('wp_authenticate_user', static function ($user) {
    if ($user instanceof \WP_User && visitor_account($user)) {
        return new \WP_Error('mahalogin_google_only', 'برای ورود به حساب مهامیر از حساب گوگل استفاده کنید.');
    }
    return $user;
}, 30);

add_filter('allow_password_reset', static function ($allowed, $id) {
    $user = get_user_by('id', $id);
    return $user && visitor_account($user) ? false : $allowed;
}, 30, 2);

add_filter('pre_option_users_can_register', '__return_zero');
foreach ([
    'woocommerce_enable_myaccount_registration',
    'woocommerce_enable_signup_and_login_from_checkout',
    'woocommerce_enable_checkout_login_reminder',
] as $option) {
    add_filter('pre_option_' . $option, static fn() => 'no');
}

function shop_return(string $value): string {
    return in_array($value, ['checkout', 'shop_account'], true) ? $value : '';
}

add_action('wp', static function () {
    remove_action('woodmart_before_wp_footer', 'woodmart_sidebar_login_form', 160);
});

add_action('wp_print_footer_scripts', static function () {
    if (!is_user_logged_in()) {
        wp_dequeue_script('wd-login-sidebar');
    }
}, 1);

add_action('template_redirect', static function () {
    if (is_user_logged_in() || !function_exists('is_account_page') || !is_account_page() ||
        !settings()['page'] || get_post_status(settings()['page']) !== 'publish' ||
        is_page((int) settings()['page'])) {
        return;
    }
    nocache_headers();
    wp_safe_redirect(account_url(['mh_return' => 'shop_account']));
    exit;
}, 20);

function checkout_account_link(): string {
    if (is_user_logged_in() || !settings()['page'] || get_post_status(settings()['page']) !== 'publish') {
        return '';
    }
    enqueue_brand_font();
    wp_enqueue_style('mahalogin-shortcut', asset('shortcut.css'), [], VERSION);
    return sprintf('<p class="mhl-checkout-account" dir="rtl" lang="fa"><a class="mhl-inline-account" href="%s">ادامه با حساب گوگل</a></p>',
        esc_url(account_url(['mh_return' => 'checkout'])));
}

add_action('woocommerce_before_checkout_form', static function () {
    echo checkout_account_link();
}, 5);

add_filter('render_block_woocommerce/checkout', static fn(string $content): string =>
    checkout_account_link() . $content);

function checkout_login_message(): string {
    return 'برای تکمیل خرید، با حساب گوگل وارد شوید.';
}

add_filter('woocommerce_checkout_must_be_logged_in_message', __NAMESPACE__ . '\checkout_login_message');

add_action('woocommerce_after_checkout_validation', static function (array $data, \WP_Error $errors) {
    // Classic checkout can also try to create a customer when guest purchasing is disabled.
    if (!is_user_logged_in() && (WC()->checkout()->is_registration_required() || !empty($data['createaccount']))) {
        $errors->add('mahalogin_checkout_login_required', checkout_login_message());
    }
}, 20, 2);
