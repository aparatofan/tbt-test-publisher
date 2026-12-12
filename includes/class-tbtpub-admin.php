<?php
/** Administrator-only publishing screen. */
defined( 'ABSPATH' ) || exit;

final class TBTPUB_Admin {
	private const SLUG = 'tbt-test-publisher';
	private static $hook = '';

	public static function init(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ), 20 );
		add_filter( 'tbt_hub_items', array( self::class, 'hub_item' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
		add_action( 'wp_ajax_tbtpub_save', array( self::class, 'save' ) );
	}

	public static function menu(): void {
		$parent = defined( 'TBT_HUB_SLUG' ) ? TBT_HUB_SLUG : 'tools.php';
		self::$hook = add_submenu_page( $parent, 'TBT Test Publisher', 'Test Publisher', TBTPUB_CAP, self::SLUG, array( self::class, 'render' ) );
	}

	public static function hub_item( array $items ): array {
		$items[] = array( 'slug' => self::SLUG, 'title' => 'TBT Test Publisher', 'description' => 'Publish a test or quiz to the catalogue in one step.', 'capability' => TBTPUB_CAP );
		return $items;
	}

	public static function assets( string $hook ): void {
		if ( self::$hook !== $hook ) {
			return;
		}
		// Hub registers the shared styles on front-end pages only; register
		// its own canonical handles here on this admin screen as well.
		if ( function_exists( 'tbt_hub_register_shared_styles' ) && ! wp_style_is( 'tbt-tokens', 'registered' ) ) {
			tbt_hub_register_shared_styles();
		}
		$deps = wp_style_is( 'tbt-tokens', 'registered' ) ? array( 'tbt-tokens' ) : array();
		wp_enqueue_style( 'tbtpub-admin', TBTPUB_URL . 'assets/css/admin.css', $deps, TBTPUB_VERSION );
		wp_enqueue_media();
		wp_enqueue_script( 'tbtpub-admin', TBTPUB_URL . 'assets/js/admin.js', array( 'media-editor' ), TBTPUB_VERSION, true );
		wp_localize_script( 'tbtpub-admin', 'TBTPUB_ADMIN', array( 'ajax' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'tbtpub_save' ) ) );
	}

	public static function save(): void {
		if ( ! current_user_can( TBTPUB_CAP ) || ! check_ajax_referer( 'tbtpub_save', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => 'Your session has expired or you do not have permission.' ), 403 );
		}
		$input = array();
		foreach ( array( 'id', 'title', 'excerpt', 'image', 'source', 'value', 'area', 'level', 'tags' ) as $key ) {
			$input[ $key ] = isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : '';
		}
		$id = TBTPUB_Posts::save( $input );
		if ( is_wp_error( $id ) ) {
			wp_send_json_error( array( 'message' => $id->get_error_message() ), 'forbidden' === $id->get_error_code() ? 403 : 400 );
		}
		wp_send_json_success( array(
			'id' => $id,
			'editUrl' => self::url( $id ),
			'viewUrl' => get_permalink( $id ),
			'newUrl' => self::url(),
		) );
	}

	private static function url( int $id = 0 ): string {
		$args = array( 'page' => self::SLUG );
		if ( $id ) {
			$args['tbtpub_edit'] = $id;
		}
		return add_query_arg( $args, admin_url( defined( 'TBT_HUB_SLUG' ) ? 'admin.php' : 'tools.php' ) );
	}

	public static function render(): void {
		if ( ! current_user_can( TBTPUB_CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to publish tests.', 'tbt-test-publisher' ) );
		}
		$id = isset( $_GET['tbtpub_edit'] ) && is_scalar( $_GET['tbtpub_edit'] ) ? absint( $_GET['tbtpub_edit'] ) : 0;
		$post = $id ? get_post( $id ) : null;
		if ( $id && ( ! TBTPUB_Posts::is_entry( $post ) || ! current_user_can( 'edit_post', $id ) || 'publish' !== $post->post_status ) ) {
			wp_die( esc_html__( 'This entry cannot be edited in Test Publisher.', 'tbt-test-publisher' ) );
		}
		$source = $post ? get_post_meta( $id, TBTPUB_Posts::SOURCE, true ) : get_user_meta( get_current_user_id(), 'tbtpub_last_source', true );
		$source = in_array( $source, TBTPUB_Source::TYPES, true ) ? $source : 'tbt';
		$value = $post ? ( get_post_meta( $id, TBTPUB_Posts::URL, true ) ?: $post->post_content ) : '';
		$image = $post ? (int) get_post_thumbnail_id( $id ) : 0;
		$image_url = $image ? wp_get_attachment_image_url( $image, 'medium_large' ) : '';
		$entries = get_posts( array(
			'post_type' => 'post', 'post_status' => 'publish', 'category' => TBTPUB_CATEGORY,
			'meta_key' => TBTPUB_Posts::SOURCE, 'numberposts' => 100,
		) );
		$labels = array( 'tbt' => 'TBT Test Maker', 'qsm' => 'QSM', 'multidecker' => 'Multidecker', 'other' => 'Other source' );
		?>
		<div class="wrap tbtpub">
			<div class="tbtpub-hero">
				<div class="tbtpub-kicker">TBT HUB</div>
				<h1>Test Publisher</h1>
				<p>Publish a new test or quiz in one simple step.</p>
			</div>
			<?php if ( ! term_exists( TBTPUB_CATEGORY, 'category' ) ) : ?>
				<div class="notice notice-error"><p>Category 525 is missing. Publishing is disabled until it is restored.</p></div>
			<?php endif; ?>
			<div class="tbtpub-layout">
				<form method="post" id="tbtpub-form" class="tbtpub-panel">
					<h2><?php echo $post ? 'Edit published test' : 'New test'; ?></h2>
					<input type="hidden" name="id" value="<?php echo esc_attr( $id ); ?>">
					<label class="tbtpub-label" for="tbtpub-title">Test title</label>
					<input id="tbtpub-title" name="title" type="text" required value="<?php echo esc_attr( $post ? $post->post_title : '' ); ?>" placeholder="Enter the test title">
					<div class="tbtpub-label" id="tbtpub-image-label">Featured image</div>
					<div class="tbtpub-image-row">
						<div class="tbtpub-thumbnail">
							<img id="tbtpub-thumbnail" alt="" src="<?php echo esc_url( $image_url ?: '' ); ?>" <?php echo $image_url ? '' : 'hidden'; ?>>
							<span class="dashicons dashicons-format-image" <?php echo $image_url ? 'hidden' : ''; ?>></span>
						</div>
						<input type="hidden" name="image" id="tbtpub-image" value="<?php echo esc_attr( $image ); ?>">
						<button type="button" class="tbtpub-button tbtpub-secondary" id="tbtpub-select">Select image</button>
					</div>
					<label class="tbtpub-label" for="tbtpub-excerpt">Excerpt <span>(optional)</span></label>
					<textarea id="tbtpub-excerpt" name="excerpt" rows="3" placeholder="A short description of the test"><?php echo esc_textarea( $post ? $post->post_excerpt : '' ); ?></textarea>
					<fieldset class="tbtpub-sources">
						<legend class="tbtpub-label">Test source</legend>
						<?php foreach ( $labels as $key => $label ) : ?>
							<label><input type="radio" name="source" value="<?php echo esc_attr( $key ); ?>" <?php checked( $source, $key ); ?>> <?php echo esc_html( $label ); ?></label>
						<?php endforeach; ?>
					</fieldset>
					<label class="tbtpub-label" id="tbtpub-value-label" for="tbtpub-value">Test shortcode</label>
					<input type="text" id="tbtpub-value" name="value" required value="<?php echo esc_attr( $value ); ?>" aria-describedby="tbtpub-hint" autocomplete="off">
					<p class="tbtpub-hint" id="tbtpub-hint"></p>
					<div id="tbtpub-classification">
						<label class="tbtpub-label" for="tbtpub-area">Area</label>
						<select id="tbtpub-area" name="area">
							<option value="">Not classified</option>
							<?php foreach ( array( 'grammar' => 'Grammar', 'vocabulary' => 'Vocabulary', 'functions' => 'Functions' ) as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( get_post_meta( $id, '_tbtpub_area', true ), $key ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
						<label class="tbtpub-label" for="tbtpub-level">CEF level</label>
						<select id="tbtpub-level" name="level">
							<option value="">Not classified</option>
							<?php foreach ( array( 'A1', 'A2', 'B1', 'B2', 'C1', 'C2' ) as $level ) : ?>
								<option <?php selected( get_post_meta( $id, '_tbtpub_level', true ), $level ); ?>><?php echo esc_html( $level ); ?></option>
							<?php endforeach; ?>
						</select>
						<label class="tbtpub-label" for="tbtpub-tags">Tags (comma-separated)</label>
						<input type="text" id="tbtpub-tags" name="tags" maxlength="1000" value="<?php echo esc_attr( get_post_meta( $id, '_tbtpub_tags', true ) ); ?>" placeholder="articles, business English">
					</div>
					<p class="tbtpub-hint" id="tbtpub-inherited">Area, level and tags are inherited from Test Maker. Edit them in the Test Maker builder.</p>
					<div class="tbtpub-category"><span class="dashicons dashicons-yes-alt"></span> Category: <strong>Tests and Quizzes</strong><small>ID: 525</small></div>
					<button type="submit" class="tbtpub-button tbtpub-primary" id="tbtpub-submit" <?php disabled( ! term_exists( TBTPUB_CATEGORY, 'category' ) ); ?>><?php echo $post ? 'Save changes' : 'Publish test'; ?></button>
					<p id="tbtpub-feedback" class="tbtpub-feedback" role="status" aria-live="polite" hidden></p>
					<div id="tbtpub-links" class="tbtpub-links" hidden>
						<a id="tbtpub-view" target="_blank" rel="noopener">Open activity ↗</a>
						<a id="tbtpub-edit">Edit entry</a>
						<a id="tbtpub-new" href="<?php echo esc_url( self::url() ); ?>">Publish another</a>
					</div>
				</form>
				<aside class="tbtpub-preview">
					<div class="tbtpub-kicker">LIVE TILE PREVIEW</div>
					<div class="tbtpub-tile">
						<div class="tbtpub-tile-image">
							<img id="tbtpub-preview-image" alt="" src="<?php echo esc_url( $image_url ?: '' ); ?>" <?php echo $image_url ? '' : 'hidden'; ?>>
							<span class="dashicons dashicons-format-image" <?php echo $image_url ? 'hidden' : ''; ?>></span>
						</div>
						<div class="tbtpub-tile-body">
							<h2 id="tbtpub-preview-title"><?php echo esc_html( $post ? $post->post_title : 'Your test title' ); ?></h2>
							<p id="tbtpub-preview-excerpt"><?php echo esc_html( $post && $post->post_excerpt ? $post->post_excerpt : 'Your test excerpt will appear here.' ); ?></p>
							<div class="tbtpub-tile-action"><span id="tbtpub-preview-action">Start test</span><span aria-hidden="true">→</span></div>
						</div>
					</div>
					<p class="tbtpub-hint">The actual tile opens the activity directly. Its styling comes from the existing catalogue.</p>
				</aside>
			</div>
			<section class="tbtpub-panel tbtpub-library">
				<div class="tbtpub-library-heading"><h2>Published with Test Publisher</h2><a href="<?php echo esc_url( self::url() ); ?>">+ New test</a></div>
				<?php if ( ! $entries ) : ?><p>No tests published with this tool yet.</p><?php endif; ?>
				<?php foreach ( $entries as $entry ) : ?>
					<?php if ( ! TBTPUB_Posts::is_entry( $entry ) || ! current_user_can( 'edit_post', $entry->ID ) ) { continue; } ?>
					<div class="tbtpub-library-row"><strong><?php echo esc_html( $entry->post_title ); ?></strong><span><?php echo esc_html( $labels[ get_post_meta( $entry->ID, TBTPUB_Posts::SOURCE, true ) ] ); ?></span><a href="<?php echo esc_url( self::url( $entry->ID ) ); ?>">Edit</a><a href="<?php echo esc_url( get_permalink( $entry ) ); ?>" target="_blank" rel="noopener">Open ↗</a></div>
				<?php endforeach; ?>
				<?php if ( count( $entries ) === 100 ) : ?><p>Showing the 100 most recent entries. Older entries remain in WordPress Posts.</p><?php endif; ?>
			</section>
		</div>
		<?php
	}
}
