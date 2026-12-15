<?php
if (!defined('ABSPATH')) exit;
use Elementor\Controls_Manager as CM;

/** Shared query: returns project IDs. */
function ms_query_projects($o) {
    $terms = array_map('intval', (array) ($o['terms'] ?? []));
    $group = $o['group'] ?? '';
    if (!$terms && $group) $terms = array_map('intval', array_keys(ms_term_options($group)));
    $count = max(1, (int) ($o['count'] ?? 8));
    $order = $o['order'] ?? 'menu';
    $base = ['post_type' => 'ms_project', 'fields' => 'ids', 'post_status' => 'publish'];
    if ($order === 'rand') $base += ['orderby' => 'rand'];
    elseif ($order === 'date') $base += ['orderby' => 'date', 'order' => 'DESC'];
    else $base += ['orderby' => ['menu_order' => 'ASC', 'date' => 'ASC']];
    if (!empty($o['mix']) && count($terms) > 1) {   // interleave types
        $lists = [];
        foreach ($terms as $t) $lists[] = get_posts($base + ['numberposts' => $count, 'tax_query' => [['taxonomy' => 'ms_category', 'terms' => $t]]]);
        $out = []; $i = 0;
        while (count($out) < $count && $i < $count) { foreach ($lists as $l) if (isset($l[$i]) && count($out) < $count) $out[] = $l[$i]; $i++; }
        return $out;
    }
    $args = $base + ['numberposts' => $count];
    if ($terms) $args['tax_query'] = [['taxonomy' => 'ms_category', 'terms' => $terms]];
    return get_posts($args);
}

class MS_W_Projects extends MS_Widget {
    protected $slug = 'ms_projects'; protected $title = 'Project Grid'; protected $icon = 'eicon-posts-grid';
    protected function register_controls() {
        $this->sec('c', 'Query');
        $this->ctl('terms', 'Project types (empty = all)', CM::SELECT2, [], ['options' => ms_term_options(), 'multiple' => true, 'label_block' => true]);
        $this->sel('group', 'Or limit to group', ['' => 'Any', 'stairs' => 'Stairs', 'facade' => 'Facade', 'glass' => 'Glass'], '');
        $this->num('count', 'Number of projects', 8, 1, 200);
        $this->sel('order', 'Order', ['menu' => 'Manual order (menu order, then oldest)', 'date' => 'Newest first', 'rand' => 'Random'], 'menu');
        $this->sw('mix', 'Mix project types (when several selected)', false);
        $this->sw('filter', 'Show city filter chips', false);
        $this->sw('badge', 'Show numbers on cards');
        $this->text('more', 'Button text (empty = hide)', ''); $this->link('more_link', 'Button link');
        $this->end();
        $this->sec('st', 'Layout', CM::TAB_STYLE);
        $this->cols('cols', '.pgrid', 4, 3, 2);
        $this->add_responsive_control('gap', ['label' => 'Gap', 'type' => CM::SLIDER, 'size_units' => ['px'], 'range' => ['px' => ['min' => 0, 'max' => 60]], 'selectors' => ['{{WRAPPER}} .pgrid' => 'gap:{{SIZE}}{{UNIT}}']]);
        $this->end();
    }
    protected function render() {
        $s = $this->get_settings_for_display();
        $ids = ms_query_projects(['terms' => $s['terms'], 'group' => $s['group'], 'count' => $s['count'], 'order' => $s['order'], 'mix' => $s['mix'] === 'yes']);
        $cities = [];
        foreach ($ids as $id) { $c = ms_project_city($id); if ($c) $cities[$c] = 1; }
        echo '<section class="ms-w ms-projects"><div class="wrap">';
        if ($s['filter'] === 'yes' && count($cities) > 1) {
            echo '<div class="toolbar"><span class="mono">Filter</span><button class="chip on" type="button" data-city="all" aria-pressed="true">All <span class="ms-count">' . count($ids) . '</span></button>';
            foreach (array_keys($cities) as $c) echo '<button class="chip" type="button" data-city="' . esc_attr($c) . '" aria-pressed="false">' . esc_html($c) . '</button>';
            echo '</div>';
        }
        if (!$ids) echo '<p class="prose">No projects yet. Add some under Projects, or run Appearance &rarr; Modern Steel Demo.</p>';
        echo '<div class="pgrid" data-filter-grid>';
        foreach ($ids as $i => $id) ms_project_card($id, $i, $s['badge'] === 'yes');
        echo '</div>';
        $b = $this->btn('more', $s, 'g'); if ($b) echo '<div style="margin-top:36px">' . $b . '</div>';
        echo '</div></section>';
    }
}

