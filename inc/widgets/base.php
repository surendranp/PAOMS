<?php
if (!defined('ABSPATH')) exit;
use Elementor\Controls_Manager as CM;

function ms_term_options($group = '') {
    $args = ['taxonomy' => 'ms_category', 'hide_empty' => false];
    if ($group) { $args['meta_key'] = 'ms_group'; $args['meta_value'] = $group; }
    $t = get_terms($args); $o = [];
    if (!is_wp_error($t)) foreach ($t as $x) $o[$x->term_id] = $x->name;
    return $o;
}
function ms_placeholder() { return \Elementor\Utils::get_placeholder_image_src(); }

abstract class MS_Widget extends \Elementor\Widget_Base {
    protected $slug = ''; protected $title = ''; protected $icon = 'eicon-star';
    public function get_name() { return $this->slug; }
    public function get_title() { return 'MS ' . $this->title; }
    public function get_icon() { return $this->icon; }
    public function get_categories() { return ['modern-steel']; }
    public function get_keywords() { return ['modern', 'steel', 'ms', strtolower($this->title)]; }

    /* ---- control helpers ---- */
    protected function sec($id, $label, $tab = null) { $this->start_controls_section($id, ['label' => $label, 'tab' => $tab ?: CM::TAB_CONTENT]); }
    protected function end() { $this->end_controls_section(); }
    protected function ctl($id, $label, $type, $default = null, $extra = []) {
        $a = array_merge(['label' => $label, 'type' => $type], $extra);
        if ($default !== null) $a['default'] = $default;
        $this->add_control($id, $a);
    }
    protected function text($id, $label, $default = '', $extra = []) { $this->ctl($id, $label, CM::TEXT, $default, $extra + ['label_block' => true]); }
    protected function area($id, $label, $default = '', $extra = []) { $this->ctl($id, $label, CM::TEXTAREA, $default, $extra + ['rows' => 3, 'label_block' => true]); }
    protected function sw($id, $label, $on = true) { $this->ctl($id, $label, CM::SWITCHER, $on ? 'yes' : '', ['label_on' => 'Yes', 'label_off' => 'No', 'return_value' => 'yes']); }
    protected function sel($id, $label, $opts, $default) { $this->ctl($id, $label, CM::SELECT, $default, ['options' => $opts]); }
    protected function num($id, $label, $default, $min = 1, $max = 100) { $this->ctl($id, $label, CM::NUMBER, $default, ['min' => $min, 'max' => $max]); }
    protected function media($id, $label) { $this->ctl($id, $label, CM::MEDIA, ['url' => '']); }
    protected function link($id, $label) { $this->ctl($id, $label, CM::URL, null, ['placeholder' => 'https://', 'default' => ['url' => '']]); }
    /** Responsive column count -> CSS grid columns. */
    protected function cols($id, $selector, $d = 4, $t = 3, $m = 1, $label = 'Columns') {
        $opts = ['1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6'];
        $this->add_responsive_control($id, ['label' => $label, 'type' => CM::SELECT, 'options' => $opts, 'default' => (string) $d, 'tablet_default' => (string) $t, 'mobile_default' => (string) $m,
            'selectors' => ['{{WRAPPER}} ' . $selector => 'grid-template-columns:repeat({{VALUE}},minmax(0,1fr))']]);
    }
    protected function height($id, $selector, $d = 100, $label = 'Height (vh)') {
        $this->add_responsive_control($id, ['label' => $label, 'type' => CM::SLIDER, 'size_units' => ['vh', 'px'], 'range' => ['vh' => ['min' => 30, 'max' => 800], 'px' => ['min' => 200, 'max' => 2400]],
            'default' => ['size' => $d, 'unit' => 'vh'], 'selectors' => ['{{WRAPPER}} ' . $selector => 'height:{{SIZE}}{{UNIT}}']]);
    }
    protected function btn($key, $s, $cls = 'p') {
        if (empty($s[$key . '_text'])) return '';
        $this->add_link_attributes($key . '_l', $s[$key . '_link'] ?? ['url' => '#']);
        $this->add_render_attribute($key . '_l', 'class', 'btn ' . $cls . ' mag');
        $this->add_render_attribute($key . '_l', 'data-cursor', 'Go');
        return '<a ' . $this->get_render_attribute_string($key . '_l') . '>' . esc_html($s[$key . '_text']) . '</a>';
    }
    protected function eyebrow($t) { return $t ? '<div class="mono lbl" data-scramble>( ' . esc_html($t) . ' )</div>' : ''; }
}
