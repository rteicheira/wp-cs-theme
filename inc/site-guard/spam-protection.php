<?php
/**
 * Site Guard: spam protection for the theme's forms, the login page, and
 * comments (when the site has them).
 * WP Admin → Settings → Site Guard
 *
 * Providers: Cloudflare Turnstile, or Google reCAPTCHA (v3 invisible / v2
 * checkbox). Off until enabled with keys for the chosen provider; when off,
 * nothing is printed or loaded. The provider's script only loads on pages
 * with a protected form, and (except reCAPTCHA v2) not until the visitor
 * starts filling it in.
 *
 * Front end: site_guard_captcha_field_html() prints a .site-guard-captcha box
 * inside the form; js/spam-protection.js fills its hidden
 * site_guard_captcha_token field before the form is sent.
 * Server: site_guard_captcha_verify() checks the token with the provider.
 *
 * Emergency switch: define( 'SITE_GUARD_SPAM_PROTECTION_OFF', true ); in
 * wp-config.php turns every check off (e.g. if broken keys block logging in).
 */

defined( 'ABSPATH' ) || exit;

const SITE_GUARD_CAPTCHA_OPTION = 'site_guard_spam_protection';


// ── SETTINGS ──────────────────────────────────────────────────
function site_guard_captcha_settings() {
	$saved = get_option( SITE_GUARD_CAPTCHA_OPTION, false );
	if ( false === $saved ) {
		$saved = site_guard_captcha_migrate();
	}
	$saved = is_array( $saved ) ? $saved : array();
	// Login protection was added later: settings saved before then keep the
	// login unchecked until it's switched on here, so an update can't
	// suddenly put a check in front of the login.
	if ( $saved && ! isset( $saved['protect_login'] ) ) {
		$saved['protect_login'] = false;
	}
	return wp_parse_args(
		$saved,
		array(
			'enabled'          => false,
			'provider'         => 'turnstile',
			'protect_contact'  => true,
			'protect_login'    => true,
			'protect_comments' => true,
			'ts_site_key'      => '',
			'ts_secret_key'    => '',
			'rc_version'       => 'v3',
			'rc_site_key'      => '',
			'rc_secret_key'    => '',
			'rc_threshold'     => 0.5,
		)
	);
}

/**
 * First run after moving to Site Guard: copy the settings an older copy of
 * these files saved under the theme's own name ('legacy_option' in
 * site-guard.php), so the keys don't have to be entered again. The old
 * option is left in place.
 *
 * @return array The copied settings, or an empty array.
 */
function site_guard_captcha_migrate() {
	$legacy = (string) site_guard_config( 'legacy_option' );
	$old    = '' !== $legacy ? get_option( $legacy, false ) : false;
	if ( ! is_array( $old ) ) {
		return array();
	}
	add_option( SITE_GUARD_CAPTCHA_OPTION, $old, '', false );
	return $old;
}

/**
 * Enabled with both keys for the chosen provider (and not switched off in
 * wp-config.php).
 */
function site_guard_captcha_active() {
	if ( defined( 'SITE_GUARD_SPAM_PROTECTION_OFF' ) && SITE_GUARD_SPAM_PROTECTION_OFF ) {
		return false;
	}
	$s      = site_guard_captcha_settings();
	$prefix = 'turnstile' === $s['provider'] ? 'ts_' : 'rc_';
	return $s['enabled'] && '' !== $s[ $prefix . 'site_key' ] && '' !== $s[ $prefix . 'secret_key' ];
}

/**
 * Whether Wordfence is active and Site Guard should leave log-in security to it.
 *
 * Wordfence covers log in, password reset, and registration (brute-force
 * limits, its own captcha, 2FA), so Site Guard's own checks for those step
 * aside instead of doubling up. It doesn't protect the theme's forms or
 * comments the way Site Guard does, so those checks always stay on. Active
 * (not just installed) counts: an installed-but-inactive plugin protects
 * nothing.
 *
 * Override: add_filter( 'site_guard_defer_to_wordfence', '__return_false' );
 * keeps Site Guard's log-in checks even with Wordfence active.
 */
function site_guard_defer_to_wordfence() {
	$active = defined( 'WORDFENCE_VERSION' ) || class_exists( 'wordfence', false );
	return (bool) apply_filters( 'site_guard_defer_to_wordfence', $active );
}

/**
 * Whether a form is protected right now.
 *
 * @param string $form 'contact', 'login', or 'comment'.
 */