class MS_W_Categories extends MS_Widget {
    protected $slug = 'ms_categories'; protected $title = 'Project Type Cards'; protected $icon = 'eicon-gallery-justified';
    protected function register_controls() {
        $this->sec('c', 'Content');
        $this->sel('group', 'Group', ['' => 'Choose below', 'stairs' => 'Stairs', 'facade' => 'Facade', 'glass' => 'Glass'], 'stairs');
        $this->ctl('terms', 'Or pick types', CM::SELECT2, [], ['options' => ms_term_options(), 'multiple' => true, 'label_block' => true]);
        $this->text('eb', 'Eyebrow', '');
        $this->end();
        $this->sec('st', 'Layout', CM::TAB_STYLE);
        $this->cols('cols', '.tcards', 3, 2, 1);
        $this->end();
    }
    protected function render() {
        $s = $this->get_settings_for_display();
        $args = ['taxonomy' => 'ms_category', 'hide_empty' => false, 'orderby' => 'term_id'];
        if (!empty($s['terms'])) $args['include'] = array_map('intval', $s['terms']);
        elseif ($s['group']) { $args['meta_key'] = 'ms_group'; $args['meta_value'] = $s['group']; }
        $terms = get_terms($args);
        echo '<section class="sec ms-w"><div class="wrap">' . $this->eyebrow($s['eb']) . '<div class="tcards" style="margin-top:' . ($s['eb'] ? '26px' : '0') . '">';
        if ($terms && !is_wp_error($terms)) foreach ($terms as $t) ms_term_card($t);
        echo '</div></div></section>';
    }
}

class MS_W_ProjectRows extends MS_Widget {
    protected $slug = 'ms_project_rows'; protected $title = 'Project List (hover preview)'; protected $icon = 'eicon-bullet-list';
    protected function register_controls() {
        $this->sec('c', 'Content');
        $this->text('eb', 'Eyebrow', 'Selected work');
        $this->area('t', 'Heading', "Built across\nTamil Nadu");
        $this->area('x', 'Side text', 'A few installations from our portfolio of 120+ projects. Hover a row to preview, click to open.');
        $this->ctl('terms', 'Project types (empty = all)', CM::SELECT2, [], ['options' => ms_term_options(), 'multiple' => true, 'label_block' => true]);
        $this->num('count', 'Rows', 10, 1, 30);
        $this->sw('mix', 'Mix project types');
        $this->sw('locs', 'Show locations strip');
        $this->text('b_text', 'Button text', 'View all staircases'); $this->link('b_link', 'Button link');
        $this->end();
    }
    protected function render() {
        $s = $this->get_settings_for_display();
        $ids = ms_query_projects(['terms' => $s['terms'], 'count' => $s['count'], 'mix' => $s['mix'] === 'yes']);
        ?><section class="ms-proj ms-w"><div class="wrap">
          <div class="ph"><div><?php echo $this->eyebrow($s['eb']); ?><h2><?php echo nl2br(esc_html($s['t'])); ?></h2></div><p><?php echo esc_html($s['x']); ?></p></div>
          <div class="plist"><?php foreach ($ids as $i => $id) : $t = ms_project_cat($id); $th = ms_project_thumb($id, 'ms-card'); $city = ms_project_city($id); ?>
            <a class="prow" href="<?php echo esc_url(get_permalink($id)); ?>" data-img="<?php echo esc_url($th); ?>" data-cursor="View"><span class="n mono"><?php echo str_pad($i + 1, 2, '0', STR_PAD_LEFT); ?></span><span class="t"><?php echo esc_html($t ? str_replace(' Stairs', '', $t->name) : get_the_title($id)); ?></span><span class="ci mono"><?php echo esc_html($city ? $city . ', TN' : ''); ?></span><span class="ar">&#8599;</span><?php if ($th) : ?><img class="th" src="<?php echo esc_url($th); ?>" alt="" loading="lazy" referrerpolicy="no-referrer"><?php endif; ?></a>
          <?php endforeach; ?></div>
          <?php if ($s['locs'] === 'yes') : ?><div class="loc-strip"><span class="mono">Project locations</span><?php foreach (ms_locations() as $l) echo '<span class="chip">' . esc_html($l) . '</span>'; ?></div><?php endif; ?>
          <?php $b = $this->btn('b', $s, 'g'); if ($b) echo '<div style="margin-top:36px">' . $b . '</div>'; ?>
        </div><div class="pv" aria-hidden="true"><img alt=""></div></section><?php
    }
}

class MS_W_Locations extends MS_Widget {
    protected $slug = 'ms_locations'; protected $title = 'Locations Strip'; protected $icon = 'eicon-map-pin';
    protected function register_controls() {
        $this->sec('c', 'Content');
        $this->text('l', 'Label', 'Project locations');
        $this->area('own', 'Custom list (comma separated, empty = from Customizer)', '');
        $this->end();
    }
    protected function render() {
        $s = $this->get_settings_for_display();
        $list = $s['own'] ? array_filter(array_map('trim', explode(',', $s['own']))) : ms_locations();
        echo '<div class="wrap ms-w"><div class="loc-strip"><span class="mono">' . esc_html($s['l']) . '</span>';
        foreach ($list as $l) echo '<span class="chip">' . esc_html($l) . '</span>';
        echo '</div></div>';
    }
}
