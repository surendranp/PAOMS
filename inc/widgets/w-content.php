<?php
if (!defined('ABSPATH')) exit;
use Elementor\Controls_Manager as CM;

class MS_W_Split extends MS_Widget {
    protected $slug = 'ms_split'; protected $title = 'Text + Image'; protected $icon = 'eicon-image-box';
    protected function register_controls() {
        $this->sec('c', 'Content');
        $this->text('eb', 'Eyebrow', 'Who we are');
        $this->text('t', 'Heading (*word* = serif accent)', 'Blending metal *with art*');
        $this->area('x', 'Text', 'Modern Steel Innovation is a full-service design and fabrication studio in central Madurai.', ['rows' => 6]);
        $this->media('img', 'Image');
        $this->text('b_text', 'Button text', ''); $this->link('b_link', 'Button link');
        $this->sw('rev', 'Image on the left', false);
        $this->sw('alt', 'Alternate background', false);
        $this->end();
        $this->sec('st', 'Layout', CM::TAB_STYLE);
        $this->add_responsive_control('ratio', ['label' => 'Image ratio', 'type' => CM::SELECT, 'default' => '4/3', 'options' => ['4/3' => '4:3', '1/1' => '1:1', '3/4' => '3:4 portrait', '16/9' => '16:9', '4/5' => '4:5'], 'selectors' => ['{{WRAPPER}} .split figure' => 'aspect-ratio:{{VALUE}}']]);
        $this->end();
    }
    protected function render() {
        $s = $this->get_settings_for_display();
        $img = !empty($s['img']['url']) ? $s['img']['url'] : '';
        ?><section class="sec ms-w <?php echo $s['alt'] === 'yes' ? 'alt' : ''; ?>"><div class="wrap split <?php echo $s['rev'] === 'yes' ? 'rev' : ''; ?>">
          <div data-r><?php echo $this->eyebrow($s['eb']); ?><h2 class="h2"><?php echo ms_accent($s['t'], 'span', 'accent'); ?></h2><p class="prose"><?php echo nl2br(esc_html($s['x'])); ?></p>
            <?php $b = $this->btn('b', $s); if ($b) echo '<p style="margin-top:28px">' . $b . '</p>'; ?></div>
          <?php if ($img) : ?><figure data-r><img src="<?php echo esc_url($img); ?>" alt="<?php echo esc_attr(wp_strip_all_tags($s['t'])); ?>" loading="lazy" referrerpolicy="no-referrer"></figure><?php endif; ?>
        </div></section><?php
    }
}

class MS_W_Cards extends MS_Widget {
    protected $slug = 'ms_cards'; protected $title = 'Info Cards Grid'; protected $icon = 'eicon-gallery-grid';
    protected function register_controls() {
        $this->sec('c', 'Content');
        $this->text('eb', 'Eyebrow', 'Why choose us');
        $this->add_control('items', ['label' => 'Cards', 'type' => CM::REPEATER, 'title_field' => '{{{ t }}}',
            'fields' => [['name' => 't', 'label' => 'Title', 'type' => CM::TEXT, 'default' => 'Title'], ['name' => 'x', 'label' => 'Text', 'type' => CM::TEXTAREA, 'default' => '']],
            'default' => [
                ['t' => 'Value-Based Pricing', 'x' => 'Our pricing is not the lowest, but clients receive a clear view of the total budget and timelines upfront, with no hidden surprises.'],
                ['t' => 'Whole-Team Approach', 'x' => 'Everyone on a project shares responsibility for its quality and success.'],
                ['t' => 'Unique Artistic Style', 'x' => 'Each piece is designed to create a distinctive, engaging experience for the customer.'],
                ['t' => 'Sustainable Infrastructure', 'x' => 'Our factory and studio cover more than 10,000 sq ft and are equipped to handle any customer demand.'],
                ['t' => 'Architect / Engineer Friendly', 'x' => 'We work closely with architects and engineers to preserve design intent, client satisfaction, and environmentally responsible design.'],
                ['t' => 'Virtual Experience', 'x' => 'Architectural models of projects help clients grasp spatial concepts more easily.'],
            ]]);
        $this->sw('alt', 'Alternate background');
        $this->end();
        $this->sec('st', 'Layout', CM::TAB_STYLE);
        $this->cols('cols', '.why', 3, 2, 1);
        $this->end();
    }
    protected function render() {
        $s = $this->get_settings_for_display();
        ?><section class="sec ms-w <?php echo $s['alt'] === 'yes' ? 'alt' : ''; ?>"><div class="wrap"><?php echo $this->eyebrow($s['eb']); ?><div class="why" style="margin-top:30px" data-r>
        <?php foreach ((array) $s['items'] as $it) echo '<div><h3>' . esc_html($it['t']) . '</h3><p>' . esc_html($it['x']) . '</p></div>'; ?></div></div></section><?php
    }
}

