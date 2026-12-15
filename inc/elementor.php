<?php
if (!defined('ABSPATH')) exit;

add_action('elementor/elements/categories_registered', function ($mgr) {
    $mgr->add_category('modern-steel', ['title' => 'Modern Steel', 'icon' => 'eicon-star']);
});

add_action('elementor/widgets/register', function ($wm) {
    require_once MS_DIR . '/inc/widgets/base.php';
    foreach (['w-hero', 'w-content', 'w-projects', 'w-contact'] as $f) require_once MS_DIR . "/inc/widgets/{$f}.php";
    foreach (['MS_W_Hero3D', 'MS_W_PageHero', 'MS_W_Marquee', 'MS_W_Statement', 'MS_W_Blueprint',
              'MS_W_Split', 'MS_W_Cards', 'MS_W_Steps', 'MS_W_Stats', 'MS_W_Bento', 'MS_W_Families', 'MS_W_Cta', 'MS_W_Image',
              'MS_W_Projects', 'MS_W_Categories', 'MS_W_ProjectRows', 'MS_W_Locations',
              'MS_W_Contact', 'MS_W_ContactInfo'] as $c) {
        $wm->register(new $c());
    }
});

/* Keep Elementor sections full-width friendly: our widgets bring their own wrappers. */
add_action('elementor/frontend/after_enqueue_styles', function () {
    wp_add_inline_style('ms-main', '.elementor-widget-ms_hero3d,.elementor-widget-ms_page_hero{width:100%}');
});

/* Re-run our JS when a widget is (re)rendered in the editor preview. */
add_action('wp_footer', function () {
    if (!ms_is_elementor_editor()) return;
    echo "<script>window.addEventListener('elementor/frontend/init',function(){if(window.elementorFrontend&&elementorFrontend.hooks){elementorFrontend.hooks.addAction('frontend/element_ready/global',function(el){var n=el&&el[0]?el[0]:el;if(window.MS&&MS.init)MS.init(n);});}});</script>";
}, 30);

/* Accent colour from the Customizer. */
add_action('customize_register', function ($wp) {
    $wp->add_setting('ms_accent', ['default' => '#FF6A1F', 'sanitize_callback' => 'sanitize_hex_color']);
    $wp->add_control(new WP_Customize_Color_Control($wp, 'ms_accent', ['label' => 'Accent colour', 'section' => 'ms_fx']));
});
add_action('wp_head', function () {
    $c = get_theme_mod('ms_accent', '#FF6A1F');
    if ($c && strtolower($c) !== '#ff6a1f') echo '<style id="ms-accent">:root{--hot:' . esc_html($c) . '}</style>' . "\n";
}, 20);
