<?php
if (!defined('ABSPATH')) exit;

/**
 * Keeps old modernsteel.in URLs alive: /helical-stairs-sattur/ -> /project/helical-stairs-sattur/
 * and /helical-stairs/ -> /portfolio/helical-stairs/ (only when the request would otherwise 404).
 */
add_action('template_redirect', function () {
    if (!is_404()) return;
    $path = trim((string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    $home = trim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/');
    if ($home && strpos($path, $home) === 0) $path = trim(substr($path, strlen($home)), '/');
    if ($path === '' || strpos($path, '/') !== false) return;
    $slug = sanitize_title($path);
    $p = get_posts(['post_type' => 'ms_project', 'name' => $slug, 'numberposts' => 1, 'fields' => 'ids']);
    if ($p) { wp_safe_redirect(get_permalink($p[0]), 301); exit; }
    $t = get_term_by('slug', $slug, 'ms_category');
    if ($t) { wp_safe_redirect(get_term_link($t), 301); exit; }
}, 1);
