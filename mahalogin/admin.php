<?php
namespace Mahamir\Login;

defined('ABSPATH') || exit;

function admin_url_page(array $args = []): string {
    return add_query_arg($args + ['page' => 'mahalogin'], admin_url('admin.php'));
}

add_action('admin_menu', static function () {
    add_menu_page('مهالاگین', 'مهالاگین', 'manage_options', 'mahalogin', __NAMESPACE__ . '\admin_screen', 'dashicons-admin-users');
});
add_action('admin_init', static function () {
    global $pagenow;
    if ($pagenow === 'options-general.php' && input($_GET, 'page', 30) === 'mahalogin' &&
        current_user_can('manage_options')) {
        wp_safe_redirect(admin_url_page());
        exit;
    }
    register_setting('mahalogin', SETTINGS, ['type' => 'array', 'sanitize_callback' => __NAMESPACE__ . '\sanitize_settings']);
});

function sanitize_settings($raw): array {
    $old = settings();
    if (!current_user_can('manage_options') || !is_array($raw)) {
        return $old;
    }
    $clean = $old;
    foreach (['signup', 'shortcut'] as $flag) {
        $clean[$flag] = empty($raw[$flag]) ? 0 : 1;
    }
    foreach (['page', 'destination', 'logo'] as $field) {
        $clean[$field] = is_scalar($raw[$field] ?? null) ? absint($raw[$field]) : 0;
    }
    $layout = sanitize_key($raw['layout'] ?? '');
    $clean['layout'] = in_array($layout, ['auto', 'clean', 'theme'], true) ? $layout : 'auto';
    foreach (['brand_title' => 80, 'welcome_title' => 70, 'login_title' => 70,
        'shortcut_guest' => 36, 'shortcut_member' => 36] as $field => $limit) {
        $clean[$field] = mb_substr(sanitize_text_field($raw[$field] ?? ''), 0, $limit);
    }
    $clean['google_id'] = sanitize_text_field($raw['google_id'] ?? '');
    $candidate = sanitize_text_field($raw['google_secret'] ?? '');
    $clean['google_secret'] = $candidate === '' && empty($raw['clear_google_secret'])
        ? $old['google_secret'] : $candidate;
    return $clean;
}

function option_input(array $s, string $key, string $label, string $type = 'text'): void {
    $secret = $type === 'password';
    $name = SETTINGS . '[' . $key . ']';
    printf('<tr><th scope="row"><label for="mhl-%1$s">%2$s</label></th><td><input id="mhl-%1$s" type="%3$s" name="%4$s" value="%5$s" dir="ltr" autocomplete="off" class="regular-text">',
        esc_attr($key), esc_html($label), esc_attr($type), esc_attr($name), esc_attr($secret ? '' : $s[$key]));
    if ($key === 'logo') {
        echo ' <button id="mhl-pick-logo" type="button" class="button">انتخاب از رسانه</button>';
        echo ' <button id="mhl-clear-logo" type="button" class="button">بازگرداندن لوگوی پیش‌فرض</button>';
    }
    if ($secret) {
        if (defined('MAHALOGIN_' . strtoupper($key))) {
            echo '<p>کلید از تنظیمات سرور خوانده می‌شود.</p>';
        } elseif ($s[$key] !== '') {
            printf('<p>کلید ذخیره شده است. خالی گذاشتن فیلد، کلید فعلی را حفظ می‌کند. <label><input type="checkbox" name="%s" value="1"> حذف کلید</label></p>',
                esc_attr(SETTINGS . '[clear_' . $key . ']'));
        }
    }
    echo '</td></tr>';
}

