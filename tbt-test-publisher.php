<?php
/**
 * Plugin Name: TBT Test Publisher
 * Description: Publish tests and quizzes to the TBT catalogue in one step.
 * Version: 0.2.1
 * Requires PHP: 8.0
 * Author: Mariusz Mirecki
 * Text Domain: tbt-test-publisher
 */
defined( 'ABSPATH' ) || exit;

define( 'TBTPUB_VERSION', '0.2.1' );
define( 'TBTPUB_DIR', plugin_dir_path( __FILE__ ) );
define( 'TBTPUB_URL', plugin_dir_url( __FILE__ ) );
define( 'TBTPUB_CATEGORY', 525 );
define( 'TBTPUB_CAP', 'manage_options' );

require_once TBTPUB_DIR . 'includes/class-tbtpub-source.php';
require_once TBTPUB_DIR . 'includes/class-tbtpub-posts.php';
require_once TBTPUB_DIR . 'includes/class-tbtpub-admin.php';
require_once TBTPUB_DIR . 'includes/class-tbtpub-launch.php';

TBTPUB_Admin::init();
TBTPUB_Launch::init();
