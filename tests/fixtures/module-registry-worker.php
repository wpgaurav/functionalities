<?php
/**
 * Isolated WordPress bootstrap shim for lazy-loading assertions.
 *
 * @package FunctionalitiesTests
 */

define( 'ABSPATH', dirname( __DIR__, 2 ) . '/' );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'WP_CONTENT_DIR', sys_get_temp_dir() . '/functionalities-registry-worker' );

$enabled = isset( $argv[1] ) ? $argv[1] : 'none';
$mode    = isset( $argv[2] ) ? $argv[2] : 'frontend';
$hooks   = array();

// WordPress 6.7+ reports a doing-it-wrong notice for any translation requested
// before `after_setup_theme`. Record the phase each `__()` call happens in so
// the suite can assert the plugin translates nothing that early.
$translation_phase = 'load';
$early_translations = array();
if ( ! defined( 'DAY_IN_SECONDS' ) ) { define( 'DAY_IN_SECONDS', 86400 ); }

function plugin_dir_path( $file ) {
	return dirname( $file ) . '/';
}

function plugin_dir_url() {
	return 'https://example.test/wp-content/plugins/functionalities/';
}

function add_action( $hook, $callback ) {
	global $hooks;
	$hooks[ $hook ][] = $callback;
}

function add_filter( $hook, $callback ) {
	add_action( $hook, $callback );
}

function do_action() {}
function register_activation_hook() {}
function register_deactivation_hook() {}
function plugin_basename( $file ) { return basename( $file ); }
function is_admin() {
	global $mode;
	return 'admin' === $mode;
}
function apply_filters( $hook, $value, ...$args ) {
	global $mode;
	if ( 'filter-contract' === $mode && 'functionalities_assumption_detection_enabled' === $hook ) {
		$detector = static function ( $enabled, $key ) {
			return $enabled && 'detect_debug_exposure' !== $key;
		};
		return $detector( $value, ...$args );
	}
	if ( 'master-enable' === $mode && 'functionalities_module_enabled' === $hook && 'misc' === ( $args[0] ?? '' ) ) {
		return true;
	}
	return $value;
}
function __( $text ) {
	global $translation_phase, $early_translations;
	if ( 'load' === $translation_phase || 'plugins_loaded' === $translation_phase ) {
		$early_translations[] = $translation_phase . ': ' . $text;
	}
	return $text;
}
function wp_get_scheduled_event() { return false; }
function wp_clear_scheduled_hook() {}
function wp_schedule_event() {}
function did_action( $hook ) {
	return 'init' === $hook ? 1 : 0;
}
function get_bloginfo() { return 'Test Site'; }
function delete_transient() {}
function update_option( $name, $value, $autoload = null ) { return true; }
function wp_mkdir_p() { return false; }
function wp_get_attachment_image_url() { return false; }
function add_rewrite_rule() {}

function get_option( $option, $default = false ) {
	global $enabled, $mode;
	if ( 'current-version' === $mode && 'functionalities_version' === $option ) {
		return FUNCTIONALITIES_VERSION;
	}
	if ( 'current-version' === $mode && 'functionalities_data_key' === $option ) {
		return 'existingprivatekey123';
	}
	$target = 'functionalities_' . str_replace( '-', '_', $enabled );
	if ( 'master-enable' === $mode && $target === $option ) {
		return array( 'enabled' => false, 'disable_block_widgets' => true );
	}
	return $option === $target ? array( 'enabled' => true ) : $default;
}

require dirname( __DIR__, 2 ) . '/functionalities.php';

$translation_phase = 'plugins_loaded';
foreach ( $hooks['plugins_loaded'] as $callback ) {
	call_user_func( $callback );
}
$translation_phase = 'init';
foreach ( $hooks['init'] as $callback ) {
	call_user_func( $callback );
}

$features = array();
$storage  = array();
foreach ( get_included_files() as $file ) {
	if ( false !== strpos( $file, '/includes/features/' ) ) {
		$features[] = basename( $file );
	}
	if ( false !== strpos( $file, '/includes/storage/' ) ) {
		$storage[] = basename( $file );
	}
}
sort( $features );

echo json_encode(
	array(
		'features'           => $features,
		'storage'            => $storage,
		'hooks'              => array_keys( $hooks ),
		'early_translations' => $early_translations,
		'detector_contract'  => apply_filters( 'functionalities_assumption_detection_enabled', true, 'detect_schema_collision' ),
	)
);
