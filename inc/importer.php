<?php
/** Demo importer: project types, 122 projects, Elementor pages, menus. Appearance > Modern Steel Demo. */
if (!defined('ABSPATH')) exit;

add_action('admin_menu', function () {
    add_theme_page('Modern Steel Demo', 'Modern Steel Demo', 'manage_options', 'ms-demo', 'ms_demo_page');
});
add_action('wp_ajax_ms_import', function () {
    check_ajax_referer('ms_import', 'nonce');
    if (!current_user_can('manage_options')) wp_send_json_error('forbidden', 403);
    @set_time_limit(300);
    $step = sanitize_key($_POST['step'] ?? '');
    $dl = !empty($_POST['download']);
    try {
        if ($step === 'terms') wp_send_json_success(ms_imp_terms());
        if ($step === 'projects') wp_send_json_success(ms_imp_projects((int) ($_POST['offset'] ?? 0), $dl ? 3 : 15, $dl));
        if ($step === 'htaccess') wp_send_json_success(ms_fix_htaccess());
        if ($step === 'pages') wp_send_json_success(ms_imp_pages($dl));
    } catch (Throwable $e) { wp_send_json_error($e->getMessage()); }
    wp_send_json_error('unknown step');
});

function ms_fix_htaccess() {
    global $wp_rewrite;
    $f = ABSPATH . '.htaccess';
    $rules = "# BEGIN WordPress\n<IfModule mod_rewrite.c>\nRewriteEngine On\nRewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]\nRewriteBase " . (wp_parse_url(home_url('/'), PHP_URL_PATH) ?: '/') . "\nRewriteRule ^index\\.php$ - [L]\nRewriteCond %{REQUEST_FILENAME} !-f\nRewriteCond %{REQUEST_FILENAME} !-d\nRewriteRule . " . (wp_parse_url(home_url('/'), PHP_URL_PATH) ?: '/') . "index.php [L]\n</IfModule>\n# END WordPress\n";
    if (!get_option('permalink_structure')) $wp_rewrite->set_permalink_structure('/%postname%/');
    $wp_rewrite->flush_rules(true);
    $cur = file_exists($f) ? (string) file_get_contents($f) : '';
    if (strpos($cur, 'RewriteRule . ') !== false && strpos($cur, 'index.php') !== false) return ['msg' => '.htaccess already has the WordPress rules. If pages still 404, ask your host to enable mod_rewrite.'];
    if (@file_put_contents($f, $rules . $cur) === false) return ['msg' => 'Could not write .htaccess (folder not writable). Create the file manually in the WordPress root with the rules shown in the theme README.'];
    return ['msg' => '.htaccess created. Open any inner page now.'];
}

function ms_demo_page() {
    $el = did_action('elementor/loaded') || class_exists('\Elementor\Plugin');
    $n = wp_create_nonce('ms_import'); ?>
    <div class="wrap"><h1>Modern Steel demo import</h1>
    <p>Creates the 15 project types, 122 projects (with the original modernsteel.in images and city labels), the demo pages (Home, Stairs, Facade, Glass, Profile, Our Process, Infrastructure, Contact Us, Greenlam, Dorma Kaba), menus, and sets the front page.</p>
    <?php if (!$el) : ?><div class="notice notice-warning inline"><p><strong>Elementor is not active.</strong> Install and activate the free Elementor plugin first, otherwise the demo pages will be empty.</p></div><?php endif; ?>
    <p><label><input type="checkbox" id="ms-dl"> Download images into the Media Library (slower, recommended before you take the old site offline). Unchecked = images load from modernsteel.in.</label></p>
    <p><button class="button button-primary button-hero" id="ms-go">Import demo content</button> &nbsp; <button class="button" id="ms-fix" type="button">Fix 404 on inner pages (.htaccess)</button></p>
    <pre id="ms-log" style="background:#111;color:#9fe;padding:14px;max-height:340px;overflow:auto;display:none"></pre></div>
    <script>
    (function(){
      var log=document.getElementById('ms-log'),go=document.getElementById('ms-go');
      function say(t){log.style.display='block';log.textContent+=t+"\n";log.scrollTop=log.scrollHeight;}
      function call(step,extra){var fd=new FormData();fd.append('action','ms_import');fd.append('nonce','<?php echo esc_js($n); ?>');fd.append('step',step);if(document.getElementById('ms-dl').checked)fd.append('download','1');for(var k in extra||{})fd.append(k,extra[k]);
        return fetch(ajaxurl,{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){if(!j.success)throw new Error(j.data||'failed');return j.data;});}
      document.getElementById('ms-fix').addEventListener('click',function(){say('Writing .htaccess...');call('htaccess').then(function(d){say('  '+d.msg);}).catch(function(e){say('ERROR: '+e.message);});});
      go.addEventListener('click',function(){go.disabled=true;log.textContent='';
        say('Creating project types...');
        call('terms').then(function(d){say('  '+d.msg);return loop(0);}).then(function(){say('Creating pages and menus...');return call('pages');})
        .then(function(d){say('  '+d.msg);say('Done. Open Pages to edit with Elementor, then visit your site.');go.disabled=false;})
        .catch(function(e){say('ERROR: '+e.message);go.disabled=false;});});
      function loop(off){return call('projects',{offset:off}).then(function(d){say('  projects '+Math.min(d.next,d.total)+' / '+d.total);return d.done?null:loop(d.next);});}
    })();
    </script><?php
}

