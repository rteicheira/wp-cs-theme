# Cybersecurity & Compliance Portfolio - A WordPress theme

>[!IMPORTANT]
> **I do not currently plan to publish this theme to the official WordPress theme repository.** If you find it there, it wasn't published by me.

[![CodeQL](https://github.com/rteicheira/wp-cs-theme/actions/workflows/github-code-scanning/codeql/badge.svg)](https://github.com/rteicheira/wp-cs-theme/actions/workflows/github-code-scanning/codeql) [![PHPMD](https://github.com/rteicheira/wp-cs-theme/actions/workflows/phpmd.yml/badge.svg)](https://github.com/rteicheira/wp-cs-theme/actions/workflows/phpmd.yml) ![Static Badge](https://img.shields.io/badge/License-GPL_v3-lightgrey)

This is a custom WordPress theme for [russteicheira.net](https://russteicheira.net). While I designed this for my own use, I did try to add enough flexibility for others to use it as well.

It's built for a cybersecurity and compliance professional, and combines a personal blog with a structured portfolio. Projects, expertise, certifications, and capabilities each have their own place in the dashboard, and shared skills link related content across the site.

![Preview of the theme's design](screenshot.png)

> [!NOTE]
> The standard wording and example content are aimed at cybersecurity and compliance work. You can change both from the dashboard. See [Limitations](#limitations) before reusing the theme.

**Contents:** [Features](#features) · [Requirements](#requirements) · [Installation](#installation) · [Page layouts](#page-layouts) · [Editing guide](#editing-guide) · [Accessibility](#accessibility) · [Security and privacy](#security-and-privacy) · [Cloudflare and hosting](#cloudflare-and-hosting) · [Development](#development) · [Limitations](#limitations) · [How this theme was built](#how-this-theme-was-built) · [License](#license)

## Features

**Portfolio**

- **Homepage sections** for certifications, expertise, projects, and the blog. Each can be switched on or off, and has its own colors and background image.
- **Projects** with their own pages, skill badges, and links to the live site and GitHub.
- **Certifications** with issue and expiry dates, a credential ID, and a verification link.
- **Skills** shared by posts, projects, and expertise. Each skill has a page listing everything tagged with it.
- **Example content** that shows how an empty section will look. Only editors and administrators see it, so visitors never mistake it for real credentials.

**Blog**

- **Post series** with a numbered list on each post and drag-and-drop ordering.
- **Table of contents,** reading time, related posts, and a back-to-top button.
- **Code highlighting** with line numbers, a copy button, and optional file names.
- **Webmentions:** the site can send and receive mentions from other sites, and new ones wait for approval.

**Design**

- **Animated hero** with typed terminal lines and three statistics.
- **Site colors** set in the Customizer, with live preview.
- **Search overlay** in the header, and a mobile menu.
- **Self-hosted fonts:** Inter, Space Grotesk, and JetBrains Mono, with no requests to Google Fonts.

**Built in**

- **Contact form** that sends without reloading the page. No plugin needed.
- **Site Guard:** spam protection and WordPress hardening.

## Requirements

**Minimum Requirements:** ![Static Badge](https://img.shields.io/badge/WordPress-v._6.2%2B-green) ![Static Badge](https://img.shields.io/badge/PHP-v._7.4%2B-blue) ![Static Badge](https://img.shields.io/badge/MySQL_/_MariaDB-v._5.7_/_10.3_-blue)

**Recommended Requirements:** ![Static Badge](https://img.shields.io/badge/WordPress-v._7.2%2B-green) ![Static Badge](https://img.shields.io/badge/PHP-v._8.3%2B-blue) ![Static Badge](https://img.shields.io/badge/MySQL_/_MariaDB-v._8.0_/_10.6_-blue)

## Installation

1. Put the theme in its own folder under `wp-content/themes/`, then activate it under **Appearance → Themes**.
2. **Settings → Reading:** set "Your homepage displays" to a static page. Choose one page for the homepage and another for your posts.
3. **Settings → General:** set the site title and the administration email address. Contact form messages go to that address.
4. **Appearance → Customize:** set the site icon, tagline, colors, hero, and footer.
5. **Sections:** write the About text, add your contact links, and choose which homepage sections to show.
6. **Certifications, Expertise, Capabilities,** and **Projects:** add your own entries. They replace the examples.
7. **Appearance → Menus:** create menus and assign them to Primary Navigation and Footer Navigation. Until you do, the header shows a standard menu.
8. **Settings → Site Guard** (optional): add Cloudflare Turnstile or Google reCAPTCHA keys.

Send yourself a test message before launch. The form uses WordPress's own mail function, so the server must be able to send email.

## Page layouts

WordPress picks these automatically; there are no templates to choose.

| Page | What it shows |
| --- | --- |
| Homepage | Hero, about, certifications, expertise, projects, latest posts, and contact |
| Blog | Post list with an optional widget sidebar |
| Blog post | The post, with series navigation and a table of contents beside it |
| Projects | All projects |
| Project | Description, skills, tags, and links |
| Skill or tag | Posts and projects that share a skill or tag |
| Regular pages | A dark title band with an optional introduction, then the page's content |
| Search and page not found | Matching layouts that need no setup |

## Editing guide

<details>
<summary><strong>Homepage sections</strong></summary>

**Sections** in the admin menu controls the homepage's visibility, colors, and background images. The hero, About, and Contact sections are always shown. Saving also clears the Jetpack Boost and W3 Total Cache page caches.

**About** has extra fields:

| Field | Notes |
| --- | --- |
| Body | Rich-text editor for the About Me body copy |
| Skills | Tag-style picker; selected skills appear as gold badges below the body, in alphabetical order |
| Portrait Photo | Optional circular photo displayed above the eyebrow label; leave blank to hide |

**Blog** has switches for what each card shows: post date, author, category, and skills.

**Contact** holds the link list. The footer's social and contact icons come from it too.

</details>

<details>
<summary><strong>Projects</strong></summary>

- **Title** — project name
- **Excerpt** — card description (keep under 40 words)
- **Skills** (taxonomy) — gold skill badges linking to skill archives (Docker, PowerShell, etc.)
- **Tags** — teal keyword tags shown at the bottom of the single project page
- **Featured thumbnail** — optional
- **Live URL** — meta field; shown as "↗ Live Site" link on cards and in single page meta
- **GitHub URL** — meta field; shown as "🐙 GitHub" link on cards and in single page meta
- **Featured** — controls visibility on the homepage projects section

Project cards link to the project's own page. The Live Site and GitHub links sit in a row at the bottom of each card.

</details>

<details>
<summary><strong>Certifications, expertise, and capabilities</strong></summary>

**Certifications** (no pages of their own)

- **Title** — certification name
- **Excerpt** — issuing body or short description
- **Issue Date** — shown on the card
- **Expiry Date** — shown on the card; leave blank for non-expiring certs
- **Credential ID** — badge/certificate ID number; leave blank to hide
- **Credential URL** — links the cert card to a verification page
- **Order** — controls display order via page-attributes

**Expertise** (cards in the Core Expertise section)

- **Title** — expertise area name
- **Excerpt** — card description
- **Icon** — emoji displayed on the card (meta field)
- **Skills** (taxonomy) — shared with Projects and blog posts; skill tags link to skill archives

**Capabilities** (the panel beside the About text; 5 at most)

- **Title** — capability name
- **Excerpt** — short description shown below the title
- **Icon** — emoji displayed alongside the title (meta field)

Until you publish your own, these sections and the About skills show examples with a note. Only editors and administrators see them. Visitors don't see the section at all.

</details>

<details>
<summary><strong>Skills and series</strong></summary>

**Skills** are shared by posts, projects, and expertise. They appear as gold badges and link to `/skill/<slug>/`, which lists matching posts and projects together.

**Series** group related posts in order.

- Each post in a series shows the full list, with the current post highlighted and its "Part X of Y" position.
- Posts are ordered by publish date. Administrators can drag them into a different order under **Posts → Manage Series**.
- Posts added after you save an order go at the end.

</details>

<details>
<summary><strong>Regular pages</strong></summary>

- **Introduction:** text in the page's **Excerpt** box appears under the title.
- **Cards:** select a **Columns** block and choose **Styles → Cards**. Cards stack on small screens.
- **Banner:** select a **Group** block and choose **Styles → Banner** for a dark box, such as a call to action.
- **Ready-made layouts:** in the block inserter, open **Patterns → Russ Teicheira** for **Service page** and **Contact banner**.

</details>

<details>
<summary><strong>Blog posts</strong></summary>

- **Table of contents:** appears when a post has three or more H2 or H3 headings.
- **Sidebar:** the series list and table of contents sit beside the post on wide screens and above it on screens 900px and narrower. A post with neither uses the full width.
- **Reading time:** floats at the top right on screens 960px and wider (1360px for a post with no series list or table of contents), and shows in the post header on smaller ones.
- **Code blocks:** choose the language in the block's **Syntax Highlighting** panel.
- **Password-protected posts** hide the table of contents, reading time, and featured image until the password is entered. Protected projects also hide their links.

</details>

<details>
<summary><strong>Appearance → Customize</strong></summary>

| Section | What it controls |
| --- | --- |
| Site Identity | Site icon, tagline, and hero text colors |
| Site Colors | Theme colors and the navigation bar |
| Homepage Content → Hero Section | Background, typed lines, and statistics |
| SEO | Whether external links are followed by search engines |
| Footer | Copyright name, credit line, document links, and colors |

**Logo:** the site icon is used in the header and footer. Without one, they show the initials of the first two words of the site title, such as `RT.`

**Footer fields**

| Field | Default | Notes |
| --- | --- | --- |
| Copyright Name | Site title | Name shown in the copyright line |
| Credit Line | *(blank)* | Optional "Built by …" line |
| Document Links | *(blank)* | HTML links rendered above the copyright bar |
| Footer Background | `#08111C` | Footer background color |
| Footer Background Opacity | `1` | Opacity of that color |
| Footer Text Color | `#8899AA` | Footer text color |

</details>

<details>
<summary><strong>Comments and webmentions</strong></summary>

**Comments** are text only.

- HTML is removed, web addresses stay plain text, and there's no website field.
- A visitor's comment that contains a web address waits for approval.
- After commenting, the visitor sees whether the comment was posted or is waiting.

**Webmentions** let other sites tell yours that they've linked to it.

- **New mentions wait for approval.** They go to **Comments → Pending**, and you get the usual moderation email. Anyone can publish a page that links to yours, so mentions aren't shown automatically. Approved mentions appear under the post.
- **Changed mentions wait again.** If an approved mention's name, link, text, title, or type changes, it goes back to Pending and you get another email. Unchanged ones stay approved. Spam, and mentions you put in the trash yourself, stay there.
- **Removed only on proof.** A mention goes to the trash when its source page answers 404 or 410, or loads without the link. Timeouts and server errors change nothing. If the link comes back, so does the mention, as Pending.
- **Comments must be open** on the post. With comments closed, no new mentions are accepted or advertised.
- **Sending:** once when a post or page is first published, then only when its content changes. A site whose link you remove is told too, so it can drop the mention. Password-protected posts don't send.
- **No sender photos.** Mentions show the sender's initial. Their photo isn't stored or loaded, because loading it from their site would reveal each visitor's IP address to that site.

</details>

## Accessibility

- Skip link, labeled navigation, and visible focus outlines.
- Small text uses darker gold, teal, and gray shades on light backgrounds, and follows your Customizer colors for gold and teal.
- Contact form errors appear under the field, and the cursor moves to the first one.
- Animations respect the visitor's reduced-motion setting.

The theme hasn't had a formal accessibility audit.

## Security and privacy

Hardening and spam protection come from **Site Guard** in [`inc/site-guard/`](inc/site-guard/). Its [README](inc/site-guard/README.md) covers every setting.

- **Forms:** a hidden trap field, a signed timestamp, rate limits, and a link check, plus optional Turnstile or reCAPTCHA. Doubtful contact messages are delivered with **[Possible spam]** or **[Unverified]** in the subject.
- **Contact form limit:** 5 messages per visitor per hour.
- **Hardening:** XML-RPC, pingbacks, trackbacks, and application passwords are off, and nobody can register. This stops Jetpack and the WordPress mobile app from connecting.
- **Your username stays private.** Posts still show your display name, so make sure it isn't your login name (**Users → Profile**).
- **Site search** can be turned off under **Settings → Reading**.
- **Webmentions** can't be used to reach internal addresses, and senders' photos are never loaded.

> [!IMPORTANT]
> The theme sends a Content-Security-Policy that allows this site, Gravatar images, and the chosen spam check. **Anything else from another website is blocked until it's added,** including embedded videos and maps, analytics, and cookie-consent tools. Edit `rt_content_security_policy()` in [`functions.php`](functions.php), or use the filter of the same name. If Cloudflare sets your policy, change it there instead.

**Locked out of the login page by the spam check?** Add this line to `wp-config.php`, log in, fix the settings, then remove it:

```php
define( 'SITE_GUARD_SPAM_PROTECTION_OFF', true );
```

<details>
<summary><strong>What happens when the spam check fails</strong></summary>

| Result | Contact form | Comment |
| --- | --- | --- |
| Verified | Sent | Normal moderation rules |
| Rejected (bad/expired/reused token, low v3 score, wrong host or form) | Error message | `wp_die()` with a back link |
| No token (the check never ran: a bot posting the form directly, or JavaScript turned off) | Sent, subject prefixed `[Unverified]` | Refused, with a "please complete the security check" message |
| Provider unreachable (outage) | Sent, subject prefixed `[Unverified]` | Held for moderation |

**Logging in is stricter.** A missing or rejected check is refused. Only a provider outage lets a login through, so an outage can't lock you out. After turning on login protection, test it in a private window before you log out.

**With Wordfence active,** the theme leaves log in, password reset, and post passwords to Wordfence. The contact form and comments stay protected. To keep the theme's checks as well, add `add_filter( 'site_guard_defer_to_wordfence', '__return_false' );`.

</details>

<details>
<summary><strong>Webmention limits and safeguards</strong></summary>

- **Limits:** 20 per sending address (for IPv6, per /64 network) and 200 in total, each clock hour. Change them with `RT_WM_SENDER_LIMIT` and `RT_WM_TOTAL_LIMIT` in `inc/webmention.php`.
- **Can't be aimed at internal addresses.** Every outgoing fetch uses `rt_wm_safe_request()`: checking a source, discovering an endpoint, and sending.
  - The host name is looked up once and must be a public IPv4 address. Only ports 80, 443, and 8080 are allowed.
  - cURL is then pinned to that exact address (`CURLOPT_RESOLVE`), so a DNS server can't switch it to an internal one between the check and the connection (DNS rebinding).
  - Redirects are followed by hand and re-checked at every hop.
  - If the connection can't be pinned, the request is refused.

</details>

## Cloudflare and hosting

These notes describe how [russteicheira.net](https://russteicheira.net) is set up. Other sites can skip them.

<details>
<summary><strong>Security headers set at Cloudflare</strong></summary>

`rt_content_security_policy()` in `functions.php` supplies a `Content-Security-Policy` header (Site Guard sends it). On the live site, a Cloudflare **Transform Rule** ("Security headers for HTML pages", added 2026-12-23) replaces it on every HTML page. It replaced an older Cloudflare Snippet, which could no longer be edited on the Free plan and has been removed.

**How the rule is set up** (Rules → Transform Rules → Modify Response Header → Create rule):

1. Use a custom filter expression: `http.response.content_type.media_type eq "text/html"`
2. Add five headers, each with **Set static**. Not **Add static**: that keeps the old header and sends a second one, and browsers enforce both policies:

   | Header | Value |
   | --- | --- |
   | `X-Frame-Options` | `SAMEORIGIN` |
   | `X-Content-Type-Options` | `nosniff` |
   | `Referrer-Policy` | `strict-origin-when-cross-origin` |
   | `Permissions-Policy` | `camera=(), microphone=(), geolocation=()` (WP-Optimize's saved pages lose the theme's copy) |
   | `Content-Security-Policy` | the policy below, on one line |

   ```text
   default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval' https://app.termly.io https://challenges.cloudflare.com https://www.google.com https://www.gstatic.com https://static.cloudflareinsights.com; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob: https://secure.gravatar.com https://s.w.org https://ps.w.org; font-src 'self' data:; worker-src 'self' blob:; connect-src 'self' blob: https://app.termly.io https://us.consent.api.termly.io https://static.cloudflareinsights.com https://cloudflareinsights.com; frame-src 'self' https://www.google.com https://challenges.cloudflare.com blob:; frame-ancestors 'self' https://russteicheira.net; object-src 'none'; base-uri 'self'; form-action 'self'
   ```

3. Deploy the rule, then check that the live header ends with `form-action 'self'`, and that the cookie banner, login page, and contact form work.

**Don't turn off the rule without a replacement.** The web server adds a policy of its own, so pages would send that one and the theme's. Browsers enforce both, and the theme's doesn't allow Termly (the cookie banner), Google, or Cloudflare Insights.

Also good to know:

- **WP-Optimize must not minify Prism.** Its minifier breaks `js/prism.js`, and code highlighting stops working. On the live site, `/js/prism.js` is excluded under WP-Optimize → Minify → JavaScript.
- Changes to the CSP in PHP have no effect on live HTML pages. Change the Cloudflare rule instead.
- The theme's own policy is what dev and other installs get. It uses `frame-ancestors 'self'`, so the Customizer preview can load, and allows `https://secure.gravatar.com` for comment avatars. To change it or send none (`''`), use the `rt_content_security_policy` filter.
- `object-src 'none'` turns off the inline PDF preview in WordPress's File block, and `form-action 'self'` blocks forms that post to another site.

**If the spam check is on,** the Cloudflare policy needs the provider's addresses too, and the rule must cover `/wp-login.php` if login protection is on:

- Turnstile: `script-src https://challenges.cloudflare.com; frame-src https://challenges.cloudflare.com`
- reCAPTCHA: `script-src https://www.google.com https://www.gstatic.com; frame-src https://www.google.com https://recaptcha.google.com`

</details>

<details>
<summary><strong>Cloudflare IP ranges</strong></summary>

Rate limits and webmention limits count by address, with a whole IPv6 /64 network as one visitor. Site Guard's `site_guard_client_ip()` finds that address and trusts the `CF-Connecting-IP` header only when `REMOTE_ADDR` belongs to Cloudflare. The ranges are in `site_guard_cloudflare_ranges()` (`inc/site-guard/form-guard.php`).

**These ranges change occasionally.** If rate limiting stops working correctly (all submissions appearing to come from one IP), the ranges may be stale. Verify the current list at:

- <https://www.cloudflare.com/ips-v4>
- <https://www.cloudflare.com/ips-v6>

Then either update Site Guard (in every theme) or override the list here with the `site_guard_cloudflare_ranges` filter.

</details>

## Development

Edit the PHP, CSS, and JavaScript files directly; nothing needs compiling.

<details>
<summary><strong>File layout</strong></summary>

```text
wp-cs-theme/
├── style.css                  ← Required WP theme header
├── screenshot.png             ← WP admin theme thumbnail (1200×900)
├── functions.php              ← Setup, enqueue, CPTs, taxonomies, AJAX, helpers
├── package.json               ← Lists Prism so GitHub can track it (nothing to install or build)
├── package-lock.json          ← Exact Prism version, for the same purpose
├── composer.json              ← Lists Site Guard so GitHub can track it (nothing to install or build)
├── composer.lock              ← Exact Site Guard version, for the same purpose
├── theme.json                 ← Block editor color/font palette
├── front-page.php             ← Homepage (all sections)
├── index.php                  ← Blog archive / fallback archive
├── single.php                 ← Single blog post
├── single-project.php         ← Single project page
├── page.php                   ← Static page template
├── archive-project.php        ← Project archive
├── taxonomy-skill.php         ← Skill pages (posts + projects)
├── tag.php                    ← Tag pages: same layout as skill pages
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
├── patterns/                  ← Ready-made editor layouts (raise the theme version after changing these: WordPress caches them by version)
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
    ├── site-guard/            ← Site Guard: hardening + spam protection, identical in every theme (don't edit here)
    └── fallback-nav.php       ← Hardcoded nav if no WP menu assigned
```

</details>

<details>
<summary><strong>Responsive breakpoints</strong></summary>

| Breakpoint | Behavior |
| --- | --- |
| > 1024px | Full desktop layout |
| ≤ 1024px | Hamburger nav activates; expertise grid → 2 col, footer adjusts |
| ≥ 960px | Floating reading-time indicator on single posts (≥ 1360px on posts without a sidebar) |
| ≤ 900px | About/Contact stack to 1 col, blog sidebar hides; single post switches from two-column (body + sidebar) to stacked |
| ≤ 640px | All grids → 1 col; back-to-top button anchored to visual viewport |
| ≤ 420px | Related posts, blog sidebar widgets, and the 404 search box tighten further |

</details>

### Conventions

- **Compatibility:** code must run on PHP 7.4. By convention, the theme also avoids arrow functions and `??=`.
- **Naming:** functions and hooks start with `rt_`. The text domain is `russteicheira`.
- **Version:** set it in `style.css` only; the code reads it from there.
- **Colors:** use the custom properties at the top of `css/main.css`. For small text on light backgrounds, use `--gold-text`, `--teal-text`, and `--gray-text`. On dark sections, use `--gold`, `--teal-lt`, and `--gray`.
- **Series order:** `rt_apply_series_order()` in `functions.php` handles it for both the posts and the admin page. The order is saved as `_rt_series_order` term meta.
- **Site Guard:** the folder is identical in every theme that uses it. Change it in its own repository, then copy it here. To add a form, follow "Adding a form" in its README.

### Updating Site Guard

[Site Guard](https://github.com/rteicheira/wp-site-guard) is bundled in `inc/site-guard/`, so the theme works without installing anything. `composer.json` and `composer.lock` only tell GitHub which version that is.

1. Copy the new version into `inc/site-guard/`, and change the version number in `inc/site-guard/README.md`.
2. In `composer.json`, change the version in all three places: `version`, the download `url`, and `require`. The release tag must already be on GitHub.
3. Update `composer.lock` by running this in the theme folder:

   ```bash
   docker run --rm -u "$(id -u):$(id -g)" -e COMPOSER_HOME=/tmp/composer -v "$PWD":/app composer:2 composer update --no-install
   ```

### Updating Prism

Code highlighting uses [Prism](https://github.com/PrismJS/prism) 1.30.0. The theme serves its own copy: `js/prism.js` and `css/prism.css`. `package.json` only tells GitHub which version that is, so Dependabot (`.github/dependabot.yml`) can check for new versions each month.

**A Dependabot pull request changes only the version number, not the files visitors get.** Before merging one:

1. Open the address on line 2 of `js/prism.js`. It selects the same theme, languages, and plugins.
2. Download the new JS and CSS, and replace `js/prism.js` and `css/prism.css`.
3. Check that the version on line 1 of `js/prism.js` matches `package.json`, and look at a post with a code block.
4. Commit the files to the same pull request.

## Limitations

There are a few known limitations:

1. The title structure is geared around one first name and one last name. Additional names should work just fine, but it might look off.
2. I did not program anything around WooCommerce.
3. Currently no way to easily change color overlays (like the grid in the hero section).
4. I am sure I am missing others that I can't think of.

## How this theme was built

To be completely transparent: this theme was *developed with the assistance of Claude*. If AI-generated code isn't your thing, this might not be the project for you.

While I highly respect and support developers who write everything from scratch, I had a highly specific vision in mind for this theme that I couldn't find anywhere else. Additionally, I wanted a hands-on project to level up my AI-assisted workflows, something that is increasingly relevant for my professional work. While I use AI for my daily analytics and scripting on the job, I hadn't yet built a project of this scale completely from the ground up.

Over the weeks, I've poured countless hours into this theme—tweaking components and constantly steering Claude to get it to do exactly what I wanted (Skynet isn't taking over just yet, trust me). Interestingly, for a tool designed to maximize efficiency, it introduced a massive amount of technical debt; I spent a day and a half solely troubleshooting and squashing bugs.

Thank you for checking it out! If you decide to use it, I'd love to hear your feedback.

~Russ

## License

Theme licensed under [GNU General Public License v3](LICENSE). Site Guard is licensed under GNU General Public License v3. Prism is under the MIT License.

Developed by [Russ Teicheira](https://russteicheira.net).