function site_guard_captcha_protects( $form ) {
	if ( ! site_guard_captcha_active() ) {
		return false;
	}
	// Log in / reset / registration / page passwords: Wordfence's job when it's active.
	if ( 'login' === $form && site_guard_defer_to_wordfence() ) {
		return false;
	}
	if ( 'comment' === $form && ! site_guard_config( 'comments' ) ) {
		return false;
	}
	$keys = array(
		'contact' => 'protect_contact',
		'login'   => 'protect_login',
		'comment' => 'protect_comments',
	);
	$s    = site_guard_captcha_settings();
	return isset( $keys[ $form ] ) && (bool) $s[ $keys[ $form ] ];
}

/**
 * Origins the provider's script and iframe load from, for a
 * Content-Security-Policy (see 'site_guard_content_security_policy').
 *
 * @return array{script: string[], frame: string[]}
 */
function site_guard_captcha_csp_sources() {
	if ( ! site_guard_captcha_active() ) {
		return array(
			'script' => array(),
			'frame'  => array(),
		);
	}
	$s = site_guard_captcha_settings();
	if ( 'turnstile' === $s['provider'] ) {
		return array(
			'script' => array( 'https://challenges.cloudflare.com' ),
			'frame'  => array( 'https://challenges.cloudflare.com' ),
		);
	}
	return array(
		'script' => array( 'https://www.google.com', 'https://www.gstatic.com' ),
		'frame'  => array( 'https://www.google.com', 'https://recaptcha.google.com' ),
	);
}

function site_guard_captcha_sanitize( $input ) {
	$current = site_guard_captcha_settings();
	$input   = is_array( $input ) ? $input : array();

	$text = function ( $key ) use ( $input ) {
		return isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? trim( sanitize_text_field( $input[ $key ] ) ) : '';
	};
	// A blank secret field means "keep the saved one" — it's never echoed back.
	$secret = function ( $key, $clear_key ) use ( $input, $current, $text ) {
		$value = $text( $key );
		return ( '' === $value && empty( $input[ $clear_key ] ) ) ? $current[ $key ] : $value;
	};

	return array(
		'enabled'          => ! empty( $input['enabled'] ),
		'provider'         => ( isset( $input['provider'] ) && 'recaptcha' === $input['provider'] ) ? 'recaptcha' : 'turnstile',
		'protect_contact'  => ! empty( $input['protect_contact'] ),
		'protect_login'    => ! empty( $input['protect_login'] ),
		// Not on the screen without comments: keep what was saved.
		'protect_comments' => site_guard_config( 'comments' ) ? ! empty( $input['protect_comments'] ) : (bool) $current['protect_comments'],
		'ts_site_key'      => $text( 'ts_site_key' ),
		'ts_secret_key'    => $secret( 'ts_secret_key', 'ts_clear_secret' ),
		'rc_version'       => ( isset( $input['rc_version'] ) && 'v2' === $input['rc_version'] ) ? 'v2' : 'v3',
		'rc_site_key'      => $text( 'rc_site_key' ),
		'rc_secret_key'    => $secret( 'rc_secret_key', 'rc_clear_secret' ),
		'rc_threshold'     => isset( $input['rc_threshold'] ) && is_scalar( $input['rc_threshold'] ) ? min( 0.9, max( 0.1, round( (float) $input['rc_threshold'], 1 ) ) ) : 0.5,
	);
}

function site_guard_captcha_register_settings() {
	register_setting(
		'site_guard_spam_protection',
		SITE_GUARD_CAPTCHA_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'site_guard_captcha_sanitize',
			'show_in_rest'      => false,
		)
	);
	// On the same screen; read by site_guard_jetpack_allowed() in hardening.php.
	register_setting(
		'site_guard_spam_protection',
		'site_guard_jetpack',
		array(
			'type'              => 'string',
			'default'           => '0',
			'sanitize_callback' => 'site_guard_sanitize_jetpack_setting',
			'show_in_rest'      => false,
		)
	);
}
add_action( 'admin_init', 'site_guard_captcha_register_settings' );

function site_guard_sanitize_jetpack_setting( $value ) {
	return empty( $value ) ? '0' : '1';
}


