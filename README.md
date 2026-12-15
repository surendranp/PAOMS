# Modern Steel: WordPress + Elementor theme

Dark, motion-rich, fully responsive (mobile / tablet / desktop) theme for Modern Steel Innovation.
Everything is built from the **free Elementor** plugin by drag and drop, using 19 custom "Modern Steel" widgets.
Content and images come only from the original modernsteel.in.

## Install (5 steps)
1. Install and activate the free **Elementor** plugin (Plugins > Add New).
2. Appearance > Themes > Add New > Upload `modern-steel.zip` > Activate.
3. **Appearance > Modern Steel Demo > Import demo content.**
   Creates 15 project types, 122 projects, 10 Elementor pages (Home, Stairs, Facade, Glass, Profile, Our Process, Infrastructure, Contact Us, Greenlam, Dorma Kaba), 2 menus, and sets the front page.
   Tick "Download images" to copy all images into your Media Library (do this before the old site goes offline). Unticked, images load from modernsteel.in.
4. **Appearance > Customize > Modern Steel**: phones, email, WhatsApp number, address, locations, accent colour, effects (smooth scroll, cursor, page transitions, grain, preloader).
5. Settings > Permalinks > Save (once), so project URLs work.

## Editing with Elementor
Open any page > Edit with Elementor > search "MS" or open the **Modern Steel** widget group.

| Widget | Use |
|---|---|
| 3D Staircase Hero | three.js staircase, big headline, scroll-driven camera ride with captions |
| Page Hero | inner-page title, lead text, background image, breadcrumbs, meta line |
| Marquee Strip | orange scrolling words |
| Big Statement | huge text that lights up word by word on scroll |
| Stacked Panels | full-screen staircase families that stack while scrolling |
| Blueprint Drawing | animated technical drawing |
| Project List (hover preview) | "Selected work" rows with image preview |
| Project Grid | cards by type/group, optional city filter, columns per device |
| Project Type Cards | cards linking to each project type |
| Bento Tiles | image/text tiles in a bento layout |
| Number Counters | animated numbers |
| Info Cards Grid | why-us / vision / mission cards |
| Process Steps | numbered rows that light up on scroll |
| Text + Image | split section, image left or right |
| Responsive Image | desktop and mobile image (process diagram) |
| Call To Action Band | orange band with WhatsApp button |
| Contact Form | sends to WhatsApp or by email |
| Contact Details | phones, email, address, map link |
| Locations Strip | chips from Customizer |

Every widget has Elementor's device switcher (desktop / tablet / mobile) for columns, heights and typography.
Default Elementor widgets (Heading, Text, Button, Image...) also match the theme. Give an Elementor Button the CSS class `ms-btn-primary` or `ms-btn-ghost` for the theme button style.

## Projects
Projects > Add New: title (e.g. "Madurai 02"), project type, **City** and **Gallery** in the "Project details" box, featured image = card thumbnail. Project types live in Projects > Project types (set their Group: Stairs / Facade / Glass). The type page, filter chips, prev/next and related projects build themselves.

## URLs and SEO
Old URLs are kept alive: `/helical-stairs-sattur/` redirects (301) to `/project/helical-stairs-sattur/`, and `/helical-stairs/` to `/portfolio/helical-stairs/`. Install Yoast or Rank Math for titles/meta; the theme prints LocalBusiness schema on the home page.

## Header and footer
Built in PHP from Appearance > Menus (locations: Primary, Full-screen menu) and the Customizer. With Elementor Pro, Theme Builder header/footer templates override them automatically.

## Notes
- Libraries (GSAP, ScrollTrigger, Lenis, three.js) load from cdnjs / jsDelivr. For a fully offline build, download them into `assets/js/vendor` and change the URLs in `inc/setup.php`.
- Add a cache plugin and convert images to WebP after importing.
- Requires WordPress 6.0+, PHP 7.4+, Elementor 3.5+.
- Fonts: Big Shoulders Display, Instrument Serif, Inter, JetBrains Mono, Noto Sans Tamil (Google Fonts).

## Inner pages show a 404 from the web host (not WordPress)
Your host has no WordPress rewrite rules. Appearance > Modern Steel Demo > "Fix 404 on inner pages" writes them. Or create a file named `.htaccess` in the WordPress root (same folder as wp-config.php) containing:

```
# BEGIN WordPress
<IfModule mod_rewrite.c>
RewriteEngine On
RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
RewriteBase /
RewriteRule ^index\.php$ - [L]
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule . /index.php [L]
</IfModule>
# END WordPress
```
Then Settings > Permalinks > Post name > Save.
