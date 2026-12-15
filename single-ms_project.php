<?php
/** Single project: hero, gallery with lightbox, details, prev/next, related, CTA. */
if (!defined('ABSPATH')) exit;
get_header();
while (have_posts()) : the_post();
    $id = get_the_ID(); $term = ms_project_cat($id); $g = ms_cat_group($term);
    $city = ms_project_city($id); $imgs = ms_project_images($id); $thumb = ms_project_thumb($id, 'large');
    $sibs = $term ? get_posts(['post_type' => 'ms_project', 'numberposts' => 200, 'fields' => 'ids', 'orderby' => ['menu_order' => 'ASC', 'date' => 'ASC'], 'tax_query' => [['taxonomy' => 'ms_category', 'terms' => $term->term_id]]]) : [];
    $pos = array_search($id, $sibs, true); $n = count($sibs);
    $prev = ($n > 1 && $pos !== false) ? $sibs[($pos - 1 + $n) % $n] : 0; $next = ($n > 1 && $pos !== false) ? $sibs[($pos + 1) % $n] : 0;
    $more = array_slice(array_values(array_diff($sibs, [$id])), 0, 4);
    $wa = 'Hi Modern Steel Innovation, I saw the ' . ($term ? $term->name : 'project') . ($city ? ' project in ' . $city : '') . ' on your website (' . get_permalink() . ') and I would like something similar.';
    $crumbs = [['Home', home_url('/')], [ms_group_label($g), ms_group_page_url($g)]];
    if ($term) $crumbs[] = [$term->name, get_term_link($term)];
    $crumbs[] = [get_the_title(), ''];
    ms_page_hero(['crumbs' => $crumbs, 'bg' => $thumb,
        'title' => ms_project_title_html(get_the_title()) . ($term ? '<br><em style="font-size:.5em">' . esc_html($term->name) . '</em>' : ''),
        'meta' => array_filter([['Type', $term ? $term->name : ''], ['Location', $city ?: 'Tamil Nadu'], ['Ref', ms_project_ref($id)]], fn($m) => $m[1] !== '')]);
?>
<main class="ms-main">
  <section class="sec" style="padding-top:clamp(30px,4vw,60px)">
    <div class="pfig <?php echo count($imgs) > 1 ? 'multi' : ''; ?>">
      <?php foreach ($imgs as $i => $u) : ?><button type="button" data-lb="<?php echo esc_url($u); ?>" data-alt="<?php echo esc_attr(get_the_title() . ' ' . ($i + 1)); ?>" aria-label="Enlarge image <?php echo $i + 1; ?>"><img src="<?php echo esc_url($u); ?>" alt="<?php echo esc_attr(($term ? $term->name . ' - ' : '') . get_the_title() . (count($imgs) > 1 ? ' ' . ($i + 1) : '')); ?>" loading="<?php echo $i ? 'lazy' : 'eager'; ?>" referrerpolicy="no-referrer"></button><?php endforeach; ?>
    </div>
  </section>
  <section class="sec alt"><div class="wrap pdetails">
    <div data-r><div class="mono lbl">( Project )</div>
      <h2 class="h2"><?php echo esc_html($term ? $term->name : get_the_title()); ?><br><span class="accent"><?php the_title(); ?></span></h2>
      <?php if (trim(get_the_content())) : ?><div class="prose ms-entry"><?php the_content(); ?></div>
      <?php else : ?><p class="prose">Designed, fabricated and installed by <?php bloginfo('name'); ?><?php echo $city ? ' in ' . esc_html($city) : ''; ?>. Share your space with us and we will design something similar for you.</p><?php endif; ?>
      <p style="margin-top:26px"><a class="btn p mag" href="<?php echo esc_url(ms_wa_url($wa)); ?>" target="_blank" rel="noopener" data-cursor="Chat">Enquire on WhatsApp</a></p></div>
    <dl data-r>
      <?php if ($term) : ?><dt class="mono">Category</dt><dd><a href="<?php echo esc_url(get_term_link($term)); ?>"><?php echo esc_html($term->name); ?></a></dd>
      <dt class="mono">Group</dt><dd><a href="<?php echo esc_url(ms_group_page_url($g)); ?>"><?php echo esc_html(ms_group_label($g)); ?></a></dd><?php endif; ?>
      <dt class="mono">Location</dt><dd><?php echo esc_html($city ?: 'Tamil Nadu'); ?></dd><dt class="mono">Reference</dt><dd><?php echo esc_html(ms_project_ref($id)); ?></dd>
    </dl>
  </div></section>
  <?php if ($prev && $next) : ?><section class="sec"><div class="wrap pnav">
    <a class="prev" href="<?php echo esc_url(get_permalink($prev)); ?>" data-cursor="Prev"><small class="mono">&larr; Previous</small><b><?php echo esc_html(get_the_title($prev)); ?></b></a>
    <a class="next" href="<?php echo esc_url(get_permalink($next)); ?>" data-cursor="Next"><small class="mono">Next &rarr;</small><b><?php echo esc_html(get_the_title($next)); ?></b></a></div></section><?php endif; ?>
  <?php if ($more) : ?><section class="sec alt"><div class="wrap"><div class="mono lbl" style="margin-bottom:26px">( More <?php echo esc_html($term ? $term->name : 'projects'); ?> )</div><div class="pgrid"><?php foreach ($more as $i => $mid) ms_project_card($mid, $i); ?></div></div></section><?php endif; ?>
  <?php ms_cta_band(['wa' => $wa]); ?>
</main>
<?php endwhile; get_footer();
