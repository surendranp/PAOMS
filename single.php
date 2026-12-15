<?php
/** Pages: Elementor content renders edge-to-edge; plain pages get a hero + prose. */
if (!defined('ABSPATH')) exit;
get_header();
while (have_posts()) : the_post();
    if (ms_is_elementor_page()) : ?>
      <main class="ms-main ms-el" id="main"><?php the_content(); ?></main>
    <?php else :
      ms_page_hero(['title' => ms_title_accent(get_the_title()), 'crumbs' => [['Home', home_url('/')], [get_the_title(), '']]]); ?>
      <main class="ms-main"><section class="sec"><div class="wrap"><div class="prose ms-entry"><?php the_content(); ?></div></div></section></main>
    <?php endif;
endwhile;
get_footer();
