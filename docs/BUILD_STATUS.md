# Build status — honest checklist

## Premium site style, Champagne Bronze accent, smoother motion

- **Appearance → Site style**: *Classic* (the original look, default) or
  *Premium*. Premium loads `themes/maapkathi-theme/assets/css/luxe.css`,
  every rule scoped to `body.mk-style-luxe`: a small spaced-out label over
  each section heading, light serif headings, centred section intros,
  hairline cards, charcoal bands for stats / client logos / closing CTA,
  warm charcoal footer (only when the footer is in its default "dark"
  mode), gold header hairline and nav underline.
- **One-click premium preset** checkbox on the same screen: Premium +
  Champagne Bronze + Playfair/Source Sans + warm background + subtle
  corners + no pattern + Onyx header (`ThemeSettings::luxe_preset()`).
  Everything stays individually editable afterwards.
- New accent **Champagne Bronze** (`champagne-bronze`, 28 accents now).
  Accent swatches now show their name on hover.
- **Sections screen**: new "Small label above the heading" field per
  section. Empty = default for that section type
  (`SectionRegistry::default_eyebrow()`), a single "-" hides it.
- **Motion (all styles)**: scroll reveals rise + fade + un-blur with an
  iOS-like curve, and grid items cascade (stagger capped at 6). Hovers lift
  more gently with layered shadows; images zoom slowly; buttons have a press
  effect. Everything stays a multiple of `--motion-duration`, so the speed
  slider, "off" and reduced-motion still control it. Blur is dropped on
  phones.
- **Verified** on the Docker stack: Premium and Classic homepages
  (Playwright full-page shots, no JS errors), preset save via the real
  admin form, label save → shown on the homepage, iPhone 13 viewport.

## Admin layout: content no longer starts below the menu (fixed)

Every admin screen's content started ~1,300px down, below the whole
admin menu. Cause: `AdminSkin` pads `#adminmenuwrap` by 12px, so the
floated menu was 184px wide while core reserves a 160px gutter; the
full-width floated `#wpbody-content` could not fit beside it and dropped
under it. The gutter is now widened to match (184px, 60px folded / auto-
folded, 0 on phones where core shows the menu as an overlay).

Also fixed on the way:
- `#wpbody-content` was 40px wider than the screen (padding on top of
  `width: 100%`), so every admin screen scrolled sideways —
  `box-sizing: border-box`.
- On phones the Appearance screen scrolled sideways because the
  six-wide pattern grid sized the whole table; form tables are blocks
  there now and the grid wraps.
- `Security::strip_version_arg()` stripped **every** `?ver=`, which also
  removed the cache-buster from this plugin's own admin CSS/JS, so CSS
  fixes could stay hidden behind cached copies. It now strips only a
  `ver` equal to the WordPress version (the only value that leaks
  anything); `admin.css` is versioned by its file time. Front end
  checked: no asset exposes the core version. (Core's concatenated
  `load-styles.php` / `load-scripts.php` URLs in wp-admin carry it, as
  they always did — that filter never touched them.)

Verified with Playwright at 1280 / 900 / 390px on Appearance, Reels list,
new Reel and Dashboard: content starts at the top, no sideways scroll;
mobile menu toggle still works.

## Reels section (homepage)

New `mk_reel` content type (**Maapkathi → Reels**) and a `reels` homepage
section: a cover-flow carousel (centre card large, others fanned behind,
autoplay with pause, arrows, dots, swipe, arrow keys). It is a normal
section in the layout, so its order number, on/off switch, heading,
subtitle and the optional note below (`home_reels_heading`,
`home_reels_subtitle`, `home_reels_footnote`) are all on the **Homepage**
screen's Reels row.

- Each reel: link + featured image (cover) + label, price, duration, button
  text/link. Links accepted: Facebook, Instagram, TikTok, YouTube (Shorts
  and normal videos), Vimeo — parsed by `Video\ReelEmbed`, which rebuilds
  the player URL from the id; the pasted link never becomes an iframe src.
  Unsupported links are dropped from the homepage, flagged with an admin
  notice and a "Platform" column in the Reels list. The Reels list shows
  a short setup guide linking to every place the section is configured.
- `Video\ReelLinks` (save hook): expands TikTok short links, and when no
  featured image is set fetches the cover from YouTube / TikTok oEmbed /
  Vimeo oEmbed into the media library. Facebook and Instagram need an app
  token for that, so the admin uploads those covers.
- Tapping the centre card plays the video in a `<dialog>`; without JS the
  row scrolls horizontally and each card links to the video.
- **Verified:** Docker WP stack: section in layout, 5/6 test links kept
  (example.com dropped), front page renders, Playwright screenshot, no JS
  errors. `tests/Unit/Video/ReelEmbedTest.php` cases run via a standalone
  script (25/25). **Not verified:** real embeds playing (needs public
  internet + real public videos), cover auto-fetch (the sandboxed WP
  container could not reach i.ytimg.com).

## Our Partners band disappeared after saving Settings (fixed)

