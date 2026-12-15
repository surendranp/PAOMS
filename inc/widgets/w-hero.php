<?php
if (!defined('ABSPATH')) exit;
use Elementor\Controls_Manager as CM;
use Elementor\Group_Control_Typography as Typo;

class MS_W_Hero3D extends MS_Widget {
    protected $slug = 'ms_hero3d'; protected $title = '3D Staircase Hero'; protected $icon = 'eicon-banner';
    protected function register_controls() {
        $this->sec('c', 'Content');
        $this->area('hud', 'Top-left label', "Modern Steel Innovation\nDesign & fabrication studio");
        $this->sw('hud_r', 'Show clock and coordinates (top-right)');
        $this->text('l1', 'Headline line 1', 'We forge');
        $this->text('l2', 'Headline line 2 (outlined)', 'the way');
        $this->text('l3', 'Serif accent word', 'up');
        $this->area('desc', 'Description', 'Custom steel staircases, facades and railings, built in our own 10,000+ sq ft factory in Madurai. One team, from first sketch to final weld.');
        $this->text('b1_text', 'Button 1 text', 'Get a free quote'); $this->link('b1_link', 'Button 1 link');
        $this->text('b2_text', 'Button 2 text', 'See our work'); $this->link('b2_link', 'Button 2 link');
        $this->end();

        $this->sec('s3d', '3D scene');
        $this->sw('gl', 'Enable 3D staircase (WebGL)');
        $this->sel('side', 'Staircase position (desktop)', ['right' => 'Right', 'center' => 'Center', 'left' => 'Left'], 'right');
        $this->sw('ride', 'Scroll-driven camera ride');
        $this->add_control('caps', ['label' => 'Ride captions', 'type' => CM::REPEATER, 'title_field' => '{{{ t }}}', 'condition' => ['ride' => 'yes'],
            'fields' => [['name' => 't', 'label' => 'Title', 'type' => CM::TEXT, 'default' => 'Design'], ['name' => 'x', 'label' => 'Text', 'type' => CM::TEXTAREA, 'default' => '']],
            'default' => [
                ['t' => 'Design', 'x' => 'We measure the space, sketch and model your staircase before a single cut is made.'],
                ['t' => 'Fabricate', 'x' => 'Cut, rolled, welded and finished in our own factory, with quality checks at every stage.'],
                ['t' => 'Install', 'x' => 'Fitted on site by the same team that built it, then handed over clean.'],
            ]]);
        $this->end();

        $this->sec('st', 'Layout', CM::TAB_STYLE);
        $this->height('h', '.ms-hero', 100, 'Hero height');
        $this->add_responsive_control('rh', ['label' => 'Ride length (vh)', 'type' => CM::SLIDER, 'size_units' => ['vh'], 'range' => ['vh' => ['min' => 150, 'max' => 900]], 'default' => ['size' => 460, 'unit' => 'vh'], 'condition' => ['ride' => 'yes'],
            'selectors' => ['{{WRAPPER}} .ms-ride' => 'height:{{SIZE}}{{UNIT}}']]);
        $this->add_group_control(Typo::get_type(), ['name' => 'tp', 'label' => 'Headline typography', 'selector' => '{{WRAPPER}} .mega']);
        $this->end();
    }
    protected function render() {
        $s = $this->get_settings_for_display();
        $ride = $s['ride'] === 'yes'; $gl = $s['gl'] === 'yes';
        $hud = array_filter(preg_split('/\r?\n/', (string) $s['hud']));
        $b1 = $this->btn('b1', $s, 'p'); $b2 = $this->btn('b2', $s, 'g');
        ?>
        <div class="ms-3d ms-w <?php echo $gl ? '' : 'no-gl'; ?>" data-ride="<?php echo $ride ? 1 : 0; ?>" data-gl="<?php echo $gl ? 1 : 0; ?>" data-side="<?php echo esc_attr($s['side']); ?>">
          <?php if ($gl) : ?><canvas class="ms-gl" aria-hidden="true"></canvas><?php endif; ?>
          <section class="ms-hero">
            <?php if ($hud) : ?><div class="hud tl mono"><b><?php echo esc_html($hud[0]); ?></b><?php if (!empty($hud[1])) echo '<br>' . esc_html($hud[1]); ?></div><?php endif; ?>
            <?php if ($s['hud_r'] === 'yes') : ?><div class="hud tr mono"><b data-clock>--:--</b> IST<br><?php echo esc_html(ms_opt('lat')); ?>&deg;N <?php echo esc_html(ms_opt('lng')); ?>&deg;E</div><?php endif; ?>
            <h1 class="mega" aria-label="<?php echo esc_attr(trim($s['l1'] . ' ' . $s['l2'] . ' ' . $s['l3'])); ?>">
              <span class="ln"><span class="ch"><?php echo esc_html($s['l1']); ?></span></span>
              <span class="ln"><span class="ch out"><?php echo esc_html($s['l2']); ?></span> <span class="serif ch2"><?php echo esc_html($s['l3']); ?></span></span>
            </h1>
            <div class="hero-row"><p><?php echo esc_html($s['desc']); ?></p><div class="cta"><?php echo $b1 . $b2; // phpcs:ignore ?></div></div>
            <div class="scroll mono"><i></i>Scroll</div>
          </section>
          <?php if ($ride) : ?>
          <div class="ms-ride" aria-label="Staircase fly-through"><div class="ms-ride-s">
            <?php foreach (array_slice((array) $s['caps'], 0, 3) as $i => $c) : ?>
              <div class="cap <?php echo ['a', 'b', 'c3'][$i]; ?>"><div class="n"><?php echo str_pad($i + 1, 2, '0', STR_PAD_LEFT); ?></div><h2><?php echo esc_html($c['t']); ?></h2><p><?php echo esc_html($c['x']); ?></p></div>
            <?php endforeach; ?>
            <div class="gauge mono"><span>Ascent</span><div class="t"><i></i></div><span data-gp>00%</span></div>
          </div></div>
          <?php endif; ?>
        </div>
        <?php
    }
}