// ── ADMIN SCREEN ──────────────────────────────────────────────
function site_guard_captcha_admin_menu() {
	add_options_page(
		__( 'Site Guard', 'site-guard' ),
		__( 'Site Guard', 'site-guard' ),
		'manage_options',
		'site-guard-spam-protection',
		'site_guard_captcha_render_settings'
	);
}
add_action( 'admin_menu', 'site_guard_captcha_admin_menu' );

/**
 * Password field for a secret key: never pre-filled, with a "remove" box.
 */
function site_guard_captcha_secret_field( $s, $key, $clear_key, $id ) {
	$name = SITE_GUARD_CAPTCHA_OPTION;
	?>
	<input type="password" id="<?php echo esc_attr( $id ); ?>" class="regular-text code" name="<?php echo esc_attr( $name . '[' . $key . ']' ); ?>" value="" autocomplete="new-password"
		placeholder="<?php echo $s[ $key ] ? esc_attr__( 'Saved — leave blank to keep it', 'site-guard' ) : ''; ?>">
	<?php if ( $s[ $key ] ) : ?>
		<p><label><input type="checkbox" name="<?php echo esc_attr( $name . '[' . $clear_key . ']' ); ?>" value="1"> <?php esc_html_e( 'Remove the saved secret key', 'site-guard' ); ?></label></p>
	<?php endif; ?>
	<p class="description"><?php esc_html_e( 'Kept private: it\'s never shown again after saving.', 'site-guard' ); ?></p>
	<?php
}

