<?php
namespace Mahamir\Login;

defined('ABSPATH') || exit;

require_once __DIR__ . '/admin.php';

function asset(string $file): string {
    return plugins_url('assets/' . $file, __FILE__);
}

function logo(): string {
    return (settings()['logo'] ? wp_get_attachment_image_url(settings()['logo'], 'medium') : false)
        ?: asset('mahamir-logo.png');
}

function form_start(string $action): void {
    printf('<form action="%s" method="post" class="mhl-form">', esc_url(endpoint($action)));
    wp_nonce_field('mhl_' . $action, '_mhl_nonce', false);
}

function notice(): void {
    $messages = [
        'profile_saved' => [true, 'نام نمایشی ذخیره شد.'],
        'bad_name' => [false, 'نام نمایشی باید بین ۱ تا ۶۰ کاراکتر باشد.'],
        'linked' => [true, 'حساب گوگل متصل شد.'],
        'logged_out' => [true, 'از حساب خارج شدید.'],
        'invalid' => [false, 'ورود با گوگل کامل نشد. دوباره روی دکمهٔ گوگل بزنید.'],
        'unavailable' => [false, 'ارتباط با گوگل موقتاً در دسترس نیست. کمی بعد دوباره تلاش کنید.'],
        'conflict' => [false, 'ورود با این حساب گوگل انجام نشد. اگر قبلاً حساب مهامیر داشته‌اید، با پشتیبانی تماس بگیرید.'],
        'denied' => [false, 'این گزینه برای حساب شما در دسترس نیست.'],
    ];
    $code = input($_GET, 'mh_notice', 40);
    if (isset($messages[$code])) {
        [$ok, $message] = $messages[$code];
        printf('<p class="mhl-notice %s" role="%s">%s</p>', $ok ? 'mhl-ok' : 'mhl-error',
            $ok ? 'status' : 'alert', esc_html($message));
    }
}

function google_button(string $label, string $variant = '', string $return = ''): void {
    printf('<form action="%s" method="post" class="mhl-google-form %s" lang="fa" dir="rtl">',
        esc_url(endpoint('google')), esc_attr($variant));
    // Guest origin validation keeps this form usable on cached public pages.
    if (is_user_logged_in()) {
        wp_nonce_field('mhl_google', '_mhl_nonce', false);
    }
    if ($return !== '') {
        printf('<input type="hidden" name="mh_return" value="%s">', esc_attr($return));
    }
    ?>
    <button type="submit" class="mhl-google">
        <img src="<?php echo esc_url(asset('google-g.png')); ?>" width="18" height="18" alt="">
        <span><?php echo esc_html($label); ?></span>
    </button>
    </form>
    <?php
}

function profile_panel(\WP_User $user): void {
    form_start('save_profile'); ?>
    <label>نام نمایشی <input type="text" name="display_name" autocomplete="nickname" maxlength="60"
        value="<?php echo esc_attr($user->display_name); ?>" required></label>
    <button type="submit" class="mhl-primary">ذخیره نام نمایشی</button></form>
    <p class="mhl-back"><a href="<?php echo esc_url(account_url()); ?>">بازگشت به حساب</a></p>
    <?php
}

function account_panel(string $view): void {
    $user = wp_get_current_user();
    if ($view === 'profile' && visitor_account($user)) {
        profile_panel($user);
        return;
    }
    ?>
    <div class="mhl-member-head">
        <span class="mhl-member-avatar" aria-hidden="true"><?php echo esc_html(mb_substr($user->display_name, 0, 1)); ?></span>
        <div class="mhl-status"><strong><?php echo esc_html($user->display_name); ?></strong><span>وارد حساب شده‌اید</span></div>
        <?php if (visitor_account($user)) : ?>
            <a href="<?php echo esc_url(account_url(['mh_view' => 'profile'])); ?>">ویرایش نام</a>
        <?php endif; ?>
    </div>
    <?php if (visitor_account($user)) :
        $google_linked = (bool) get_user_meta($user->ID, '_mahalogin_google', true);
        ?>
        <dl class="mhl-member-details">
            <div><dt>ایمیل حساب</dt><dd><?php if ($user->user_email) : ?><bdi><?php echo esc_html($user->user_email); ?></bdi><?php else : ?>اضافه نشده<?php endif; ?></dd></div>
            <div><dt>حساب گوگل</dt><dd><?php echo $google_linked ? 'متصل' : 'متصل نشده'; ?></dd></div>
        </dl>
        <?php if (google_ready() && !$google_linked) : ?>
            <p class="mhl-copy">حساب گوگل خود را وصل کنید تا در ورود بعدی از آن استفاده کنید.</p>
            <?php google_button('اتصال حساب گوگل'); ?>
        <?php endif; ?>
    <?php endif;
    form_start('logout'); ?>
    <button class="mhl-secondary" type="submit">خروج از حساب</button></form>
    <?php
}