class MS_W_PageHero extends MS_Widget {
    protected $slug = 'ms_page_hero'; protected $title = 'Page Hero'; protected $icon = 'eicon-header';
    protected function register_controls() {
        $this->sec('c', 'Content');
        $this->text('title', 'Title (empty = page title)', '');
        $this->sw('accent', 'Last word in serif accent');
        $this->area('lead', 'Lead text', '');
        $this->media('bg', 'Background image');
        $this->sw('crumbs', 'Show breadcrumbs');
        $this->add_control('meta', ['label' => 'Meta line', 'type' => CM::REPEATER, 'title_field' => '{{{ k }}}: {{{ v }}}',
            'fields' => [['name' => 'k', 'label' => 'Label', 'type' => CM::TEXT, 'default' => 'Projects'], ['name' => 'v', 'label' => 'Value', 'type' => CM::TEXT, 'default' => '12']], 'default' => []]);
        $this->end();
        $this->sec('st', 'Layout', CM::TAB_STYLE);
        $this->add_responsive_control('mh', ['label' => 'Min height (vh)', 'type' => CM::SLIDER, 'size_units' => ['vh', 'px'], 'range' => ['vh' => ['min' => 20, 'max' => 100]], 'default' => ['size' => 78, 'unit' => 'vh'],
            'selectors' => ['{{WRAPPER}} .ph-hero' => 'min-height:{{SIZE}}{{UNIT}}']]);
        $this->add_group_control(Typo::get_type(), ['name' => 'tp', 'selector' => '{{WRAPPER}} .ph-hero h1']);
        $this->end();
    }
    protected function render() {
        $s = $this->get_settings_for_display();
        $title = $s['title'] !== '' ? $s['title'] : get_the_title();
        $crumbs = [];
        if ($s['crumbs'] === 'yes') {
            $crumbs[] = ['Home', home_url('/')];
            $pid = wp_get_post_parent_id(get_the_ID());
            if ($pid) $crumbs[] = [get_the_title($pid), get_permalink($pid)];
            $crumbs[] = [get_the_title() ?: $title, ''];
        }
        ms_page_hero(['title' => $s['accent'] === 'yes' ? ms_title_accent($title) : esc_html($title), 'lead' => $s['lead'], 'bg' => $s['bg']['url'] ?? '', 'crumbs' => $crumbs,
            'meta' => array_map(fn($m) => [$m['k'], $m['v']], (array) $s['meta'])]);
    }
}

