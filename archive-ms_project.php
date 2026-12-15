<?php
if (!defined('ABSPATH')) exit;
get_header();
$ids = wp_list_pluck($GLOBALS['wp_query']->posts, 'ID');
ms_page_hero(['title' => 'All <em>projects</em>', 'crumbs' => [['Home', home_url('/')], ['Projects', '']], 'lead' => 'A look at staircases, facades and glass work we have built across Tamil Nadu.', 'meta' => [['Projects', (string) count($ids)]]]);
$terms = get_terms(['taxonomy' => 'ms_category', 'hide_empty' => true]);
?>
<main class="ms-main"><section class="sec"><div class="wrap">
  <?php if ($terms && !is_wp_error($terms)) : ?><div class="toolbar"><span class="mono">Type</span><?php foreach ($terms as $t) echo '<a class="chip" href="' . esc_url(get_term_link($t)) . '">' . esc_html($t->name) . '</a>'; ?></div><?php endif; ?>
  <div class="pgrid"><?php foreach ($ids as $i => $id) ms_project_card($id, $i); ?></div>
</div></section><?php ms_cta_band(); ?></main>
<?php get_footer();
