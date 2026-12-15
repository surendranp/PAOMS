<?php
if (!defined('ABSPATH')) exit;

add_action('init', function () {
    register_post_type('ms_project', [
        'labels' => ['name' => 'Projects', 'singular_name' => 'Project', 'add_new_item' => 'Add new project', 'edit_item' => 'Edit project', 'menu_name' => 'Projects', 'all_items' => 'All projects'],
        'public' => true, 'show_in_rest' => true, 'has_archive' => 'projects', 'menu_icon' => 'dashicons-building', 'menu_position' => 21,
        'rewrite' => ['slug' => 'project', 'with_front' => false],
        'supports' => ['title', 'editor', 'thumbnail', 'excerpt', 'page-attributes', 'revisions'],
        'taxonomies' => ['ms_category'],
    ]);
    register_taxonomy('ms_category', 'ms_project', [
        'labels' => ['name' => 'Project types', 'singular_name' => 'Project type', 'menu_name' => 'Project types', 'add_new_item' => 'Add project type'],
        'hierarchical' => true, 'public' => true, 'show_in_rest' => true, 'show_admin_column' => true,
        'rewrite' => ['slug' => 'portfolio', 'with_front' => false],
    ]);
    register_term_meta('ms_category', 'ms_group', ['type' => 'string', 'single' => true, 'show_in_rest' => true, 'sanitize_callback' => 'sanitize_key']);
});

/* Let the free Elementor edit Projects too (once). */
add_action('admin_init', function () {
    if (get_option('ms_el_cpt_done')) return;
    $cur = get_option('elementor_cpt_support', ['page', 'post']);
    if (!is_array($cur)) $cur = ['page', 'post'];
    if (!in_array('ms_project', $cur, true)) { $cur[] = 'ms_project'; update_option('elementor_cpt_support', $cur); }
    update_option('ms_el_cpt_done', 1);
});
add_action('after_switch_theme', function () { update_option('ms_flush_next', 1); delete_option('ms_el_cpt_done'); });
add_action('init', function () { if (get_option('ms_flush_next')) { delete_option('ms_flush_next'); flush_rewrite_rules(false); } }, 99);
add_action('admin_notices', function () {
    if (get_option('permalink_structure') || !current_user_can('manage_options')) return;
    echo '<div class="notice notice-warning"><p><strong>Modern Steel:</strong> permalinks are set to "Plain", so inner pages will show 404. Go to <a href="' . esc_url(admin_url('options-permalink.php')) . '">Settings &rarr; Permalinks</a>, choose <em>Post name</em> and click Save.</p></div>';
});

/* ---- term field: group ---- */
$ms_group_field = function ($term = null) {
    $v = $term && is_object($term) ? get_term_meta($term->term_id, 'ms_group', true) : 'stairs';
    $sel = '<select name="ms_group" id="ms_group">';
    foreach (['stairs' => 'Stairs', 'facade' => 'Facade', 'glass' => 'Glass'] as $k => $l) $sel .= '<option value="' . $k . '"' . selected($v, $k, false) . '>' . $l . '</option>';
    $sel .= '</select>';
    return $sel;
};
add_action('ms_category_add_form_fields', function () use ($ms_group_field) {
    echo '<div class="form-field"><label for="ms_group">Group</label>' . $ms_group_field() . '<p>Which hub this type belongs to (Stairs, Facade or Glass).</p></div>';
});
add_action('ms_category_edit_form_fields', function ($term) use ($ms_group_field) {
    echo '<tr class="form-field"><th><label for="ms_group">Group</label></th><td>' . $ms_group_field($term) . '</td></tr>';
});
$ms_save_group = function ($term_id) {
    if (isset($_POST['ms_group'])) update_term_meta($term_id, 'ms_group', sanitize_key(wp_unslash($_POST['ms_group'])));
};
add_action('created_ms_category', $ms_save_group);
add_action('edited_ms_category', $ms_save_group);

/* ---- admin list columns ---- */
add_filter('manage_ms_project_posts_columns', function ($c) {
    $n = [];
    foreach ($c as $k => $v) { if ($k === 'title') $n['ms_thumb'] = ''; $n[$k] = $v; if ($k === 'title') $n['ms_city'] = 'City'; }
    return $n;
});
add_action('manage_ms_project_posts_custom_column', function ($col, $id) {
    if ($col === 'ms_thumb') { $u = ms_project_thumb($id, 'thumbnail'); if ($u) echo '<img src="' . esc_url($u) . '" style="width:54px;height:54px;object-fit:cover;border-radius:4px" loading="lazy">'; }
    if ($col === 'ms_city') echo esc_html(ms_project_city($id));
}, 10, 2);

/* ---- archive: show all projects, 12 per page ---- */
add_action('pre_get_posts', function ($q) {
    if (is_admin() || !$q->is_main_query()) return;
    if ($q->is_tax('ms_category') || $q->is_post_type_archive('ms_project')) {
        $q->set('posts_per_page', 200);
        $q->set('orderby', ['menu_order' => 'ASC', 'date' => 'ASC']);
    }
});