function admin_screen(): void {
    if (!current_user_can('manage_options')) {
        return;
    }
    $s = settings();
    ?>
    <div class="wrap" lang="fa" dir="rtl">
        <h1>مهالاگین</h1>
        <p>ورود و ثبت‌نام کاربران سایت با حساب گوگل انجام می‌شود.</p>
        <?php settings_errors(); ?>
        <?php if (!is_ssl()) : ?><div class="notice notice-error"><p>مسیرهای حساب کاربری به HTTPS نیاز دارند.</p></div><?php endif; ?>
        <?php if (!$s['page']) : ?>
            <p>ابتدا یک برگه با شورت‌کد <code dir="ltr">[mahalogin]</code> منتشر کنید یا برگه را از همین‌جا بسازید.</p>
            <?php form_start('admin_page'); submit_button('ساخت برگه حساب مهامیر', 'secondary', 'submit', false); ?>
            </form>
        <?php else : ?>
            <p>برای استفاده از طرح پیش‌فرض در برگه حساب، از <code dir="ltr">[mahalogin_login_page]</code> استفاده کنید. شورت‌کد صفحه مقصد <code dir="ltr">[mahalogin_landing_page]</code> است.</p>
            <p><a href="<?php echo esc_url(account_url()); ?>">باز کردن برگه حساب</a></p>
        <?php endif; ?>
        <form method="post" action="options.php">
            <?php settings_fields('mahalogin'); ?>
            <h2>حساب کاربری</h2>
            <table class="form-table">
                <?php foreach (['signup' => 'ثبت‌نام کاربران جدید با گوگل', 'shortcut' => 'دکمهٔ شناور گوگل برای مهمان‌ها'] as $key => $label) : ?>
                    <tr><th scope="row"><?php echo esc_html($label); ?></th><td><label><input type="checkbox"
                        name="<?php echo esc_attr(SETTINGS . '[' . $key . ']'); ?>" value="1" <?php checked($s[$key]); ?>> فعال</label></td></tr>
                <?php endforeach;
                foreach (['page' => 'برگه حساب کاربری', 'destination' => 'برگه مقصد بعد از ورود'] as $key => $label) {
                    printf('<tr><th scope="row"><label for="mhl-%s">%s</label></th><td>', esc_attr($key), esc_html($label));
                    wp_dropdown_pages(['id' => 'mhl-' . $key, 'name' => SETTINGS . '[' . $key . ']', 'selected' => $s[$key],
                        'show_option_none' => 'انتخاب برگه', 'option_none_value' => 0]);
                    echo '</td></tr>';
                }
                ?>
            </table>
            <h2 id="mhl-appearance">ظاهر و دکمه حساب</h2>
            <table class="form-table">
                <tr><th scope="row"><label for="mhl-layout">قالب برگه‌ها</label></th><td>
                    <select id="mhl-layout" name="<?php echo esc_attr(SETTINGS . '[layout]'); ?>">
                    <?php foreach (['auto' => 'خودکار، طرح مینیمال برای برگه‌های پیش‌فرض', 'clean' => 'مینیمال برای هر دو برگه منتخب', 'theme' => 'استفاده از قالب سایت'] as $value => $label) : ?>
                        <option value="<?php echo esc_attr($value); ?>" <?php selected($s['layout'], $value); ?>><?php echo esc_html($label); ?></option>
                    <?php endforeach; ?>
                    </select>
                    <p class="description">حالت مینیمال، عنوان قالب و سایدبار را حذف می‌کند. در حالت خودکار، طرح‌های سفارشی Elementor از قالب انتخابی خودشان استفاده می‌کنند.</p>
                </td></tr>
                <?php
                option_input($s, 'logo', 'لوگوی فرم', 'number');
                option_input($s, 'brand_title', 'تیتر بخش تصویری ورود');
                option_input($s, 'welcome_title', 'تیتر صفحه خوشامدگویی');
                option_input($s, 'login_title', 'عنوان ورود (پیش‌فرض: ورود به مهامیر)');
                option_input($s, 'shortcut_guest', 'متن لینک هدر برای مهمان');
                option_input($s, 'shortcut_member', 'متن لینک هدر برای کاربر واردشده');
                ?>
            </table>
            <p>دکمهٔ حساب کاربری خودکار در هدر مهامیر نمایش داده می‌شود. برای هدرهای دیگر از ویجت Shortcode با <code dir="ltr">[mahalogin_header_account]</code> استفاده کنید.</p>
            <h2 id="mhl-google">ورود با Google</h2>
            <?php connection_status(); ?>
            <p>در <a href="https://console.cloud.google.com/auth/clients" target="_blank" rel="noopener noreferrer">Google Cloud</a> یک OAuth Client از نوع Web application بسازید. Client ID و Client Secret را وارد و این نشانی را کامل کپی کنید.</p>
            <p>در تنظیمات وب Google Cloud، نشانی زیر را به‌عنوان Authorized redirect URI ثبت کنید.</p>
            <p><code dir="ltr"><?php echo esc_html(endpoint('google_callback')); ?></code></p>
            <table class="form-table">
                <?php option_input($s, 'google_id', 'Google Client ID');
                option_input($s, 'google_secret', 'Google Client Secret', 'password'); ?>
            </table>
            <?php submit_button('ذخیره تنظیمات'); ?>
        </form>
    </div>
    <?php
}

add_action('admin_post_mahalogin_admin_page', static function () {
    guard('admin_page');
    if (!current_user_can('manage_options')) {
        wp_die('دسترسی ندارید.', '', ['response' => 403]);
    }
    $id = locked('create_page', static function () {
        $s = settings();
        if ($s['page'] && get_post_status($s['page']) === 'publish') {
            return $s['page'];
        }
        $id = wp_insert_post([
            'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'حساب مهامیر',
            'post_name' => 'mahalogin', 'post_content' => '[mahalogin_login_page]',
        ], true);
        if (!is_wp_error($id)) {
            $s['page'] = $id;
            update_option(SETTINGS, $s, false);
        }
        return $id;
    });
    if (is_wp_error($id)) {
        wp_die('ایجاد برگه انجام نشد.');
    }
    wp_safe_redirect(admin_url_page(), 303);
    exit;
});

add_action('edit_user_profile', static function ($user) {
    if (!current_user_can('manage_options') || !current_user_can('edit_user', $user->ID)) {
        return;
    }
    $google = get_user_meta($user->ID, '_mahalogin_google', true);
    echo '<h2>حساب گوگل مهالاگین</h2><p>';
    echo esc_html($google ? 'حساب گوگل متصل است.' : 'حساب گوگل هنوز متصل نشده است.');
    echo '</p>';
});

function connection_status(): void {
    $missing = missing_google_configuration();
    if (!is_ssl()) {
        $message = 'برای ورود با گوگل، سایت باید از HTTPS استفاده کند.';
    } elseif ($missing) {
        $message = 'برای فعال‌شدن ورود با گوگل وارد کنید: ' . implode('، ', $missing);
    } else {
        $message = 'تنظیمات ثبت شده است. ورود و ثبت‌نام را با یک حساب مجاز گوگل آزمایش کنید.';
    }
    printf('<p class="description">%s</p>', esc_html($message));
}

add_action('admin_enqueue_scripts', static function (string $hook) {
    if ($hook !== 'toplevel_page_mahalogin') {
        return;
    }
    wp_enqueue_media();
    wp_enqueue_script('mahalogin-admin', asset('admin.js'), ['media-editor'], VERSION, true);
});
