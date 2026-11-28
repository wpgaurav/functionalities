<?php
/**
 * Central module registry and lazy loader.
 *
 * @package Functionalities\Core
 */

namespace Functionalities\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Define modules once and load feature classes only when needed.
 */
class Module_Registry {

	/**
	 * Modules booted during this request.
	 *
	 * @var array
	 */
	private static $booted = array();

	/**
	 * Return all registered modules in dashboard order.
	 *
	 * Structural only: no translated strings. The registry runs at
	 * `plugins_loaded`, before `after_setup_theme`, so a `__()` call here
	 * would trigger just-in-time textdomain loading and WordPress 6.7's
	 * `_load_textdomain_just_in_time` notice. Labels live in
	 * {@see self::get_labels()} and are translated only when rendered.
	 *
	 * @return array
	 */
	public static function get_definitions(): array {
		return array(
			'content-tools'        => self::definition( 'dashicons-admin-page', 'Content_Tools' ),
			'link-health'          => self::definition( 'dashicons-admin-links', 'Link_Health', true ),
			'site-activity'        => self::definition( 'dashicons-list-view', 'Site_Activity', true ),
			'task-manager'         => self::definition( 'dashicons-yes-alt', 'Task_Manager', true ),
			'misc'                 => self::definition( 'dashicons-performance', 'Misc' ),
			'snippets'             => self::definition( 'dashicons-editor-code', 'Snippets' ),
			'link-management'      => self::definition( 'dashicons-admin-links', 'Link_Management' ),
			'redirect-manager'     => self::definition( 'dashicons-randomize', 'Redirect_Manager', true ),
			'block-cleanup'        => self::definition( 'dashicons-block-default', 'Block_Cleanup' ),
			'schema'               => self::definition( 'dashicons-networking', 'Schema' ),
			'content-regression'   => self::definition( 'dashicons-shield', 'Content_Regression' ),
			'assumption-detection' => self::definition( 'dashicons-visibility', 'Assumption_Detection' ),
			'login-security'       => self::definition( 'dashicons-lock', 'Login_Security' ),
			'meta'                 => self::definition( 'dashicons-media-text', 'Meta' ),
			'components'           => self::definition( 'dashicons-layout', 'Components' ),
			'fonts'                => self::definition( 'dashicons-editor-textcolor', 'Fonts' ),
			'editor-links'         => self::definition( 'dashicons-editor-unlink', 'Editor_Links' ),
			'svg-icons'            => self::definition( 'dashicons-flag', 'SVG_Icons', true ),
			'pwa'                  => self::definition( 'dashicons-smartphone', 'PWA' ),
		);
	}

