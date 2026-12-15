<?php if (!defined('ABSPATH')) exit; get_header(); ?>
<main class="ms-main" style="min-height:100svh;display:flex;flex-direction:column;justify-content:center;padding:120px var(--pad) 60px">
  <div class="mono lbl">( 404 )</div>
  <h1 class="big404">Page not <em>found</em></h1>
  <p class="prose" style="margin:24px 0">This staircase leads nowhere. Try one of these instead.</p>
  <p class="ms-btns"><a class="btn p" href="<?php echo esc_url(home_url('/')); ?>">Home</a><a class="btn g" href="<?php echo esc_url(ms_group_page_url('stairs')); ?>">Stairs</a><a class="btn g" href="<?php echo esc_url(ms_page_url('contact-us')); ?>">Contact</a></p>
</main>
<?php get_footer();