function ms_imp_data($f) { return json_decode(file_get_contents(MS_DIR . '/data/' . $f), true); }
function ms_imp_base() { return ms_imp_data('site.json')['imageBase']; }

/** Resolve an old-site image path; optionally sideload into the Media Library. */
function ms_imp_img($rel, $download = false, $post_id = 0) {
    static $cache = [];
    $url = ms_imp_base() . preg_replace('#^wp-content/uploads/#', '', $rel);
    if (!$download) return ['url' => $url, 'id' => 0];
    if (isset($cache[$url])) return $cache[$url];
    require_once ABSPATH . 'wp-admin/includes/media.php'; require_once ABSPATH . 'wp-admin/includes/file.php'; require_once ABSPATH . 'wp-admin/includes/image.php';
    $id = media_sideload_image($url, $post_id, null, 'id');
    if (is_wp_error($id)) return $cache[$url] = ['url' => $url, 'id' => 0];
    return $cache[$url] = ['url' => wp_get_attachment_url($id), 'id' => $id];
}

function ms_imp_terms() {
    $d = ms_imp_data('projects.json'); $c = ms_imp_data('content.json'); $n = 0;
    foreach ($d['categories'] as $slug => $cat) {
        $t = term_exists($slug, 'ms_category');
        if (!$t) $t = wp_insert_term($cat['title'], 'ms_category', ['slug' => $slug, 'description' => $c['intros'][$cat['group']] ?? '']);
        if (!is_wp_error($t)) { update_term_meta(is_array($t) ? $t['term_id'] : $t, 'ms_group', $cat['group']); $n++; }
    }
    return ['msg' => "$n project types ready"];
}

function ms_imp_label($d, $p) {
    $c = $d['categories'][$p['category']]; $city = $p['city'] ?? '';
    if (!$city) return $c['title'];
    $same = array_values(array_filter(array_map(fn($s) => $d['projects'][$s], $c['projects']), fn($q) => ($q['city'] ?? '') === $city));
    if (count($same) > 1) { foreach ($same as $i => $q) if ($q['slug'] === $p['slug']) return $city . ' ' . str_pad($i + 1, 2, '0', STR_PAD_LEFT); }
    return $city;
}