	/**
	 * Return translated module labels keyed by slug.
	 *
	 * Call this only while rendering or responding to a request, never during
	 * `plugins_loaded`. Translating earlier than `after_setup_theme` trips
	 * WordPress's just-in-time textdomain notice.
	 *
	 * @since 1.7.1
	 * @return array<string, array{title: string, description: string}>
	 */
	public static function get_labels(): array {
		return array(
			'content-tools'        => array(
				'title'       => __( 'Content Tools', 'functionalities' ),
				'description' => __( 'Duplicate posts and pages into safe, editable drafts.', 'functionalities' ),
			),
			'link-health'          => array(
				'title'       => __( 'Link Health', 'functionalities' ),
				'description' => __( 'Find broken links with resumable, bounded scans.', 'functionalities' ),
			),
			'site-activity'        => array(
				'title'       => __( 'Site Activity', 'functionalities' ),
				'description' => __( 'Review a private, bounded history of site changes.', 'functionalities' ),
			),
			'task-manager'         => array(
				'title'       => __( 'Task Manager', 'functionalities' ),
				'description' => __( 'File-based project task management with JSON storage.', 'functionalities' ),
			),
			'misc'                 => array(
				'title'       => __( 'Performance & Cleanup', 'functionalities' ),
				'description' => __( 'Disable bloat, emojis, embeds, heartbeat, and more.', 'functionalities' ),
			),
			'snippets'             => array(
				'title'       => __( 'Header & Footer', 'functionalities' ),
				'description' => __( 'Add GA4, custom header and footer code.', 'functionalities' ),
			),
			'link-management'      => array(
				'title'       => __( 'Link Management', 'functionalities' ),
				'description' => __( 'Control nofollow, new tabs, and link behavior.', 'functionalities' ),
			),
			'redirect-manager'     => array(
				'title'       => __( 'Redirect Manager', 'functionalities' ),
				'description' => __( 'Create and manage 301/302 URL redirects.', 'functionalities' ),
			),
			'block-cleanup'        => array(
				'title'       => __( 'Block Cleanup', 'functionalities' ),
				'description' => __( 'Strip block classes from frontend output.', 'functionalities' ),
			),
			'schema'               => array(
				'title'       => __( 'Schema Settings', 'functionalities' ),
				'description' => __( 'Add microdata to key areas and content.', 'functionalities' ),
			),
			'content-regression'   => array(
				'title'       => __( 'Content Integrity', 'functionalities' ),
				'description' => __( 'Detect structural regressions when posts are updated.', 'functionalities' ),
			),
			'assumption-detection' => array(
				'title'       => __( 'Assumption Detection', 'functionalities' ),
				'description' => __( 'Notice when implicit site assumptions stop being true.', 'functionalities' ),
			),
			'login-security'       => array(
				'title'       => __( 'Login Security', 'functionalities' ),
				'description' => __( 'Limit login attempts, customize login page, block XML-RPC.', 'functionalities' ),
			),
			'meta'                 => array(
				'title'       => __( 'Meta & Copyright', 'functionalities' ),
				'description' => __( 'Copyright, Dublin Core, licensing, and SEO plugin integration.', 'functionalities' ),
			),
			'components'           => array(
				'title'       => __( 'Components', 'functionalities' ),
				'description' => __( 'Define reusable CSS components.', 'functionalities' ),
			),
			'fonts'                => array(
				'title'       => __( 'Fonts', 'functionalities' ),
				'description' => __( 'Register custom font families.', 'functionalities' ),
			),
			'editor-links'         => array(
				'title'       => __( 'Editor Link Suggestions', 'functionalities' ),
				'description' => __( 'Limit link suggestions to selected post types.', 'functionalities' ),
			),
			'svg-icons'            => array(
				'title'       => __( 'SVG Icons', 'functionalities' ),
				'description' => __( 'Upload custom SVG icons and insert them inline in the block editor.', 'functionalities' ),
			),
			'pwa'                  => array(
				'title'       => __( 'Progressive Web App', 'functionalities' ),
				'description' => __( 'Make your site installable and work offline.', 'functionalities' ),
			),
		);
	}

	/**
	 * Return one module's translated labels.
	 *
	 * @since 1.7.1
	 * @param string $slug Module slug.
	 * @return array{title: string, description: string}
	 */
	public static function get_label( string $slug ): array {
		$labels = self::get_labels();
		return isset( $labels[ $slug ] ) ? $labels[ $slug ] : array(
			'title'       => $slug,
			'description' => '',
		);
	}

	/**
	 * Return module metadata for the admin dashboard.
	 *
	 * @return array
	 */
	public static function get_admin_modules(): array {
		$modules = array();
		$labels  = self::get_labels();
		foreach ( self::get_definitions() as $slug => $definition ) {
			$modules[ $slug ] = array(
				'title'       => isset( $labels[ $slug ]['title'] ) ? $labels[ $slug ]['title'] : $slug,
				'description' => isset( $labels[ $slug ]['description'] ) ? $labels[ $slug ]['description'] : '',
				'icon'        => $definition['icon'],
				'custom_page' => $definition['custom_page'],
				'controller'  => $definition['controller'],
			);
		}
		return $modules;
	}

	/**
	 * Load every module required for the current request.
	 *
	 * @return void
	 */
	public static function boot(): void {
		foreach ( self::get_definitions() as $slug => $definition ) {
			if ( self::is_enabled( $slug ) || self::is_admin_context( $slug ) ) {
				self::boot_module( $slug );
			}
		}
	}

	/**
	 * Load and initialize one module.
	 *
	 * @param string $slug Module slug.
	 * @return bool
	 */
	public static function boot_module( string $slug ): bool {
		$definitions = self::get_definitions();
		if ( isset( self::$booted[ $slug ] ) || ! isset( $definitions[ $slug ] ) ) {
			return isset( self::$booted[ $slug ] );
		}

		$class = $definitions[ $slug ]['class'];
		if ( ! class_exists( $class ) || ! is_callable( array( $class, 'init' ) ) ) {
			return false;
		}

		self::$booted[ $slug ] = true;
		call_user_func( array( $class, 'init' ) );
		return true;
	}

