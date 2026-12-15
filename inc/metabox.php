<?php
if (!defined('ABSPATH')) exit;

add_action('add_meta_boxes', function () {
    add_meta_box('ms_project_details', 'Project details', 'ms_project_metabox', 'ms_project', 'normal', 'high');
});
function ms_project_metabox($post) {
    wp_nonce_field('ms_project_save', 'ms_project_nonce');
    $city = get_post_meta($post->ID, 'ms_city', true);
    $ref = get_post_meta($post->ID, 'ms_ref', true);
    $gal = get_post_meta($post->ID, 'ms_gallery', true);
    $ext = ms_project_ext_images($post->ID);
    ?>
    <p><label><strong>City / location</strong><br><input type="text" name="ms_city" value="<?php echo esc_attr($city); ?>" class="widefat" placeholder="e.g. Madurai"></label></p>
    <p><label><strong>Reference (optional)</strong><br><input type="text" name="ms_ref" value="<?php echo esc_attr($ref); ?>" class="widefat" placeholder="Auto-generated if empty"></label></p>
    <p><strong>Gallery images</strong> (the featured image is used as the card thumbnail)</p>
    <input type="hidden" name="ms_gallery" id="ms_gallery" value="<?php echo esc_attr($gal); ?>">
    <div id="ms_gallery_preview" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:10px">
      <?php foreach (array_filter(explode(',', (string) $gal)) as $aid) echo wp_get_attachment_image((int) $aid, [80, 80], false, ['style' => 'border-radius:4px;object-fit:cover']); ?>
    </div>
    <button type="button" class="button" id="ms_gallery_btn">Select gallery images</button>
    <p style="margin-top:16px"><label><strong>External image URLs</strong> (used only when no gallery is set; one per line)<br>
    <textarea name="ms_ext_images" class="widefat" rows="3"><?php echo esc_textarea(implode("\n", $ext)); ?></textarea></label></p>
    <p><label><strong>External thumbnail URL</strong><br><input type="url" name="ms_ext_thumb" value="<?php echo esc_attr(get_post_meta($post->ID, 'ms_ext_thumb', true)); ?>" class="widefat"></label></p>
    <?php
}
add_action('save_post_ms_project', function ($id) {
    if (!isset($_POST['ms_project_nonce']) || !wp_verify_nonce($_POST['ms_project_nonce'], 'ms_project_save')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $id)) return;
    update_post_meta($id, 'ms_city', sanitize_text_field(wp_unslash($_POST['ms_city'] ?? '')));
    update_post_meta($id, 'ms_ref', sanitize_text_field(wp_unslash($_POST['ms_ref'] ?? '')));
    update_post_meta($id, 'ms_gallery', implode(',', array_filter(array_map('intval', explode(',', wp_unslash($_POST['ms_gallery'] ?? ''))))));
    $urls = array_filter(array_map('esc_url_raw', array_map('trim', preg_split('/\r?\n/', wp_unslash($_POST['ms_ext_images'] ?? '')))));
    update_post_meta($id, 'ms_ext_images', wp_json_encode(array_values($urls)));
    update_post_meta($id, 'ms_ext_thumb', esc_url_raw(wp_unslash($_POST['ms_ext_thumb'] ?? '')));
});
add_action('admin_enqueue_scripts', function ($hook) {
    $s = get_current_screen();
    if ($s && $s->post_type === 'ms_project' && in_array($hook, ['post.php', 'post-new.php'], true)) {
        wp_enqueue_media();
        wp_enqueue_script('ms-admin', MS_URI . '/assets/js/admin.js', ['jquery'], MS_VER, true);
    }
});
