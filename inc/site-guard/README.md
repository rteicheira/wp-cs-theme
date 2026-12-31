# Site Guard

Hardening and spam protection for a classic WordPress theme. Drop the folder into a theme, add two lines to `functions.php`, and it covers XML-RPC, pingbacks, usernames, security headers, and spam protection for every public form. No plugin, no settings to fill in before it works.

- Version 1.1.0
- License: GNU General Public License v3
- Requires WordPress 6.2+ and PHP 7.4+

## Install

1. Copy this folder to `inc/site-guard/` in your theme. **Don't edit the files.** Every site using Site Guard runs identical files; site differences go in the settings below and in filters.
2. In `functions.php`:

   ```php
   require_once get_template_directory() . '/inc/site-guard/site-guard.php';
   add_theme_support( 'site-guard', array(
   	'blog'     => false, // true: category/tag/date archives and post feeds
   	'comments' => false, // true: visitors can comment
   ) );
   ```

3. Hide the honeypot field with your theme's CSS. It must be off screen, not `display: none`, because some bots skip hidden fields:

   ```css
   .site-guard-hp { position: absolute !important; left: -9999px !important; width: 1px; height: 1px; overflow: hidden; }
   ```

4. Style the spam check box on your forms (optional): `.site-guard-captcha`, `__widget`, `__msg` (error text), `__note` (reCAPTCHA v3 attribution). Hide Google's floating badge with `.grecaptcha-badge { visibility: hidden; }`; the note replaces it, as Google allows.

### Settings

| Key | Default | What it does |
|---|---|---|
| `blog` | `false` | `false`: category, tag and date archives return 404, post feeds redirect home, and no feed links are printed. |
| `comments` | `false` | `false`: comments are closed everywhere (`comments-off.php`). `true`: the comment form is guarded (below). |
| `registration` | `false` | `false`: "Anyone can register" is always off. |
| `legacy_option` | `''` | Name of a spam-protection option saved by an older copy of these files under another prefix. It's copied once so the keys don't need re-entering. |

**Site search** is a setting, not code: **Settings → Reading → Site search** (on by default). When it's off, search results return 404 and search forms print nothing. A site with search on needs a `search.php` template.

## What it does

### On every site (`hardening.php`)

- **XML-RPC is off.** `xmlrpc.php` answers 403 and has no methods, so bots can't use it to guess passwords around the login check.
  - **Using Jetpack?** Check **Settings → Site Guard → Let Jetpack connect to this site**. Only Jetpack's own methods are opened, and password sign-in there stays off. It has no effect while Jetpack isn't active. This also covers other plugins that use Jetpack's connection.
