<?php
defined( 'ABSPATH' ) || exit;
get_header();
?>

<?php while ( have_posts() ) : the_post(); ?>

<article id="page-<?php the_ID(); ?>" <?php post_class( 'standard-page' ); ?>>

	<header class="page-hero">
		<div class="section-inner">
			<h1 class="page-hero__title"><?php echo esc_html( get_the_title() ); ?></h1>
			<div class="gold-line" aria-hidden="true"></div>
			<?php if ( has_excerpt() && ! post_password_required() ) : // The page's Excerpt box, as an introduction. ?>
				<p class="page-hero__intro"><?php echo esc_html( get_the_excerpt() ); ?></p>
			<?php endif; ?>
		</div>
	</header>

	<div class="section-inner standard-page__inner">

	<?php if ( has_post_thumbnail() ) : ?>
		<div class="single-post__thumb">
			<?php the_post_thumbnail( 'full', [ 'alt' => get_the_title() ] ); ?>
		</div>
	<?php endif; ?>

	<div class="post-content">
		<?php the_content(); ?>
	</div>

	</div><!-- .standard-page__inner -->

</article>

<?php endwhile; ?>

<?php get_footer(); ?>
