<?php
/** Minimal activity page: retain WP/theme hooks and the normal content filters. */
defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="tbtpub-player" class="tbtpub-player">
	<?php while ( have_posts() ) : the_post(); ?>
		<?php $source = TBTPUB_Launch::source( get_post() ); ?>
		<a class="tbtpub-back" href="<?php echo esc_url( home_url( '/learn-english/test-and-quizzes/' ) ); ?>">← Tests and Quizzes</a>
		<?php if ( ! $source || ! $source['tag'] || ! shortcode_exists( $source['tag'] ) ) : ?>
			<p role="status">This activity is currently unavailable.</p>
		<?php else : ?>
			<?php the_content(); ?>
		<?php endif; ?>
	<?php endwhile; ?>
</main>
<?php get_footer(); ?>
