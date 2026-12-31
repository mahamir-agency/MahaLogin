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
        'email_sent' => [true, 'اگر این ایمیل قابل ثبت باشد، لینک تأیید تا چند دقیقه دیگر می‌رسد. پوشه اسپم را هم بررسی کنید.'],
        'reset_sent' => [true, 'اگر حساب واجد شرایط باشد، کد بازیابی به ایمیل می‌رسد. پوشه اسپم را هم بررسی کنید.'],
        'password_reset' => [true, 'رمز جدید ذخیره شد. با رمز جدید وارد شوید.'],
        'bad_password' => [false, 'رمز باید دست‌کم ۱۲ کاراکتر داشته باشد و ابتدا و انتهای آن فاصله نباشد.'],
        'password_mismatch' => [false, 'رمز جدید و تکرار آن یکسان نیستند.'],
        'profile_saved' => [true, 'نام نمایشی ذخیره شد.'],
        'bad_name' => [false, 'نام نمایشی باید بین ۱ تا ۶۰ کاراکتر باشد.'],
        'email_verified' => [true, 'ایمیل تأیید شد. می‌توانید وارد حساب شوید.'],
        'sms_sent' => [true, 'کد ورود ارسال شد.'],
        'linked' => [true, 'روش ورود به حساب شما اضافه شد.'],
        'logged_out' => [true, 'از حساب خارج شدید.'],
        'invalid_login' => [false, 'ورود انجام نشد. ایمیل و رمز را بررسی کنید یا بعداً دوباره تلاش کنید.'],
        'invalid' => [false, 'اعتبار درخواست تمام شده یا درخواست نامعتبر است. از ابتدا تلاش کنید.'],
        'bad_email' => [false, 'یک ایمیل معتبر وارد کنید.'],
        'bad_phone' => [false, 'شماره موبایل ایران را وارد کنید.'],
        'bad_code' => [false, 'کد اشتباه است یا اعتبار آن تمام شده است.'],
        'slow' => [false, 'تعداد درخواست‌ها زیاد است. کمی بعد دوباره تلاش کنید.'],
        'unavailable' => [false, 'این روش موقتاً در دسترس نیست. دوباره تلاش کنید یا روش دیگری را انتخاب کنید.'],
        'conflict' => [false, 'این روش به حساب وصل نشد. اگر قبلاً حساب دارید، ابتدا با روش قبلی وارد شوید و از داخل حساب روش جدید را وصل کنید.'],
        'denied' => [false, 'این عملیات برای حساب یا وضعیت فعلی در دسترس نیست.'],
    ];
    $code = input($_GET, 'mh_notice', 40);
    if (isset($messages[$code])) {
        [$ok, $message] = $messages[$code];
        printf('<p class="mhl-notice %s" role="%s">%s</p>', $ok ? 'mhl-ok' : 'mhl-error',
            $ok ? 'status' : 'alert', esc_html($message));
    }
}

function email_field(): void {
    ?>
    <label>ایمیل <input type="email" name="email" autocomplete="email" maxlength="100" dir="ltr" required placeholder="you@example.com"></label>
    <?php
}

function password_field(bool $new = false, bool $confirm = false): void {
    ?>
    <label><?php echo $confirm ? 'تکرار رمز جدید' : ($new ? 'رمز عبور جدید' : 'رمز عبور'); ?>
        <span class="mhl-password">
            <input type="password" name="<?php echo $confirm ? 'password_confirm' : 'password'; ?>" dir="ltr" required
                autocomplete="<?php echo $new ? 'new-password' : 'current-password'; ?>"
                <?php if ($new) { echo 'minlength="12"'; } ?> maxlength="512">
            <button type="button" class="mhl-toggle" hidden aria-pressed="false">نمایش رمز</button>
        </span>
    </label>
    <?php
}

