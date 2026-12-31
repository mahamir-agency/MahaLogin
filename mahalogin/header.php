<?php
namespace Mahamir\Login;

defined('ABSPATH') || exit;

function header_account(): string {
    $page = (int) settings()['page'];
    if (!$page || get_post_status($page) !== 'publish') {
        return '';
    }

    $member = is_user_logged_in();
    $label = custom_text('shortcut_member', 'حساب کاربری');
    ob_start();
    ?>
    <details class="mhl-header-control" lang="fa" dir="rtl">
        <summary aria-label="<?php echo esc_attr($label); ?>">
            <svg class="mhl-header-person" aria-hidden="true" viewBox="0 0 24 24" fill="none" width="20" height="20">
                <circle cx="12" cy="7.5" r="3.2"/>
                <path d="M5.5 20v-1.6a4.8 4.8 0 0 1 4.8-4.8h3.4a4.8 4.8 0 0 1 4.8 4.8V20"/>
            </svg>
            <span class="mhl-header-label"><?php echo esc_html($label); ?></span>
            <svg class="mhl-header-chevron" aria-hidden="true" viewBox="0 0 16 16" fill="none" width="14" height="14">
                <path d="m4 6 4 4 4-4"/>
            </svg>
        </summary>
        <div class="mhl-header-panel">
            <?php if ($member) : ?>
                <a href="<?php echo esc_url(account_url()); ?>">مشاهدهٔ حساب</a>
                <?php form_start('logout'); ?>
                    <button type="submit">خروج از حساب</button>
                </form>
            <?php else : ?>
                <a href="<?php echo esc_url(account_url()); ?>">
                    <img src="<?php echo esc_url(asset('google-g.png')); ?>" width="16" height="16" alt="">
                    <?php echo settings()['signup'] ? 'ورود یا ثبت‌نام با گوگل' : 'ورود با گوگل'; ?>
                </a>
            <?php endif; ?>
        </div>
    </details>
    <?php
    return (string) ob_get_clean();
}

add_action('wp_enqueue_scripts', static function () {
    $page = (int) settings()['page'];
    if (!$page || get_post_status($page) !== 'publish') {
        return;
    }
    enqueue_brand_font();
    wp_enqueue_style('mahalogin-header', asset('header.css'), [], VERSION);
    wp_enqueue_script('mahalogin-header', asset('header.js'), [], VERSION, ['in_footer' => true, 'strategy' => 'defer']);
});

add_action('wp_footer', static function () {
    $control = header_account();
    if ($control !== '') {
        echo '<template id="mhl-account-control-template">' . $control . '</template>';
    }
}, 5);

add_shortcode('mahalogin_header_account', __NAMESPACE__ . '\header_account');

add_filter('rocket_delay_js_exclusions', static function (array $exclusions): array {
    $exclusions[] = '/mahalogin/assets/header.js';
    return $exclusions;
});
