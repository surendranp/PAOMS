<?php
if (!defined('ABSPATH')) exit;

add_action('after_setup_theme', function () {
    load_theme_textdomain('modern-steel', MS_DIR . '/languages');
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script']);
    add_theme_support('custom-logo', ['height' => 60, 'width' => 240, 'flex-width' => true, 'flex-height' => true]);
    add_theme_support('responsive-embeds');
    add_theme_support('automatic-feed-links');
    register_nav_menus(['primary' => __('Primary (top bar)', 'modern-steel'), 'overlay' => __('Full-screen menu', 'modern-steel')]);
    add_image_size('ms-card', 720, 900, true);
});

/** True when the current request needs the three.js scene. */
function ms_needs_3d() {
    if (ms_is_elementor_editor()) return true;
    if (is_singular()) {
        $d = get_post_meta(get_queried_object_id(), '_elementor_data', true);
        if (is_string($d) && strpos($d, 'ms_hero3d') !== false) return true;
    }
    return false;
}

add_action('wp_head', function () {
    echo '<meta name="theme-color" content="#07080A">' . "\n";
    echo '<link rel="icon" type="image/svg+xml" href="' . esc_url(MS_URI . '/assets/img/favicon.svg') . '">' . "\n";
    if (ms_needs_3d()) {
        echo '<script type="importmap">{"imports":{"three":"https://cdn.jsdelivr.net/npm/three@0.160.0/build/three.module.js","three/addons/":"https://cdn.jsdelivr.net/npm/three@0.160.0/examples/jsm/"}}</script>' . "\n";
    }
    $lb = [
        '@context' => 'https://schema.org', '@type' => 'LocalBusiness', 'name' => get_bloginfo('name'), 'url' => home_url('/'),
        'telephone' => [ms_opt('phone1'), ms_opt('phone2')], 'email' => ms_opt('email'),
        'geo' => ['@type' => 'GeoCoordinates', 'latitude' => ms_opt('lat'), 'longitude' => ms_opt('lng')],
        'address' => ['@type' => 'PostalAddress', 'streetAddress' => ms_opt('address'), 'addressCountry' => 'IN'],
        'sameAs' => array_values(array_filter([ms_opt('instagram'), ms_opt('facebook')])),
    ];
    if (is_front_page()) echo '<script type="application/ld+json">' . wp_json_encode($lb, JSON_UNESCAPED_SLASHES) . '</script>' . "\n";
}, 1);

add_filter('wp_resource_hints', function ($urls, $rel) {
    if ($rel === 'preconnect') { $urls[] = 'https://fonts.googleapis.com'; $urls[] = ['href' => 'https://fonts.gstatic.com', 'crossorigin' => 'anonymous']; }
    return $urls;
}, 10, 2);

add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('ms-fonts', 'https://fonts.googleapis.com/css2?family=Big+Shoulders+Display:wght@700;800;900&family=Instrument+Serif:ital@0;1&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&family=Noto+Sans+Tamil:wght@500;700&display=swap', [], null);
    wp_enqueue_style('ms-main', MS_URI . '/assets/css/main.css', [], MS_VER . '.' . @filemtime(MS_DIR . '/assets/css/main.css'));
    wp_enqueue_script('gsap', 'https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js', [], '3.12.5', true);
    wp_enqueue_script('gsap-st', 'https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js', ['gsap'], '3.12.5', true);
    $deps = ['gsap', 'gsap-st'];
    if (ms_opt('smooth') && !ms_is_elementor_editor()) { wp_enqueue_script('lenis', 'https://cdn.jsdelivr.net/npm/lenis@1.1/dist/lenis.min.js', [], '1.1', true); $deps[] = 'lenis'; }
    wp_enqueue_script('ms-theme', MS_URI . '/assets/js/theme.js', $deps, MS_VER . '.' . @filemtime(MS_DIR . '/assets/js/theme.js'), true);
    wp_localize_script('ms-theme', 'MS_CONFIG', [
        'whatsapp' => preg_replace('/\D/', '', ms_opt('whatsapp')), 'ajax' => admin_url('admin-ajax.php'), 'nonce' => wp_create_nonce('ms_contact'),
        'smooth' => (int) ms_opt('smooth'), 'cursor' => (int) ms_opt('cursor'), 'transitions' => (int) ms_opt('transitions') && !ms_is_elementor_editor(),
        'editor' => ms_is_elementor_editor(), 'home' => home_url('/'),
    ]);
    if (ms_needs_3d()) wp_enqueue_script('ms-scene', MS_URI . '/assets/js/scene.js', ['ms-theme'], MS_VER, true);
});
add_filter('script_loader_tag', function ($tag, $handle, $src) {
    if ($handle === 'ms-scene') return '<script type="module" src="' . esc_url($src) . '"></script>' . "\n";
    return $tag;
}, 10, 3);

add_filter('body_class', function ($c) {
    $c[] = 'ms-theme';
    if (!is_front_page()) $c[] = 'inner';
    if (ms_is_elementor_editor()) $c[] = 'ms-static';
    return $c;
});

/* decorative layers printed right after <body> */
add_action('wp_body_open', function () {
    if (ms_opt('grain')) echo '<div class="grain" aria-hidden="true"></div>';
    echo '<div class="cur" aria-hidden="true"></div><div class="cur-r" id="curR" aria-hidden="true"></div><div id="bar" aria-hidden="true"></div>';
    if (is_front_page() && ms_opt('preloader') && !ms_is_elementor_editor()) {
        echo '<div id="pre" role="status" aria-label="Loading"><div class="top mono"><span>' . esc_html(get_bloginfo('name')) . '</span><span>Madurai, IN</span></div><div class="count"><span id="pn">000</span><small>%</small></div><div><div class="line"><i id="pl"></i></div><div class="bot mono" style="margin-top:14px"><span>Heating the forge</span><span>Please wait</span></div></div></div>';
    }
});

/* Elementor-built pages: strip the default container constraints our sections do not need */
add_filter('elementor/editor/localize_settings', function ($s) { return $s; });

/* Floating WhatsApp + lightbox container in the footer */
add_action('wp_footer', function () {
    if (ms_opt('wa_float')) {
        echo '<a class="wa" href="' . esc_url(ms_wa_url(ms_opt('wa_text'))) . '" target="_blank" rel="noopener" aria-label="Chat on WhatsApp" data-cursor="Chat"><svg width="28" height="28" viewBox="0 0 24 24" fill="#fff" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-2.9.8.8-2.8-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.5-6.1c-.2-.1-1.500-.7-1.700-.8s-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.700 6.700 0 0 1-3.300-2.900c-.2-.4.200-.4.700-1.300.1-.2 0-.3 0-.5l-.8-1.800c-.2-.5-.4-.4-.6-.4h-.5c-.2 0-.5.100-.7.300-.2.300-1 1-1 2.400s1 2.800 1.200 3c.1.200 2 3.100 4.900 4.300 1.800.8 2.600.9 3.500.7.600-.1 1.600-.7 1.800-1.300.2-.6.200-1.200.2-1.300-.1-.2-.3-.2-.6-.4z"/></svg></a>';
    }
    echo '<div class="lb" id="lb" role="dialog" aria-label="Image viewer"><button type="button">Close</button><img alt=""></div>';
});