The Settings screen saved `section_partners_enabled` but its form had no
checkbox for it, so every Settings save stored `false` and the logo band
above the footer vanished. The Settings form now has an "Our Partners"
checkbox under Homepage sections, and DB migration 1.1.1 turns the band
back on once for sites that were already affected. (No admin could have
turned it off on purpose before, so this repair is safe.)

Verified on a live Docker stack with real browser form saves: the old code
hid the band after one Settings save (1 → 0), the new code keeps it
(1 → 1), and the migration repaired a site stored as off.

## Demo content button (no command line needed)

The Maapkathi Dashboard has a **Demo content** card with a **Load demo
content** button (or **Reset demo content** once loaded), so non-technical
users don't need `wp maapkathi seed`. It runs the same seeder
(`SeedCommand::run()`, now independent of WP-CLI) through an
`admin-post.php` handler in `Admin/DemoContent.php`, gated on
`mk_manage_settings` + a nonce. Reset asks for confirmation first.

Verified on a live Docker stack with a real Chromium click: load → 6
projects, 6 services, 3 FAQs, 53 images; reset took ~48s and gave the same
counts; public homepage 200; empty debug.log; `wp maapkathi seed` and
`--fresh` still work. Not verified on Hostinger, where PHP time limits are
lower — if the button times out there, use WP-CLI.

## Footer subscribe button, showcase rail, footer logo size

**The subscribe button was invisible.** It painted `background: var(--accent)`
with `color: var(--accent-foreground)`, but FR-08.2 lets the footer
background be set to the accent — and an accent button on an accent footer
cannot be seen. It now inverts the footer's own colours (`--footer-fg`
background, `--footer-bg` text), which `FooterColor::resolve()` has already
contrast-checked against each other, so it is legible on every footer
background by construction. Hover lifts it 2px with a shadow rather than
changing hue, so that guarantee survives the hover state.

**Featured work is a horizontal rail.** The full-bleed gapless wall ran
edge to edge with no breathing room and could only ever show what fitted
one screen. It is now a snap-scrolling rail inside the section's gutter.
It scrolls with touch, trackpad, scrollbar and keyboard from CSS alone;
`assets/js/showcase.js` adds prev/next arrows on top and creates them in
JS rather than PHP, so a failed script leaves no dead controls. "View all
work" changed from bare underlined text to a pill with a hairline border
and an arrow that travels on hover.

**Footer logo size is a slider.** The number-only "Maximum logo height"
field is now a paired range + number control labelled "Logo size", and its
ceiling went from 160px to 320px so a wordmark can be made large enough to
read.

Raising that ceiling exposed a real bug: `.mk-footer__logo-img` set
`max-height` and `width: auto` but no `max-width`, so a wide wordmark at a
large logo height became wider than its column, stretched the footer grid
and put a horizontal scrollbar on the whole page (GR-04). Caught at 390px
with the size set to 200px, and fixed with `max-width: 100%`.

Verified on the live stack with the footer background set to the accent —
the exact reported condition. The button renders cream on maroon instead
of maroon on maroon, and hover applies a −2px translate plus a shadow. The
rail insets 16 / 31 / 168px at 390 / 768 / 1440, scrolls at every width,
and the page's horizontal overflow is 0 at all three. The next arrow
advances exactly one tile plus its gap (373px), the prev arrow enables
once scrolled, and both hide when everything already fits. The logo
slider drives the number box, saves, persists across a reload and reaches
the front end as `--footer-logo-max-h: 200px`.

## Demo data covers partners

`wp maapkathi seed` now seeds six partners with generated logos, alt text
and websites, so the logo band — and therefore the separation it puts
between the closing section and the footer — is visible on a freshly
seeded site instead of only after someone adds partners by hand. Partners
are also torn down by `--fresh`, alongside every other demo type.

The client seeder was corrected at the same time: it was attaching its
generated logo as the featured image, which the client wall no longer
reads, so seeded clients would have rendered as initials marks. It writes
to the logo field now.

Verified on the live stack: `--fresh` reseeds cleanly, all six partners
carry a logo and alt text, all six clients carry a logo and no featured
image, the front page renders six client logos with no initials marks, and
the band renders six partner logos at the default source (twelve with
"both"). Partners appear in the Maapkathi admin menu between Clients and
Awards, and its list screen shows the six seeded records.

## Client and partner logos are their own field

A client's featured image is a photograph of the work, so reading it for
the client wall put an interior shot in among the logos on the live site.
Both `mk_client` and `mk_partner` now carry a dedicated `mk_logo`
attachment field (the existing reusable `media` field type), resolved by
`Support\Logos`.

The two types deliberately differ on the fallback. Partners have always
been logo-only records, so a partner's featured image still counts as a
logo and existing sites render unchanged. A client's does not: the client
wall and the logo band use the dedicated field only, and a client with no
logo uploaded falls through to the initials mark rather than showing its
photograph.

The logo band above the footer (FR-10) also gained a source setting —
partners, clients, or both — so a "Trusted by" band does not mean entering
every logo twice. It sits on the page background between the last section
and the footer, which is what stops an accent-tinted closing section and
an accent-tinted footer reading as one oversized block.

