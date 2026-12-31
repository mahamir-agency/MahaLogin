<?php
namespace Mahamir\Login;

defined('ABSPATH') || exit;

function email_input(): string {
    $email = strtolower(trim(input($_POST, 'email', 100)));
    return is_email($email) ? $email : '';
}

function email_login(): never {
    guard('login');
    if (!ready('email') || is_user_logged_in()) {
        redirect('', 'denied');
    }
    $email = email_input();
    $password = input($_POST, 'password', 512);
    if (!$email || !$password || !quota('login_ip', ip(), 45, 900) || !quota('login_account', $email, 8, 900)) {
        redirect('login', 'invalid_login');
    }
    $user = get_user_by('email', $email);
    if (!$user || !visitor_account($user) || $user->user_email === '') {
        redirect('login', 'invalid_login');
    }
    $result = wp_signon(['user_login' => $user->user_login, 'user_password' => $password, 'remember' => false], true);
    if (is_wp_error($result)) {
        redirect('login', 'invalid_login');
    }
    after_login();
}

function email_start(): never {
    guard('register');
    if (!ready('email') || (!settings()['signup'] && !is_user_logged_in())) {
        redirect('', 'denied');
    }
    $email = email_input();
    $uid = get_current_user_id();
    if ($uid && (!visitor_account(wp_get_current_user()) || wp_get_current_user()->user_email !== '')) {
        redirect('', 'denied');
    }
    if (!$email) {
        redirect('register', 'bad_email');
    }
    if (quota('email_ip', ip(), 20, 3600) && quota('email_account', $email, 3, 3600) &&
        !email_exists($email) && quota('email_site', 'all', 120, 3600)) {
        $token = token();
        if (set_transient(key_for('verify', $token), [$email, $uid], 1200)) {
            $url = add_query_arg('ticket', $token, endpoint('email_confirm'));
            $sent = wp_mail($email, 'تأیید ایمیل | مهالاگین', "برای تأیید ایمیل و تنظیم رمز از این پیوند استفاده کنید. اعتبار پیوند ۲۰ دقیقه است.\n\n" . $url);
            if (!$sent) {
                do_action('mahalogin_event', 'email_failed');
            }
        }
    }
    redirect($uid ? '' : 'register', 'email_sent');
}