function guest_panel(bool $register, string $return): void {
    if (!google_ready()) {
        echo '<p class="mhl-copy" role="status">ورود با گوگل در حال حاضر در دسترس نیست.</p>';
        return;
    }
    $signup = (bool) settings()['signup'];
    ?>
    <p class="mhl-copy"><?php echo $register ? 'حساب گوگل خود را انتخاب کنید تا حساب مهامیر ساخته شود.' :
        ($signup ? 'حساب گوگل خود را انتخاب کنید. در اولین ورود، حساب مهامیر برایتان ساخته می‌شود.' :
        'برای ورود به حساب مهامیر، حساب گوگل متصل را انتخاب کنید.'); ?></p>
    <?php google_button($register ? 'ثبت‌نام با گوگل' : 'ادامه با گوگل', '', $return); ?>
    <?php if ($signup) : ?>
        <p class="mhl-alternate">
            <?php echo $register ? 'قبلاً حساب ساخته‌اید؟' : 'اولین بار است به مهامیر می‌آیید؟'; ?>
            <a href="<?php echo esc_url(account_url(array_filter([
                'mh_view' => $register ? '' : 'register', 'mh_return' => $return,
            ]))); ?>">
                <?php echo $register ? 'ورود به حساب' : 'ساخت حساب'; ?>
            </a>
        </p>
    <?php endif;
}

function enqueue_brand_font(): void {
    $path = 'elementor-pro/megatheme/includes/fonts/iranyekanx/fontface.css';
    if (is_readable(WP_PLUGIN_DIR . '/' . $path)) {
        wp_enqueue_style('mahalogin-iran-yekan', plugins_url($path));
    }
}

function enqueue_login_assets(): void {
    enqueue_brand_font();
    wp_enqueue_style('mahalogin', asset('login.css'), [], VERSION);
}

function front($attributes = []): string {
    if (is_admin() && !wp_doing_ajax()) {
        return '';
    }
    enqueue_login_assets();
    $heading = shortcode_atts(['heading' => 'h2'], $attributes)['heading'] === 'h1' ? 'h1' : 'h2';
    $view = input($_GET, 'mh_view', 30);
    $signed_in = is_user_logged_in();
    $register = !$signed_in && $view === 'register' && settings()['signup'];
    $title = match (true) {
        $signed_in && $view === 'profile' && visitor_account(wp_get_current_user()) => 'ویرایش حساب',
        $signed_in => 'حساب کاربری',
        $register => 'ساخت حساب مهامیر',
        default => custom_text('login_title', 'ورود به مهامیر'),
    };

    ob_start();
    ?>
    <section class="mhl-shell" lang="fa" dir="rtl" aria-label="حساب کاربری مهامیر">
        <div class="mhl-brand">
            <a href="<?php echo esc_url(home_url('/')); ?>" aria-label="صفحهٔ اصلی مهامیر">
                <img src="<?php echo esc_url(logo()); ?>" alt="مهامیر" width="160" height="100">
            </a>
            <p><?php echo esc_html(custom_text('brand_title', 'رشد دیجیتال از اینجا شروع می‌شود.')); ?></p>
        </div>
        <div class="mhl-card">
            <?php printf('<%1$s>%2$s</%1$s>', $heading, esc_html($title)); ?>
            <?php notice();
            if ($signed_in) {
                account_panel($view);
            } else {
                guest_panel($register, shop_return(input($_GET, 'mh_return', 24)));
            } ?>
        </div>
    </section>
    <?php
    return (string) ob_get_clean();
}
add_shortcode('mahalogin', __NAMESPACE__ . '\front');
