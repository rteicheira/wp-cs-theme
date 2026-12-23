# Cybersecurity & Compliance Portfolio WordPress Theme

>[!IMPORTANT]
> **I do not currently plan to publish this theme to the official WordPress theme repository.** If you find it there, it wasn't published by me.

[![CodeQL](https://github.com/rteicheira/wp-cs-theme/actions/workflows/github-code-scanning/codeql/badge.svg)](https://github.com/rteicheira/wp-cs-theme/actions/workflows/github-code-scanning/codeql) [![PHPMD](https://github.com/rteicheira/wp-cs-theme/actions/workflows/phpmd.yml/badge.svg)](https://github.com/rteicheira/wp-cs-theme/actions/workflows/phpmd.yml)

This is a custom WordPress theme for [russteicheira.net](https://russteicheira.net). While I designed this for my own use, I did try to add enough flexibility for others to use it as well.

The theme is built for a cybersecurity and compliance professional. The theme combines a personal blog with a structured portfolio using three custom post types for: Projects, Expertise, and Certifications, with a shared Skill taxonomy that links related content across the entire site.

The homepage is assembled from independently controlled sections, each with configurable visibility, color schemes, and background images managed through a dedicated admin page.

> [!important]
> **Minimum Requirements:** ![Static Badge](https://img.shields.io/badge/WordPress-v._6.2%2B-green) ![Static Badge](https://img.shields.io/badge/PHP-v._7.4-blue) ![Static Badge](https://img.shields.io/badge/MySQL_/_MariaDB-v._5.7_/_10.3_-blue)
>
> **Recommended Requirements:** ![Static Badge](https://img.shields.io/badge/WordPress-v._7.2%2B-green) ![Static Badge](https://img.shields.io/badge/PHP-v._8.3%2B-blue) ![Static Badge](https://img.shields.io/badge/MySQL_/_MariaDB-v._8.0_/_10.6_-blue)
>
> Tested with WordPress 7.2 on PHP 7.4 through 8.6.

![Preview Screenshot](screenshot.png)

## Structure

```text
wp-cs-theme/
├── style.css                  ← Required WP theme header
├── screenshot.png             ← WP admin theme thumbnail (1200×900)
├── functions.php              ← Setup, enqueue, CPTs, taxonomies, AJAX, helpers
├── package.json               ← Lists Prism so GitHub can track it (nothing to install or build)
├── package-lock.json          ← Exact Prism version, for the same purpose
├── theme.json                 ← Block editor color/font palette
├── front-page.php             ← Homepage (all sections)
├── index.php                  ← Blog archive / fallback archive
├── single.php                 ← Single blog post
├── single-project.php         ← Single project page
├── page.php                   ← Static page template
├── archive-project.php        ← Project archive
├── taxonomy-skill.php         ← Skill taxonomy archive (posts + projects)
├── search.php                 ← Search results page
├── comments.php               ← Comment thread + webmention display
├── 404.php                    ← Not found
├── header.php                 ← <head>, nav, search overlay
├── footer.php                 ← footer, wp_footer()
├── css/
│   ├── main.css               ← All styles (tokens → responsive)
│   ├── admin-sections.css     ← Sections admin page styles
│   ├── admin-series.css       ← Manage Series admin page styles
│   ├── prism.css              ← Prism syntax highlighting styles
│   ├── fonts.css              ← @font-face declarations
│   └── fonts/                 ← Self-hosted woff2 files
│       ├── inter-v20-latin.woff2
│       ├── jetbrains-mono-v24-latin.woff2
│       └── space-grotesk-v22-latin.woff2
├── js/
│   ├── main.js                ← Nav, search overlay, typewriter, contact AJAX
│   ├── prism.js               ← Prism syntax highlighting library (vendor)
│   ├── admin-sections.js      ← Sections admin page: color picker, media uploader, tab nav
│   ├── admin-sections-skills.js ← Sections admin page: About section skills tag widget
│   ├── admin-series.js        ← Manage Series admin page: drag-to-reorder
│   ├── admin-field-counters.js ← Capability/expertise title+excerpt character counters
│   ├── admin-code-lang.js     ← Gutenberg sidebar: code block language selector
│   └── customizer-preview.js  ← Customizer live preview bindings
├── template-parts/
│   ├── hero.php               ← Hero / above-the-fold section
│   ├── about.php              ← About Me + capabilities panel
│   ├── expertise.php          ← Core Expertise cards
│   ├── projects.php           ← Portfolio preview (featured Projects CPT)
│   ├── blog-preview.php       ← Latest posts preview
│   ├── certs.php              ← Certifications section
│   └── contact.php            ← AJAX contact form
└── inc/
    ├── webmention.php         ← IndieWeb Webmention send/receive support
    ├── section-settings.php   ← Sections admin page (visibility, colors, bg images)
    ├── customizer.php         ← Customizer panels, settings, controls
    ├── series-manager.php     ← Series Manager admin page (drag-to-reorder posts in a series)
    ├── site-guard/            ← Site Guard: hardening + spam protection, identical in every theme (see "Site Guard" below; don't edit here)
    └── fallback-nav.php       ← Hardcoded nav if no WP menu assigned
```

## Custom Post Types

### Projects

Each project supports:

- **Title** — project name
- **Excerpt** — card description (keep under 40 words)
- **Skills** (taxonomy) — gold skill badges linking to skill archives (Docker, PowerShell, etc.)
- **Tags** — teal keyword tags shown at the bottom of the single project page
- **Featured thumbnail** — optional
- **Live URL** — meta field; shown as "↗ Live Site" link on cards and in single page meta
- **GitHub URL** — meta field; shown as "🐙 GitHub" link on cards and in single page meta
- **Featured** — controls visibility on the homepage projects section

Project cards link to the WordPress project page. Live Site and GitHub links appear as a separate row at the bottom of each card.

### Capabilities

Displayed in the capabilities panel on the right side of the About section. Maximum of 5 items enforced.

- **Title** — capability name
- **Excerpt** — short description shown below the title
- **Icon** — emoji displayed alongside the title (meta field)

### Expertise

Displayed as cards in the Core Expertise section.

- **Title** — expertise area name
- **Excerpt** — card description
- **Icon** — emoji displayed on the card (meta field)
- **Skills** (taxonomy) — shared with Projects and blog posts; skill tags link to skill archives

### Certifications

Displayed in the Certifications section. Admin-only — no public archive or single post URL.

- **Title** — certification name
- **Excerpt** — issuing body or short description
- **Issue Date** — shown on the card
- **Expiry Date** — shown on the card; leave blank for non-expiring certs
- **Credential ID** — badge/certificate ID number; leave blank to hide
- **Credential URL** — links the cert card to a verification page
- **Order** — controls display order via page-attributes

### Example content

Until you publish your own, the Certifications, Expertise, and Capabilities sections and the About skills show examples, with a note saying so. **Only editors and administrators see them.** Visitors don't see the section at all, so made-up credentials never appear as real ones.

## Taxonomies

### Series

A taxonomy registered on **Posts** only, used to group related posts into a numbered series.

- On single posts the **Series Navigation** block shows the full list of posts in the series, with the current post highlighted and its "Part X of Y" position in the header
- Reading order defaults to publish date ASC; administrators can drag-and-drop a custom order at **WP Admin → Posts → Manage Series**
- Custom order is stored as `_rt_series_order` term meta (array of post IDs); posts added since the last save are automatically appended at the end
- The shared helper `rt_apply_series_order( array $ids, $term_id )` in `functions.php` handles the ordering logic for both the public series nav and the admin manager page

### Skill

A shared taxonomy registered on **Posts**, **Projects**, and **Expertise**.

- Tags display in gold (`card-tag`) everywhere and link to `/skill/<slug>/`
- The skill archive (`taxonomy-skill.php`) lists both blog posts and projects in a unified view
- Skill tags appear under the post/project title on single pages

## Sections Admin Page

**WP Admin → Sections** controls per-section visibility, colors, and background images. Saving this page automatically clears Jetpack Boost and W3 Total Cache page caches.

The **About** section has additional content fields:

| Field | Notes |
| --- | --- |
| Body | Rich-text editor for the About Me body copy |
| Skills | Tag-style picker; selected skills appear as gold badges below the body |
| Portrait Photo | Optional circular photo displayed above the eyebrow label; leave blank to hide |

The **Blog** section has additional card meta toggles:

| Toggle | Controls |
| --- | --- |
| Post date | Date shown on blog cards |
| Author | Author name shown on blog cards |
| Category | Primary category shown on blog cards |
| Skills | Skill tag row shown on blog cards |

## Footer Settings

Footer content is configurable in **Appearance → Customize → Footer**:

| Field | Default | Notes |
| --- | --- | --- |
| Copyright Name | Site title | Name shown in the copyright line |
| Credit Line | *(blank)* | Optional "Built by …" line |
| Document Links | *(blank)* | HTML links rendered above the copyright bar |
| Footer Background | `#08111C` | Footer background color |
| Footer Background Opacity | `1` | Opacity of that color |
| Footer Text Color | `#8899AA` | Footer text color |

The **Site Tagline** (default `Cybersecurity & Compliance Professional`), shown under the footer logo and in the hero, is under **Appearance → Customize → Site Identity**.

Social/contact icons in the footer are pulled from the **Contact** section link list.

## Contact Form

Submits via WordPress AJAX to `wp_mail()`. No plugin required.
Destination email = WP admin email (`Settings → General → Administration Email Address`).
A missing or invalid field gets a message under it, and the cursor moves to the first one.

**Spam checks** come from Site Guard (`inc/site-guard/form-guard.php`):
- **Honeypot:** a hidden field only bots fill in. The bot is told the message was sent.
- **Signed timestamp:** anything sent faster than a person can type is refused. Unlike a WordPress nonce, the timestamp never expires, so the form keeps working on cached pages.
- **Rate limit:** 5 messages per visitor per hour.
- **Turnstile/reCAPTCHA**, when switched on.
- **Link check:** a message with more than 2 links is still sent, but with **[Possible spam]** in the subject and a warning not to click the links.

## Site Guard

Hardening and spam protection live in `inc/site-guard/`, shared unchanged with the other themes; its own [README](inc/site-guard/README.md) documents everything it does. **Don't edit those files here:** change them once and copy the folder to every theme. This theme's settings are in `functions.php`:

```php
add_theme_support( 'site-guard', array(
	'blog'          => true,                 // archives and feeds stay
	'comments'      => true,                 // visitors can comment (guarded below)
	'legacy_option' => 'rt_spam_protection', // keys saved before Site Guard are copied over once
) );
```

**Site search** is on: **Settings → Reading → Site search**. Turning it off makes searches 404 and hides the header search button, the search overlay and the 404 page's search form.

## Spam Protection

`Settings → Spam Protection` adds a bot check to *Comment boxes* (logged-out visitors only; webmentions are unaffected), *Contact forms*, and *Log in, password reset, and registration* (`wp-login.php`). Each can be ticked on or off. Off until enabled with keys for the chosen provider:

- **Cloudflare Turnstile** (default) — rendered with `appearance: interaction-only`, so it's invisible unless Cloudflare wants a click. Use the *Managed* widget mode.
- **Google reCAPTCHA** — v3 (invisible, score threshold 0.1–0.9) or v2 checkbox.

Each provider keeps its own keys, so switching doesn't lose them. Secret keys are never echoed back to the admin screen.

The provider script loads only on pages with a protected form, on first focus of the form (reCAPTCHA v2: when the form nears the viewport). Outcomes:

| Result | Contact form | Comment |
|--------|--------------|---------|
| Verified | Sent | Normal moderation rules |
| Rejected (bad/expired/reused token, low v3 score, wrong host or form) | Error message | `wp_die()` with a back link |
| No token (the check never ran: a bot posting the form directly, or JavaScript turned off) | Sent, subject prefixed `[Unverified]` | Refused, with a "please complete the security check" message |
| Provider unreachable (outage) | Sent, subject prefixed `[Unverified]` | Held for moderation |

**Login is stricter** (log in, password reset, registration on `wp-login.php`):

- A request without a completed check is refused, so bots can't skip it by leaving the token out.
- A rejected token is refused.
- Only an unreachable provider lets a login through, so an outage can't lock you out.
- XML-RPC and application passwords are switched off entirely (see *Hardening* below), so neither can be used to get around the check.
- Sites that saved their settings before login protection existed keep it unticked until it's switched on.
- **Test first:** after saving, open the login page in a private window and make sure you can still log in.
- **Locked out?** Add `define( 'SITE_GUARD_SPAM_PROTECTION_OFF', true );` to `wp-config.php`, log in, fix the settings, then remove the line. While it's set, the settings page shows a warning that protection is switched off.

**Other public forms** (Site Guard's `form-guard.php`):

- **Blog comments:** a honeypot and signed timestamp, and at most 5 comments per visitor per 10 minutes. These checks run before the Turnstile/reCAPTCHA check. Logged-in users, pingbacks, and webmentions are never checked. WordPress already holds link-heavy comments for moderation (Settings → Discussion).
- **After commenting,** the visitor returns to a confirmation above the comments: posted, or waiting for approval. A waiting comment is shown only to the person who wrote it. That page is never cached.
- **Comments are text only, with no website URL.** The form has no Website field, but WordPress's comment handler still accepts a `url` value from anything that posts to it directly, which is how spam bots attach links. So:
  - **Bots refused:** a logged-out comment that sends a website URL is refused, because only a bot can fill a field the form doesn't have.
  - **No website stored or shown:** no comment stores a website, and none is shown as a link, including older comments.
  - **Plain text:** all HTML (links, formatting, scripts) is stripped when a comment is saved, and again when it's shown, which also covers comments saved earlier.
  - **No links from addresses:** typed web addresses stay plain text.
  - **Moderation:** a logged-out comment containing a web address waits for approval.
  - **Unchanged:** webmentions keep their author links, and anonymous comments through the REST API and XML-RPC stay off.
- **Password-protected posts:** the post-password form gets the honeypot, timestamp, and log-in Turnstile/reCAPTCHA check, plus 10 attempts per visitor per 10 minutes, so post passwords can't be guessed.
- **Password reset:** at most 5 "Lost your password?" requests per visitor per hour, even with Turnstile/reCAPTCHA off.
- **Registration is always off.** It's not a membership site, so no spam accounts can be created.
- **Adding a form later:** follow "Adding a form" in the Site Guard README.
  1. Print `site_guard_form_fields( 'my-form' )` inside the form, and `site_guard_captcha_field_html( 'contact' )` before the submit button (`array( 'ajax' => true )` for a form sent by JavaScript, like the contact form).
  2. Call `site_guard_form_check( 'my-form' )` first in the handler.
  3. Call `site_guard_form_record( 'my-form' )` once the submission is accepted.

**With Wordfence active,** the theme leaves log-in security to Wordfence. Wordfence covers log in, password reset, and registration with brute-force limits, its own captcha, and 2FA.
- **Switched off:**
  - the log-in, reset, and registration Turnstile/reCAPTCHA check
  - the reset limit
  - the post-password guard
- **Still on:**
  - the contact form and comment checks, because Wordfence doesn't protect those
  - registration staying off
  - Hardening
- **Settings screen:** Settings → Spam Protection shows a notice while this is in effect.
- **Active, not just installed:** an installed but deactivated Wordfence protects nothing.
- **To keep the theme's checks anyway:** add `add_filter( 'site_guard_defer_to_wordfence', '__return_false' );`.

**CSP:** the theme's own header adds the active provider's origins automatically (front-end pages only; `wp-login.php` doesn't get the theme's header), but the live header is set at Cloudflare (see below). Add them there too, and make sure the rule also covers `/wp-login.php` if login protection is on:

- Turnstile: `script-src https://challenges.cloudflare.com; frame-src https://challenges.cloudflare.com`
- reCAPTCHA: `script-src https://www.google.com https://www.gstatic.com; frame-src https://www.google.com https://recaptcha.google.com`

## Hardening

Site Guard's `hardening.php`:

- **XML-RPC is off.** `xmlrpc.php` answers with 403 and no methods are available, so bots can't use it to guess passwords around the login check. The block editor and webmentions use the REST API and keep working. Anything else that needs XML-RPC (e.g. Jetpack or the WordPress mobile app) stops working.
- **Pingbacks and trackbacks are off, both ways.** None are received (`wp-trackback.php` refuses them) and none are sent when you publish. Webmentions replace them (see below).
- **Security headers:** X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy, HSTS on HTTPS, no `X-Powered-By`, plus this theme's Content-Security-Policy (`rt_content_security_policy()` in `functions.php`, sent through Site Guard).
- **Your username stays private:**
  - the REST user list (`/wp-json/wp/v2/users`) is only available when logged in
  - `?author=1` and `/author/…` pages return 404
  - oEmbed data has no author
  - your comments don't have your username in their CSS class
  - there's no users sitemap
  - the login page says "username, email address, or password is incorrect" without saying which
  - the "Lost your password?" form shows the same "Check your email" page whether or not the account exists (an email is only sent for a real one)

  Posts still show the author's display name. If it's set to the login username, change *Display name publicly as* under Users → Profile.
- **Application passwords are off.** They let apps sign in through the REST API with a separate password that skips the Turnstile/reCAPTCHA login check, and the site doesn't use them. The Application Passwords section disappears from user profiles. If an app ever needs one (e.g. the WordPress mobile app), add `add_filter( 'wp_is_application_passwords_available', '__return_true', 20 );` to `functions.php` (don't edit Site Guard).

## Webmentions

`inc/webmention.php` receives webmentions at `/wp-json/webmention/1.0/endpoint` and sends them for links in your posts.

- **New mentions wait for approval.** They go to **Comments → Pending**, and you get the usual moderation email. Anyone can publish a page that links to yours, so mentions aren't shown automatically. Approved mentions appear under the post.
- **Changed mentions wait again.** If an approved mention's name, link, text, title, or type changes, it goes back to Pending and you get another email. Unchanged ones stay approved. Spam, and mentions you put in the trash yourself, stay there.
- **Removed only on proof.** A mention goes to the trash when its source page answers 404 or 410, or loads without the link. Timeouts and server errors change nothing. If the link comes back, so does the mention, as Pending.
- **Comments must be open** on the post. With comments closed, no new mentions are accepted or advertised.
- **Limits:** 20 per sending address (for IPv6, per /64 network) and 200 in total, each clock hour. Change them with `RT_WM_SENDER_LIMIT` and `RT_WM_TOTAL_LIMIT` in `inc/webmention.php`.
- **Sending:** once when a post or page is first published, then only when its content changes. A site whose link you remove is told too, so it can drop the mention. Password-protected posts don't send.
- **No sender photos.** Mentions show the sender's initial. Their photo isn't stored or loaded, because loading it from their site would reveal each visitor's IP address to that site.
- **Can't be aimed at internal addresses.** Every outgoing fetch uses `rt_wm_safe_request()`: checking a source, discovering an endpoint, and sending.
  - The host name is looked up once and must be a public IPv4 address. Only ports 80, 443, and 8080 are allowed.
  - cURL is then pinned to that exact address (`CURLOPT_RESOLVE`), so a DNS server can't switch it to an internal one between the check and the connection (DNS rebinding).
  - Redirects are followed by hand and re-checked at every hop.
  - If the connection can't be pinned, the request is refused.

## Site Logo

The nav and footer display a text logo derived from the first letter of each of the first two words in **Settings → General → Site Title** (e.g. "Russ Teicheira" → `RT.`). If a site icon image is set in the Customizer, that image is used instead.

## Single Post Layout

When a post belongs to a series and/or has three or more H2/H3 headings, `single.php` renders a two-column layout:

| Column | Content |
| --- | --- |
| Left (main) | Post header, featured image, post body, tags, related posts, post navigation, comments |
| Right (sidebar, sticky on desktop) | Series Navigation (if post is in a series), Table of Contents (if ≥ 3 H2/H3 headings) |

On screens ≤ 900px the layout collapses to a single column: the sidebar (TOC and series nav) stacks above the post body. On single-post pages without a series or headings, no sidebar is rendered and the full-width layout is used.

The **Table of Contents** is generated server-side from the post's H2 and H3 tags. H3 items are nested beneath their parent H2 with a `—` prefix. The TOC is omitted entirely if fewer than three headings are found. Every H2–H4 gets an `id` anchor (H4s are linkable but not listed).

The **back-to-top button** (`.back-to-top`) appears at bottom-right after the user scrolls 400px and returns to the top on click. On mobile (≤ 640px) it is anchored to the visual-viewport right edge using `left: calc(100dvw - width - gap)` rather than `right`, ensuring it stays on screen even when the layout viewport is wider than the visual viewport.

A floating **reading time** indicator appears at top-right on screens 960px and wider. On mobile, reading time collapses to inline text in the post header.

**Password-protected posts** show no Table of Contents, reading time, or featured image until the password is entered, on the post itself or in lists. Protected projects also hide their Live Site and GitHub links.

## Updating Prism

Code highlighting uses [Prism](https://github.com/PrismJS/prism) 1.30.0. The theme serves its own copy: `js/prism.js` and `css/prism.css`. `package.json` only tells GitHub which version that is, so Dependabot (`.github/dependabot.yml`) can check for new versions each month.

**A Dependabot pull request changes only the version number, not the files visitors get.** Before merging one:

1. Open the address on line 2 of `js/prism.js`. It selects the same theme, languages, and plugins.
2. Download the new JS and CSS, and replace `js/prism.js` and `css/prism.css`.
3. Check that the version on line 1 of `js/prism.js` matches `package.json`, and look at a post with a code block.
4. Commit the files to the same pull request.

## Text Colors

The plain gold and gray are too pale for small text on a light background, so that text uses `--gold-text`, `--teal-text`, and `--gray-text` from the top of `css/main.css`. The gold and teal ones are darker mixes of the Customizer colors and follow them. On dark sections, keep using `--gold`, `--teal-lt`, and `--gray`.

## Responsive Breakpoints

| Breakpoint | Behavior |
| --- | --- |
| > 1024px | Full desktop layout |
| ≤ 1024px | Expertise grid → 2 col, footer adjusts |
| ≥ 960px | Floating reading-time indicator on single posts |
| ≤ 900px | About/Contact stack to 1 col, blog sidebar hides; single post switches from two-column (body + sidebar) to stacked |
| ≤ 768px | Hamburger nav activates |
| ≤ 640px | All grids → 1 col; back-to-top button anchored to visual viewport |
| ≤ 420px | Related posts, blog sidebar widgets, and the 404 search box tighten further |

## Cloudflare / Hosting Notes

### The live CSP is set at Cloudflare, not by the theme

`rt_content_security_policy()` in `functions.php` supplies a `Content-Security-Policy` header (Site Guard sends it). On the live site, a Cloudflare **Transform Rule** ("Security headers for HTML pages", added 2026-12-23) replaces it on every HTML page. It replaced an older Cloudflare Snippet, which could no longer be edited on the Free plan and has been removed.

**How the rule is set up** (Rules → Transform Rules → Modify Response Header → Create rule):

1. Use a custom filter expression: `http.response.content_type.media_type eq "text/html"`
2. Add five headers, each with **Set static**. Not **Add static**: that keeps the old header and sends a second one, and browsers enforce both policies:

   | Header | Value |
   |---|---|
   | `X-Frame-Options` | `SAMEORIGIN` |
   | `X-Content-Type-Options` | `nosniff` |
   | `Referrer-Policy` | `strict-origin-when-cross-origin` |
   | `Permissions-Policy` | `camera=(), microphone=(), geolocation=()` (WP-Optimize's saved pages lose the theme's copy) |
   | `Content-Security-Policy` | the policy below, on one line |

   ```
   default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval' https://app.termly.io https://challenges.cloudflare.com https://www.google.com https://www.gstatic.com https://static.cloudflareinsights.com; style-src 'self' 'unsafe-inline'; img-src 'self' data: https://secure.gravatar.com https://s.w.org https://ps.w.org; font-src 'self' data:; worker-src 'self' blob:; connect-src 'self' https://app.termly.io https://us.consent.api.termly.io https://static.cloudflareinsights.com https://cloudflareinsights.com; frame-src 'self' https://www.google.com https://challenges.cloudflare.com blob:; frame-ancestors 'self' https://russteicheira.net; object-src 'none'; base-uri 'self'; form-action 'self'
   ```
3. Deploy the rule, then check that the live header ends with `form-action 'self'`, and that the cookie banner, login page, and contact form work.

**Don't turn off the rule without a replacement.** The web server adds a policy of its own, so pages would send that one and the theme's. Browsers enforce both, and the theme's doesn't allow Termly (the cookie banner), Google, or Cloudflare Insights.

Also good to know:

- **WP-Optimize must not minify Prism.** Its minifier breaks `js/prism.js`, and code highlighting stops working. On the live site, `/js/prism.js` is excluded under WP-Optimize → Minify → JavaScript.
- Changes to the CSP in PHP have no effect on live HTML pages. Change the Cloudflare rule instead.
- The theme's own policy is what dev and other installs get. It uses `frame-ancestors 'self'`, so the Customizer preview can load, and allows `https://secure.gravatar.com` for comment avatars. To change it or send none (`''`), use the `rt_content_security_policy` filter.
- `object-src 'none'` turns off the inline PDF preview in WordPress's File block, and `form-action 'self'` blocks forms that post to another site.

### Cloudflare IP ranges

Rate limits and webmention limits count by address, with a whole IPv6 /64 network as one visitor. Site Guard's `site_guard_client_ip()` finds that address and trusts the `CF-Connecting-IP` header only when `REMOTE_ADDR` belongs to Cloudflare. The ranges are in `site_guard_cloudflare_ranges()` (`inc/site-guard/form-guard.php`).

**These ranges change occasionally.** If rate limiting stops working correctly (all submissions appearing to come from one IP), the ranges may be stale. Verify the current list at:

- <https://www.cloudflare.com/ips-v4>
- <https://www.cloudflare.com/ips-v6>

Then either update Site Guard (in every theme) or override the list here with the `site_guard_cloudflare_ranges` filter.

---

## How This Theme Was Built

To be completely transparent: this theme was *developed with the assistance of Claude*. If AI-generated code isn't your thing, this might not be the project for you.

While I highly respect and support developers who write everything from scratch, I had a highly specific vision in mind for this theme that I couldn't find anywhere else. Additionally, I wanted a hands-on project to level up my AI-assisted workflows, something that is increasingly relevant for my professional work. While I use AI for my daily analytics and scripting on the job, I hadn't yet built a project of this scale completely from the ground up.

Over the weeks, I've poured countless hours into this theme—tweaking components and constantly steering Claude to get it to do exactly what I wanted (Skynet isn't taking over just yet, trust me). Interestingly, for a tool designed to maximize efficiency, it introduced a massive amount of technical debt; I spent a day and a half solely troubleshooting and squashing bugs.

Thank you for checking it out! If you decide to use it, I'd love to hear your feedback.

~Russ

## Limitations

There are a few known limitations:

1. The title structure is geared around one first name and one last name. Additional names should work just fine, but it might look off.
2. I did not program anything around WooCommerce.
3. Currently no way to easily change color overlays (like the grid in the hero section).
4. I am sure I am missing others that I can't think of.
