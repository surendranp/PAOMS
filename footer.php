<?php if (!defined('ABSPATH')) exit; ?>
</div><!-- #content -->
<?php if (!function_exists('elementor_theme_do_location') || !elementor_theme_do_location('footer')) :
    $terms = get_terms(['taxonomy' => 'ms_category', 'hide_empty' => false]);
    $g = ['stairs' => [], 'facade' => [], 'glass' => []];
    if (!is_wp_error($terms)) foreach ($terms as $t) $g[ms_cat_group($t)][] = $t;
?>
<footer class="ms-footer">
  <div class="wrap">
    <div class="fcols">
      <div><h4><?php bloginfo('name'); ?></h4><p><?php echo esc_html(ms_opt('footer_blurb')); ?></p>
        <p style="margin-top:14px"><?php echo esc_html(ms_opt('address')); ?></p>
        <p style="margin-top:14px"><a href="<?php echo esc_attr(ms_tel(ms_opt('phone1'))); ?>"><?php echo esc_html(ms_opt('phone1')); ?></a><br><a href="<?php echo esc_attr(ms_tel(ms_opt('phone2'))); ?>"><?php echo esc_html(ms_opt('phone2')); ?></a><br><a href="mailto:<?php echo esc_attr(ms_opt('email')); ?>"><?php echo esc_html(ms_opt('email')); ?></a></p></div>
      <?php foreach ($g as $k => $list) : if (!$list) continue; ?>
        <div><h4><a href="<?php echo esc_url(ms_group_page_url($k)); ?>"><?php echo esc_html(ms_group_label($k)); ?></a></h4><ul>
          <?php foreach ($list as $t) echo '<li><a href="' . esc_url(get_term_link($t)) . '">' . esc_html($t->name) . '</a></li>'; ?></ul></div>
      <?php endforeach; ?>
      <div><h4>Company</h4><ul>
        <li><a href="<?php echo esc_url(ms_page_url('profile')); ?>">Profile</a></li><li><a href="<?php echo esc_url(ms_page_url('our-process')); ?>">Our Process</a></li>
        <li><a href="<?php echo esc_url(ms_page_url('infrastructure')); ?>">Infrastructure</a></li><li><a href="<?php echo esc_url(ms_page_url('contact-us')); ?>">Contact Us</a></li></ul></div>
    </div>
    <div class="legal"><span><?php echo esc_html(implode(' · ', ms_locations())); ?></span>
      <span><?php if (ms_opt('instagram')) : ?><a href="<?php echo esc_url(ms_opt('instagram')); ?>" target="_blank" rel="noopener">Instagram</a> · <?php endif; ?><?php if (ms_opt('facebook')) : ?><a href="<?php echo esc_url(ms_opt('facebook')); ?>" target="_blank" rel="noopener">Facebook</a> · <?php endif; ?><a href="<?php echo esc_url(ms_wa_url()); ?>" target="_blank" rel="noopener">WhatsApp</a></span>
      <span>&copy; <?php echo esc_html(gmdate('Y')); ?> <?php bloginfo('name'); ?></span></div>
    <div class="big" aria-hidden="true">Modern Steel</div>
  </div>
</footer>
<?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>