function site_guard_captcha_render_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s        = site_guard_captcha_settings();
	$name     = SITE_GUARD_CAPTCHA_OPTION;
	$domain   = wp_parse_url( home_url(), PHP_URL_HOST );
	$comments = site_guard_config( 'comments' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Site Guard', 'site-guard' ); ?></h1>
		<p>
			<?php
			echo esc_html(
				$comments
					? __( 'Checks that the contact forms, the login page, and comments are used by a person, not a bot. Choose Cloudflare Turnstile or Google reCAPTCHA; each keeps its own keys, so you can switch back and forth.', 'site-guard' )
					: __( 'Checks that the contact forms and the login page are used by a person, not a bot. Choose Cloudflare Turnstile or Google reCAPTCHA; each keeps its own keys, so you can switch back and forth.', 'site-guard' )
			);
			?>
		</p>

		<?php if ( defined( 'SITE_GUARD_SPAM_PROTECTION_OFF' ) && SITE_GUARD_SPAM_PROTECTION_OFF ) : ?>
			<div class="notice notice-warning inline"><p><?php esc_html_e( 'Spam protection is switched off in wp-config.php (SITE_GUARD_SPAM_PROTECTION_OFF), so these settings have no effect until that line is removed.', 'site-guard' ); ?></p></div>
		<?php elseif ( $s['enabled'] && ! site_guard_captcha_active() ) : ?>
			<div class="notice notice-warning inline"><p><?php esc_html_e( 'Spam protection is turned on but isn\'t running yet — add both the site key and the secret key for the provider you chose.', 'site-guard' ); ?></p></div>
		<?php endif; ?>

		<form method="post" action="options.php">
			<?php settings_fields( 'site_guard_spam_protection' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Status', 'site-guard' ); ?></th>
					<td>
						<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[enabled]" value="1" <?php checked( $s['enabled'] ); ?>> <?php esc_html_e( 'Turn on spam protection', 'site-guard' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Protect', 'site-guard' ); ?></th>
					<td>
						<fieldset>
							<legend class="screen-reader-text"><?php esc_html_e( 'Forms to protect', 'site-guard' ); ?></legend>
							<?php if ( $comments ) : ?>
								<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[protect_comments]" value="1" <?php checked( $s['protect_comments'] ); ?>> <?php esc_html_e( 'Comment boxes', 'site-guard' ); ?></label><br>
							<?php endif; ?>
							<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[protect_contact]" value="1" <?php checked( $s['protect_contact'] ); ?>> <?php esc_html_e( 'Contact forms', 'site-guard' ); ?></label><br>
							<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[protect_login]" value="1" <?php checked( $s['protect_login'] ); ?>> <?php esc_html_e( 'Log in, password reset, and registration', 'site-guard' ); ?></label>
							<p class="description">
								<?php
								echo esc_html(
									$comments
										? __( 'Logged-in users are never checked on comments. Password-protected pages use the log in setting.', 'site-guard' )
										: __( 'Password-protected pages use the log in setting.', 'site-guard' )
								);
								?>
							</p>
							<?php if ( site_guard_defer_to_wordfence() ) : ?>
								<div class="notice notice-info inline"><p>
									<?php
									echo esc_html(
										$comments
											? __( 'Wordfence is active, so it handles log in, password reset, registration, and password-protected pages. The log in setting above is ignored while Wordfence is active. Contact forms and comments are still protected here.', 'site-guard' )
											: __( 'Wordfence is active, so it handles log in, password reset, registration, and password-protected pages. The log in setting above is ignored while Wordfence is active. Contact forms are still protected here.', 'site-guard' )
									);
									?>
								</p></div>
							<?php endif; ?>
						</fieldset>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Provider', 'site-guard' ); ?></th>
					<td>
						<fieldset>
							<legend class="screen-reader-text"><?php esc_html_e( 'Provider', 'site-guard' ); ?></legend>
							<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[provider]" value="turnstile" <?php checked( $s['provider'], 'turnstile' ); ?>> <strong><?php esc_html_e( 'Cloudflare Turnstile (recommended)', 'site-guard' ); ?></strong></label>
							<p class="description"><?php esc_html_e( 'Usually invisible; no image puzzles. Doesn\'t use visitor data for advertising.', 'site-guard' ); ?></p>
							<br>
							<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[provider]" value="recaptcha" <?php checked( $s['provider'], 'recaptcha' ); ?>> <strong><?php esc_html_e( 'Google reCAPTCHA', 'site-guard' ); ?></strong></label>
							<p class="description"><?php esc_html_e( 'v3 is invisible and score-based; v2 shows an "I\'m not a robot" checkbox.', 'site-guard' ); ?></p>
						</fieldset>
					</td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Cloudflare Turnstile', 'site-guard' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="site-guard-ts-site"><?php esc_html_e( 'Site key', 'site-guard' ); ?></label></th>
					<td><input type="text" id="site-guard-ts-site" class="regular-text code" name="<?php echo esc_attr( $name ); ?>[ts_site_key]" value="<?php echo esc_attr( $s['ts_site_key'] ); ?>" autocomplete="off"></td>
				</tr>
				<tr>
					<th scope="row"><label for="site-guard-ts-secret"><?php esc_html_e( 'Secret key', 'site-guard' ); ?></label></th>
					<td><?php site_guard_captcha_secret_field( $s, 'ts_secret_key', 'ts_clear_secret', 'site-guard-ts-secret' ); ?></td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Google reCAPTCHA', 'site-guard' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Type', 'site-guard' ); ?></th>
					<td>
						<fieldset>
							<legend class="screen-reader-text"><?php esc_html_e( 'reCAPTCHA type', 'site-guard' ); ?></legend>
							<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[rc_version]" value="v3" <?php checked( $s['rc_version'], 'v3' ); ?>> <?php esc_html_e( 'v3 — invisible (recommended)', 'site-guard' ); ?></label><br>
							<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[rc_version]" value="v2" <?php checked( $s['rc_version'], 'v2' ); ?>> <?php esc_html_e( 'v2 — "I\'m not a robot" checkbox', 'site-guard' ); ?></label>
							<p class="description"><?php esc_html_e( 'Your keys must be created for the same type you choose here.', 'site-guard' ); ?></p>
						</fieldset>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="site-guard-rc-site"><?php esc_html_e( 'Site key', 'site-guard' ); ?></label></th>
					<td><input type="text" id="site-guard-rc-site" class="regular-text code" name="<?php echo esc_attr( $name ); ?>[rc_site_key]" value="<?php echo esc_attr( $s['rc_site_key'] ); ?>" autocomplete="off"></td>
				</tr>
				<tr>
					<th scope="row"><label for="site-guard-rc-secret"><?php esc_html_e( 'Secret key', 'site-guard' ); ?></label></th>
					<td><?php site_guard_captcha_secret_field( $s, 'rc_secret_key', 'rc_clear_secret', 'site-guard-rc-secret' ); ?></td>
				</tr>
				<tr>
					<th scope="row"><label for="site-guard-rc-threshold"><?php esc_html_e( 'Strictness (v3 only)', 'site-guard' ); ?></label></th>
					<td>
						<input type="number" id="site-guard-rc-threshold" name="<?php echo esc_attr( $name ); ?>[rc_threshold]" value="<?php echo esc_attr( $s['rc_threshold'] ); ?>" min="0.1" max="0.9" step="0.1" class="small-text">
						<p class="description"><?php esc_html_e( 'Google scores each submission from 0.0 (likely a bot) to 1.0 (likely a person). Submissions below this score are blocked. 0.5 is a good default; lower it if real people are being blocked.', 'site-guard' ); ?></p>
					</td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Jetpack', 'site-guard' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Connection', 'site-guard' ); ?></th>
					<td>
						<input type="hidden" name="site_guard_jetpack" value="0">
						<label><input type="checkbox" name="site_guard_jetpack" value="1" <?php checked( '1', (string) get_option( 'site_guard_jetpack', '0' ) ); ?>> <?php esc_html_e( 'Let Jetpack connect to this site', 'site-guard' ); ?></label>
						<p class="description"><?php esc_html_e( 'Jetpack needs xmlrpc.php, which Site Guard blocks. This opens it for Jetpack only: signing in there with a username and password stays off. It has no effect while Jetpack isn\'t active.', 'site-guard' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>

		<h2><?php esc_html_e( 'Getting Turnstile keys', 'site-guard' ); ?></h2>
		<ol>
			<li>
				<?php
				printf(
					/* translators: %s: link to the Cloudflare Turnstile dashboard */
					esc_html__( 'In the %s, choose Add widget.', 'site-guard' ),
					'<a href="https://dash.cloudflare.com/?to=/:account/turnstile" target="_blank" rel="noopener">' . esc_html__( 'Cloudflare Turnstile dashboard', 'site-guard' ) . '</a>'
				);
				?>
			</li>
			<?php /* translators: %s: this site's domain */ ?>
			<li><?php printf( esc_html__( 'Add the hostname %s.', 'site-guard' ), '<code>' . esc_html( $domain ) . '</code>' ); ?></li>
			<li><?php esc_html_e( 'Choose the Managed widget mode. It stays hidden for almost everyone and only asks for a click when a visitor looks suspicious.', 'site-guard' ); ?></li>
			<li><?php esc_html_e( 'Copy the site key and secret key into the Turnstile fields above and save.', 'site-guard' ); ?></li>
		</ol>

		<h2><?php esc_html_e( 'Getting reCAPTCHA keys', 'site-guard' ); ?></h2>
		<ol>
			<li>
				<?php
				printf(
					/* translators: %s: link to the Google reCAPTCHA admin console */
					esc_html__( 'Sign in to the %s with a Google account.', 'site-guard' ),
					'<a href="https://www.google.com/recaptcha/admin/create" target="_blank" rel="noopener">' . esc_html__( 'Google reCAPTCHA admin console', 'site-guard' ) . '</a>'
				);
				?>
			</li>
			<li><?php esc_html_e( 'Choose the same type you picked above (score-based v3, or v2 "I\'m not a robot" checkbox).', 'site-guard' ); ?></li>
			<?php /* translators: %s: this site's domain */ ?>
			<li><?php printf( esc_html__( 'Add the domain %s.', 'site-guard' ), '<code>' . esc_html( $domain ) . '</code>' ); ?></li>
			<li><?php esc_html_e( 'Copy the site key and secret key into the reCAPTCHA fields above and save.', 'site-guard' ); ?></li>
		</ol>

		<h2><?php esc_html_e( 'Before you turn it on', 'site-guard' ); ?></h2>
		<ul class="ul-disc">
			<li><?php esc_html_e( 'Test first: after saving, open your login page in a private window and make sure you can still log in.', 'site-guard' ); ?></li>
			<li>
				<?php
				printf(
					/* translators: %s: wp-config.php line */
					esc_html__( 'If you\'re ever locked out (for example, the keys were deleted at the provider), add %s to wp-config.php, log in, fix the settings here, then remove that line.', 'site-guard' ),
					'<code>define( \'SITE_GUARD_SPAM_PROTECTION_OFF\', true );</code>'
				);
				?>
			</li>
			<li><?php esc_html_e( 'Content Security Policy: if your host or a Cloudflare Transform Rule sets the CSP header, allow the provider there too. Turnstile needs https://challenges.cloudflare.com in script-src and frame-src. reCAPTCHA needs https://www.google.com and https://www.gstatic.com in script-src, and https://www.google.com and https://recaptcha.google.com in frame-src.', 'site-guard' ); ?></li>
			<li><?php esc_html_e( 'Privacy: both services receive visitor and device information. Mention the one you use in your Privacy Policy.', 'site-guard' ); ?></li>
		</ul>
	</div>
	<?php
}