function google_button(bool $enabled = true): void {
    if ($enabled) {
        form_start('google');
    }
    ?>
    <button type="<?php echo $enabled ? 'submit' : 'button'; ?>" class="mhl-google"<?php disabled(!$enabled); ?>>
        <svg aria-hidden="true" viewBox="0 0 48 48" width="20" height="20">
            <path fill="#4285F4" d="M43.6 24.5c0-1.4-.1-2.8-.4-4.1H24v7.8h11a9.4 9.4 0 0 1-4.1 6.2v5h6.6c3.8-3.5 6.1-8.7 6.1-14.9z"/>
            <path fill="#34A853" d="M24 44c5.5 0 10-1.8 13.5-4.7l-6.6-5c-1.8 1.2-4.1 1.9-6.9 1.9-5.3 0-9.8-3.6-11.4-8.4H5.8v5.2A20 20 0 0 0 24 44z"/>
            <path fill="#FBBC05" d="M12.6 27.8a12 12 0 0 1 0-7.6V15H5.8a20 20 0 0 0 0 18z"/>
            <path fill="#EA4335" d="M24 11.8c3 0 5.6 1 7.7 3l5.8-5.7A19.2 19.2 0 0 0 24 4 20 20 0 0 0 5.8 15l6.8 5.2c1.6-4.8 6.1-8.4 11.4-8.4z"/>
        </svg>
        ادامه با Google
    </button>
    <?php if ($enabled) { echo '</form>'; }
}

function phone_form(): void {
    $id = browser_token('otp');
    $flow = $id ? get_transient(key_for('otp', $id)) : false;
    if (is_array($flow) && $flow['expires'] > time() && $flow['uid'] === get_current_user_id() &&
        input($_GET, 'mh_edit') !== '1') {
        $masked = substr($flow['phone'], 0, 4) . '••••' . substr($flow['phone'], -3);
        printf('<p class="mhl-copy">کد ارسال‌شده به <bdi>%s</bdi> را وارد کنید.</p>', esc_html($masked));
        form_start('phone_verify');
        ?>
        <label>کد ورود <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code"
            maxlength="6" dir="ltr" class="mhl-code" required autofocus></label>
        <button type="submit" class="mhl-primary">تأیید کد</button></form>
        <div class="mhl-actions">
            <a href="<?php echo esc_url(account_url(['mh_view' => 'phone', 'mh_edit' => 1])); ?>">ویرایش شماره</a>
            <form method="post" action="<?php echo esc_url(endpoint('phone_send')); ?>" class="mhl-resend">
                <?php wp_nonce_field('mhl_phone_send', '_mhl_nonce', false); ?>
                <input type="hidden" name="resend" value="1">
                <button type="submit" data-wait="<?php echo esc_attr(max(0, $flow['resend'] - time())); ?>">ارسال دوباره کد</button>
            </form>
        </div>
        <?php
        return;
    }
    form_start('phone_send');
    ?>
    <label>شماره موبایل <input type="tel" name="phone" autocomplete="tel-national" maxlength="24"
        dir="ltr" placeholder="09123456789" required></label>
    <button type="submit" class="mhl-primary">ارسال کد ورود</button></form>
    <?php
}