class MS_W_Steps extends MS_Widget {
    protected $slug = 'ms_steps'; protected $title = 'Process Steps'; protected $icon = 'eicon-number-field';
    protected function register_controls() {
        $this->sec('c', 'Content');
        $this->text('eb', 'Eyebrow', 'How we work');
        $this->add_control('items', ['label' => 'Steps', 'type' => CM::REPEATER, 'title_field' => '{{{ t }}}',
            'fields' => [['name' => 't', 'label' => 'Title', 'type' => CM::TEXT, 'default' => 'Step'], ['name' => 'x', 'label' => 'Text', 'type' => CM::TEXTAREA, 'default' => '']],
            'default' => [
                ['t' => 'Site visit', 'x' => 'We measure the space and understand your taste and budget.'],
                ['t' => 'Design', 'x' => 'Drawings and visuals so you see the staircase before it is built.'],
                ['t' => 'Quote', 'x' => 'A clear price for the agreed design, material and finish.'],
                ['t' => 'Fabricate', 'x' => 'Built and finished in our factory with quality checks.'],
                ['t' => 'Install', 'x' => 'Fitted on site by our team and handed over clean.'],
            ]]);
        $this->text('b_text', 'Button text', 'See our process'); $this->link('b_link', 'Button link');
        $this->end();
    }
    protected function render() {
        $s = $this->get_settings_for_display();
        ?><section class="sec ms-w ms-steps"><div class="wrap"><?php echo $this->eyebrow($s['eb']); ?><div style="margin-top:30px">
        <?php foreach ((array) $s['items'] as $i => $it) echo '<div class="pr"><span class="pn mono">' . str_pad($i + 1, 2, '0', STR_PAD_LEFT) . '</span><h3>' . esc_html($it['t']) . '</h3><p>' . esc_html($it['x']) . '</p></div>'; ?></div>
        <?php $b = $this->btn('b', $s, 'g'); if ($b) echo '<div style="margin-top:36px">' . $b . '</div>'; ?></div></section><?php
    }
}

class MS_W_Stats extends MS_Widget {
    protected $slug = 'ms_stats'; protected $title = 'Number Counters'; protected $icon = 'eicon-counter';
    protected function register_controls() {
        $this->sec('c', 'Numbers');
        $this->add_control('items', ['label' => 'Counters', 'type' => CM::REPEATER, 'title_field' => '{{{ n }}}{{{ s }}} {{{ l }}}',
            'fields' => [['name' => 'n', 'label' => 'Number', 'type' => CM::NUMBER, 'default' => 100], ['name' => 's', 'label' => 'Suffix', 'type' => CM::TEXT, 'default' => '+'], ['name' => 'l', 'label' => 'Label', 'type' => CM::TEXT, 'default' => 'projects']],
            'default' => [['n' => 10000, 's' => '+', 'l' => 'sq ft of fabrication factory'], ['n' => 5, 's' => '', 'l' => 'staircase families, each tailored to you'], ['n' => 100, 's' => '+', 'l' => 'projects shown on our website'], ['n' => 7, 's' => '+', 'l' => 'districts served across Tamil Nadu']]]);
        $this->end();
        $this->sec('st', 'Layout', CM::TAB_STYLE);
        $this->cols('cols', '.nums', 4, 2, 2);
        $this->end();
    }
    protected function render() {
        $s = $this->get_settings_for_display();
        echo '<section class="ms-num ms-w"><div class="wrap nums">';
        foreach ((array) $s['items'] as $it) echo '<div><b data-to="' . (int) $it['n'] . '" data-s="' . esc_attr($it['s']) . '">' . number_format_i18n((int) $it['n']) . '<em>' . esc_html($it['s']) . '</em></b><span>' . esc_html($it['l']) . '</span></div>';
        echo '</div></section>';
    }
}

