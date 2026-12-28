<?php
/**
 * About section — content managed via WP Admin → Sections.
 *
 * Fields: Eyebrow, Heading, Body (HTML), Skills (comma-separated).
 * Example skills and capabilities show to editors only, until real ones are added.
 */

defined( 'ABSPATH' ) || exit;

$eyebrow = rt_section_opt( 'about', 'eyebrow', '// about me' );
$heading = rt_section_opt( 'about', 'heading', 'About Me' );

$portrait_id  = absint( rt_section_opt( 'about', 'portrait_id', 0 ) );
$portrait_url = $portrait_id ? wp_get_attachment_image_url( $portrait_id, 'large' ) : '';

$body_raw = rt_section_opt( 'about', 'body', '' );
$content  = $body_raw ? wpautop( $body_raw ) : '';

$skills_raw = rt_section_opt( 'about', 'skills', '' );
if ( $skills_raw ) {
	$skill_ids = array_filter( array_map( 'intval', explode( ',', $skills_raw ) ) );
	$skills    = array();
	foreach ( $skill_ids as $id ) {
		$term = get_term( $id, 'skill' );
		if ( $term && ! is_wp_error( $term ) ) {
			$skills[] = $term; // store full object so we can link
		}
	}
	// Alphabetical, whatever order they were added in.
	usort( $skills, function ( $a, $b ) {
		return strnatcasecmp( $a->name, $b->name );
	} );
} elseif ( rt_can_see_examples() ) {
	$skills = array( 'Network Security', 'Risk Assessment', 'PCI DSS', 'Cloud Security', 'Python', 'Automation', 'Compliance', 'Incident Response' );
} else {
	$skills = array();
}
$show_capabilities = rt_has_content( 'capability' );
?>

<section class="about" id="about">
	<div class="section-inner">
		<div class="about__grid<?php echo $show_capabilities ? '' : ' about__grid--solo'; ?>">

			<div class="about__text">
				<?php if ( $portrait_url ) : ?>
				<div class="about__portrait-wrap">
					<img class="about__portrait"
						src="<?php echo esc_url( $portrait_url ); ?>"
						alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>"
						width="148" height="148">
				</div>
				<?php endif; ?>

				<p class="section-eyebrow"><?php echo esc_html( $eyebrow ); ?></p>

				<h2 class="section-title"><?php echo esc_html( $heading ); ?></h2>

				<div class="gold-line" aria-hidden="true"></div>

				<div class="about__content">
					<?php echo wp_kses_post( $content ); ?>
				</div>

				<?php if ( ! empty( $skills ) ) : ?>
					<?php if ( ! $skills_raw ) rt_example_note( __( 'Sections → About', 'russteicheira' ) ); ?>
					<div class="about__badges" aria-label="<?php esc_attr_e( 'Skills', 'russteicheira' ); ?>">
						<?php foreach ( $skills as $skill ) :
							if ( $skill instanceof WP_Term ) :
								$skill_link = get_term_link( $skill );
							?>
								<?php if ( ! is_wp_error( $skill_link ) ) : ?>
									<a class="badge" href="<?php echo esc_url( $skill_link ); ?>"><?php echo esc_html( $skill->name ); ?></a>
								<?php else : ?>
									<span class="badge"><?php echo esc_html( $skill->name ); ?></span>
								<?php endif; ?>
							<?php else : ?>
								<span class="badge"><?php echo esc_html( $skill ); ?></span>
							<?php endif; ?>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>

			<?php if ( $show_capabilities ) : ?>
			<div class="about__highlight" aria-label="<?php esc_attr_e( 'Core capabilities', 'russteicheira' ); ?>">
				<?php
				$cap_query = new WP_Query( array(
					'post_type'      => 'capability',
					'post_status'    => 'publish',
					'posts_per_page' => 5,
					'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'ASC' ),
					'no_found_rows'  => true,
				) );

				if ( $cap_query->have_posts() ) :
					while ( $cap_query->have_posts() ) :
						$cap_query->the_post();
						$icon = get_post_meta( get_the_ID(), '_capability_icon', true );
						$icon = $icon ? $icon : '📄';
						?>
						<div class="highlight-item">
							<div class="highlight-item__icon" aria-hidden="true"><?php echo esc_html( $icon ); ?></div>
							<div class="highlight-item__text">
								<strong><?php echo esc_html( get_the_title() ); ?></strong>
								<span><?php echo esc_html( get_the_excerpt() ); ?></span>
							</div>
						</div>
					<?php endwhile;
					wp_reset_postdata();

				else :
					// Examples, for editors only (rt_has_content()), until capabilities are created in WP Admin
					rt_example_note( __( 'Capabilities', 'russteicheira' ) );
					$fallback = array(
						array( '🔐', 'Security Architecture',   'Designing and implementing security controls across enterprise environments.' ),
						array( '📋', 'Compliance & Governance',  'PCI DSS, HIPAA, and SOC 2 compliance program management and gap assessments.' ),
						array( '⚙️', 'Security Automation',      'Building automated workflows and tooling to accelerate detection and response.' ),
						array( '🌐', 'Network Security',         'Firewall management, segmentation strategy, and perimeter defense.' ),
					);
					foreach ( $fallback as $item ) : ?>
						<div class="highlight-item">
							<div class="highlight-item__icon" aria-hidden="true"><?php echo esc_html( $item[0] ); ?></div>
							<div class="highlight-item__text">
								<strong><?php echo esc_html( $item[1] ); ?></strong>
								<span><?php echo esc_html( $item[2] ); ?></span>
							</div>
						</div>
					<?php endforeach;
				endif;
				?>
			</div>
			<?php endif; ?>

		</div>
	</div>
</section>
