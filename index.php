<?php
/** Fallback template: blog index, search, archives. */
if (!defined('ABSPATH')) exit;
get_header();
ms_page_hero(['title' => is_search() ? 'Search <em>results</em>' : (is_home() ? 'Journal' : esc_html(get_the_archive_title())), 'crumbs' => [['Home', home_url('/')], [is_search() ? 'Search' : 'Journal', '']], 'lead' => is_search() ? sprintf('Results for "%s"', get_search_query()) : '']);
?>
<main class="ms-main"><section class="sec"><div class="wrap">
<?php if (have_posts()) : ?><div class="pgrid">
  <?php while (have_posts()) : the_post(); ?>
    <a class="pc" href="<?php the_permalink(); ?>"><figure><?php if (has_post_thumbnail()) the_post_thumbnail('ms-card'); ?></figure><h3><?php the_title(); ?></h3><div class="sub mono"><span><?php echo esc_html(get_the_date()); ?></span><span>Read &rarr;</span></div></a>
  <?php endwhile; ?></div>
  <div class="ms-pager"><?php the_posts_pagination(); ?></div>
<?php else : ?><p class="prose">Nothing found. Try a different search.</p><?php get_search_form(); endif; ?>
</div></section></main>
<?php get_footer();