function ms_imp_projects($offset, $limit, $download) {
    $d = ms_imp_data('projects.json'); $all = array_values($d['projects']); $total = count($all);
    $slice = array_slice($all, $offset, $limit);
    foreach ($slice as $i => $p) {
        if (get_page_by_path($p['slug'], OBJECT, 'ms_project')) continue;
        $id = wp_insert_post(['post_type' => 'ms_project', 'post_status' => 'publish', 'post_title' => ms_imp_label($d, $p), 'post_name' => $p['slug'], 'menu_order' => $offset + $i], true);
        if (is_wp_error($id)) continue;
        $term = get_term_by('slug', $p['category'], 'ms_category');
        if ($term) wp_set_object_terms($id, [(int) $term->term_id], 'ms_category');
        update_post_meta($id, 'ms_city', $p['city'] ?? '');
        $urls = array_map(fn($r) => ms_imp_img($r, false)['url'], $p['images'] ?? []);
        update_post_meta($id, 'ms_ext_images', wp_json_encode($urls));
        update_post_meta($id, 'ms_ext_thumb', ms_imp_img($p['thumb'], false)['url']);
        if ($download) {
            $t = ms_imp_img($p['thumb'], true, $id); if ($t['id']) set_post_thumbnail($id, $t['id']);
            $ids = [];
            foreach ($p['images'] ?? [] as $r) { $im = ms_imp_img($r, true, $id); if ($im['id']) $ids[] = $im['id']; }
            if ($ids) update_post_meta($id, 'ms_gallery', implode(',', $ids));
        }
    }
    $next = $offset + $limit;
    return ['next' => $next, 'total' => $total, 'done' => $next >= $total];
}

/* ---------- Elementor JSON helpers ---------- */
function ms_el_id() { return substr(md5(uniqid('', true)), 0, 7); }
function ms_el_w($type, $settings = []) { return ['id' => ms_el_id(), 'elType' => 'widget', 'widgetType' => $type, 'settings' => $settings, 'elements' => []]; }
function ms_el_sec($widgets, $settings = []) {
    $zero = ['unit' => 'px', 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => true];
    $col = ['id' => ms_el_id(), 'elType' => 'column', 'settings' => ['_column_size' => 100, '_inline_size' => null, 'padding' => $zero], 'elements' => $widgets, 'isInner' => false];
    return ['id' => ms_el_id(), 'elType' => 'section', 'settings' => array_merge(['layout' => 'full_width', 'gap' => 'no', 'padding' => $zero, 'margin' => $zero], $settings), 'elements' => [$col], 'isInner' => false];
}
function ms_el_url($u) { return ['url' => $u, 'is_external' => '', 'nofollow' => '', 'custom_attributes' => '']; }
function ms_el_media($rel, $dl) { $i = ms_imp_img($rel, $dl); return ['url' => $i['url'], 'id' => $i['id'] ?: '']; }

