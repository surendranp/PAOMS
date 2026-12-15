<?php
/** Project type page: hero, city filter, grid, sibling types, CTA. */
if (!defined('ABSPATH')) exit;
get_header();
$term = get_queried_object();
$g = ms_cat_group($term);
$ids = wp_list_pluck($GLOBALS['wp_query']->posts, 'ID');
$cities = [];
foreach ($ids as $id) { $c = ms_project_city($id); if ($c) $cities[$c] = ($cities[$c] ?? 0) + 1; }
arsort($cities);
$lead = $term->description ?: '';
$bg = $ids ? ms_project_thumb($ids[0], 'large') : '';
ms_page_hero([
    'crumbs' => [['Home', home_url('/')], [ms_group_label($g), ms_group_page_url($g)], [$term->name, '']],
    'title' => ms_title_accent($term->name), 'lead' => $lead, 'bg' => $bg,
    'meta' => [['Group', ms_group_label($g)], ['Projects', (string) count($ids)], ['Locations', (string) max(1, count($cities))]],
]);
?>
<main class="ms-main"><section class="sec"><div class="wrap">
<?php if (count($ids) === 1) : $imgs = ms_project_images($ids[0]); ?>
  <div class="pfig <?php echo count($imgs) > 1 ? 'multi' : ''; ?>" style="padding:0">
    <?php foreach ($imgs as $n => $u) : ?><button type="button" data-lb="<?php echo esc_url($u); ?>" data-alt="<?php echo esc_attr($term->name . ' ' . ($n + 1)); ?>" aria-label="Enlarge image"><img src="<?php echo esc_url($u); ?>" alt="<?php echo esc_attr($term->name . ' ' . ($n + 1)); ?>" loading="lazy" referrerpolicy="no-referrer"></button><?php endforeach; ?>
  </div>
<?php elseif ($ids) : ?>
  <?php if (count($cities) > 1) : ?><div class="toolbar"><span class="mono">Filter</span>
    <button class="chip on" type="button" data-city="all" aria-pressed="true">All <span class="ms-count"><?php echo count($ids); ?></span></button>
    <?php foreach ($cities as $c => $n) echo '<button class="chip" type="button" data-city="' . esc_attr($c) . '" aria-pressed="false">' . esc_html($c) . '</button>'; ?></div><?php endif; ?>
  <div class="pgrid" data-filter-grid><?php foreach ($ids as $i => $id) ms_project_card($id, $i); ?></div>
<?php else : ?><p class="prose">No projects in this category yet.</p><?php endif; ?>
</div></section>
<?php
$sib = get_terms(['taxonomy' => 'ms_category', 'hide_empty' => false, 'exclude' => [$term->term_id], 'meta_key' => 'ms_group', 'meta_value' => $g]);
if ($sib && !is_wp_error($sib)) : ?>
<section class="sec alt"><div class="wrap"><div class="mono lbl" style="margin-bottom:26px">( More in <?php echo esc_html(ms_group_label($g)); ?> )</div><div class="tcards"><?php foreach ($sib as $s) ms_term_card($s); ?></div></div></section>
<?php endif;
ms_cta_band(['title' => 'Planning a *' . mb_strtolower($term->name) . '*?', 'wa' => 'Hi Modern Steel Innovation, I am interested in ' . $term->name . '.']); ?>
</main>
<?php get_footer();
