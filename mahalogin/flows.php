<?php
namespace Mahamir\Login;

defined('ABSPATH') || exit;

function logout(): never {
    guard('logout');
    wp_logout();
    redirect('', 'logged_out');
}

foreach ([

    'google' => 'google_start', 'google_callback' => 'google_callback',
    'logout' => 'logout',
] as $action => $handler) {
    add_action('admin_post_mahalogin_' . $action, __NAMESPACE__ . '\\' . $handler);
    add_action('admin_post_nopriv_mahalogin_' . $action, __NAMESPACE__ . '\\' . $handler);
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

add_action('admin_post_mahalogin_save_profile', __NAMESPACE__ . '\\save_profile');
