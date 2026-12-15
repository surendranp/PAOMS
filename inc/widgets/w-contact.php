<?php
if (!defined('ABSPATH')) exit;
use Elementor\Controls_Manager as CM;

class MS_W_Contact extends MS_Widget {
    protected $slug = 'ms_contact'; protected $title = 'Contact Form'; protected $icon = 'eicon-form-horizontal';
    protected function register_controls() {
        $this->sec('c', 'Content');
        $this->sw('hero', 'Big orange "Let\'s build your climb" section style');
        $this->area('t', 'Heading (*word* = serif accent)', "Let's build\nyour *climb.*");
        $this->area('x', 'Text', 'Tell us about your space. We will call you back and arrange a site visit.');
        $this->sw('details', 'Show phones and address (from Customizer)');
        $this->end();
        $this->sec('f', 'Form');
        $this->sel('mode', 'Send enquiries by', ['wa' => 'WhatsApp (opens chat with filled message)', 'mail' => 'Email (to the address in Customizer)'], 'wa');
        $this->sw('city', 'Ask for city'); $this->sw('email', 'Ask for email', false); $this->sw('type', 'Ask what they need');
        $this->area('opts', 'Options for "I need" (one per line)', "Helical staircase\nSpiral staircase\nStraight staircase\nSS & glass staircase\nUnique staircase\nFacade / elevation\nBalcony / glass railing\nSomething else", ['rows' => 8]);
        $this->text('send', 'Button text', 'Send on WhatsApp');
        $this->end();
    }
    protected function render() {
        $s = $this->get_settings_for_display(); $orange = $s['hero'] === 'yes'; $mail = $s['mode'] === 'mail';
        ?><section class="ms-contact ms-w <?php echo $orange ? 'orange' : 'sec'; ?>"><div class="wrap">
          <?php if ($orange) : ?><h2 class="ct-h"><?php echo ms_lines($s['t']); ?></h2><?php endif; ?>
          <div class="ct <?php echo $orange ? '' : 'plain'; ?>">
            <div class="l"><?php if (!$orange) : ?><h2 class="h2"><?php echo nl2br(ms_accent($s['t'], 'span', 'accent')); ?></h2><?php endif; ?><p><?php echo esc_html($s['x']); ?></p>
              <?php if ($s['details'] === 'yes') : ?><div class="reach"><a href="<?php echo esc_attr(ms_tel(ms_opt('phone1'))); ?>" data-cursor="Call"><?php echo esc_html(ms_opt('phone1')); ?></a><a href="<?php echo esc_attr(ms_tel(ms_opt('phone2'))); ?>" data-cursor="Call"><?php echo esc_html(ms_opt('phone2')); ?></a><small><?php echo esc_html(ms_opt('address')); ?></small></div><?php endif; ?></div>
            <form class="ms-form" data-mode="<?php echo $mail ? 'mail' : 'wa'; ?>" novalidate>
              <div class="r2"><div class="f"><label>Your name<input name="name" autocomplete="name" required></label></div><div class="f"><label>Phone<input name="phone" type="tel" autocomplete="tel"></label></div></div>
              <?php if ($s['city'] === 'yes' || $s['email'] === 'yes') : ?><div class="r2">
                <?php if ($s['city'] === 'yes') : ?><div class="f"><label>City<input name="city" autocomplete="address-level2"></label></div><?php endif; ?>
                <?php if ($s['email'] === 'yes') : ?><div class="f"><label>Email<input name="email" type="email" autocomplete="email"></label></div><?php endif; ?></div><?php endif; ?>
              <?php if ($s['type'] === 'yes') : ?><div class="f"><label>I need<select name="type"><?php foreach (array_filter(preg_split('/\r?\n/', (string) $s['opts'])) as $o) echo '<option>' . esc_html($o) . '</option>'; ?></select></label></div><?php endif; ?>
              <div class="f"><label>Details (optional)<textarea name="msg"></textarea></label></div>
              <input type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" class="hp">
              <button class="btn p mag" type="submit" data-cursor="Send"><?php echo esc_html($mail && $s['send'] === 'Send on WhatsApp' ? 'Send message' : $s['send']); ?></button>
              <p class="ms-form-msg" role="status" aria-live="polite"></p>
            </form>
          </div></div></section><?php
    }
}

class MS_W_ContactInfo extends MS_Widget {
    protected $slug = 'ms_contact_info'; protected $title = 'Contact Details'; protected $icon = 'eicon-info-box';
    protected function register_controls() {
        $this->sec('c', 'Content');
        $this->sw('phone', 'Phones'); $this->sw('email', 'Email'); $this->sw('addr', 'Address + map button'); $this->sw('locs', 'Project locations');
        $this->end();
    }
    protected function render() {
        $s = $this->get_settings_for_display();
        echo '<section class="sec ms-w"><div class="wrap"><div class="ct-list">';
        if ($s['phone'] === 'yes') echo '<div><span class="mono">Phone</span><a href="' . esc_attr(ms_tel(ms_opt('phone1'))) . '" style="display:block">' . esc_html(ms_opt('phone1')) . '</a><a href="' . esc_attr(ms_tel(ms_opt('phone2'))) . '" style="display:block">' . esc_html(ms_opt('phone2')) . '</a></div>';
        if ($s['email'] === 'yes') echo '<div><span class="mono">Email</span><a href="mailto:' . esc_attr(ms_opt('email')) . '">' . esc_html(ms_opt('email')) . '</a></div>';
        if ($s['addr'] === 'yes') echo '<div><span class="mono">Address</span><p>' . esc_html(ms_opt('address')) . '</p><p style="margin-top:10px"><a class="chip chip-link" href="' . esc_url('https://www.google.com/maps/search/?api=1&query=' . rawurlencode('Modern Steel Innovation, ' . ms_opt('address'))) . '" target="_blank" rel="noopener">Open in Google Maps</a></p></div>';
        if ($s['locs'] === 'yes') echo '<div><span class="mono">Project locations</span><p>' . esc_html(implode(' · ', ms_locations())) . '</p></div>';
        echo '</div></div></section>';
    }
}