class MS_W_Bento extends MS_Widget {
    protected $slug = 'ms_bento'; protected $title = 'Bento Tiles'; protected $icon = 'eicon-posts-grid';
    protected function register_controls() {
        $this->sec('c', 'Tiles');
        $this->text('eb', 'Eyebrow', 'Beyond stairs');
        $this->add_control('items', ['label' => 'Tiles', 'type' => CM::REPEATER, 'title_field' => '{{{ t }}}',
            'fields' => [
                ['name' => 't', 'label' => 'Title', 'type' => CM::TEXT, 'default' => 'Title'], ['name' => 'x', 'label' => 'Text', 'type' => CM::TEXTAREA, 'default' => ''],
                ['name' => 'img', 'label' => 'Image (optional)', 'type' => CM::MEDIA, 'default' => ['url' => '']], ['name' => 'url', 'label' => 'Link', 'type' => CM::URL, 'default' => ['url' => '']],
                ['name' => 'size', 'label' => 'Size', 'type' => CM::SELECT, 'default' => 'small', 'options' => ['wide' => 'Wide (7 cols, 2 rows)', 'tall' => 'Narrow (5 cols, 2 rows)', 'small' => 'Small (4 cols)', 'half' => 'Half (6 cols)']],
            ],
            'default' => [
                ['t' => 'Facade & HPL', 'x' => 'The exterior surface of a building, often the first appearance of the building.', 'size' => 'wide'],
                ['t' => 'Glass & balcony', 'x' => 'Inner and outer balcony railings in glass and steel.', 'size' => 'tall'],
                ['t' => 'Sky light', 'x' => 'Light and shelter, engineered into the structure.', 'size' => 'small'],
                ['t' => 'Steel structure', 'x' => 'Fabrication for homes, shops and larger spaces.', 'size' => 'small'],
                ['t' => 'Metal & Tipwood', 'x' => 'Metal facades and tipwood cladding that finish a building.', 'size' => 'small'],
            ]]);
        $this->end();
    }
    protected function render() {
        $s = $this->get_settings_for_display();
        echo '<section class="sec ms-w"><div class="wrap">' . $this->eyebrow($s['eb']) . '<div class="bento">';
        foreach ((array) $s['items'] as $i => $it) {
            $k = 'bt' . $i; $img = $it['img']['url'] ?? '';
            $tag = !empty($it['url']['url']) ? 'a' : 'div';
            if ($tag === 'a') $this->add_link_attributes($k, $it['url']);
            $cls = 'tile sz-' . $it['size'] . ($img ? ' img' : '');
            echo '<' . $tag . ' class="' . esc_attr($cls) . '" ' . ($tag === 'a' ? $this->get_render_attribute_string($k) . ' data-cursor="Open"' : '') . '>';
            if ($img) echo '<img src="' . esc_url($img) . '" alt="' . esc_attr($it['t']) . '" loading="lazy" referrerpolicy="no-referrer"><div class="ov"></div>';
            echo '<div class="tc"><h3>' . esc_html($it['t']) . '</h3><p>' . esc_html($it['x']) . '</p></div></' . $tag . '>';
        }
        echo '</div></div></section>';
    }
}