// ── FRONT END ─────────────────────────────────────────────────
/**
 * Markup placed inside a protected form, just before its submit button:
 * the widget slot, the hidden token field, and (reCAPTCHA v3) the
 * attribution Google requires when its badge is hidden. Also enqueues the
 * script. Empty when the form isn't protected.
 *
 * A form submitted normally needs nothing else: the script gets a token, then
 * sends the form. A form sent with JavaScript passes array( 'ajax' => true )
 * and, before sending, waits for SiteGuardCaptcha.token( form ) (rejects with
 * err.siteGuardCaptcha when the visitor must finish the check first), then
 * calls SiteGuardCaptcha.reset( form ) after each send.
 *
 * @param string $form 'contact', 'login', or 'comment' (also the provider "action").
 * @param array  $args { @type bool $ajax The form is sent with JavaScript. }
 */
function site_guard_captcha_field_html( $form, $args = array() ) {
	if ( ! site_guard_captcha_protects( $form ) ) {
		return '';
	}
	$args = wp_parse_args( $args, array( 'ajax' => false ) );
	$s    = site_guard_captcha_settings();

	wp_enqueue_script(
		'site-guard-spam-protection',
		site_guard_url() . '/js/spam-protection.js',
		array(),
		site_guard_asset_version( 'js/spam-protection.js' ),
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);
	wp_localize_script(
		'site-guard-spam-protection',
		'SiteGuardCaptchaL10n',
		array(
			'incomplete' => __( 'Please complete the security check, then send again.', 'site-guard' ),
		)
	);

	if ( 'turnstile' === $s['provider'] ) {
		$mode = 'turnstile';
		$key  = $s['ts_site_key'];
	} else {
		$mode = 'recaptcha-' . $s['rc_version'];
		$key  = $s['rc_site_key'];
	}

	$html = sprintf(
		'<div class="site-guard-captcha" data-mode="%s" data-sitekey="%s" data-action="%s"%s>'
			. '<div class="site-guard-captcha__widget"></div>'
			. '<input type="hidden" name="site_guard_captcha_token" value="">'
			. '<p class="site-guard-captcha__msg" role="alert" hidden></p>',
		esc_attr( $mode ),
		esc_attr( $key ),
		esc_attr( $form ),
		$args['ajax'] ? ' data-ajax="1"' : ''
	);

	if ( 'recaptcha-v3' === $mode ) {
		$html .= '<p class="site-guard-captcha__note">' . sprintf(
			/* translators: 1: Google Privacy Policy link, 2: Google Terms of Service link */
			esc_html__( 'This form is protected by reCAPTCHA and the Google %1$s and %2$s apply.', 'site-guard' ),
			'<a href="https://policies.google.com/privacy" target="_blank" rel="noopener">' . esc_html__( 'Privacy Policy', 'site-guard' ) . '</a>',
			'<a href="https://policies.google.com/terms" target="_blank" rel="noopener">' . esc_html__( 'Terms of Service', 'site-guard' ) . '</a>'
		) . '</p>';
	}

	return $html . '</div>';
}

