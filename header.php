<?php if (!defined('ABSPATH')) exit; ?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width,initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#content">Skip to content</a>
<?php if (!function_exists('elementor_theme_do_location') || !elementor_theme_do_location('header')) : ?>
<header class="nav" id="nav">
  <a href="<?php echo esc_url(home_url('/')); ?>" class="logo" data-cursor="Home" aria-label="<?php echo esc_attr(get_bloginfo('name')); ?>, home">
    <?php if (has_custom_logo()) { echo wp_get_attachment_image(get_theme_mod('custom_logo'), 'full', false, ['class' => 'logo-img']); } else { echo esc_html(get_bloginfo('name') === 'Modern Steel Innovation' ? 'Modern Steel' : get_bloginfo('name')); } ?>
  </a>
  <nav class="nav-c" aria-label="Primary">
    <?php wp_nav_menu(['theme_location' => 'primary', 'container' => false, 'menu_class' => 'ms-primary mono', 'depth' => 1, 'fallback_cb' => 'ms_primary_fallback']); ?>
  </nav>
  <div class="nav-r">
    <?php if (ms_opt('cta_label')) : $cu = ms_opt('cta_url'); $cu = preg_match('#^(https?:)?//#', $cu) ? $cu : home_url($cu); ?><a href="<?php echo esc_url($cu); ?>" class="call mono"><?php echo esc_html(ms_opt('cta_label')); ?></a><?php endif; ?>
    <button class="menu-btn mono" type="button" aria-expanded="false" aria-controls="menu">Menu</button>
  </div>
</header>
<div class="menu" id="menu" role="dialog" aria-label="Site menu">
  <button class="menu-close mono" type="button" aria-label="Close menu">Close &times;</button>
  <?php ms_overlay_menu(); ?>
  <div class="foot mono">
    <a href="<?php echo esc_attr(ms_tel(ms_opt('phone1'))); ?>"><?php echo esc_html(ms_opt('phone1')); ?></a>
    <a href="<?php echo esc_attr(ms_tel(ms_opt('phone2'))); ?>"><?php echo esc_html(ms_opt('phone2')); ?></a>
    <a href="mailto:<?php echo esc_attr(ms_opt('email')); ?>"><?php echo esc_html(ms_opt('email')); ?></a>
    <?php if (ms_opt('instagram')) : ?><a href="<?php echo esc_url(ms_opt('instagram')); ?>" target="_blank" rel="noopener">Instagram</a><?php endif; ?>
    <?php if (ms_opt('facebook')) : ?><a href="<?php echo esc_url(ms_opt('facebook')); ?>" target="_blank" rel="noopener">Facebook</a><?php endif; ?>
  </div>
</div>
<?php endif; ?>
<div id="content">
