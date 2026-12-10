<?php
/** Keep the catalogue permalink so existing access gates run first. */
defined( 'ABSPATH' ) || exit;

final class TBTPUB_Launch {
	public static function init(): void {
		add_action( 'template_redirect', array( self::class, 'redirect' ), 99 );
		add_filter( 'template_include', array( self::class, 'template' ), 99 );
		add_action( 'wp_enqueue_scripts', array( self::class, 'assets' ) );
	}

	private static function entry(): ?WP_Post {
		if ( ! is_singular( 'post' ) || is_preview() || is_feed() || is_embed() || is_trackback() ) {
			return null;
		}
		$post = get_queried_object();
		if ( ! TBTPUB_Posts::is_entry( $post ) || 'publish' !== $post->post_status || post_password_required( $post ) ) {
			return null;
		}
		// TBT Access runs its own locked screen before us. Fail closed if its
		// access decision ever differs or it cannot be evaluated.
		if ( function_exists( 'tbt_access_enforcing' ) && tbt_access_enforcing() ) {
			try {
				if ( ! function_exists( 'tbt_access_is_locked_for_viewer' ) || tbt_access_is_locked_for_viewer( $post->ID ) ) {
					return null;
				}
			} catch ( Throwable $e ) {
				return null;
			}
		}
		return $post;
	}

	public static function source( WP_Post $post ): ?array {
		$type = get_post_meta( $post->ID, TBTPUB_Posts::SOURCE, true );
		$url = get_post_meta( $post->ID, TBTPUB_Posts::URL, true );
		return is_string( $type ) && is_string( $url ) ? TBTPUB_Source::parse( $type, $url ?: $post->post_content ) : null;
	}

	public static function redirect(): void {
		$post = self::entry();
		if ( ! $post ) {
			return;
		}
		// No shared-cache redirects or player pages across viewers.
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		do_action( 'litespeed_control_set_nocache', 'TBT Test Publisher player' );
		nocache_headers();
		$source = self::source( $post );
		if ( ! $source ) {
			return;
		}
		if ( '' !== $source['url'] ) {
			// External destinations are explicit admin-authored HTTPS links,
			// never supplied by a visitor's query string.
			if ( $source['url'] !== get_permalink( $post ) && wp_redirect( $source['url'], 302, 'TBT Test Publisher' ) ) {
				exit;
			}
		}
		if ( 'tbt_test' === $source['tag'] && class_exists( 'TBTTM_Urls' ) && shortcode_exists( 'tbt_test' ) ) {
			$url = TBTTM_Urls::test_url( $source['slug'] );
			if ( $url && $url !== get_permalink( $post ) && wp_safe_redirect( $url, 302, 'TBT Test Publisher' ) ) {
				exit;
			}
		}
	}

	public static function template( string $template ): string {
		return self::entry() ? TBTPUB_DIR . 'templates/player.php' : $template;
	}

	public static function assets(): void {
		if ( self::entry() ) {
			wp_enqueue_style( 'tbtpub-player', TBTPUB_URL . 'assets/css/player.css', array(), TBTPUB_VERSION );
		}
	}
}