- **Pingbacks and trackbacks are off, both ways.** None are received (`wp-trackback.php` refuses them) and none are sent when you publish. Enclosures and update services are left alone. Webmentions (REST API) are a separate feature a theme can add.
- **Application passwords are off.** They let apps sign in with a separate password that skips the login check.
- **Usernames stay private:**
  - the REST user list is only available when logged in
  - author archives and `?author=1` return 404 (the canonical redirect can't reveal `/author/<username>/`)
  - oEmbed data has no author
  - comments by registered users don't have the username in their CSS class
  - there's no users sitemap
  - the login page says "username, email address, or password is incorrect" without saying which
  - the "Lost your password?" form shows the same "Check your email" page whether or not the account exists
- **Security headers** on front-end pages: X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy, HSTS on HTTPS, and no `X-Powered-By`. The WordPress version isn't printed in the page.

### Spam protection (`form-guard.php`, `spam-protection.php`)

- **Always on:**
  - a honeypot field
  - a signed timestamp, which never expires, so forms keep working on cached pages
  - 5 submissions per visitor per 10 minutes, per form
  - a link check: more than 2 links flags a message as possible spam, but it's still delivered
  - page passwords: 10 attempts per 10 minutes
  - password reset: 5 per hour
  - each limit's clock starts at the first submission; for IPv6, a whole /64 network counts as one visitor
  - registration off (unless the theme allows it)
- **Optional:** **Settings → Site Guard** adds Cloudflare Turnstile (recommended) or Google reCAPTCHA v3/v2.
  - If the check can't run on a contact form, the message is still delivered, flagged "unverified".
  - The login page refuses a missing token. Only a provider outage lets a login through, so an outage can't lock you out.
  - **Locked out?** Add `define( 'SITE_GUARD_SPAM_PROTECTION_OFF', true );` to `wp-config.php`.
- **With Wordfence active,** log in, password reset, registration and page passwords are left to Wordfence. Your forms and comments stay protected.
- **Comments** (when the site has them):
  - the same honeypot, timestamp and limit (5 per visitor per 10 minutes)
  - the captcha refuses a comment sent without completing the check; only a provider outage lets one through, held for moderation
  - no Website field, and a submission that sends a website URL is refused (people can't fill a field the form doesn't have)
  - plain text only: HTML is stripped on save and on display, and typed web addresses aren't turned into links
  - a logged-out comment containing a web address waits for approval
  - logged-in users and other comment types (pingbacks, webmentions) are never checked

### Comments off (`comments-off.php`, when `'comments' => false`)

- closed on all content, with new content defaulting to closed
- nothing existing is displayed
- REST comment routes removed for visitors (logged-in users keep them for the block editor's Notes)
- comment feeds redirect home
- Recent Comments widget removed
- Comments and Settings → Discussion screens hidden; their direct URLs redirect to the Dashboard

Saved WordPress settings aren't changed, so switching themes restores them.

## Adding a form

Every public form must use the guard:

```php
// In the form:
echo site_guard_form_fields( 'my-form' );        // timestamp + honeypot
echo site_guard_captcha_field_html( 'contact' ); // just before the submit button

// In the handler, first:
$guard = site_guard_form_check( 'my-form', array( 'text' => $message ) );
if ( 'ok' !== $guard['status'] ) {
	// Refuse: 'honeypot', 'expired', 'too_fast', 'busy' (429) or 'spam'.
}
// Deliver, marking $guard['flags'] ('unverified', 'links') as possible spam. Then:
site_guard_form_record( 'my-form' );
```

**A form sent with JavaScript** (AJAX) prints `site_guard_captcha_field_html( 'contact', array( 'ajax' => true ) )`, and its script does this:

```js
var captcha = window.SiteGuardCaptcha ? SiteGuardCaptcha.token( form ) : Promise.resolve();
captcha.then( send, function ( err ) { /* err.siteGuardCaptcha: show err.message */ } );
// After each send:
if ( window.SiteGuardCaptcha ) SiteGuardCaptcha.reset( form );
```

## Filters

| Filter | Default | Use |
|---|---|---|
| `site_guard_config` | the theme's settings | Change settings from a child theme or plugin. |
| `site_guard_content_security_policy` | `''` | A Content-Security-Policy header to send. `site_guard_captcha_csp_sources()` lists the origins Turnstile/reCAPTCHA need. |
| `site_guard_hsts` | `max-age=31536000; includeSubDomains` | The HSTS value on HTTPS; `''` sends none. With `includeSubDomains`, every subdomain must serve HTTPS. |
| `site_guard_search_post_types` | `null` (WordPress default) | An array of post types search covers. |
| `site_guard_trust_cloudflare_ip` | whether the request comes from a Cloudflare address | Use the `CF-Connecting-IP` visitor address for rate limits. Detection is automatic. |
| `site_guard_cloudflare_ranges` | Cloudflare's published ranges | Keep current from https://www.cloudflare.com/ips/. |
| `site_guard_max_links` | `2` | Links allowed before a message is flagged. |
| `site_guard_defer_to_wordfence` | whether Wordfence is active | Return `false` to keep Site Guard's log-in checks with Wordfence. |
| `site_guard_captcha_hostname` | the site's host | Hostname a captcha token must come from. |

## Files

```text
site-guard.php        loader and settings
hardening.php         XML-RPC, pingbacks, usernames, unwanted pages, search switch, security headers
form-guard.php        honeypot, timestamp, rate limits, visitor IP, comments, page passwords, reset, sign-ups
spam-protection.php   Settings → Site Guard: Turnstile / reCAPTCHA
comments-off.php      comments closed everywhere ('comments' => false)
js/spam-protection.js the captcha on the page
languages/            site-guard.pot (text domain: site-guard)
```