// Comment form: put the check just above the submit button (logged-out visitors only).
function site_guard_captcha_comment_field( $submit_field ) {
	if ( is_user_logged_in() ) {
		return $submit_field;
	}
	return site_guard_captcha_field_html( 'comment' ) . $submit_field;
}
add_filter( 'comment_form_submit_field', 'site_guard_captcha_comment_field' );

// Login, lost-password, and registration forms on wp-login.php.
function site_guard_captcha_login_field() {
	echo site_guard_captcha_field_html( 'login' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
}
add_action( 'login_form', 'site_guard_captcha_login_field' );
add_action( 'lostpassword_form', 'site_guard_captcha_login_field' );
add_action( 'register_form', 'site_guard_captcha_login_field' );

// wp-login.php doesn't load the theme stylesheet: a little layout for the widget there.
function site_guard_captcha_login_styles() {
	if ( ! site_guard_captcha_protects( 'login' ) ) {
		return;
	}
	wp_add_inline_style(
		'login',
		'.site-guard-captcha__widget:not(:empty){margin:0 0 16px}'
		. '#loginform .site-guard-captcha__widget iframe[title*="reCAPTCHA"]{transform:scale(.88);transform-origin:0 0}' // v2 checkbox is 304px; the login box is narrower.
		. '.site-guard-captcha__msg{margin:0 0 16px;color:#d63638}'
		. '.site-guard-captcha__note{margin:0 0 16px;font-size:12px;color:#50575e}'
		. '.grecaptcha-badge{visibility:hidden}'
	);
}
add_action( 'login_enqueue_scripts', 'site_guard_captcha_login_styles' );


// ── VERIFICATION ──────────────────────────────────────────────
/**
 * Token posted by js/spam-protection.js.
 */
function site_guard_captcha_posted_token() {
	// phpcs:ignore WordPress.Security.NonceVerification -- read inside handlers that do their own checks.
	$token = isset( $_POST['site_guard_captcha_token'] ) && is_string( $_POST['site_guard_captcha_token'] ) ? sanitize_text_field( wp_unslash( $_POST['site_guard_captcha_token'] ) ) : '';
	// Both providers' tokens are well under this; anything longer is junk.
	return strlen( $token ) > 4096 ? '' : $token;
}

/**
 * Verify a submission with the provider. Returns:
 *  - 'pass'       protection is off, or the provider confirmed a person.
 *  - 'fail'       invalid / expired / reused / low-score / wrong-site token: reject.
 *  - 'unverified' no token (the provider's script was blocked in the visitor's
 *                 browser) or the provider is unreachable: callers decide —
 *                 contact forms and comments let it through flagged so a real
 *                 message is never lost; the login only tolerates an
 *                 unreachable provider.
 *
 * @param string $token  Token from the form.
 * @param string $action 'contact', 'login', or 'comment' — must match the token's action.
 */
function site_guard_captcha_verify( $token, $action ) {
	if ( ! site_guard_captcha_active() ) {
		return 'pass';
	}
	if ( '' === $token ) {
		return 'unverified';
	}

	$s            = site_guard_captcha_settings();
	$is_turnstile = 'turnstile' === $s['provider'];
	$body         = array(
		'secret'   => $is_turnstile ? $s['ts_secret_key'] : $s['rc_secret_key'],
		'response' => $token,
	);
	if ( $is_turnstile ) {
		$body['remoteip'] = site_guard_client_ip();
	}

	$response = wp_remote_post(
		$is_turnstile
			? 'https://challenges.cloudflare.com/turnstile/v0/siteverify'
			: 'https://www.google.com/recaptcha/api/siteverify',
		array(
			'timeout' => 8,
			'body'    => $body,
		)
	);

	if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
		error_log( 'site guard spam protection: ' . $s['provider'] . ' unreachable, submission allowed through: ' . ( is_wp_error( $response ) ? $response->get_error_message() : wp_remote_retrieve_response_code( $response ) ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
		return 'unverified';
	}

	$result = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( ! is_array( $result ) ) {
		return 'unverified';
	}
	if ( empty( $result['success'] ) ) {
		// Cloudflare's own fault, not the visitor's.
		$codes = isset( $result['error-codes'] ) ? (array) $result['error-codes'] : array();
		if ( in_array( 'internal-error', $codes, true ) ) {
			error_log( 'site guard spam protection: turnstile internal-error, submission allowed through.' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			return 'unverified';
		}
		return 'fail';
	}

	// Token must have been issued on this site (matters if the provider's
	// own domain check is ever turned off for the key).
	$expected_host = apply_filters( 'site_guard_captcha_hostname', wp_parse_url( home_url(), PHP_URL_HOST ) );
	if ( ! empty( $result['hostname'] ) && $expected_host && strtolower( $result['hostname'] ) !== strtolower( $expected_host ) ) {
		return 'fail';
	}

	// A token minted for one form can't be replayed on another.
	if ( isset( $result['action'] ) && '' !== $result['action'] && $action !== $result['action'] ) {
		return 'fail';
	}

	if ( ! $is_turnstile && 'v3' === $s['rc_version'] ) {
		$score_ok  = isset( $result['score'] ) && (float) $result['score'] >= (float) $s['rc_threshold'];
		$action_ok = isset( $result['action'] ) && $action === $result['action'];
		return ( $score_ok && $action_ok ) ? 'pass' : 'fail';
	}
	return 'pass';
}

/**
 * Login-page check, stricter than the contact forms: a missing token is
 * refused (otherwise a bot could skip the check by leaving it out). Only an
 * unreachable provider lets a login through, so an outage can't lock you out.
 *
 * @return true|WP_Error
 */
function site_guard_captcha_check_login_request() {
	$token = site_guard_captcha_posted_token();
	if ( '' === $token ) {
		return new WP_Error( 'site_guard_captcha_missing', __( '<strong>Error:</strong> Please complete the security check, then try again.', 'site-guard' ) );
	}
	if ( 'fail' === site_guard_captcha_verify( $token, 'login' ) ) {
		return new WP_Error( 'site_guard_captcha_failed', __( '<strong>Error:</strong> The security check didn\'t pass. Please try again.', 'site-guard' ) );
	}
	return true;
}

/**
 * Only real form posts to wp-login.php are checked — not XML-RPC, REST
 * application passwords, or cookie logins, which also run 'authenticate'.
 */
function site_guard_captcha_is_login_post() {
	global $pagenow;
	return 'wp-login.php' === $pagenow && 'POST' === ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- compared to a literal.
}

function site_guard_captcha_check_login( $user ) {
	// phpcs:ignore WordPress.Security.NonceVerification -- core login form has no nonce.
	if ( ! site_guard_captcha_protects( 'login' ) || ! site_guard_captcha_is_login_post() || ! isset( $_POST['log'] ) ) {
		return $user;
	}
	$check = site_guard_captcha_check_login_request();
	return is_wp_error( $check ) ? $check : $user;
}
add_filter( 'authenticate', 'site_guard_captcha_check_login', 30 );

function site_guard_captcha_check_lost_password( $errors ) {
	if ( ! site_guard_captcha_protects( 'login' ) || ! site_guard_captcha_is_login_post() ) {
		return;
	}
	$check = site_guard_captcha_check_login_request();
	if ( is_wp_error( $check ) ) {
		$errors->add( $check->get_error_code(), $check->get_error_message() );
	}
}
add_action( 'lostpassword_post', 'site_guard_captcha_check_lost_password' );

function site_guard_captcha_check_registration( $errors ) {
	if ( ! site_guard_captcha_protects( 'login' ) || ! site_guard_captcha_is_login_post() ) {
		return $errors;
	}
	$check = site_guard_captcha_check_login_request();
	if ( is_wp_error( $check ) ) {
		$errors->add( $check->get_error_code(), $check->get_error_message() );
	}
	return $errors;
}
add_filter( 'registration_errors', 'site_guard_captcha_check_registration' );

/**
 * Hold a comment for moderation (the provider couldn't be reached).
 */
function site_guard_hold_comment( $approved ) {
	return ( 1 === $approved || '1' === $approved ) ? 0 : $approved;
}

/**
 * Check comments posted through wp-comments-post.php. A missing token or a
 * failed check is refused; only a provider outage lets a comment through,
 * held for moderation.
 */
function site_guard_captcha_check_comment( $commentdata ) {
	if ( ! did_action( 'pre_comment_on_post' ) || is_user_logged_in() || ! site_guard_captcha_protects( 'comment' ) ) {
		return $commentdata;
	}
	if ( ! site_guard_is_regular_comment( isset( $commentdata['comment_type'] ) ? $commentdata['comment_type'] : '' ) ) {
		return $commentdata;
	}

	// No token at all: the visitor's browser never ran the check. That's
	// what bots do — they post the form without running the provider's
	// script — so it's refused, like the login form (holding it for
	// moderation just fills the queue with spam). Visitors with JavaScript
	// off get a clear message.
	$token = site_guard_captcha_posted_token();
	if ( '' === $token ) {
		wp_die(
			esc_html__( 'Please complete the security check before posting your comment. If you don\'t see it, make sure JavaScript is turned on, then go back and try again.', 'site-guard' ),
			esc_html__( 'Comment not posted', 'site-guard' ),
			array(
				'response'  => 403,
				'back_link' => true,
			)
		);
	}

	$result = site_guard_captcha_verify( $token, 'comment' );

	if ( 'fail' === $result ) {
		wp_die(
			esc_html__( 'Your comment couldn\'t be verified as coming from a person. Please go back and try again.', 'site-guard' ),
			esc_html__( 'Comment not posted', 'site-guard' ),
			array(
				'response'  => 403,
				'back_link' => true,
			)
		);
	}

	// The provider couldn't be reached (outage): hold for moderation rather
	// than lose a real comment.
	if ( 'unverified' === $result ) {
		add_filter( 'pre_comment_approved', 'site_guard_hold_comment', 99 );
	}

	return $commentdata;
}
add_filter( 'preprocess_comment', 'site_guard_captcha_check_comment' );
