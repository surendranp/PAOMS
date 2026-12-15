<?php
if (!defined('ABSPATH')) exit;

function ms_defaults() {
    return [
        'phone1' => '+91 99655 62893', 'phone2' => '+91 45243 72890', 'email' => 'info@modernsteel.in', 'whatsapp' => '919965562893',
        'address' => '74/4A, Jeeva Nagar 3rd Cross Street, Jeeva Nagar First Street Extension, Madurai, Tamil Nadu, India',
        'instagram' => 'https://www.instagram.com/modernsteelinnovation/', 'facebook' => 'https://www.facebook.com/modernsteelinnovation/',
        'locations' => 'Madurai, Dindigul, Pudukkottai, Thanjavur, Trichy, Virudhunagar, Sengottai',
        'lat' => '9.9252', 'lng' => '78.1198',
        'cta_label' => 'Get a quote', 'cta_url' => '/contact-us/',
        'footer_blurb' => 'Modern Steel is a full-service design and fabrication studio in Madurai, blending metal with art. Our facility offers the space, skilled staff and equipment for complex projects, from concept to shipping.',
        'wa_text' => 'Hi Modern Steel Innovation, I would like a quote.',
        'smooth' => 1, 'cursor' => 1, 'transitions' => 1, 'grain' => 1, 'wa_float' => 1, 'preloader' => 1,
    ];
}
function ms_opt($key, $fallback = null) {
    $d = ms_defaults();
    $def = $fallback !== null ? $fallback : ($d[$key] ?? '');
    return get_theme_mod('ms_' . $key, $def);
}
function ms_tel($n) { return 'tel:' . preg_replace('/[^\d+]/', '', $n); }
function ms_wa_url($text = '') { return 'https://wa.me/' . preg_replace('/\D/', '', ms_opt('whatsapp')) . ($text ? '?text=' . rawurlencode($text) : ''); }
function ms_locations() { return array_filter(array_map('trim', explode(',', ms_opt('locations')))); }
function ms_is_elementor_editor() {
    if (!class_exists('\Elementor\Plugin')) return false;
    $p = \Elementor\Plugin::$instance;
    return ($p->editor && $p->editor->is_edit_mode()) || ($p->preview && $p->preview->is_preview_mode());
}

/** "Big *serif* word" -> escaped HTML with <em>. */
function ms_accent($text, $tag = 'em', $cls = '') {
    $out = esc_html($text);
    $open = $cls ? "<{$tag} class=\"" . esc_attr($cls) . "\">" : "<{$tag}>";
    return preg_replace('/\*(.+?)\*/u', $open . '$1' . "</{$tag}>", $out);
}
/** Split-line heading: each line in a masked span for reveal animation. */
function ms_lines($text) {
    $lines = preg_split('/\r?\n/', trim($text));
    $h = '';
    foreach ($lines as $l) $h .= '<span class="ln"><span>' . ms_accent($l) . '</span></span>';
    return $h;
}

/* ---------- projects ---------- */
function ms_project_ext_images($id) {
    $j = get_post_meta($id, 'ms_ext_images', true);
    $a = is_array($j) ? $j : (json_decode((string) $j, true) ?: []);
    return array_values(array_filter(array_map('esc_url_raw', $a)));
}
/** All image URLs for a project: gallery attachments, else external URLs. */
function ms_project_images($id, $size = 'full') {
    $out = [];
    $ids = array_filter(array_map('intval', explode(',', (string) get_post_meta($id, 'ms_gallery', true))));
    foreach ($ids as $aid) { $u = wp_get_attachment_image_url($aid, $size); if ($u) $out[] = $u; }
    if (!$out) $out = ms_project_ext_images($id);
    return $out;
}
function ms_project_thumb($id, $size = 'large') {
    if (has_post_thumbnail($id)) return get_the_post_thumbnail_url($id, $size);
    $e = get_post_meta($id, 'ms_ext_thumb', true);
    if ($e) return esc_url($e);
    $all = ms_project_images($id, $size);
    return $all ? $all[0] : '';
}
function ms_project_city($id) { return (string) get_post_meta($id, 'ms_city', true); }
function ms_project_cat($id) { $t = get_the_terms($id, 'ms_category'); return ($t && !is_wp_error($t)) ? $t[0] : null; }
function ms_cat_group($term) {
    $g = $term ? get_term_meta($term->term_id, 'ms_group', true) : '';
    return $g ?: 'stairs';
}
function ms_group_label($g) { return ['stairs' => 'Stairs', 'facade' => 'Facade', 'glass' => 'Glass'][$g] ?? ucfirst($g); }
function ms_group_page_url($g) {
    $p = get_page_by_path($g);
    return $p ? get_permalink($p) : home_url('/' . $g . '/');
}
function ms_page_url($slug) { $p = get_page_by_path($slug); return $p ? get_permalink($p) : home_url('/' . $slug . '/'); }
function ms_project_ref($id) {
    $r = get_post_meta($id, 'ms_ref', true);
    if ($r) return $r;
    $t = ms_project_cat($id);
    $abbr = $t ? strtoupper(implode('', array_map(fn($w) => $w[0] ?? '', explode('-', $t->slug)))) : 'PR';
    return sprintf('MS-%s-%03d', $abbr, $id % 1000);
}
function ms_cat_cover($term_id) {
    $q = get_posts(['post_type' => 'ms_project', 'numberposts' => 1, 'orderby' => 'menu_order date', 'order' => 'ASC',
        'tax_query' => [['taxonomy' => 'ms_category', 'terms' => $term_id]], 'fields' => 'ids']);
    return $q ? ms_project_thumb($q[0], 'large') : '';
}

