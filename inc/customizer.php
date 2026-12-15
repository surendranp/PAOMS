<?php
if (!defined('ABSPATH')) exit;

add_action('customize_register', function (WP_Customize_Manager $wp) {
    $wp->add_panel('ms_panel', ['title' => 'Modern Steel', 'priority' => 30]);
    $d = ms_defaults();
    $sections = [
        'ms_contact' => ['Contact details', [
            ['phone1', 'Phone 1', 'text'], ['phone2', 'Phone 2', 'text'], ['email', 'Email', 'text'], ['whatsapp', 'WhatsApp number (digits, with country code)', 'text'],
            ['wa_text', 'Default WhatsApp message', 'text'], ['address', 'Address', 'textarea'], ['locations', 'Project locations (comma separated)', 'textarea'], ['lat', 'Latitude', 'text'], ['lng', 'Longitude', 'text'],
        ]],
        'ms_social' => ['Social links', [['instagram', 'Instagram URL', 'url'], ['facebook', 'Facebook URL', 'url']]],
        'ms_header' => ['Header and footer', [['cta_label', 'Header button label', 'text'], ['cta_url', 'Header button link', 'text'], ['footer_blurb', 'Footer description', 'textarea']]],
        'ms_fx' => ['Effects', [
            ['smooth', 'Smooth scrolling (Lenis)', 'checkbox'], ['cursor', 'Custom cursor (desktop)', 'checkbox'], ['transitions', 'Orange page transitions', 'checkbox'],
            ['grain', 'Film grain overlay', 'checkbox'], ['preloader', 'Preloader on the front page', 'checkbox'], ['wa_float', 'Floating WhatsApp button', 'checkbox'],
        ]],
    ];
    foreach ($sections as $sid => [$title, $fields]) {
        $wp->add_section($sid, ['title' => $title, 'panel' => 'ms_panel']);
        foreach ($fields as [$key, $label, $type]) {
            $wp->add_setting('ms_' . $key, ['default' => $d[$key] ?? '', 'sanitize_callback' => $type === 'checkbox' ? fn($v) => (int) (bool) $v : ($type === 'url' ? 'esc_url_raw' : ($type === 'textarea' ? 'sanitize_textarea_field' : 'sanitize_text_field'))]);
            $wp->add_control('ms_' . $key, ['label' => $label, 'section' => $sid, 'type' => $type]);
        }
    }
});