While wiring the field up, a pre-existing bug surfaced: the admin CSS/JS
bundle was enqueued only on screens whose hook contains "maapkathi", but
the content edit screens are WordPress's own post.php / post-new.php. Every
media and icon picker inside a meta box has therefore been inert since it
was added — "Choose image" did nothing, because neither `wp_enqueue_media()`
nor the plugin's admin JS ever loaded there. `Menu::is_mk_post_screen()`
now includes those screens.

Verified on the live Docker stack: the Logo field renders on both edit
screens, the Media Library modal actually opens from it, a value saved
through the real admin form round-trips and shows its preview thumbnail,
and the front page then renders that logo with the correct alt text. A
client holding only a featured image renders the initials mark, not the
photograph. The band's three sources return 2 / 1 / 3 logos against a
fixture where one client's image is a photograph rather than a logo, and
its computed background is transparent (the page background) while the
footer's is not. Thirteen assertions covering every case in
`tests/Integration/LogoResolutionTest.php` were also executed directly
against the running WordPress, since PHPUnit itself still cannot run here.


## Static assets are versioned in the path, not in `?ver=`

Production (Hostinger/LiteSpeed) has "remove query strings from static
resources" switched on, which strips WordPress's `?ver=` cache-buster
before it reaches the browser. Combined with
`Cache-Control: max-age=604800` on the CSS, that meant no deploy was ever
picked up: fetching `base.css` returned a 12,535-byte August copy while
`base.css?bust=…` returned the current 21,259-byte one from the same
server. Every visual complaint about the footer, the featured-work
showcase and the hero height traced back to this one cause, not to the
markup or the CSS, both of which were already correct on the server.

`themes/maapkathi-theme/inc/asset-cache.php` moves the version into the
path instead: each stylesheet and script is mirrored into
`wp-content/uploads/maapkathi-assets/<name>.<mtime>.<ext>`, so a changed
file gets a URL no cache layer has ever seen and an unchanged file keeps
its URL and stays cached. Superseded copies are kept for a week rather
than deleted immediately, because downstream-cached HTML can still point
at the previous fingerprint. Anything that fails — an unwritable uploads
directory, an unreadable source — falls back to the old theme URL with a
`?ver=`, so the worst case is today's behaviour, never a missing
stylesheet.

Verified on the live Docker stack: all seven mirrored assets return 200
with the correct MIME type and full byte counts, the footer computes as a
four-column grid at 1440px and a single column at 390px, and appending a
byte to `base.css` produced a new fingerprinted URL on the next request
while the previous copy stayed in place.


> **Latest pass (client-view sweep + production hardening).** Added a
> versioned migration runner, an Enquiries inbox, the placeholder and
> health endpoints, favicon/logo handling, security hardening, locally
> generated demo imagery, and Hostinger deployment files — and fixed a
> further batch of real bugs listed under "Second round of live-verified
> fixes" below. All routes and admin screens re-verified against the live
> Docker stack with an empty error log.

This plugin + theme have now been installed and exercised against a real,
running WordPress 6.7 + MariaDB 10.6 stack (Docker: `mariadb:10.6`,
`wordpress:6.7-php8.2-apache`, `wordpress:cli-php8.2`), not just read for
syntax. This section is the honest record of what that live testing found,
fixed, and confirmed — plus what's still outside what could be checked here
(no real browser/Playwright, no HTTPS, no production traffic).

`composer install` still cannot reach `github.com`'s archive API through
this sandbox's proxy. PHPCS and PHPStan are now run anyway — they were
fetched by git clone and symlinked into `vendor/` — and both are part of
every change: phpcs clean, phpstan down to two long-standing
ignore-pattern mismatches. PHPUnit still has no binary here, so the tests
in `tests/Unit/` are exercised by standalone assertion scripts locally and
by CI upstream rather than by a local `phpunit` run.

## Change Request R1 (spec: `StudioProfileThemeRequirementsR1.docx`)

All ten feature requirements implemented and verified against a real
WordPress 6.7 / PHP 8.2 / MariaDB 10.6 stack. Full evidence, including
what was *not* verified, is in `docs/QA_SIGNOFF_R1.md`.

- FR-01 header colour, FR-02 section titles, FR-03 section builder,
  FR-04 gallery/masonry, FR-05 map, FR-06/07 icons, FR-08 footer,
  FR-09 copyright bar, FR-10 partners.
- Plus a Showcase layout for Featured work, supplied by the client as a
  reference recording and now the default.

Two defects were found by running the gate rather than reading the code:
deprecations on every admin request from `add_submenu_page( null, … )`,
and a horizontal scrollbar at ≤768px from the header. Both fixed.

Still unverified after R1: non-Chromium browsers, Lighthouse numbers, a
real 30-section builder load, an SVG icon uploaded through the media
library, and a screen-reader pass.

## Bugs found and fixed by live testing (would have shipped broken otherwise)

These would not have been caught by code review, `php -l`, or unit tests —
each only appeared once a real WordPress core actually processed a
request. All four are fixed, and the fix was re-verified live afterward.