function email_confirm(): never {
    nocache_headers();
    header('Referrer-Policy: same-origin');
    $ticket = input(($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' ? $_POST : $_GET, 'ticket', 64);
    $key = key_for('verify', $ticket);
    $flow = preg_match('/^[a-f0-9]{64}$/D', $ticket) ? get_transient($key) : false;
    if (!ready('email') || !is_array($flow) || $flow[1] !== get_current_user_id() ||
        (!$flow[1] && !settings()['signup']) ||
        ($flow[1] && !visitor_account(wp_get_current_user()))) {
        redirect('', 'invalid');
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        guard('email_confirm');
        $password = input($_POST, 'password', 512);
        if (!valid_new_password($password)) {
            confirmation_page($ticket, 'رمز باید دست‌کم ۱۲ کاراکتر داشته باشد و ابتدا و انتهای آن فاصله نباشد.');
        }
        $result = locked('identity', static function () use ($key, $flow, $password) {
            if (!get_transient($key) || email_exists($flow[0])) {
                return new \WP_Error('conflict');
            }
            if ($flow[1]) {
                $current = get_user_by('id', $flow[1]);
                if (!$current || $current->user_email !== '') {
                    return new \WP_Error('conflict');
                }
                $id = wp_update_user(['ID' => $flow[1], 'user_email' => $flow[0], 'user_pass' => $password]);
                if (!is_wp_error($id)) {
                    update_user_meta($id, '_mahalogin_email_verified', time());
                }
            } else {
                $id = create_user($flow[0], '', $password);
            }
            if (!is_wp_error($id)) {
                delete_transient($key);
            }
            return $id;
        });
        if (is_wp_error($result)) {
            redirect('', 'conflict');
        }
        redirect('login', 'email_verified');
    }
    confirmation_page($ticket);
}

function phone_send(): never {
    guard('phone_send');
    $uid = get_current_user_id();
    if (!ready('sms') || ($uid && !visitor_account(wp_get_current_user()))) {
        redirect('', 'denied');
    }
    $phone = phone(input($_POST, 'phone', 64));
    if (input($_POST, 'resend') === '1') {
        $prior = browser_token('otp');
        $active = $prior ? get_transient(key_for('otp', $prior)) : false;
        if (is_array($active) && $active['uid'] === $uid &&
            (!$uid || hash_equals($active['binding'], wp_get_session_token()))) {
            $phone = $active['phone'];
        }
    }
    if (!$phone) {
        redirect('phone', 'bad_phone');
    }
    $s = settings();
    if (!quota('sms_cooldown', $phone, 1, $s['otp_delay']) ||
        !quota('sms_phone', $phone, 5, 3600) || !quota('sms_ip', ip(), 18, 3600) ||
        !quota('sms_site', 'all', 100, 3600)) {
        redirect('phone', 'slow');
    }
    $id = token();
    $code = str_pad((string) random_int(0, 10 ** $s['otp_length'] - 1), $s['otp_length'], '0', STR_PAD_LEFT);
    $key = key_for('otp', $id);
    $binding = $uid ? wp_get_session_token() : '';
    $flow = [
        'phone' => $phone, 'uid' => $uid, 'binding' => $binding,
        'digest' => key_for('code', $id . ':' . $code), 'attempts' => 0,
        'expires' => time() + $s['otp_ttl'], 'resend' => time() + $s['otp_delay'],
    ];
    if (!set_transient($key, $flow, $s['otp_ttl']) || !send_sms($phone, $code)) {
        delete_transient($key);
        do_action('mahalogin_event', 'sms_failed');
        redirect('phone', 'unavailable');
    }
    $previous = browser_token('otp');
    if ($previous) {
        locked(key_for('otp', $previous), static fn() => delete_transient(key_for('otp', $previous)));
    }
    cookie('otp', $id, $s['otp_ttl']);
    redirect('phone', 'sms_sent');
}

function phone_verify(): never {
    guard('phone_verify');
    $id = browser_token('otp');
    if (!$id || !ready('sms') || !quota('otp_ip', ip(), 50, 900)) {
        redirect('phone', 'invalid');
    }
    $s = settings();
    $code = ascii_digits(trim(input($_POST, 'code', 64)));
    $key = key_for('otp', $id);
    $proof = locked($key, static function () use ($id, $key, $code, $s) {
        $flow = get_transient($key);
        $uid = get_current_user_id();
        if (!is_array($flow) || $flow['expires'] <= time() || $flow['uid'] !== $uid ||
            ($uid && !hash_equals($flow['binding'], wp_get_session_token()))) {
            return false;
        }
        ++$flow['attempts'];
        if (!hash_equals($flow['digest'], key_for('code', $id . ':' . $code))) {
            if ($flow['attempts'] >= $s['otp_attempts'] || !set_transient($key, $flow, max(1, $flow['expires'] - time()))) {
                delete_transient($key);
            }
            return false;
        }
        return delete_transient($key) ? $flow : false;
    });
    if (!is_array($proof)) {
        redirect('phone', 'bad_code');
    }
    cookie('otp', '', 0);
    $result = locked('identity', static function () use ($proof) {
        $phone = $proof['phone'];
        $owner = find_identity('phone', $phone);
        if (is_wp_error($owner)) {
            return $owner;
        }
        if ($proof['uid']) {
            $user = wp_get_current_user();
            $previous = get_user_meta($user->ID, '_mahalogin_phone', true);
            if (!visitor_account($user) || ($owner && $owner->ID !== $user->ID) || ($previous && $previous !== $phone)) {
                return new \WP_Error('conflict');
            }
            return store_identity($user->ID, 'phone', $phone) ? $user : new \WP_Error('unavailable');
        }
        if ($owner) {
            return $owner;
        }
        if (!settings()['signup']) {
            return new \WP_Error('denied');
        }
        return activate_identity(create_user('', $phone), 'phone', $phone);
    });
    if (!$result instanceof \WP_User || !visitor_account($result)) {
        redirect('phone', 'conflict');
    }
    if ($proof['uid']) {
        redirect('', 'linked');
    }
    finish($result);
}

function logout(): never {
    guard('logout');
    wp_logout();
    redirect('', 'logged_out');
}

foreach ([
    'login' => 'email_login', 'register' => 'email_start', 'email_confirm' => 'email_confirm',
    'google' => 'google_start', 'google_callback' => 'google_callback',
    'phone_send' => 'phone_send', 'phone_verify' => 'phone_verify', 'logout' => 'logout',
] as $action => $handler) {
    add_action('admin_post_mahalogin_' . $action, __NAMESPACE__ . '\\' . $handler);
    add_action('admin_post_nopriv_mahalogin_' . $action, __NAMESPACE__ . '\\' . $handler);
}