class MS_W_Families extends MS_Widget {
    protected $slug = 'ms_families'; protected $title = 'Stacked Panels'; protected $icon = 'eicon-product-categories';
    protected function register_controls() {
        $this->sec('c', 'Content');
        $this->text('eb', 'Eyebrow', 'Staircases');
        $this->area('t', 'Heading', "Five families.\nEndless variations.");
        $this->add_control('items', ['label' => 'Panels', 'type' => CM::REPEATER, 'title_field' => '{{{ t }}}',
            'fields' => [
                ['name' => 't', 'label' => 'Title', 'type' => CM::TEXT, 'default' => 'Helical'], ['name' => 'x', 'label' => 'Text', 'type' => CM::TEXTAREA, 'default' => ''],
                ['name' => 'tag', 'label' => 'Tag', 'type' => CM::TEXT, 'default' => ''], ['name' => 'img', 'label' => 'Image', 'type' => CM::MEDIA, 'default' => ['url' => '']],
                ['name' => 'bt', 'label' => 'Button text', 'type' => CM::TEXT, 'default' => 'See projects'], ['name' => 'bu', 'label' => 'Button link', 'type' => CM::URL, 'default' => ['url' => '']],
            ],
            'default' => [
                ['t' => 'Helical', 'x' => 'Sweeping curves that turn the staircase into the centrepiece of the room.', 'tag' => 'Signature', 'bt' => 'See Helical projects'],
                ['t' => 'Spiral', 'x' => 'Space-saving and sculptural. Ideal for terraces, mezzanines and tight corners.', 'tag' => 'Compact', 'bt' => 'See Spiral projects'],
                ['t' => 'Straight', 'x' => 'Clean lines and strong structure that fit any floor plan.', 'tag' => 'Classic', 'bt' => 'See Straight projects'],
                ['t' => 'SS & Glass', 'x' => 'Toughened glass and stainless steel for a light, open look.', 'tag' => 'Modern', 'bt' => 'See SS & Glass projects'],
                ['t' => 'Unique', 'x' => 'Have an idea? We design and build staircases that do not exist yet.', 'tag' => 'One of a kind', 'bt' => 'See Unique projects'],
            ]]);
        $this->sw('sticky', 'Stack panels while scrolling (desktop)');
        $this->end();
    }
    protected function render() {
        $s = $this->get_settings_for_display();
        echo '<section class="ms-fam ms-w ' . ($s['sticky'] === 'yes' ? 'is-sticky' : '') . '"><div class="wrap fam-h">' . $this->eyebrow($s['eb']) . '<h2>' . nl2br(esc_html($s['t'])) . '</h2></div>';
        foreach ((array) $s['items'] as $i => $it) {
            $img = $it['img']['url'] ?? ''; $k = 'fb' . $i;
            echo '<article class="panel"><div class="wrap in"><div class="tx"><div class="num">' . str_pad($i + 1, 2, '0', STR_PAD_LEFT) . '</div><h3>' . esc_html($it['t']) . '</h3><p>' . esc_html($it['x']) . '</p>';
            if (!empty($it['bt'])) { $this->add_link_attributes($k, $it['bu']); echo '<a ' . $this->get_render_attribute_string($k) . ' class="btn p mag" data-cursor="Open">' . esc_html($it['bt']) . '</a>'; }
            echo '</div><figure data-img>' . ($it['tag'] ? '<span class="tag mono">' . esc_html($it['tag']) . '</span>' : '') . ($img ? '<img src="' . esc_url($img) . '" alt="' . esc_attr($it['t']) . '" loading="lazy" referrerpolicy="no-referrer">' : '') . '</figure></div></article>';
        }
        echo '</section>';
    }
}

class MS_W_Cta extends MS_Widget {
    protected $slug = 'ms_cta'; protected $title = 'Call To Action Band'; protected $icon = 'eicon-call-to-action';
    protected function register_controls() {
        $this->sec('c', 'Content');
        $this->area('t', 'Heading (*word* = serif accent)', "Have a *similar* project?");
        $this->area('x', 'Text', 'Tell us about your space. We will call you back and arrange a site visit.');
        $this->text('wa', 'WhatsApp message', 'Hi Modern Steel Innovation, I would like a quote.');
        $this->text('b2', 'Second button text (empty = hide)', 'Contact page'); $this->link('b2_link', 'Second button link');
        $this->end();
    }
    protected function render() {
        $s = $this->get_settings_for_display();
        ms_cta_band(['title' => $s['t'], 'text' => $s['x'], 'wa' => $s['wa'], 'btn2' => $s['b2'], 'btn2_url' => !empty($s['b2_link']['url']) ? $s['b2_link']['url'] : ms_page_url('contact-us')]);
    }
}

class MS_W_Image extends MS_Widget {
    protected $slug = 'ms_image'; protected $title = 'Responsive Image'; protected $icon = 'eicon-image';
    protected function register_controls() {
        $this->sec('c', 'Images');
        $this->media('d', 'Desktop image'); $this->media('m', 'Mobile image (optional)');
        $this->text('alt', 'Alt text', '');
        $this->sw('white', 'White background (for diagrams)');
        $this->end();
    }
    protected function render() {
        $s = $this->get_settings_for_display();
        $d = $s['d']['url'] ?? ''; $m = $s['m']['url'] ?? '';
        if (!$d) { echo '<div class="ms-w sec"><div class="wrap"><p class="prose">Select an image.</p></div></div>'; return; }
        echo '<section class="sec ms-w"><div class="wrap" data-r><div class="proc-img' . ($s['white'] === 'yes' ? '' : ' dark') . '"><picture>' . ($m ? '<source media="(max-width:700px)" srcset="' . esc_url($m) . '">' : '') . '<img src="' . esc_url($d) . '" alt="' . esc_attr($s['alt']) . '" loading="lazy" referrerpolicy="no-referrer"></picture></div></div></section>';
    }
}