1. **Site-wide admin lockout.** `PostTypes::args_for()` mapped the
   `edit_post`/`read_post`/`delete_post` meta-cap keys to the plugin's own
   generic capability strings (`mk_edit_content`, `mk_publish_content`,
   `read`). WordPress's `_post_type_meta_capabilities()` globally registers
   whatever string is used there as an alias requiring a specific post ID
   — so every bare `current_user_can( 'mk_edit_content' )` call anywhere in
   the plugin (Dashboard, every admin screen, meta box auth) started
   silently resolving through `map_meta_cap()`'s "you must check this
   against a specific post" fallback and returning `do_not_allow`. Result:
   **the entire admin area 403'd for every role**, including
   administrators. Root-caused via `map_meta_cap()` tracing against live
   WordPress core source, not guessed. Fixed by leaving those three keys
   unset (WordPress auto-derives collision-free per-post-type strings) and
   mapping only the plural primitive caps.
2. **`/services` routing conflict.** `mk_service` had both `has_archive =>
   true` (default) and a hand-built `page-services.php` Page at the same
   slug. WordPress's CPT archive rewrite rule silently won, so the custom
   category/sub-service page never rendered — confirmed via the response's
   `body` class (`post-type-archive-mk_service` instead of
   `page-template-default`). Fixed by setting `has_archive => false` for
   `mk_service` specifically (individual services still resolve at
   `/services/{slug}`).
3. **REST `meta` invisible + wrong type.** No CPT declared `'custom-fields'`
   support, so WordPress never added a `meta` property to the REST schema
   at all (confirmed via `OPTIONS /wp-json/wp/v2/mk_project` before/after)
   — meaning the block editor's REST-based save could never touch any of
   `Fields\MetaBoxes`'s registered fields. Separately, checkbox fields were
   registered as REST type `string`, so any real boolean update was
   rejected with `rest_invalid_type`. Fixed by adding `'custom-fields'` to
   every CPT's supports array and mapping the `checkbox` field type to
   REST type `boolean`. Re-verified with a real `POST
   /wp-json/wp/v2/mk_project/{id}` updating `mk_summary`, `mk_is_featured`
   (bool), and `mk_area_sqft` (number) — all three persisted correctly.
4. **Login rate limiter double-counted successful logins.** The failed-
   attempt counter was incremented inside the `authenticate` filter, which
   WordPress core can re-enter more than once per single login request —
   confirmed live: **one successful login incremented the "failed
   attempts" counter**, meaning a handful of normal logins during testing
   or real use could lock a legitimate user out for up to 90 minutes.
   Fixed by moving the increment to WordPress's dedicated
   `wp_login_failed` action (fired exactly once per genuine failure) and
   keeping only the pre-check (no side effects) on `authenticate`.
   Re-verified: 3 clean logins in a row now leave the counter untouched; a
   deliberately wrong password increments it by exactly 1.
5. **Hero admin screen PHP warnings.** `Admin/views/hero.php` assumed
   every saved slide carried all media-kind fields, but
   `HeroScreen::save()` only writes the keys relevant to that slide's own
   `media_kind`. Editing a saved image slide threw ~10 "Undefined array
   key" warnings per page load. Fixed by merging every row over the full
   default shape before rendering. Re-verified: zero log entries after.

## Second round of live-verified fixes

Found by walking the site as a client would, against the live stack:

6. **All 29 Site Text fields were completely dormant.** `SiteText::` was
   never called by a single template — the entire screen saved values
   nothing ever read, which is precisely the "a control that does nothing
   is worse than no control" failure §11 exists to prevent. Wired every
   field into the templates, added shipped defaults so a fresh install
   renders real copy, and verified live that changing a heading in the
   admin changes the public homepage.
7. **The homepage was missing 8 of its 13 required sections.** §3.2
   specifies hero, tagline note, client wall, portfolio categories,
   featured projects, services, stats band, values, team, testimonials,
   awards, FAQ, and CTA. Only 5 existed. Rebuilt the whole front page.
8. **Client logos and FAQs read from the wrong data source.**
   `front-page.php` pulled them from `mk_site_settings` while the admin
   screens wrote them as `mk_client` / `mk_faq` posts — so the client wall
   could never render and FAQs only worked by accident of the seeder.
   Added a `Support\Content` accessor layer that every template and the
   JSON-LD now share.