/* ---------- navigation ---------- */
function ms_primary_fallback() {
    $items = [['Stairs', ms_group_page_url('stairs')], ['Facade', ms_group_page_url('facade')], ['Glass', ms_group_page_url('glass')], ['Profile', ms_page_url('profile')], ['Contact', ms_page_url('contact-us')]];
    echo '<ul class="ms-primary mono">';
    foreach ($items as $i) echo '<li><a href="' . esc_url($i[1]) . '">' . esc_html($i[0]) . '</a></li>';
    echo '</ul>';
}
/** Overlay menu: top-level items become column headings, children the big links. */
function ms_overlay_menu() {
    $locs = get_nav_menu_locations();
    $items = !empty($locs['overlay']) ? wp_get_nav_menu_items($locs['overlay']) : [];
    $cols = [];
    if ($items) {
        $by = [];
        foreach ($items as $it) $by[(int) $it->menu_item_parent][] = $it;
        foreach ($by[0] ?? [] as $top) {
            $cols[] = ['title' => $top->title, 'url' => $top->url, 'kids' => $by[$top->ID] ?? []];
        }
        foreach ($cols as &$c) $c['kids'] = array_map(fn($k) => [$k->title, $k->url], $c['kids']);
    } else {
        $terms = get_terms(['taxonomy' => 'ms_category', 'hide_empty' => false]);
        $g = ['stairs' => [], 'facade' => [], 'glass' => []];
        if (!is_wp_error($terms)) foreach ($terms as $t) $g[ms_cat_group($t)][] = [$t->name, get_term_link($t)];
        foreach ($g as $k => $kids) $cols[] = ['title' => ms_group_label($k), 'url' => ms_group_page_url($k), 'kids' => $kids];
        $cols[] = ['title' => 'Company', 'url' => '', 'kids' => [['Profile', ms_page_url('profile')], ['Our Process', ms_page_url('our-process')], ['Infrastructure', ms_page_url('infrastructure')], ['Contact Us', ms_page_url('contact-us')]]];
    }
    $seen = [];
    echo '<div class="cols">';
    foreach ($cols as $c) {
        $key = $c['title'] . '|' . $c['url']; if (isset($seen[$key])) continue; $seen[$key] = 1;
        $kseen = []; $c['kids'] = array_values(array_filter($c['kids'], function ($k) use (&$kseen) { if (isset($kseen[$k[0]])) return false; return $kseen[$k[0]] = true; }));
        echo '<div><h2>' . ($c['url'] ? '<a href="' . esc_url($c['url']) . '">' . esc_html($c['title']) . '</a>' : esc_html($c['title'])) . '</h2><ul>';
        foreach ($c['kids'] as $k) echo '<li><a href="' . esc_url($k[1]) . '">' . esc_html($k[0]) . '</a></li>';
        echo '</ul></div>';
    }
    echo '</div>';
}

