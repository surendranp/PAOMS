<?php
/** Modern Steel theme bootstrap. */
if (!defined('ABSPATH')) exit;

define('MS_VER', '1.0.4');
define('MS_DIR', get_template_directory());
define('MS_URI', get_template_directory_uri());

foreach (['helpers', 'setup', 'post-types', 'customizer', 'metabox', 'redirects', 'ajax', 'elementor'] as $ms_f) {
    require_once MS_DIR . "/inc/{$ms_f}.php";
}
if (is_admin()) require_once MS_DIR . '/inc/importer.php';
