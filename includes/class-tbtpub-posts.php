<?php
/** The catalogue uses normal posts, scoped to entries created by Publisher. */
defined( 'ABSPATH' ) || exit;

final class TBTPUB_Posts {
	public const SOURCE = '_tbtpub_source';
	public const URL = '_tbtpub_url';

	public static function is_entry( $post ): bool {
		return $post instanceof WP_Post && 'post' === $post->post_type &&
			has_category( TBTPUB_CATEGORY, $post ) &&
			in_array( get_post_meta( $post->ID, self::SOURCE, true ), TBTPUB_Source::TYPES, true );
	}

	public static function save( array $input ) {
		if ( ! current_user_can( TBTPUB_CAP ) || ! current_user_can( 'publish_posts' ) || ! current_user_can( 'upload_files' ) ) {
			return new WP_Error( 'forbidden', 'You do not have permission to publish tests.' );
		}
		$id = absint( $input['id'] ?? 0 );
		$post = $id ? get_post( $id ) : null;
		if ( $id && ( ! self::is_entry( $post ) || ! current_user_can( 'edit_post', $id ) || 'publish' !== $post->post_status ) ) {
			return new WP_Error( 'invalid_post', 'This is not an editable Test Publisher entry.' );
		}
		if ( ! term_exists( TBTPUB_CATEGORY, 'category' ) ) {
			return new WP_Error( 'category_missing', 'The Tests and Quizzes category (525) does not exist.' );
		}
		$title = sanitize_text_field( $input['title'] ?? '' );
		$excerpt = sanitize_textarea_field( $input['excerpt'] ?? '' );
		$thumbnail = absint( $input['image'] ?? 0 );
		$type = sanitize_key( $input['source'] ?? '' );
		if ( '' === $title || ! $thumbnail || ! wp_attachment_is_image( $thumbnail ) || ! wp_get_attachment_image_src( $thumbnail, 'thumbnail' ) ) {
			return new WP_Error( 'required_fields', 'Enter a title and select a valid image from the Media Library.' );
		}
		$source = TBTPUB_Source::validate( $type, $input['value'] ?? '' );
		if ( is_wp_error( $source ) ) {
			return $source;
		}
		// TBT classification belongs to Test Maker; other sources have local metadata.
		$area = $input['area'] ?? '';
		$level = $input['level'] ?? '';
		$tags = sanitize_text_field( $input['tags'] ?? '' );
		if ( 'tbt' === $type ) {
			$test = TBTTM_DB::get_test_by_slug( $source['slug'] );
			$area = $test->area ?? '';
			$level = $test->level ?? '';
			$tags = $test->tags ?? '';
		}
		$area = in_array( $area, array( 'grammar', 'vocabulary', 'functions' ), true ) ? $area : '';
		$level = in_array( $level, array( 'A1', 'A2', 'B1', 'B2', 'C1', 'C2' ), true ) ? $level : '';
		$tags = mb_substr( $tags, 0, 1000 );
		$data = array(
			'post_type' => 'post',
			'post_title' => $title,
			'post_excerpt' => $excerpt,
			'post_content' => $source['shortcode'],
			'comment_status' => 'closed',
			'ping_status' => 'closed',
			'meta_input' => array( self::SOURCE => $type, self::URL => $source['url'], '_tbtpub_area' => $area, '_tbtpub_level' => $level, '_tbtpub_tags' => $tags ),
		);
		if ( $id ) {
			$data['ID'] = $id;
			// Preserve categories, status and permalink when editing.
			$data['post_status'] = 'publish';
			$old_image = get_post_thumbnail_id( $id );
			if ( $old_image !== $thumbnail ) {
				set_post_thumbnail( $id, $thumbnail );
			}
			if ( (int) get_post_thumbnail_id( $id ) !== $thumbnail ) {
				return new WP_Error( 'image_failed', 'The featured image could not be saved.' );
			}
			$result = wp_update_post( wp_slash( $data ), true );
			if ( is_wp_error( $result ) ) {
				$old_image ? set_post_thumbnail( $id, $old_image ) : delete_post_thumbnail( $id );
				return $result;
			}
		} else {
			$data['post_status'] = 'draft';
			$data['post_category'] = array( TBTPUB_CATEGORY );
			$id = wp_insert_post( wp_slash( $data ), true );
			if ( is_wp_error( $id ) ) {
				return $id;
			}
			set_post_thumbnail( $id, $thumbnail );
			if ( (int) get_post_thumbnail_id( $id ) !== $thumbnail || ! self::is_entry( get_post( $id ) ) ) {
				wp_delete_post( $id, true );
				return new WP_Error( 'create_failed', 'The test entry could not be saved.' );
			}
			$result = wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ), true );
			if ( is_wp_error( $result ) || 'publish' !== get_post_status( $id ) ) {
				wp_delete_post( $id, true );
				return new WP_Error( 'publish_failed', 'The test could not be published.' );
			}
		}
		update_user_meta( get_current_user_id(), 'tbtpub_last_source', $type );
		return $id;
	}
}