function recovery_panel(string $view): void {
    $challenge = $view === 'recover_code' ? recovery_challenge() : null;
    if ($challenge) {
        form_start('reset_submit'); ?>
        <label>کد ۶ رقمی ایمیل <input type="text" name="code" inputmode="numeric"
            autocomplete="one-time-code" minlength="6" maxlength="6" dir="ltr" class="mhl-code" required></label>
        <?php password_field(true);
        password_field(true, true); ?>
        <button type="submit" class="mhl-primary">ذخیره رمز جدید</button>
        </form>
        <div class="mhl-actions">
            <a href="<?php echo esc_url(account_url(['mh_view' => 'recover'])); ?>">درخواست کد جدید</a>
            <span class="mhl-copy">اعتبار کد ۱۰ دقیقه</span>
        </div>
        <?php
    } else {
        ?>
        <p class="mhl-copy">کد بازیابی به ایمیل حساب ارسال می‌شود.</p>
        <?php form_start('reset_send');
        if (!is_user_logged_in()) {
            email_field();
        } ?>
        <button type="submit" class="mhl-primary">ارسال کد به ایمیل</button>
        </form>
        <?php
    }
    ?>
    <p class="mhl-back"><a href="<?php echo esc_url(account_url()); ?>"><?php
        echo is_user_logged_in() ? 'بازگشت به حساب' : 'بازگشت به ورود'; ?></a></p>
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
    if ($view === 'phone' && ready('sms') && visitor_account($user)) {
        phone_form();
        echo '<p><a href="' . esc_url(account_url()) . '">بازگشت به حساب</a></p>';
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
        $phone = get_user_meta($user->ID, '_mahalogin_phone', true);
        $google_linked = (bool) get_user_meta($user->ID, '_mahalogin_google', true);
        ?>
        <dl class="mhl-member-details">
            <div><dt>ایمیل حساب</dt><dd><?php if ($user->user_email) : ?><bdi><?php echo esc_html($user->user_email); ?></bdi><?php else : ?>اضافه نشده<?php endif; ?></dd></div>
            <div><dt>شماره موبایل</dt><dd><?php if ($phone) : ?><bdi><?php echo esc_html($phone); ?></bdi><?php else : ?>متصل نشده<?php endif; ?></dd></div>
            <div><dt>حساب گوگل</dt><dd><?php echo $google_linked ? 'متصل' : 'متصل نشده'; ?></dd></div>
        </dl>
        <?php if (ready('google') && !$google_linked) : ?>
            <p class="mhl-copy">برای اتصال حساب گوگل خود، حساب موردنظر را انتخاب کنید.</p>
            <?php google_button(); ?>
        <?php endif; ?>
        <?php if (ready('sms') && !$phone) : ?>
            <p><a href="<?php echo esc_url(account_url(['mh_view' => 'phone'])); ?>">اتصال شماره موبایل</a></p>
        <?php endif; ?>
        <?php if (ready('email') && !$user->user_email) :
            form_start('register');
            email_field(); ?>
            <button type="submit" class="mhl-primary">افزودن ایمیل به حساب</button></form>
        <?php elseif (ready('email') && $user->user_email) : ?>
            <p><a href="<?php echo esc_url(account_url(['mh_view' => 'recover'])); ?>">تنظیم رمز عبور با کد ایمیل</a></p>
        <?php endif; ?>
    <?php endif;
    form_start('logout'); ?>
    <button class="mhl-secondary" type="submit">خروج از حساب</button></form>
    <?php
}

function guest_panel(string $view): void {
    $methods = [
        'login' => ['email', custom_text('email_label', 'ایمیل و رمز')],
        'google' => ['google', custom_text('google_label', 'حساب گوگل')],
        'phone' => ['sms', custom_text('sms_label', 'شماره موبایل')],
    ];
    $s = settings();
    $available = array_filter($methods, static fn(array $entry): bool => ready($entry[0]));
    $visible = array_filter($methods, static fn(array $entry): bool =>
        $s['show_unavailable'] || !empty($s[$entry[0]]));
    $selected = $view === 'register' ? 'login' : $view;
    if (!isset($visible[$selected])) {
        $selected = array_key_first($available) ?? array_key_first($visible);
    }
    if ($selected === null) {
        echo '<p class="mhl-copy">ورود از این صفحه در حال حاضر در دسترس نیست.</p>';
        return;
    }

    echo '<nav class="mhl-tabs" aria-label="روش ورود و ثبت‌نام">';
    foreach ($visible as $mode => $entry) {
        printf('<a href="%s"%s>%s</a>', esc_url(account_url(['mh_view' => $mode])),
            $selected === $mode ? ' aria-current="page"' : '', esc_html($entry[1]));
    }
    echo '</nav>';

    if ($selected === 'google') {
        echo '<p class="mhl-copy">با انتخاب حساب گوگل خود وارد شوید یا حساب جدید بسازید.</p>';
        google_button(isset($available['google']));
        if (!isset($available['google'])) {
            echo '<p class="mhl-copy">ورود با گوگل در حال حاضر در دسترس نیست.</p>';
        }
        return;
    }
    if (!isset($available[$selected])) {
        echo '<p class="mhl-copy">این روش در حال حاضر در دسترس نیست. روش دیگری را انتخاب کنید.</p>';
        return;
    }
    if ($selected === 'phone') {
        phone_form();
        return;
    }
    $register = $view === 'register' && settings()['signup'];
    form_start($register ? 'register' : 'login');
    email_field();
    if (!$register) {
        password_field();
    }
    printf('<button type="submit" class="mhl-primary">%s</button></form>',
        $register ? 'ارسال لینک تأیید' : 'ورود به حساب');
    ?>
    <div class="mhl-actions">
        <?php if ($register) : ?>
            <a href="<?php echo esc_url(account_url(['mh_view' => 'login'])); ?>">حساب دارم</a>
        <?php else : ?>
            <?php if (settings()['signup']) : ?>
                <a href="<?php echo esc_url(account_url(['mh_view' => 'register'])); ?>">ساخت حساب</a>
            <?php endif; ?>
            <a href="<?php echo esc_url(account_url(['mh_view' => 'recover'])); ?>">فراموشی رمز</a>
        <?php endif; ?>
    </div>
    <?php
}

function enqueue_login_assets(): void {
    wp_enqueue_style('mahalogin', asset('login.css'), [], VERSION);
    wp_enqueue_script('mahalogin', asset('login.js'), [], VERSION, true);
}

function front($attributes = []): string {
    if (is_admin() && !wp_doing_ajax()) {
        return '';
    }
    enqueue_login_assets();
    $heading = shortcode_atts(['heading' => 'h2'], $attributes)['heading'] === 'h1' ? 'h1' : 'h2';
    $view = input($_GET, 'mh_view', 30);
    $signed_in = is_user_logged_in();
    $recover = in_array($view, ['recover', 'recover_code'], true) && recovery_allowed() &&
        (!$signed_in || wp_get_current_user()->user_email !== '');
    $title = match (true) {
        $recover => 'بازیابی رمز عبور',
        $signed_in && $view === 'profile' && visitor_account(wp_get_current_user()) => 'ویرایش حساب',
        $signed_in => 'حساب کاربری',
        $view === 'register' && ready('email') && settings()['signup'] => 'ساخت حساب مهامیر',
        default => custom_text('login_title', 'ورود به مهامیر'),
    };
    ob_start();
    ?>
    <section class="mhl-shell" lang="fa" dir="rtl" aria-label="حساب کاربری مهامیر">
        <aside class="mhl-brand">
            <img src="<?php echo esc_url(logo()); ?>" alt="مهامیر" width="160" height="100">
            <p>رشد دیجیتال<br>از اینجا شروع می‌شود.</p>
        </aside>
        <div class="mhl-card">
            <?php printf('<%1$s>%2$s</%1$s>', $heading, esc_html($title)); ?>
            <?php notice();
            if ($recover) {
                recovery_panel($view);
            } elseif ($signed_in) {
                account_panel($view);
            } else {
                guest_panel($view);
            } ?>
        </div>
    </section>
    <?php
    return (string) ob_get_clean();
}
add_shortcode('mahalogin', __NAMESPACE__ . '\front');

function confirmation_page(string $ticket, string $error = ''): never {
    ?><!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title>تأیید ایمیل | مهامیر</title>
<link rel="stylesheet" href="<?php echo esc_url(asset('login.css')); ?>">
<link rel="stylesheet" href="<?php echo esc_url(asset('stage.css')); ?>">
<script defer src="<?php echo esc_url(asset('login.js')); ?>"></script>
</head>
<body class="mhl-standalone">
<main class="mhl-stage mhl-stage-confirm"><div class="mhl-shell">
    <aside class="mhl-brand"><img src="<?php echo esc_url(logo()); ?>" alt="مهامیر" width="160" height="100"></aside>
    <div class="mhl-card"><h1>رمز عبور مهامیر</h1>
    <p class="mhl-copy">برای تکمیل تأیید ایمیل، یک رمز عبور با حداقل ۱۲ کاراکتر انتخاب کنید.</p>
    <?php if ($error) : ?><p role="alert" class="mhl-notice mhl-error"><?php echo esc_html($error); ?></p><?php endif;
    form_start('email_confirm'); ?>
    <input type="hidden" name="ticket" value="<?php echo esc_attr($ticket); ?>">
    <?php password_field(true); ?>
    <button class="mhl-primary" type="submit">تأیید ایمیل و ثبت رمز</button>
    </form></div>
</div></main>
</body></html>
    <?php
    exit;
}
