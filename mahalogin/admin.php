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
    $clean = [];
    foreach (['email','google','sms','signup','shortcut','show_unavailable','motion'] as $flag) {
        $clean[$flag] = empty($raw[$flag]) ? 0 : 1;
    }
    foreach (['page','destination','logo'] as $field) {
        $clean[$field] = is_scalar($raw[$field] ?? null) ? absint($raw[$field]) : 0;
    }
    $layout = sanitize_key($raw['layout'] ?? '');
    $clean['layout'] = in_array($layout, ['auto', 'clean', 'theme'], true) ? $layout : 'auto';
    foreach (['brand_title' => 80, 'welcome_title' => 70, 'login_title' => 70, 'email_label' => 28, 'google_label' => 28, 'sms_label' => 28,
        'shortcut_guest' => 36, 'shortcut_member' => 36] as $field => $limit) {
        $clean[$field] = mb_substr(sanitize_text_field($raw[$field] ?? ''), 0, $limit);
    }
    foreach (['google_id','sms_template'] as $field) {
        $clean[$field] = sanitize_text_field($raw[$field] ?? '');
    }
    foreach (['google_secret','sms_key'] as $field) {
        $candidate = sanitize_text_field($raw[$field] ?? '');
        if ($candidate === '' && empty($raw['clear_' . $field])) {
            $candidate = $old[$field];
        }
        $clean[$field] = $candidate;
    }
    $provider = sanitize_key($raw['provider'] ?? '');
    $clean['provider'] = isset(sms_providers()[$provider]) ? $provider : 'kavenegar';
    foreach (['otp_length' => [5, 6], 'otp_ttl' => [120, 600], 'otp_attempts' => [3, 6], 'otp_delay' => [30, 120]] as $field => [$min, $max]) {
        $clean[$field] = max($min, min($max, absint($raw[$field] ?? $old[$field])));
    }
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
        <p><a href="#mhl-appearance">ظاهر و دکمه حساب</a> · <a href="#mhl-google">گوگل</a> ·
            <a href="#mhl-sms">پیامک</a> · <a href="#mhl-delivery">آزمایش ارسال</a></p>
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
                <?php foreach (['email' => 'ایمیل و رمز عبور', 'google' => 'ادامه با Google', 'sms' => 'موبایل و کد پیامکی', 'signup' => 'عضویت کاربران جدید', 'shortcut' => 'دکمه شناور ورود / حساب کاربری', 'show_unavailable' => 'نمایش تب روش‌های غیرفعال'] as $key => $label) : ?>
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
                option_input($s, 'email_label', 'متن تب ایمیل و رمز');
                option_input($s, 'google_label', 'متن تب حساب گوگل');
                option_input($s, 'sms_label', 'متن تب شماره موبایل');
                option_input($s, 'shortcut_guest', 'متن دکمه برای مهمان');
                option_input($s, 'shortcut_member', 'متن دکمه برای کاربر واردشده');
                ?>
                <tr><th scope="row">موشن بخش تصویری</th><td>
                    <label><input type="checkbox" name="<?php echo esc_attr(SETTINGS . '[motion]'); ?>"
                        value="1" <?php checked($s['motion']); ?>> واکنش به حرکت موس</label>
                </td></tr>
            </table>
            <p>برای قرار دادن دکمه حساب در هدر Elementor، از ویجت Shortcode با <code dir="ltr">[mahalogin_account_link]</code> استفاده کنید.</p>
            <h2 id="mhl-google">ورود با Google</h2>
            <?php connection_status('google'); ?>
            <p>در <a href="https://console.cloud.google.com/auth/clients" target="_blank" rel="noopener noreferrer">Google Cloud</a> یک OAuth Client از نوع Web application بسازید. Client ID و Client Secret را وارد و این نشانی را کامل کپی کنید.</p>
            <p>در تنظیمات وب Google Cloud، نشانی زیر را به‌عنوان Authorized redirect URI ثبت کنید.</p>
            <p><code dir="ltr"><?php echo esc_html(endpoint('google_callback')); ?></code></p>
            <table class="form-table">
                <?php option_input($s, 'google_id', 'Google Client ID');
                option_input($s, 'google_secret', 'Google Client Secret', 'password'); ?>
            </table>
            <h2 id="mhl-sms">پیامک</h2>
            <?php connection_status('sms'); ?>
            <table class="form-table">
                <tr><th scope="row"><label for="mhl-provider">درگاه</label></th><td>
                    <select id="mhl-provider" name="<?php echo esc_attr(SETTINGS . '[provider]'); ?>">
                        <?php foreach (sms_providers() as $key => $provider) : ?>
                            <option value="<?php echo esc_attr($key); ?>" <?php selected($s['provider'], $key); ?>><?php echo esc_html($provider['label']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </td></tr>
                <?php option_input($s, 'sms_key', 'کلید API کاوه‌نگار', 'password');
                option_input($s, 'sms_template', 'نام الگوی تأیید کاوه‌نگار');
                option_input($s, 'otp_length', 'تعداد رقم کد (۵ تا ۶)', 'number');
                option_input($s, 'otp_ttl', 'اعتبار کد به ثانیه (۱۲۰ تا ۶۰۰)', 'number');
                option_input($s, 'otp_attempts', 'سقف تلاش کد (۳ تا ۶)', 'number');
                option_input($s, 'otp_delay', 'فاصله ارسال مجدد به ثانیه (۳۰ تا ۱۲۰)', 'number'); ?>
            </table>
            <?php submit_button('ذخیره تنظیمات'); ?>
        </form>
        <h2 id="mhl-delivery">آزمایش ارسال</h2>
        <p>ارسال ایمیل با تنظیمات ارسال وردپرس انجام می‌شود. نتیجه را در صندوق ورودی و پوشه اسپم بررسی کنید.</p>
        <?php
        $test = input($_GET, 'mhl_test', 10);
        $messages = [
            'ok' => 'سرویس درخواست ارسال را پذیرفت. رسیدن پیام را در مقصد بررسی کنید.',
            'failed' => 'ارسال انجام نشد. روش ارسال، مقصد و تنظیمات سرویس را بررسی کنید.',
            'sms_config' => 'تنظیمات پیامک ناقص است. کلید API و نام الگوی تأییدشده را بررسی کنید.',
            'sms_network' => 'ارتباط وردپرس با وب‌سرویس پیامکی برقرار نشد. دسترسی خروجی HTTPS هاست را بررسی کنید.',
            'sms_protocol' => 'پاسخ قابل پردازش از وب‌سرویس پیامکی دریافت نشد.',
            'sms_reject' => 'وب‌سرویس پیامکی درخواست را رد کرد. وضعیت پنل و گزارش ارسال را بررسی کنید.',
        ];
        if (isset($messages[$test])) :
            $ok = $test === 'ok';
            $service_code = input($_GET, 'mhl_code', 3); ?>
            <div class="notice <?php echo $ok ? 'notice-success' : 'notice-error'; ?> inline"><p>
                <?php echo esc_html($messages[$test]); ?>
                <?php if ($test === 'sms_reject' && preg_match('/^[0-9]{3}$/D', $service_code)) :
                    printf(' کد پاسخ سرویس %s.', esc_html($service_code));
                endif; ?>
            </p></div>
        <?php endif;
        form_start('admin_test'); ?>
            <p><label>ارسال آزمایشی به <input type="text" name="target" dir="ltr" required placeholder="ایمیل یا شماره موبایل"></label>
            <select name="method" aria-label="روش ارسال"><option value="email">ایمیل</option><option value="sms">پیامک</option></select>
            <button type="submit" class="button">آزمایش ارسال</button></p>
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

add_action('admin_post_mahalogin_admin_test', static function () {
    guard('admin_test');
    if (!current_user_can('manage_options')) {
        wp_die('دسترسی ندارید.', '', ['response' => 403]);
    }
    $target = trim(input($_POST, 'target', 100));
    $method = input($_POST, 'method', 10);
    $args = ['mhl_test' => 'failed'];
    if (quota('admin_test', (string) get_current_user_id(), 6, 300)) {
        if ($method === 'email' && is_email($target)) {
            $sent = wp_mail($target, 'آزمایش ایمیل مهالاگین', 'ارسال ایمیل وردپرس از تنظیمات مهالاگین آزمایش شد.');
            $args['mhl_test'] = $sent ? 'ok' : 'failed';
        } elseif ($method === 'sms' && ($number = phone($target))) {
            $length = settings()['otp_length'];
            $code = str_pad((string) random_int(0, 10 ** $length - 1), $length, '0', STR_PAD_LEFT);
            $result = sms_result($number, $code);
            $args['mhl_test'] = $result === true ? 'ok' : match ($result->get_error_code()) {
                'sms_configuration' => 'sms_config',
                'sms_transport' => 'sms_network',
                'sms_protocol' => 'sms_protocol',
                default => 'sms_reject',
            };
            if (is_wp_error($result) && settings()['provider'] === 'kavenegar' && is_int($result->get_error_data())) {
                $args['mhl_code'] = $result->get_error_data();
            }
        }
    }
    wp_safe_redirect(admin_url_page($args), 303);
    exit;
});

add_action('edit_user_profile', static function ($user) {
    if (!current_user_can('manage_options') || !current_user_can('edit_user', $user->ID)) {
        return;
    }
    $has_phone = get_user_meta($user->ID, '_mahalogin_phone', true);
    $has_google = get_user_meta($user->ID, '_mahalogin_google', true);
    $has_email = get_user_meta($user->ID, '_mahalogin_email_verified', true);
    echo '<h2>روش‌های ورود مهالاگین</h2><p>';
    echo esc_html(implode(' · ', array_filter([$has_phone ? 'موبایل تأییدشده' : '', $has_google ? 'گوگل متصل' : '',
        $has_email ? 'ایمیل تأییدشده' : ''])) ?: 'روش تأییدشده‌ای در مهالاگین ثبت نشده است.');
    echo '</p>';
});

function connection_status(string $method): void {
    $missing = missing_configuration($method);
    if (!is_ssl()) {
        $message = 'برای فعال‌شدن این روش، سایت باید از HTTPS استفاده کند.';
    } elseif ($missing) {
        $message = 'برای فعال‌شدن این روش وارد کنید: ' . implode('، ', $missing);
    } elseif (!settings()[$method]) {
        $message = 'اطلاعات ثبت شده است. تیک این روش را بزنید و ذخیره کنید.';
    } else {
        $message = $method === 'google' ?
            'تنظیمات ثبت شده است. ورود با یک حساب مجاز گوگل را آزمایش کنید.' :
            'تنظیمات ثبت شده است. ارسال آزمایشی و دریافت پیامک را بررسی کنید.';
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
