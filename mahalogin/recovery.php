<?php
namespace Mahamir\Login;

defined('ABSPATH') || exit;

const RECOVERY_TTL = 10 * MINUTE_IN_SECONDS;

function recovery_allowed(): bool {
    return ready('email') && (!is_user_logged_in() || visitor_account(wp_get_current_user()));
}

function valid_new_password(string $password): bool {
    return mb_strlen($password) >= 12 && !str_contains($password, "\0") && trim($password) === $password;
}

function ascii_digits(string $value): string {
    return strtr($value, array_combine(
        preg_split('//u', '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩', -1, PREG_SPLIT_NO_EMPTY),
        str_split('01234567890123456789')
    ));
}

function recovery_binding(): string {
    return key_for('reset_session', (string) get_current_user_id() . ':' . wp_get_session_token());
}

function recovery_challenge(): ?array {
    $id = browser_token('reset');
    $flow = $id ? get_transient(key_for('reset', $id)) : false;
    return is_array($flow) && $flow['expires'] > time() &&
        hash_equals($flow['binding'], recovery_binding()) ? $flow : null;
}

function recovery_send(): never {
    guard('reset_send');
    if (!recovery_allowed()) {
        redirect('', 'denied');
    }
    $signed_in = is_user_logged_in();
    $email = $signed_in ? strtolower(wp_get_current_user()->user_email) : email_input();
    if (!is_email($email)) {
        redirect('recover', 'bad_email');
    }
    if (!quota('reset_ip', ip(), 20, HOUR_IN_SECONDS) ||
        !quota('reset_cooldown', $email, 1, MINUTE_IN_SECONDS) ||
        !quota('reset_account', $email, 4, HOUR_IN_SECONDS) ||
        !quota('reset_site', 'all', 100, HOUR_IN_SECONDS)) {
        redirect('recover', 'slow');
    }
    $user = $signed_in ? wp_get_current_user() : get_user_by('email', $email);
    if (!$user || !visitor_account($user) || wp_is_password_reset_allowed_for_user($user) !== true) {
        $user = null;
    }
    $id = token();
    $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $key = key_for('reset', $id);
    $flow = [
        'uid' => $user ? $user->ID : 0,
        'email' => $email, 'binding' => recovery_binding(),
        'stamp' => $user ? key_for('reset_password', $user->user_pass) : '',
        'digest' => key_for('reset_code', $id . ':' . $code),
        'attempts' => 0, 'expires' => time() + RECOVERY_TTL,
    ];
    if (!set_transient($key, $flow, RECOVERY_TTL)) {
        redirect('recover', 'unavailable');
    }
    $previous = browser_token('reset');
    if ($previous) {
        locked(key_for('reset', $previous), static fn() => delete_transient(key_for('reset', $previous)));
    }
    cookie('reset', $id, RECOVERY_TTL);
    if ($user && !wp_mail($email, 'کد بازیابی رمز | مهالاگین',
        "کد یک‌بارمصرف بازیابی رمز: {$code}\n\nاین کد ۱۰ دقیقه اعتبار دارد. اگر درخواستی نداده‌اید، این پیام را نادیده بگیرید.")) {
        do_action('mahalogin_event', 'recovery_email_failed');
    }
    redirect('recover_code', 'reset_sent');
}

function recovery_submit(): never {
    guard('reset_submit');
    $id = browser_token('reset');
    if (!$id || !recovery_allowed() || !quota('reset_verify_ip', ip(), 35, 900)) {
        redirect('recover', 'invalid');
    }
    $password = input($_POST, 'password', 512);
    if (!valid_new_password($password)) {
        redirect('recover_code', 'bad_password');
    }
    if (!hash_equals($password, input($_POST, 'password_confirm', 512))) {
        redirect('recover_code', 'password_mismatch');
    }
    $code = ascii_digits(trim(input($_POST, 'code', 64)));
    $key = key_for('reset', $id);
    $flow = locked($key, static function () use ($id, $key, $code) {
        $flow = recovery_challenge();
        if (!$flow || $flow['attempts'] >= 5) {
            return null;
        }
        ++$flow['attempts'];
        if (!preg_match('/^[0-9]{6}$/D', $code) || !$flow['uid'] ||
            !hash_equals($flow['digest'], key_for('reset_code', $id . ':' . $code))) {
            if ($flow['attempts'] >= 5 || !set_transient($key, $flow, max(1, $flow['expires'] - time()))) {
                delete_transient($key);
            }
            return null;
        }
        return delete_transient($key) ? $flow : null;
    });
    if (!is_array($flow)) {
        redirect('recover_code', 'bad_code');
    }
    cookie('reset', '', 0);
    $result = locked('password_reset:' . $flow['uid'], static function () use ($flow, $password) {
        $user = get_user_by('id', $flow['uid']);
        if (!$user || !visitor_account($user) || strtolower($user->user_email) !== $flow['email'] ||
            !hash_equals($flow['stamp'], key_for('reset_password', $user->user_pass)) ||
            wp_is_password_reset_allowed_for_user($user) !== true) {
            return false;
        }
        reset_password($user, $password);
        $updated = get_userdata($user->ID);
        if (!$updated || !wp_check_password($password, $updated->user_pass, $user->ID)) {
            return false;
        }
        \WP_Session_Tokens::get_instance($user->ID)->destroy_all();
        return true;
    });
    if ($result !== true) {
        redirect('recover', 'invalid');
    }
    if (is_user_logged_in()) {
        wp_logout();
    }
    redirect('login', 'password_reset');
}

function save_profile(): never {
    guard('save_profile');
    $user = wp_get_current_user();
    if (!visitor_account($user)) {
        redirect('', 'denied');
    }
    $name = trim(sanitize_text_field(input($_POST, 'display_name', 320)));
    if ($name === '' || mb_strlen($name) > 60) {
        redirect('profile', 'bad_name');
    }
    $result = wp_update_user(['ID' => $user->ID, 'display_name' => wp_slash($name)]);
    redirect('profile', is_wp_error($result) ? 'unavailable' : 'profile_saved');
}

foreach (['reset_send' => 'recovery_send', 'reset_submit' => 'recovery_submit'] as $action => $handler) {
    add_action('admin_post_mahalogin_' . $action, __NAMESPACE__ . '\\' . $handler);
    add_action('admin_post_nopriv_mahalogin_' . $action, __NAMESPACE__ . '\\' . $handler);
}
add_action('admin_post_mahalogin_save_profile', __NAMESPACE__ . '\\save_profile');
