<?php
namespace Mahamir\Login;

defined('ABSPATH') || exit;

const PAGE_SETUP = 'mahalogin_page_setup';

function install_default_pages(): void {
    if (get_option(PAGE_SETUP) === '1') {
        return;
    }
    locked('setup_pages', static function () {
        if (get_option(PAGE_SETUP) === '1') {
            return;
        }
        $config = settings();
        foreach ([
            'page' => ['mahalogin', 'حساب مهامیر', '[mahalogin_login_page]'],
            'destination' => ['mahalogin-welcome', 'به مهامیر خوش آمدید', '[mahalogin_landing_page]'],
        ] as $option => [$slug, $title, $shortcode]) {
            $configured = $config[$option] ? get_post($config[$option]) : null;
            if ($configured && $configured->post_type === 'page' && $configured->post_status !== 'trash') {
                // Upgrade only the untouched page that MahaLogin 1.0 generated.
                if ($option === 'page' && $configured->post_name === 'mahalogin' &&
                    trim($configured->post_content) === '[mahalogin]' &&
                    !get_post_meta($configured->ID, '_elementor_edit_mode', true)) {
                    $updated = wp_update_post(['ID' => $configured->ID, 'post_content' => $shortcode], true);
                    if (is_wp_error($updated)) {
                        return;
                    }
                }
                continue;
            }
            $existing = get_posts([
                'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => 1,
                'meta_key' => '_mahalogin_default_page', 'meta_value' => $option,
            ]);
            $id = $existing ? $existing[0]->ID : wp_insert_post([
                'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title,
                'post_name' => $slug, 'post_content' => $shortcode,
                'meta_input' => ['_mahalogin_default_page' => $option],
            ], true);
            if (!$id || is_wp_error($id)) {
                return;
            }
            $config[$option] = $id;
            update_option(SETTINGS, $config, false);
        }
        update_option(PAGE_SETUP, '1', false);
    });
}

add_action('admin_init', static function () {
    if (current_user_can('manage_options')) {
        install_default_pages();
    }
});

function enqueue_stage_assets(): void {
    wp_enqueue_style('mahalogin-stage', asset('stage.css'), [], VERSION);
    if (settings()['motion']) {
        wp_enqueue_script('mahalogin-motion', asset('motion.js'), [], VERSION, true);
    }
}

function page_template(string $name): string {
    enqueue_stage_assets();
    $html = file_get_contents(__DIR__ . '/templates/' . $name . '.html');
    return is_string($html) ? do_shortcode($html) : '';
}

add_shortcode('mahalogin_login_page', static fn() => page_template('login'));
add_shortcode('mahalogin_landing_page', static fn() => page_template('landing'));
add_shortcode('mahalogin_account_url', static fn() => esc_url(account_url()));
add_shortcode('mahalogin_home_url', static fn() => esc_url(home_url('/')));
add_shortcode('mahalogin_brand_title', static fn() =>
    esc_html(is_user_logged_in() ? 'مدیریت حساب مهامیر' : custom_text('brand_title', 'رشد دیجیتال از اینجا شروع می‌شود.')));
add_shortcode('mahalogin_welcome_title', static fn() =>
    esc_html(custom_text('welcome_title', 'به مهامیر خوش اومدی.')));


add_filter('plugin_action_links_' . plugin_basename(__DIR__ . '/mahalogin.php'), static function (array $links): array {
    if (current_user_can('manage_options')) {
        array_unshift($links, '<a href="' . esc_url(admin_url_page()) . '">Settings</a>');
    }
    return $links;
});

function show_shortcut(): bool {
    $s = settings();
    return $s['shortcut'] && $s['page'] && get_post_status($s['page']) === 'publish' &&
        !is_page(array_filter([(int) $s['page'], (int) $s['destination']])) &&
        (ready('email') || ready('google') || ready('sms'));
}

add_action('wp_enqueue_scripts', static function () {
    if (show_shortcut()) {
        wp_enqueue_style('mahalogin-shortcut', asset('shortcut.css'), [], VERSION);
    }
});

add_action('wp_footer', static function () {
    if (!show_shortcut()) {
        return;
    }
    printf('<a class="mhl-floating-account" dir="rtl" lang="fa" href="%s">' .
        '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" focusable="false">' .
        '<circle cx="12" cy="8" r="3"/><path d="M5 20v-2a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v2" stroke-linecap="round"/></svg>%s</a>',
        esc_url(account_url()), esc_html(account_link_label()));
});

function uses_clean_layout(): bool {
    if (!is_page() || is_preview()) {
        return false;
    }
    $id = get_queried_object_id();
    $s = settings();
    if (!in_array($id, [(int) $s['page'], (int) $s['destination']], true)) {
        return false;
    }
    if ($s['layout'] !== 'auto') {
        return $s['layout'] === 'clean';
    }
    $page = get_post($id);
    if (!$page || get_post_meta($id, '_elementor_edit_mode', true)) {
        return false;
    }
    // Match our default page content, including pages built by earlier versions.
    return in_array(trim($page->post_content), [
        '[mahalogin_login_page]', '[mahalogin_landing_page]', '[mahalogin]',
    ], true);
}

add_filter('template_include', static function (string $template): string {
    return uses_clean_layout() ? __DIR__ . '/templates/clean-page.php' : $template;
}, 99);

add_action('wp_enqueue_scripts', static function () {
    if (!uses_clean_layout()) {
        return;
    }
    wp_enqueue_style('mahalogin-clean', asset('clean.css'), [], VERSION);
    $page = get_queried_object();
    if (has_shortcode($page->post_content, 'mahalogin_login_page')) {
        enqueue_login_assets();
        enqueue_stage_assets();
    } elseif (has_shortcode($page->post_content, 'mahalogin_landing_page')) {
        enqueue_stage_assets();
    }
});

add_shortcode('mahalogin_account_link', static function (): string {
    if (!settings()['page'] || get_post_status(settings()['page']) !== 'publish') {
        return '';
    }
    wp_enqueue_style('mahalogin-shortcut', asset('shortcut.css'), [], VERSION);
    return '<a class="mhl-inline-account" dir="rtl" lang="fa" href="' . esc_url(account_url()) .
        '">' . esc_html(account_link_label()) . '</a>';
});

function account_link_label(): string {
    return is_user_logged_in() ? custom_text('shortcut_member', 'حساب کاربری') : custom_text('shortcut_guest', 'ورود / ثبت‌نام');
}