function ms_imp_page($slug, $title, $sections, $front = false) {
    $p = get_page_by_path($slug);
    $args = ['post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug, 'post_content' => ''];
    $id = $p ? $p->ID : wp_insert_post($args);
    if ($p) wp_update_post(['ID' => $id] + $args);
    update_post_meta($id, '_elementor_edit_mode', 'builder');
    update_post_meta($id, '_elementor_template_type', 'wp-page');
    update_post_meta($id, '_elementor_version', defined('ELEMENTOR_VERSION') ? ELEMENTOR_VERSION : '3.20.0');
    update_post_meta($id, '_elementor_data', wp_slash(wp_json_encode($sections)));
    if ($front) { update_option('show_on_front', 'page'); update_option('page_on_front', $id); }
    return $id;
}

function ms_imp_pages($dl) {
    $c = ms_imp_data('content.json'); $d = ms_imp_data('projects.json');
    $term = fn($slug) => ($t = get_term_by('slug', $slug, 'ms_category')) ? (string) $t->term_id : '';
    $termIds = fn($slugs) => array_values(array_filter(array_map($term, $slugs)));
    $cover = fn($slug) => ms_el_media($d['projects'][$d['categories'][$slug]['projects'][0]]['thumb'], $dl);
    $tl = fn($slug) => ($t = get_term_by('slug', $slug, 'ms_category')) ? get_term_link($t) : home_url('/');
    $cta = ms_el_sec([ms_el_w('ms_cta', [])]);
    $hero = fn($title, $lead, $bg, $accent = 'yes') => ms_el_sec([ms_el_w('ms_page_hero', ['title' => $title, 'accent' => $accent, 'lead' => $lead, 'bg' => $bg, 'crumbs' => 'yes'])]);

    /* ---- HOME ---- */
    $fam = [['Helical', 'Sweeping curves that turn the staircase into the centrepiece of the room.', 'Signature', '2023/09/ravi-main.jpg', 'helical-stairs', 'See Helical projects'],
        ['Spiral', 'Space-saving and sculptural. Ideal for terraces, mezzanines and tight corners.', 'Compact', '2023/09/scl-main.jpg', 'spiral-stairs', 'See Spiral projects'],
        ['Straight', 'Clean lines and strong structure that fit any floor plan.', 'Classic', '2023/09/straight-stairs-main.jpg', 'straight-stairs', 'See Straight projects'],
        ['SS & Glass', 'Toughened glass and stainless steel for a light, open look.', 'Modern', '2023/09/jai-main.jpg', 'ss-glass-stairs', 'See SS & Glass projects'],
        ['Unique', 'Have an idea? We design and build staircases that do not exist yet.', 'One of a kind', '2023/09/deepam-main.jpg', 'unique-stairs', 'See Unique projects']];
    $famItems = array_map(fn($f) => ['_id' => ms_el_id(), 't' => $f[0], 'x' => $f[1], 'tag' => $f[2], 'img' => ms_el_media($f[3], $dl), 'bt' => $f[5], 'bu' => ms_el_url($tl($f[4]))], $fam);
    $bento = [
        ['_id' => ms_el_id(), 't' => 'Facade & HPL', 'x' => 'The exterior surface of a building, often the first appearance of the building.', 'img' => ms_el_media('2023/09/HPL-Mdu.jpg', $dl), 'url' => ms_el_url($tl('hpl')), 'size' => 'wide'],
        ['_id' => ms_el_id(), 't' => 'Glass & balcony', 'x' => 'Inner and outer balcony railings in glass and steel.', 'img' => ms_el_media('2023/09/main-final.jpg', $dl), 'url' => ms_el_url($tl('balcony')), 'size' => 'tall'],
        ['_id' => ms_el_id(), 't' => 'Sky light', 'x' => 'Light and shelter, engineered into the structure.', 'img' => ['url' => '', 'id' => ''], 'url' => ms_el_url($tl('sky-light')), 'size' => 'small'],
        ['_id' => ms_el_id(), 't' => 'Steel structure', 'x' => 'Fabrication for homes, shops and larger spaces.', 'img' => ['url' => '', 'id' => ''], 'url' => ms_el_url($tl('steel-structure')), 'size' => 'small'],
        ['_id' => ms_el_id(), 't' => 'Metal & Tipwood', 'x' => 'Metal facades and tipwood cladding that finish a building.', 'img' => ['url' => '', 'id' => ''], 'url' => ms_el_url($tl('metal')), 'size' => 'small'],
    ];
    $home = [
        ms_el_sec([ms_el_w('ms_hero3d', ['b1_link' => ms_el_url('#contact'), 'b2_link' => ms_el_url('#work')])]),
        ms_el_sec([ms_el_w('ms_marquee')]),
        ms_el_sec([ms_el_w('ms_statement')]),
        ms_el_sec([ms_el_w('ms_families', ['items' => $famItems])]),
        ms_el_sec([ms_el_w('ms_blueprint')]),
        ms_el_sec([ms_el_w('ms_project_rows', ['terms' => $termIds(['helical-stairs', 'spiral-stairs', 'straight-stairs', 'ss-glass-stairs', 'unique-stairs']), 'count' => 10, 'mix' => 'yes', 'locs' => 'yes', 'b_link' => ms_el_url(ms_group_page_url('stairs'))])], ['_element_id' => 'work']),
        ms_el_sec([ms_el_w('ms_bento', ['items' => $bento])]),
        ms_el_sec([ms_el_w('ms_stats')]),
        ms_el_sec([ms_el_w('ms_cards', ['alt' => 'yes', 'items' => array_map(fn($w) => ['_id' => ms_el_id(), 't' => $w[0], 'x' => $w[1]], $c['home']['why'])])]),
        ms_el_sec([ms_el_w('ms_steps', ['b_link' => ms_el_url(ms_page_url('our-process'))])]),
        ms_el_sec([ms_el_w('ms_contact', ['hero' => 'yes', 'details' => 'yes', 'city' => 'yes', 'type' => 'yes'])], ['_element_id' => 'contact']),
    ];
    ms_imp_page('home', 'Home', $home, true);

    /* ---- hubs ---- */
    foreach (['stairs' => ['Stairs', ['helical-stairs', 'spiral-stairs', 'ss-glass-stairs', 'straight-stairs', 'unique-stairs']],
              'facade' => ['Facade', ['hpl', 'metal', 'tipwood', 'steel-structure', 'sky-light']],
              'glass' => ['Glass', ['balcony', 'canopy', 'elevation', 'handrail', 'shower-cubicle']]] as $g => [$title, $slugs]) {
        ms_imp_page($g, $title, [
            $hero($title, $c['intros'][$g], $cover($slugs[0])),
            ms_el_sec([ms_el_w('ms_categories', ['group' => $g, 'eb' => $title . ' types'])]),
            ms_el_sec([ms_el_w('ms_projects', ['group' => $g, 'count' => 8, 'mix' => 'yes', 'badge' => 'yes'])], ['background_background' => 'classic', 'background_color' => '#0C0E11']),
            $cta]);
    }

    /* ---- profile ---- */
    $P = $c['profile']; $secs = [];
    $secs[] = $hero('Profile', $P['intro'], ms_el_media($P['image'], $dl));
    $secs[] = ms_el_sec([ms_el_w('ms_split', ['eb' => 'Who we are', 't' => 'Blending metal *with art*', 'x' => $P['intro'], 'img' => ms_el_media($P['image'], $dl)])]);
    foreach ($P['sections'] as $i => $s) $secs[] = ms_el_sec([ms_el_w('ms_split', ['eb' => '0' . ($i + 1), 't' => $s[0], 'x' => $s[1], 'img' => ms_el_media($s[2], $dl), 'rev' => $i % 2 ? '' : 'yes', 'alt' => $i % 2 ? '' : 'yes'])]);
    $secs[] = ms_el_sec([ms_el_w('ms_cards', ['eb' => 'Vision, mission and skills', 'items' => [['_id' => ms_el_id(), 't' => 'Our vision', 'x' => $c['home']['vision']], ['_id' => ms_el_id(), 't' => 'Our mission', 'x' => $c['home']['mission']], ['_id' => ms_el_id(), 't' => 'Our skills', 'x' => $c['home']['skills']]], 'cols' => '3'])]);
    $secs[] = ms_el_sec([ms_el_w('ms_cards', ['eb' => 'Why choose us', 'alt' => 'yes', 'items' => array_map(fn($w) => ['_id' => ms_el_id(), 't' => $w[0], 'x' => $w[1]], $c['home']['why'])])]);
    $secs[] = $cta;
    ms_imp_page('profile', 'Profile', $secs);

    /* ---- process, infrastructure, contact, brands ---- */
    ms_imp_page('our-process', 'Our Process', [
        $hero('Our Process', 'From concept to shipping: how a Modern Steel project moves from first conversation to finished installation.', $cover('helical-stairs')),
        ms_el_sec([ms_el_w('ms_image', ['d' => ms_el_media($c['process']['desk'], $dl), 'm' => ms_el_media($c['process']['mobile'], $dl), 'alt' => 'Our process, from concept to shipping', 'white' => 'yes'])]),
        ms_el_sec([ms_el_w('ms_steps', ['b_text' => ''])]), $cta]);
    ms_imp_page('infrastructure', 'Infrastructure', [
        $hero('Infrastructure', $c['home']['hero'], $cover('spiral-stairs')),
        ms_el_sec([ms_el_w('ms_split', ['eb' => 'Factory & studio', 't' => '10,000+ *sq ft*', 'x' => $c['home']['why'][3][1] . "\n\n" . $c['home']['skills'], 'img' => $cover('steel-structure')])]),
        ms_el_sec([ms_el_w('ms_cards', ['eb' => 'People and tools', 'alt' => 'yes', 'cols' => '2', 'items' => [['_id' => ms_el_id(), 't' => 'Skilled team', 'x' => 'ITI freshers and experienced technicians, working with modern machinery in a safe workplace.'], ['_id' => ms_el_id(), 't' => 'Virtual experience', 'x' => $c['home']['why'][5][1]]]])]),
        $cta]);
    ms_imp_page('contact-us', 'Contact Us', [
        $hero('Contact Us', 'Tell us about your space. We will call you back and arrange a site visit.', $cover('unique-stairs')),
        ms_el_sec([ms_el_w('ms_contact', ['hero' => '', 'details' => 'yes', 't' => "Get in *touch*", 'city' => 'yes', 'type' => 'yes'])]),
        ms_el_sec([ms_el_w('ms_contact_info')], ['background_background' => 'classic', 'background_color' => '#0C0E11'])]);
    foreach (['greenlam' => ['Greenlam', 'hpl'], 'dorma-kaba' => ['Dorma Kaba', 'glass']] as $slug => [$title, $link]) {
        $b = $c['brands'][$slug];
        $cats = $link === 'glass' ? ['group' => 'glass'] : ['terms' => $termIds(['hpl'])];
        ms_imp_page($slug, $title, [$hero($title, $b['text'], $link === 'glass' ? $cover('balcony') : $cover('hpl'), ''), ms_el_sec([ms_el_w('ms_categories', $cats)]), $cta]);
    }

    /* ---- menus ---- */
    $pg = fn($s) => get_page_by_path($s);
    $mk = function ($name) { $m = wp_get_nav_menu_object($name); if ($m) { foreach (wp_get_nav_menu_items($m->term_id, ['post_status' => 'any']) ?: [] as $it) wp_delete_post($it->ID, true); return $m->term_id; } return wp_create_nav_menu($name); };
    $page_item = fn($menu, $slug, $parent = 0, $label = '') => ($p = get_page_by_path($slug)) ? wp_update_nav_menu_item($menu, 0, ['menu-item-title' => $label ?: $p->post_title, 'menu-item-object' => 'page', 'menu-item-object-id' => $p->ID, 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish', 'menu-item-parent-id' => $parent]) : 0;
    $m1 = $mk('Modern Steel Primary');
    foreach ([['stairs', 'Stairs'], ['facade', 'Facade'], ['glass', 'Glass'], ['profile', 'Profile'], ['contact-us', 'Contact']] as [$s, $l]) $page_item($m1, $s, 0, $l);
    $m2 = $mk('Modern Steel Overlay');
    foreach ([['stairs', ['helical-stairs', 'spiral-stairs', 'ss-glass-stairs', 'straight-stairs', 'unique-stairs']], ['facade', ['hpl', 'metal', 'tipwood', 'steel-structure', 'sky-light']], ['glass', ['balcony', 'canopy', 'elevation', 'handrail', 'shower-cubicle']]] as [$g, $slugs]) {
        $top = $page_item($m2, $g);
        foreach ($slugs as $sl) { $t = get_term_by('slug', $sl, 'ms_category'); if ($t) wp_update_nav_menu_item($m2, 0, ['menu-item-title' => $t->name, 'menu-item-object' => 'ms_category', 'menu-item-object-id' => $t->term_id, 'menu-item-type' => 'taxonomy', 'menu-item-status' => 'publish', 'menu-item-parent-id' => $top]); }
    }
    $co = wp_update_nav_menu_item($m2, 0, ['menu-item-title' => 'Company', 'menu-item-url' => '#', 'menu-item-type' => 'custom', 'menu-item-status' => 'publish']);
    foreach ([['profile', 'Profile'], ['our-process', 'Our Process'], ['infrastructure', 'Infrastructure'], ['contact-us', 'Contact Us'], ['greenlam', 'Greenlam'], ['dorma-kaba', 'Dorma Kaba']] as [$s, $l]) $page_item($m2, $s, $co, $l);
    set_theme_mod('nav_menu_locations', ['primary' => $m1, 'overlay' => $m2]);

    /* ---- site basics ---- */
    update_option('blogname', 'Modern Steel Innovation'); update_option('blogdescription', 'Steel Staircase Manufacturers in Tamilnadu');
    global $wp_rewrite;
    if (!get_option('permalink_structure')) $wp_rewrite->set_permalink_structure('/%postname%/');
    $wp_rewrite->flush_rules(true);
    update_option('ms_flush_next', 1);   // flush again on the next request, with every rule registered
    if (class_exists('\Elementor\Plugin')) { try { \Elementor\Plugin::$instance->files_manager->clear_cache(); } catch (Throwable $e) {} }
    return ['msg' => '10 pages, 2 menus and the front page are set up'];
}