9. **FAQPage JSON-LD described a different set of FAQs than the page
   rendered** (same root cause as #8) — a genuine structured-data
   violation. Both now read through the same accessor.
10. **Empty meta descriptions site-wide.** The SEO fallback chain ended at
    `get_bloginfo('description')`, which is blank on a fresh install, so
    every page shipped `<meta name="description" content="">`. Now walks
    excerpt → summary → trimmed content → SEO default → studio tagline,
    and OG images fall back through cover → default → logo → generated
    placeholder.
11. **`nav.php` would have fatalled the site.** It declared
    `mk_blog_enabled()` unguarded, and the new plugin helper declares the
    same name — a redeclare fatal the moment both loaded. Both are now
    guarded.
12. **Contact-form validation errors were stored but never displayed.**
    A visitor submitting a bad address was redirected to a form that
    looked like nothing happened. Errors now render, and the form
    repopulates from the raw input (sanitize_email() had been wiping the
    very field that needed correcting).
13. **No Enquiries inbox existed at all.** The form wrote to
    `mk_inquiries` and nothing in wp-admin ever read it — submissions were
    invisible to the site owner. Built the inbox with read/unread state,
    filters, pagination, reply/delete, and an unread-count bubble on the
    menu.
14. **Rewrite rules were flushed before post types were registered** on
    activation, so `/work/{slug}` 404'd until someone re-saved Permalinks.

## New in this pass

- **Versioned migration runner** (`Support\Migrations`): ordered,
  idempotent steps with a concurrency lock, run on activation *and*
  version-guarded on every load, so an in-place file update upgrades the
  database with no deactivate/reactivate. Verified live by dropping all
  three tables and simply loading a page — they were recreated and the
  health endpoint went green. Uses `dbDelta()` rather than
  `CREATE TABLE IF NOT EXISTS` / `ADD COLUMN IF NOT EXISTS`: dbDelta gives
  the same create-if-missing semantics portably, whereas the MariaDB-only
  `IF NOT EXISTS` column syntax is rejected outright by MySQL 8.
- **Demo images and logos generated locally with GD** — project covers,
  galleries, member photos, client logos, hero art, and a favicon, all
  imported through the Media Library. No external placeholder service, so
  a fresh install looks finished with zero outbound network access.
  Seeder is idempotent and supports `--fresh`.
- **Placeholder endpoint** (`/wp-json/maapkathi/v1/placeholder/{w}/{h}`) —
  branded gradient SVGs generated on demand, replacing the source app's
  `/api/placeholder` route.
- **Health endpoint** (`/wp-json/maapkathi/v1/health`) — app + DB +
  schema status, public, leaking no version or config detail.
- **Security hardening** (§13): version string and asset `?ver=` stripped,
  XML-RPC disabled, REST user enumeration and `?author=` scans blocked,
  generic login errors, upload MIME allowlist (SVG excluded), and
  `X-Content-Type-Options` / `X-Frame-Options` / `Referrer-Policy` /
  `Permissions-Policy` / CSP `frame-src` limited to the video embed
  allowlist. All confirmed present on live response headers.
- **Favicon fallback chain** (favicon → light logo → dark logo → built-in
  mark) and CSS-only light/dark logo swap, plus Media Library pickers for
  logo and favicon on the Settings screen.
- **Hero editor rebuilt**: media-kind toggles that show only the relevant
  fields, the §6.3 length note, and a client-side duration warning.
- **Deployment kit**: `deploy/wp-config-sample.php` and
  `deploy/htaccess-sample.txt`, plus a rewritten `docs/DEPLOYMENT.md`
  covering the real hPanel flow, the Range-request video test, backups,
  and a troubleshooting table.

## Verified live, end to end, with a real browser-equivalent HTTP session

- **Every admin screen returns 200** for an administrator, with zero
  entries in `wp-content/debug.log`: Dashboard, Hero, Approvals, Users,
  Appearance, Site Text, Settings, and both the list and "Add New" screens
  for all 10 custom post types.
- **Editor-role boundary is correct**: `mk_editor` gets 200 on Dashboard
  and every CPT's list/new screen, and a genuine 403 on
  Appearance/Approvals/Users/Settings — matching §7 exactly, not just
  "menu item hidden."
- **All 10 public routes** (`/`, `/work/`, `/work/{slug}`, `/services/`,
  `/services/{slug}`, `/services/{parent}/{child}/`, `/about/`, `/team/`,
  `/blog/`, `/contact/`) return 200 with well-formed, fully-closed HTML and
  zero PHP log entries.
- **The theme engine is live-confirmed working end to end**, not just
  unit-tested: saved 18 of the 29 Appearance/Motion controls through the
  real admin form (accent, pattern, radius, density, motion preset, all 6
  motion selects, cursor/loader style, parallax/speed/stagger sliders,
  motion-on-mobile) and confirmed the **public homepage's rendered
  `<html>` reflected every change immediately** (`--accent: #0f5a5e`,
  `--radius: 9999px`, `data-cursor-style="ring"`,
  `data-loader-style="bar"`) with no hard refresh — proving the transient
  cache-bust-on-save (§11.3) genuinely works.
- **Hero style is no longer a control.** It shipped as a 4-way select and
  production was left on `minimal`, which rendered the hero at 43–50% of
  the viewport. The variants and the `data-hero-style` attribute are gone;
  the hero is now `min-height: 100svh` unconditionally (§11.5).
- **Hero screen save** round-tripped through the real form (slide
  duration, media kind, headline, image URL) and persisted correctly into
  `mk_site_settings`.
- **Settings screen save** round-tripped (studio name, contact info, blog
  toggle, verification toggle) and persisted correctly.
- **Contact form**: a real unauthenticated POST through
  `admin-post.php` with nonce + honeypot fields correctly inserted a row
  into `wp_mk_inquiries` and redirected to `?mk_inquiry=sent`.
- **`wp maapkathi seed`** ran cleanly on a fresh install with zero errors,
  populating every content type.
- **Plugin activate → deactivate → reactivate** is clean (no fatals), and
  `dbDelta()` created all three custom tables correctly on first
  activation.

## Deliberate deviations from the spec (with reasons)

- **Native `register_post_meta()` + `add_meta_box()` instead of ACF
  Pro/Carbon Fields.** Carbon Fields is a Composer package this sandbox
  cannot install (same GitHub-archive-API block that stops
  PHPUnit/PHPCS), and a hard runtime dependency on it is a real
  deployment risk on shared hosting without guaranteed SSH Composer
  access. `Fields\MetaBoxes::schema()` is plain, version-controlled PHP —
  arguably a stronger fit for "no click-configure ACF" than the spec's
  own assumption.
- **`show_in_menu => 'maapkathi'` per CPT** instead of one hand-built
  "Content" unified manager (§3.3 #7). Testimonials, clients, awards,
  FAQs, values, stats, process steps, and team each get a full native WP
  list/edit screen nested under the custom menu — sortable, filterable,
  fully working CRUD, verified live above — just organized as several
  native screens instead of one custom-built one.
- **`edit_posts` (WordPress's literal, non-namespaced capability) granted
  to both custom roles**, discovered necessary by the live-testing bug #1
  above: `wp-admin/includes/menu.php`'s `user_can_access_admin_page()`
  independently gates whether a custom post type's admin screens are
  reachable at all on this literal string, regardless of any
  `capability_type` remapping. Documented inline in `Roles.php`.

## What is still thin

- The Settings screen doesn't yet manage logo/favicon/video uploads (needs
  a Media Library picker — noted inline in the screen itself).
- `Seo\Seo` covers the four JSON-LD types and meta/OG/canonical, but
  doesn't replicate a full RankMath configuration — installing RankMath
  itself (from the WP.org plugin browser, not Composer) remains a
  documented manual step in `docs/DEPLOYMENT.md`.
- Remote storage adapters (S3/Drive/R2/Supabase/Bunny) are not
  implemented — `StorageFactory` always returns `LocalStorageAdapter`,
  correct per DEC-2, but switching drivers isn't wired.
- No image derivatives/LQIP-blurhash placeholder generation yet.
- The hero video-**upload** path (as opposed to video-link) has not been
  exercised with a real MP4 file — no binary test asset was available in
  this sandbox. The chunked-upload REST endpoint's logic was reviewed but
  not driven through a real multi-chunk upload.

## What could not be done in this environment at all

- **No PHPUnit/PHPCS/PHPStan run** — `composer install` cannot reach
  GitHub's archive API through this session's proxy, confirmed on
  multiple attempts. The pure-logic tests in `tests/Unit/` were instead
  hand-verified via a standalone smoke script (32/32 passed) and,
  separately, exercised far more thoroughly through this session's live
  WordPress testing above.
- **No real browser / Playwright / axe-core / mobile-viewport
  screenshots.** All verification above is HTTP-level (status codes,
  response bodies, rendered HTML/CSS-variable output, database state) —
  genuinely strong evidence the backend is correct, but it cannot catch
  pure-CSS layout bugs, JS runtime errors, or visual regressions the way
  an actual browser run would.
- **No HTTPS / TLS**, no real domain, no production traffic, no
  Hostinger-specific quirks (LiteSpeed vs. Apache, actual shared-hosting
  resource limits).
- **No side-by-side comparison against `https://maapkathi.vercel.app`.**
- **No real video file exercised** through the upload/chunking/faststart
  path (§6.1) — no MP4 test asset was available.

## Recommended next steps

1. Get a real browser in front of this (Playwright, or just click through
   it) — this is the one category of bug this session's HTTP-level
   testing structurally cannot catch.
2. Upload a real MP4 through the Hero screen and confirm HTTP 206 Range
   support on the resulting static URL (§6.1's curl test).
3. Run `composer install`/`npm install` somewhere with normal GitHub
   access, then `composer test` and `npx playwright test`.
4. Add a Media Library picker to the Settings screen for logo/favicon.
5. Install RankMath and confirm it coexists cleanly with `Seo\Seo`.
6. Deploy to a Hostinger staging instance and repeat this session's
   sweep (every admin screen, every public page, editor-role boundary,
   theme-engine save round-trip) against the real target environment.

## 1.2.0: Homepage screen, speed, reels fixes

**One place for the homepage (Maapkathi → Homepage).** A homepage section
used to be controlled from four screens: order and on/off on Appearance
*and* the Section Builder, a second on/off on Settings
(`section_*_enabled` — a section showed only if both were on), its heading
on Sections, and some wording on Site Text. Now each section is one row on
the Homepage screen (`Admin\Screens\HomepageScreen`, replaces the Section
Builder): position number + drag, the only on/off switch, "Edit text"
(label, heading, line under it, extra wording, link name), a link to its
items with a count, duplicate/delete. Sections → **Page headings** (inner
pages only); Appearance and Settings point to Homepage; Site Text hides
the keys Homepage owns and no longer blanks keys it does not show. The old
Section Builder URL redirects. Migration 1.2.0 turns a section off in the
layout if its old Settings switch was off, then drops those keys. The
partner band (rendered above every footer) follows the layout's Partners
switch. Verified in Docker with Playwright: reorder by number (both
directions) and drag, switches, text save, saves on Site Text / Page
headings / Settings leave Homepage values intact, no PHP notices, no
sideways scroll at 390px.

**Demo reels.** Migration 1.2.0 queues three public interior-design videos
(two YouTube Shorts, one Vimeo; embeddable per oEmbed) as `_mk_demo_content`
reels, created on the first request of any kind after the update, and only
on a site with **no reels at all**; runs once (`mk_demo_reel` = done), so
deleted demos never return and no update ever touches existing reels.

**Reels not showing / not playing (live).** LiteSpeed only purges pages for
public posts; reels, sections and settings are not, so a new reel stayed
off the cached homepage. `Support\CachePurge` purges the page cache
(LiteSpeed, WP Rocket, W3TC, WP Super Cache) once per request when an
editor changes Maapkathi content/settings. The CSP `frame-src` allowed only
YouTube/Vimeo, so Facebook, Instagram and TikTok players (and the Google
map) were blocked; now `Security::FRAME_SOURCES`. A reel without a saved
cover falls back to YouTube's still.

**Speed.** Live homepage (Lighthouse mobile, measured from here): 47, TBT
1.5s, 6.8MB — mostly the hero's YouTube and Vimeo players loading with the
page. Players now load from `data-src` after the page settles or on first
interaction (later slides when shown); responsive srcset for hero and logo;
a video link pasted as a poster is no longer used as an image; async Google
Fonts; dashicons only when a legacy dashicon is used. Local, same content:
mobile 69 → 99, TBT 1000 → 30ms. Not re-measured on Hostinger yet.

Plugin and theme versions are now 1.2.0 (were 0.1.0 forever), so an
uploaded zip shows as newer than the installed copy.

### One place per setting (admin reorganised)
- Menu grouped Site / Content / Text / Inbox / Admin with small headings
  (`Menu::menu_groups()`, `order_menu()` at admin_menu 999; unknown content
  types join Content). "Appearance" renamed **Design** (WordPress has its
  own Appearance menu).
- Section-only options moved from Settings/Appearance into the section's row
  on Homepage (`Admin\SectionOptions`, views in `views/section-options/`):
  Featured work layout, Partners band, client names, reels autoplay,
  Services/values icons. Storage keys unchanged; every screen's save now
  only writes its own fields (Design merges over saved theme settings;
  `header_follow_accent` got its hidden 0).
- Social links: only Footer → Social links. Migration 1.2.0 copies the old
  Settings links there when the footer has none (twitter → x) and drops
  the old key; the Classic footer and JSON-LD `sameAs` read the footer's.
- Removed the no-op "Hero style" row from Design.
- Verified in Docker with Playwright: options save from Homepage and survive
  Settings and Design saves; front end reflects them; social migration.
- Not merged yet (deliberately): Settings → Contact (email/phone/address,
  used by the header button, Contact page, Classic footer, JSON-LD) vs
  Footer → Contact lines (free-form lines for the Modern footer only).

### Hero text position, reels minimum, links in new tabs
- Hero screen → **Text position**: a 3 x 3 picker (top/middle/bottom ×
  left/centre/right, default centre), stored as
  `mk_site_settings['hero_text_position']`, rendered as
  `.mk-hero--text-{pos}`; same in both site styles. Hero headline 2px
  smaller.
- Demo reels now top the site up to **three** (existing reels are kept and
  count; a demo whose link is already used is skipped). Once only.
- Migration 1.2.0 also inserts the Reels row straight after Featured work
  when the stored layout predates Reels (otherwise it was appended at the
  bottom), and moves Featured work to Showcase from any layout.
- The reel dialog has its own "Watch more on <platform> ↗" button under
  the player, always `target=_blank`; YouTube/Vimeo players are sandboxed so
  their links cannot replace the page. Facebook/Instagram/TikTok are NOT
  sandboxed: Facebook showed "Video unavailable" when sandboxed (seen on the
  live site), so their own in-player links can still navigate the tab.
- Reels autoplay is on by default (unset setting = on).
- Every link to another site opens in a new tab (`initExternalLinks` in
  motion-engine.js, set at click time). The reel player dialog's iframe is
  sandboxed without top navigation, so links inside a Facebook/TikTok
  player can no longer take the tab away from the site.
- Verified in Docker with Playwright: positions render (desktop + 390px),
  the admin picker saves, migration from 1.1.1 on a Classic site gives
  Reels after Featured work with 3 reels, external links get
  `target=_blank`.

### Reels: video autoplay
- The centre reel plays its video silently inside the card (YouTube, Vimeo,
  TikTok, Facebook; Instagram cannot autoplay and keeps its cover). Tapping
  it still opens the player with sound. The carousel moves every 12s while
  videos play (4.5s with covers only).
- One player at a time, created only after `load`, while the section is on
  screen and not paused; removed on scroll-away, pause, dialog open, and
  never under reduced motion.
- Switch: Homepage → Reels → "Edit text and video autoplay"
  (`mk_site_settings['reels_autoplay']`, default on).
- Verified in Docker with Playwright (iframe src/lifecycle, the admin switch).
  The third-party players themselves could not load locally (no internet).

### Featured work: scrolling rail
- Showcase layout is now a full-width rail of large tiles (4:5 / 5:6) holding
  **every** featured project, topped up with recent projects to at least 3
  (`Content::featured_projects( -1, 3 )`).
- `showcase.js`: tiles shrink/fade toward the edges and images drift
  (parallax) via per-tile `--mk-edge`/`--mk-shift`; mouse drag; a slow glide
  (one tile every 4.2s while on screen) that stops for good on touch, drag,
  arrows, focus or sideways wheel, pauses on hover, and never runs under
  reduced motion. Snapping is enabled only after the script copies the bleed
  padding into scroll-padding.
- Migration 1.2.0 moves `projects_layout` gallery → showcase once (switchable
  back in Settings).
- Fixed: the reels cover flow widened the page on phones (section now
  `overflow-x: clip`).
- Verified in Docker with Playwright: 7 tiles, glide advances, drag scrolls
  without following the link, glide stops after drag, no horizontal scroll at
  390px, reduced motion keeps it still, no JS errors.

## 1.2.1: reels play ahead, testimonials carousel, mobile speed

Verified in the Docker stack (Playwright + Lighthouse), both Classic and Premium:

- **Reels**: the next reel's player starts ~3.5s before the carousel
  moves, hidden behind its thumbnail, so it is already playing when it
  reaches the middle. Touch no longer leaves the carousel "hovered" (it
  used to stop after a tap on a phone). Thumbnail is a field in the
  reel's own box (`mk_reel_cover`); the sidebar "Featured image" box is
  gone and migration 1.2.1 copies it across. A cover that resolves to a
  non-image address (seen live on one site) falls back to the uploaded
  file, then to the branded cover; a broken image is replaced in JS.
- **Facebook share links** (`/share/v/…`, `fb.watch`) cannot play in
  Facebook's embed ("Video unavailable"). Save tries to follow the
  redirect (Facebook usually refuses server requests: HTTP 400), else the
  editor shows a warning asking for the facebook.com/reel/ID address.
- **Layout**: a Reels row stored below the CTA moves after Featured work
  (1.2.1); `SectionLayout::get()` now inserts any missing type after its
  default predecessor instead of at the end.
- **Partners** scroll (marquee) by default and once on update.
- **Testimonials**: name, stars, quote; an auto-scrolling carousel
  (`testimonials.js`) with the middle card lifted. **FAQ**: one open at a time
  (`<details name>` + JS fallback).
- **Mobile speed** (live maapkathi.com scored 1; the same code locally
  scores 99): the live hero was a 1.17MB PNG attachment with *no* resized
  copies, so phones got the original. `Support\ImageSizes` makes the
  missing copies in the admin (one image per page load) and saves PNG
  copies as WebP where supported. Google's tag (Site Kit, ~550KB) and
  Hostinger Reach are delayed until first interaction or 6s after load.
  Logo images are `fetchpriority="low"`. Not re-measured on the live
  host: Hostinger returns 403 to Lighthouse from here.

### Phone navigation (bottom bar)

Below 900px the header hamburger is replaced by an app-style bar along
the bottom (`parts/tabbar.php`): two menu pages, the logo raised in the
middle (goes home), Contact (wherever it sits in the menu) and "Menu",
which opens the full menu. The full menu now has the logo at the top
(goes home), a Home entry, a left-aligned list and the call button.
Icons are picked from each page's label/address. Verified at 390px and
1280px with Playwright (bar hidden on desktop, menu opens/closes).

### Featured work fills the row; slide-in phone menu

- Showcase with six projects or fewer, on screens 992px and wider: one row
  of equal columns filling the section (3 featured = 3 columns … 6 = 6),
  no scroll, no empty space after the last tile, no arrows. More than
  six, or phones/tablets: the scrolling rail as before.
- Phone menu (header hamburger or bottom bar "Menu") is a side menu with an icon per page, sliding in from the right (iOS-style easing) over
  a dimmed page; closes from its Close button, the bottom bar's
  Menu→Close button, a tap on the dimmed page, Escape, or a swipe right.
  `body.mk-menu-open` no longer sets `touch-action: none`.
- Mobile audit (Playwright, 360/390px, 7 pages): no element wider than
  the screen, no horizontal scroll.

### Classic edit screen for studio content; Featured star on Projects

Admins could not find "Featured on homepage" (or a reel's Thumbnail): in
the block editor every field box sits in a collapsed pane at the bottom
of the screen. All Maapkathi post types now use the classic edit screen
(`use_block_editor_for_post_type` → false; REST unchanged), so the
"Maapkathi Fields" box is right under the text, open. The Projects list
also has a "Featured on homepage" star column (`Admin\FeaturedColumn`):
one click turns it on/off (nonce-checked `admin-post` action). Verified
in Docker with Playwright.

### Featured work row moves by itself

The fitted row (≤6 projects, ≥992px) now also slides one project to the
left every 3.6s, looping (copies of the tiles follow the real ones; at
the first copy the row jumps back to the start without animating).
Pauses on hover/focus and in a hidden tab; never with reduced motion.
Phones/tablets keep the swipeable rail with its glide. Verified in
Docker (3 projects: steps, wraps back to 0 after the third).
