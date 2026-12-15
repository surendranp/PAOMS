<?php
if (!defined('ABSPATH')) exit;

/** Contact form -> email (WhatsApp mode is handled fully in JS). */
function ms_ajax_contact() {
    check_ajax_referer('ms_contact', 'nonce');
    if (!empty($_POST['website'])) wp_send_json_success(['ok' => true]); // honeypot
    $ip = md5($_SERVER['REMOTE_ADDR'] ?? 'x');
    if (get_transient('ms_c_' . $ip)) wp_send_json_error(['msg' => 'Please wait a few seconds before sending again.'], 429);
    $name = sanitize_text_field(wp_unslash($_POST['name'] ?? ''));
    $phone = sanitize_text_field(wp_unslash($_POST['phone'] ?? ''));
    $email = sanitize_email(wp_unslash($_POST['email'] ?? ''));
    $city = sanitize_text_field(wp_unslash($_POST['city'] ?? ''));
    $type = sanitize_text_field(wp_unslash($_POST['type'] ?? ''));
    $msg = sanitize_textarea_field(wp_unslash($_POST['msg'] ?? ''));
    if (!$name || (!$phone && !$email)) wp_send_json_error(['msg' => 'Please add your name and a phone number or email.'], 422);
    $to = ms_opt('email') ?: get_option('admin_email');
    $body = "Name: $name\nPhone: $phone\nEmail: $email\nCity: $city\nInterested in: $type\n\n$msg\n";
    $headers = [];
    if (is_email($email)) $headers[] = 'Reply-To: ' . $name . ' <' . $email . '>';
    $sent = wp_mail($to, 'New enquiry from ' . $name . ' (' . get_bloginfo('name') . ')', $body, $headers);
    set_transient('ms_c_' . $ip, 1, 20);
    if ($sent) wp_send_json_success(['ok' => true]);
    wp_send_json_error(['msg' => 'Could not send right now. Please use WhatsApp or call us.'], 500);
}
add_action('wp_ajax_ms_contact', 'ms_ajax_contact');
add_action('wp_ajax_nopriv_ms_contact', 'ms_ajax_contact');
