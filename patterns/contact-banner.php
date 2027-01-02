<?php
/**
 * Title: Contact banner
 * Slug: russteicheira/contact-banner
 * Categories: russteicheira
 * Description: A dark banner with a button to the contact form.
 */
defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"className":"is-style-rt-banner","layout":{"type":"default"}} -->
<div class="wp-block-group is-style-rt-banner"><!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Not sure what you need?', 'russteicheira' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'Describe the problem and I will let you know if I can help.', 'russteicheira' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/#contact' ) ); ?>"><?php esc_html_e( 'Contact me', 'russteicheira' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->
