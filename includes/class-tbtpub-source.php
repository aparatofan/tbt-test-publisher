<?php
/** Source parsing. No shortcode is evaluated at publish time. */
defined( 'ABSPATH' ) || exit;

final class TBTPUB_Source {
	public const TYPES = array( 'tbt', 'qsm', 'multidecker', 'other' );

	public static function parse( string $type, string $value ): ?array {
		$value = trim( $value );
		if ( ! in_array( $type, self::TYPES, true ) || '' === $value || strlen( $value ) > 2048 ) {
			return null;
		}
		if ( 'multidecker' === $type || ( 'other' === $type && str_starts_with( $value, 'https://' ) ) ) {
			if ( ! self::valid_url( $value, 'multidecker' === $type ) ) {
				return null;
			}
			return array( 'url' => $value, 'shortcode' => '', 'tag' => '', 'slug' => '' );
		}
		// One shortcode only, no markup or nested attributes/shortcodes.
		if ( ! preg_match( '/^\[([a-zA-Z0-9_-]+)(?:\s+([^\[\]<>\r\n]*?))?\s*\/?\]$/D', $value, $match ) ) {
			return null;
		}
		$tag = $match[1];
		$args = trim( $match[2] ?? '' );
		$slug = '';
		if ( 'tbt' === $type ) {
			if ( 'tbt_test' !== $tag || ! preg_match( '/^test\s*=\s*(?:"([a-z0-9_-]+)"|\x27([a-z0-9_-]+)\x27|([a-z0-9_-]+))$/D', $args, $m ) ) {
				return null;
			}
			$slug = $m[1] ?: ( $m[2] ?: $m[3] );
			$value = '[tbt_test test="' . $slug . '"]';
		} elseif ( 'qsm' === $type ) {
			if ( ! in_array( $tag, array( 'qsm', 'mlw_quizmaster' ), true ) || ! preg_match( '/^quiz\s*=\s*(?:"([1-9][0-9]*)"|\x27([1-9][0-9]*)\x27|([1-9][0-9]*))$/D', $args, $m ) ) {
				return null;
			}
			$id = $m[1] ?: ( $m[2] ?: $m[3] );
			$value = '[' . $tag . ' quiz=' . $id . ']';
		} elseif ( in_array( $tag, array( 'tbt_test', 'qsm', 'mlw_quizmaster' ), true ) ) {
			// Known providers must use their own validation, also under Other.
			return null;
		}
		return array( 'url' => '', 'shortcode' => $value, 'tag' => $tag, 'slug' => $slug );
	}

	public static function valid_url( string $url, bool $multidecker = false ): bool {
		if ( preg_match( '/[\x00-\x20\x7f\\\\]/', $url ) || ! filter_var( $url, FILTER_VALIDATE_URL ) ) {
			return false;
		}
		$parts = parse_url( $url );
		if ( ! is_array( $parts ) || 'https' !== ( $parts['scheme'] ?? '' ) || empty( $parts['host'] ) ||
			isset( $parts['user'] ) || isset( $parts['pass'] ) || isset( $parts['port'] ) ) {
			return false;
		}
		$host = strtolower( $parts['host'] );
		return ! $multidecker || 'multidecker.com' === $host || str_ends_with( $host, '.multidecker.com' );
	}

	public static function validate( string $type, string $value ) {
		$source = self::parse( $type, $value );
		if ( null === $source ) {
			return new WP_Error( 'invalid_source', 'Enter a valid activity shortcode or HTTPS URL for the selected source.' );
		}
		if ( '' !== $source['tag'] && ! shortcode_exists( $source['tag'] ) ) {
			return new WP_Error( 'missing_provider', 'This shortcode provider is not active.' );
		}
		if ( 'tbt' === $type ) {
			$test = class_exists( 'TBTTM_DB' ) ? TBTTM_DB::get_test_by_slug( $source['slug'] ) : null;
			if ( ! $test || 'published' !== $test->status ) {
				return new WP_Error( 'missing_test', 'Select a published TBT Test Maker test.' );
			}
		}
		return $source;
	}
}