	/**
	 * Check a module's stored and filtered enabled state without loading it.
	 *
	 * @param string $slug Module slug.
	 * @return bool
	 */
	public static function is_enabled( string $slug ): bool {
		$definitions = self::get_definitions();
		if ( ! isset( $definitions[ $slug ] ) ) {
			return false;
		}

		$options = (array) get_option( $definitions[ $slug ]['option'], array( 'enabled' => $definitions[ $slug ]['default_enabled'] ) );
		$enabled = ! empty( $options['enabled'] );
		// Only these legacy hooks control a whole module. Other similarly named
		// hooks have distinct contracts, such as Assumption Detection's two-arg
		// per-detector filter and Schema's site/article output switches.
		if ( '' !== $definitions[ $slug ]['enabled_filter'] ) {
			$enabled = (bool) apply_filters( $definitions[ $slug ]['enabled_filter'], $enabled );
		}

		return (bool) apply_filters( 'functionalities_module_enabled', $enabled, $slug, $options );
	}

	/**
	 * Return a module option name.
	 *
	 * @param string $slug Module slug.
	 * @return string
	 */
	public static function get_option_name( string $slug ): string {
		$definitions = self::get_definitions();
		return isset( $definitions[ $slug ] ) ? $definitions[ $slug ]['option'] : '';
	}

	/**
	 * React to settings updates that require feature-specific maintenance.
	 *
	 * @param string $option    Option name.
	 * @param mixed  $old_value Previous value.
	 * @param mixed  $value     New value.
	 * @return void
	 */
	public static function handle_option_update( string $option, $old_value, $value ): void {
		if ( 'functionalities_link_health' === $option ) {
			\Functionalities\Features\Link_Health::sync_schedule();
			return;
		}
		if ( 'functionalities_site_activity' === $option ) {
			\Functionalities\Features\Site_Activity::sync_schedule();
			return;
		}
		if ( 'functionalities_pwa' !== $option ) {
			return;
		}

		self::boot_module( 'pwa' );
		if ( is_callable( array( '\Functionalities\Features\PWA', 'on_option_update' ) ) ) {
			\Functionalities\Features\PWA::on_option_update( $old_value, $value );
		}
	}

	/**
	 * React when settings are saved for the first time.
	 *
	 * WordPress fires added_option instead of updated_option when an option did
	 * not previously exist, which is the normal fresh-install PWA path.
	 *
	 * @param string $option Option name.
	 * @param mixed  $value  New value.
	 * @return void
	 */
	public static function handle_option_add( string $option, $value ): void {
		self::handle_option_update( $option, null, $value );
	}

	/**
	 * Build one normalized definition.
	 *
	 * @param string $title       English title.
	 * @param string $description English description.
	 * @param string $icon        Dashicon class.
	 * @param string $class_name  Feature class basename.
	 * @param bool   $custom_page Whether the module has a custom admin page.
	 * @return array
	 */
	private static function definition( string $icon, string $class_name, bool $custom_page = false ): array {
		$slug = strtolower( str_replace( '_', '-', $class_name ) );
		return array(
			'icon'            => $icon,
			'class'           => '\\Functionalities\\Features\\' . $class_name,
			'option'          => 'functionalities_' . str_replace( '-', '_', $slug ),
			'autoload'        => 'svg-icons' === $slug ? false : null,
			'default_enabled' => false,
			'enabled_filter'  => in_array( $slug, array( 'components', 'fonts', 'svg-icons', 'pwa' ), true ) ? 'functionalities_' . str_replace( '-', '_', $slug ) . '_enabled' : '',
			'custom_page'     => $custom_page,
			'controller'      => $custom_page ? '\\Functionalities\\Admin\\' . $class_name . '_Controller' : '',
		);
	}

	/**
	 * Check whether an otherwise-disabled module is needed in wp-admin.
	 *
	 * @param string $slug Module slug.
	 * @return bool
	 */
	private static function is_admin_context( string $slug ): bool {
		if ( ! is_admin() ) {
			return false;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing context.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing context.
		$module = isset( $_GET['module'] ) ? sanitize_key( wp_unslash( $_GET['module'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- admin-ajax action routing.
		$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';

		if ( $slug === $module || 'functionalities-' . $slug === $page ) {
			return true;
		}

		$prefixes = array(
			'task-manager'         => 'functionalities_task_',
			'redirect-manager'     => 'functionalities_redirect_',
			'svg-icons'            => 'functionalities_svg_icon_',
			'assumption-detection' => 'functionalities_run_detection',
		);

		return isset( $prefixes[ $slug ] ) && 0 === strpos( $action, $prefixes[ $slug ] );
	}
}