/* ---------- reusable fragments ---------- */
function ms_cta_band($args = []) {
    $a = wp_parse_args($args, ['title' => "Have a *similar* project?", 'text' => 'Tell us about your space. We will call you back and arrange a site visit.', 'wa' => ms_opt('wa_text'), 'btn2' => 'Contact page', 'btn2_url' => ms_page_url('contact-us')]);
    ?>
    <section class="cta-band ms-w"><div class="wrap">
      <h2><?php echo ms_lines($a['title']); ?></h2>
      <div class="row"><p><?php echo esc_html($a['text']); ?></p>
        <div class="ms-btns"><a class="btn p mag" href="<?php echo esc_url(ms_wa_url($a['wa'])); ?>" target="_blank" rel="noopener" data-cursor="Chat">WhatsApp us</a>
        <?php if ($a['btn2']) : ?><a class="btn g mag" href="<?php echo esc_url($a['btn2_url']); ?>" data-cursor="Go"><?php echo esc_html($a['btn2']); ?></a><?php endif; ?></div></div>
    </div></section>
    <?php
}
function ms_crumbs($items) {
    echo '<nav class="crumb mono" aria-label="Breadcrumb">';
    $n = count($items);
    foreach ($items as $i => $it) {
        if ($i < $n - 1 && !empty($it[1])) echo '<a href="' . esc_url($it[1]) . '">' . esc_html($it[0]) . '</a><span>/</span>';
        else echo '<b>' . esc_html($it[0]) . '</b>';
    }
    echo '</nav>';
}
function ms_page_hero($args) {
    $a = wp_parse_args($args, ['crumbs' => [], 'title' => '', 'lead' => '', 'meta' => [], 'bg' => '']);
    ?>
    <section class="ph-hero ms-w">
      <?php if ($a['bg']) : ?><div class="bg" style="background-image:url('<?php echo esc_url($a['bg']); ?>')" aria-hidden="true"></div><?php endif; ?>
      <div class="in">
        <?php if ($a['crumbs']) ms_crumbs($a['crumbs']); ?>
        <h1><span class="ln"><span><?php echo $a['title']; // pre-escaped HTML ?></span></span></h1>
        <?php if ($a['lead']) : ?><p class="lead"><?php echo esc_html($a['lead']); ?></p><?php endif; ?>
        <?php if ($a['meta']) : ?><div class="ph-meta mono"><?php foreach ($a['meta'] as $m) echo '<span>' . esc_html($m[0]) . ' <b>' . esc_html($m[1]) . '</b></span>'; ?></div><?php endif; ?>
      </div>
    </section>
    <?php
}
/** Title with last word in serif italic accent. */
function ms_title_accent($t) {
    $w = preg_split('/\s+/', trim($t));
    if (count($w) < 2) return esc_html($t);
    $last = array_pop($w);
    return esc_html(implode(' ', $w)) . ' <em>' . esc_html(mb_strtolower($last)) . '</em>';
}

function ms_project_title_html($title) {
    if (preg_match('/^(.*?)\s+(\d{1,2})$/u', trim($title), $m)) return esc_html($m[1]) . ' <em>' . esc_html($m[2]) . '</em>';
    return esc_html($title);
}
function ms_is_elementor_page($id = null) {
    if (!class_exists('\Elementor\Plugin')) return false;
    $id = $id ?: get_the_ID();
    $doc = \Elementor\Plugin::$instance->documents->get($id);
    return $doc && $doc->is_built_with_elementor();
}
/** Project card markup (grid). $i = zero-based index. */
function ms_project_card($id, $i = 0, $show_n = true) {
    $t = ms_project_cat($id); $city = ms_project_city($id); $thumb = ms_project_thumb($id, 'ms-card');
    ?>
    <a class="pc" href="<?php echo esc_url(get_permalink($id)); ?>" data-city="<?php echo esc_attr($city); ?>" data-cursor="View">
      <figure><?php if ($show_n) : ?><span class="n mono"><?php echo str_pad($i + 1, 2, '0', STR_PAD_LEFT); ?></span><?php endif; ?>
        <?php if ($thumb) : ?><img src="<?php echo esc_url($thumb); ?>" alt="<?php echo esc_attr(($t ? $t->name . ' - ' : '') . get_the_title($id)); ?>" loading="lazy" decoding="async" referrerpolicy="no-referrer"><?php endif; ?></figure>
      <h3><?php echo esc_html(get_the_title($id)); ?></h3>
      <div class="sub mono"><span><?php echo esc_html($t ? $t->name : ''); ?></span><span>View &rarr;</span></div>
    </a>
    <?php
}
function ms_term_card($term, $label = '') {
    $n = (int) $term->count; $cover = ms_cat_cover($term->term_id);
    ?>
    <a class="tcard" href="<?php echo esc_url(get_term_link($term)); ?>" data-cursor="Open">
      <div class="im" style="<?php echo $cover ? 'background-image:url(' . esc_url($cover) . ')' : ''; ?>"></div>
      <span class="mono"><?php echo $n . ' ' . ($n === 1 ? 'project' : 'projects'); ?></span>
      <h3><?php echo esc_html($label ?: $term->name); ?></h3>
    </a>
    <?php
}