class MS_W_Marquee extends MS_Widget {
    protected $slug = 'ms_marquee'; protected $title = 'Marquee Strip'; protected $icon = 'eicon-slider-push';
    protected function register_controls() {
        $this->sec('c', 'Words');
        $this->add_control('items', ['label' => 'Words', 'type' => CM::REPEATER, 'title_field' => '{{{ t }}}',
            'fields' => [['name' => 't', 'label' => 'Text', 'type' => CM::TEXT, 'default' => 'Helical stairs'], ['name' => 'ta', 'label' => 'Tamil font', 'type' => CM::SWITCHER, 'return_value' => 'yes']],
            'default' => array_map(fn($t) => ['t' => $t[0], 'ta' => $t[1] ?? ''], [['Helical stairs'], ['படிக்கட்டுகள்', 'yes'], ['Spiral stairs'], ['Straight stairs'], ['எஃகு', 'yes'], ['SS & glass'], ['Facades'], ['Balconies']])]);
        $this->num('speed', 'Duration (seconds per loop)', 36, 8, 120);
        $this->end();
    }
    protected function render() {
        $s = $this->get_settings_for_display(); $items = (array) $s['items'];
        echo '<div class="mq-wrap"><div class="mq ms-w" aria-hidden="true"><div class="mq-in" data-speed="' . (int) $s['speed'] . '">';
        for ($i = 0; $i < 2; $i++) foreach ($items as $it) echo '<span' . ($it['ta'] === 'yes' ? ' class="ta"' : '') . '>' . esc_html($it['t']) . '</span>';
        echo '</div></div></div>';
    }
}

class MS_W_Statement extends MS_Widget {
    protected $slug = 'ms_statement'; protected $title = 'Big Statement'; protected $icon = 'eicon-t-letter';
    protected function register_controls() {
        $this->sec('c', 'Content');
        $this->area('t', 'Statement (wrap words in *stars* for serif accent)', 'A staircase is the first thing guests notice and the last thing you want to worry about. We design it with you, forge it in our factory and fit it so it feels *right* for years.', ['rows' => 6]);
        $this->end();
    }
    protected function render() {
        $s = $this->get_settings_for_display();
        echo '<section class="ms-stmt ms-w"><div class="wrap"><p data-stmt>' . esc_html($s['t']) . '</p></div></section>';
    }
}

class MS_W_Blueprint extends MS_Widget {
    protected $slug = 'ms_blueprint'; protected $title = 'Blueprint Drawing'; protected $icon = 'eicon-integration';
    protected function register_controls() {
        $this->sec('c', 'Content');
        $this->text('eb', 'Eyebrow', 'Engineering');
        $this->area('t', 'Title (new line = new line)', "Drawn before\nit is *forged*.");
        $this->area('x', 'Text', 'Every staircase starts as a drawing: stringers, treads, balusters and handrail, resolved on paper so the build on site is clean and exact.');
        $this->end();
    }
    protected function render() {
        $s = $this->get_settings_for_display();
        ?><section class="ms-bp ms-w"><div class="wrap bp-box"><div><?php echo $this->eyebrow($s['eb']); ?><h2><?php echo nl2br(ms_accent($s['t'], 'span', 'serif hot')); ?></h2><p><?php echo esc_html($s['x']); ?></p></div>
        <svg class="bpsvg" viewBox="0 0 1000 600" role="img" aria-label="Illustrative technical drawing of a steel staircase"></svg></div></section><?php
    }
}
