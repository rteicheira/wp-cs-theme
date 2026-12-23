<?php
defined( 'ABSPATH' ) || exit;
get_header();
?>

<?php while ( have_posts() ) : the_post(); ?>
<?php
	$_series_nav  = rt_series_nav();
	$_toc         = rt_get_toc();
	$_has_sidebar = $_series_nav || $_toc;
	$_read_time   = rt_reading_time();
?>

<article id="post-<?php the_ID(); ?>" <?php post_class( $_has_sidebar ? 'single-post has-sidebar' : 'single-post' ); ?>>

	<?php if ( $_read_time ) : ?>
	<div class="reading-time-float"><?php echo esc_html( $_read_time ); ?></div>
	<?php endif; ?>

	<header class="single-post__header">
		<a class="u-url" href="<?php echo esc_url( get_permalink() ); ?>" hidden></a>
		<div class="single-post__meta">
			<time class="dt-published" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( 'F j, Y' ) ); ?></time>
			<?php
			$cats = get_the_category();
			if ( $cats ) {
				echo ' &middot; ';
				foreach ( $cats as $i => $rt_cat ) {
					echo '<a href="' . esc_url( get_category_link( $rt_cat ) ) . '">' . esc_html( $rt_cat->name ) . '</a>';
					if ( $i < count( $cats ) - 1 ) echo ', ';
				}
			}
			echo ' &middot; <span class="p-author h-card">' . esc_html( get_the_author() ) . '</span>';
			?>
			<?php if ( $_read_time ) : ?>
			<span class="reading-time-inline"> &middot; <?php echo esc_html( $_read_time ); ?></span>
			<?php endif; ?>
		</div>
		<h1 class="single-post__title p-name"><?php echo esc_html( get_the_title() ); ?></h1>
		<?php
		$post_skills = get_the_terms( get_the_ID(), 'skill' );
		if ( $post_skills && ! is_wp_error( $post_skills ) ) : ?>
			<div class="single-post__skills">
				<?php foreach ( $post_skills as $ps ) :
					$ps_link = get_term_link( $ps );
				?>
					<?php if ( ! is_wp_error( $ps_link ) ) : ?>
						<a class="card-tag" href="<?php echo esc_url( $ps_link ); ?>"><?php echo esc_html( $ps->name ); ?></a>
					<?php else : ?>
						<span class="card-tag"><?php echo esc_html( $ps->name ); ?></span>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</header>

	<?php if ( $_has_sidebar ) : ?>
	<div class="single-post__layout">
	<?php endif; ?>

		<?php if ( has_post_thumbnail() ) : ?>
			<div class="single-post__thumb">
				<?php the_post_thumbnail( 'full', [ 'alt' => get_the_title() ] ); ?>
			</div>
		<?php endif; ?>

	<?php if ( $_has_sidebar ) : ?>
		<aside class="single-post__sidebar">
			<?php if ( $_series_nav ) echo $_series_nav; ?>
			<?php if ( $_toc ) echo $_toc; ?>
		</aside>

		<div class="single-post__body">
	<?php endif; ?>

		<div class="post-content e-content">
			<?php the_content(); ?>
		</div>

		<?php
		$tags = get_the_tags();
		if ( $tags ) : ?>
			<div class="post-tags">
				<?php foreach ( $tags as $rt_tag ) : ?>
					<a href="<?php echo esc_url( get_tag_link( $rt_tag ) ); ?>" class="post-tag">
						#<?php echo esc_html( $rt_tag->name ); ?>
					</a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

	<?php if ( $_has_sidebar ) : ?>
		</div><!-- .single-post__body -->

	</div><!-- .single-post__layout -->
	<?php endif; ?>

	<?php echo rt_related_posts(); ?>

	<nav class="post-navigation" aria-label="<?php esc_attr_e( 'Post navigation', 'russteicheira' ); ?>" style="margin-top:3rem; display:flex; justify-content:space-between; gap:1rem;">
		<div><?php previous_post_link( '%link', '← ' . __( 'Previous', 'russteicheira' ) ); ?></div>
		<div><?php next_post_link( '%link', __( 'Next', 'russteicheira' ) . ' →' ); ?></div>
	</nav>

	<?php
	if ( comments_open() || get_comments_number() ) {
		comments_template();
	}
	?>

</article>

<?php endwhile; ?>

<?php get_footer(); ?>
