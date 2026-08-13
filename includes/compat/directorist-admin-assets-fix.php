<?php
/**
 * Directorist admin assets compatibility fix.
 *
 * Directorist Settings and Directory Builder are JS-rendered admin screens.
 * If an optimizer/security layer blocks the static Directorist build files,
 * WordPress can still output valid page data while the app root remains empty.
 *
 * @package DirectoristListingTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Directorist admin pages that render JS applications.
 *
 * @return string[]
 */
function dlt_daaf_target_pages() {
	return array(
		'atbdp-settings',
		'atbdp-directory-types',
	);
}

/**
 * Return the current protected Directorist page slug, or an empty string.
 *
 * @return string
 */
function dlt_daaf_current_page() {
	if ( ! is_admin() || wp_doing_ajax() ) {
		return '';
	}

	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( in_array( $page, dlt_daaf_target_pages(), true ) ) {
		return $page;
	}

	if ( function_exists( 'get_current_screen' ) ) {
		$screen = get_current_screen();
		if ( ! empty( $screen->id ) ) {
			foreach ( dlt_daaf_target_pages() as $target_page ) {
				if ( false !== strpos( $screen->id, $target_page ) ) {
					return $target_page;
				}
			}
		}
	}

	return '';
}

/**
 * Whether the current request is one of the protected Directorist admin pages.
 *
 * @return bool
 */
function dlt_daaf_is_target_page() {
	return '' !== dlt_daaf_current_page();
}

/**
 * Map WordPress asset handles to Directorist files.
 *
 * @return array<string,array<string,string>>
 */
function dlt_daaf_asset_map() {
	return array(
		'directorist-settings-manager'      => array(
			'type' => 'script',
			'path' => 'assets/build/js/admin/settings-manager.js',
		),
		'directorist-admin-script'          => array(
			'type' => 'script',
			'path' => 'assets/build/js/admin/main.js',
		),
		'directorist-admin-builder-archive' => array(
			'type' => 'script',
			'path' => 'assets/build/js/admin/builder-archive.js',
		),
		'directorist-multi-directory-builder' => array(
			'type' => 'script',
			'path' => 'assets/build/js/admin/multi-directory-builder.js',
		),
		'directorist-tooltip'               => array(
			'type' => 'script',
			'path' => 'assets/vendor-js/tooltip.js',
		),
		'directorist-font-awesome-icons'    => array(
			'type' => 'script',
			'path' => 'assets/vendor-js/icon-picker/font-awesome.js',
		),
		'directorist-line-awesome-icons'    => array(
			'type' => 'script',
			'path' => 'assets/vendor-js/icon-picker/line-awesome.js',
		),
		'directorist-icon-picker'           => array(
			'type' => 'script',
			'path' => 'assets/vendor-js/icon-picker/icon-picker.js',
		),
		'directorist-admin-style'           => array(
			'type' => 'style',
			'path' => 'assets/build/css/admin/main.css',
		),
		'directorist-font-awesome'          => array(
			'type' => 'style',
			'path' => 'assets/icons/font-awesome/css/all.css',
		),
		'directorist-line-awesome'          => array(
			'type' => 'style',
			'path' => 'assets/icons/line-awesome/css/line-awesome.css',
		),
		'directorist-unicons'               => array(
			'type' => 'style',
			'path' => 'assets/icons/unicons/css/line.css',
		),
	);
}

/**
 * Get an asset definition by handle and type.
 *
 * @param string $handle Asset handle.
 * @param string $type   Asset type.
 * @return array<string,string>|null
 */
function dlt_daaf_get_asset_by_handle( $handle, $type ) {
	$assets = dlt_daaf_asset_map();
	if ( empty( $assets[ $handle ] ) || $assets[ $handle ]['type'] !== $type ) {
		return null;
	}

	return $assets[ $handle ];
}

/**
 * Get an asset definition by request key.
 *
 * @param string $asset_key Asset request key.
 * @return array<string,string>|null
 */
function dlt_daaf_get_asset_by_key( $asset_key ) {
	$assets = dlt_daaf_asset_map();
	if ( empty( $assets[ $asset_key ] ) ) {
		return null;
	}

	return $assets[ $asset_key ];
}

/**
 * Absolute Directorist plugin directory.
 *
 * @return string
 */
function dlt_daaf_directorist_dir() {
	return trailingslashit( WP_PLUGIN_DIR ) . 'directorist/';
}

/**
 * Absolute Directorist plugin URL.
 *
 * @return string
 */
function dlt_daaf_directorist_url() {
	return trailingslashit( plugins_url( 'directorist' ) );
}

/**
 * Resolve a whitelisted Directorist asset file.
 *
 * @param string $relative_path Relative path inside the Directorist plugin.
 * @return string
 */
function dlt_daaf_resolve_asset_file( $relative_path ) {
	$base_dir = realpath( dlt_daaf_directorist_dir() );
	$file     = realpath( dlt_daaf_directorist_dir() . ltrim( $relative_path, '/\\' ) );

	if ( ! $base_dir || ! $file ) {
		return '';
	}

	$base_dir = rtrim( $base_dir, DIRECTORY_SEPARATOR ) . DIRECTORY_SEPARATOR;
	if ( 0 !== strpos( $file, $base_dir ) ) {
		return '';
	}

	if ( ! is_file( $file ) || ! is_readable( $file ) ) {
		return '';
	}

	return $file;
}

/**
 * Build the authenticated fallback URL for a protected Directorist admin asset.
 *
 * @param string $asset_key Asset request key.
 * @return string
 */
function dlt_daaf_fallback_url( $asset_key ) {
	$asset = dlt_daaf_get_asset_by_key( $asset_key );
	if ( ! $asset ) {
		return '';
	}

	$file = dlt_daaf_resolve_asset_file( $asset['path'] );
	if ( '' === $file ) {
		return '';
	}

	return add_query_arg(
		array(
			'action' => 'dlt_directorist_admin_asset',
			'asset'  => $asset_key,
			'nonce'  => wp_create_nonce( 'dlt_directorist_admin_asset' ),
			'ver'    => filemtime( $file ),
		),
		admin_url( 'admin-ajax.php' )
	);
}

/**
 * Replace protected Directorist admin script URLs with authenticated fallbacks.
 *
 * @param string $src    Script URL.
 * @param string $handle Script handle.
 * @return string
 */
function dlt_daaf_script_loader_src( $src, $handle ) {
	if ( ! dlt_daaf_is_target_page() || ! dlt_daaf_get_asset_by_handle( $handle, 'script' ) ) {
		return $src;
	}

	$fallback_url = dlt_daaf_fallback_url( $handle );
	return $fallback_url ? $fallback_url : $src;
}
add_filter( 'script_loader_src', 'dlt_daaf_script_loader_src', 1000, 2 );

/**
 * Replace protected Directorist admin stylesheet URLs with authenticated fallbacks.
 *
 * @param string $src    Stylesheet URL.
 * @param string $handle Stylesheet handle.
 * @return string
 */
function dlt_daaf_style_loader_src( $src, $handle ) {
	if ( ! dlt_daaf_is_target_page() || ! dlt_daaf_get_asset_by_handle( $handle, 'style' ) ) {
		return $src;
	}

	$fallback_url = dlt_daaf_fallback_url( $handle );
	return $fallback_url ? $fallback_url : $src;
}
add_filter( 'style_loader_src', 'dlt_daaf_style_loader_src', 1000, 2 );

/**
 * Keep protected scripts in normal parser order.
 *
 * @param string $tag    Script tag.
 * @param string $handle Script handle.
 * @return string
 */
function dlt_daaf_script_loader_tag( $tag, $handle ) {
	if ( ! dlt_daaf_is_target_page() || ! dlt_daaf_get_asset_by_handle( $handle, 'script' ) ) {
		return $tag;
	}

	$tag = preg_replace( '/\s(?:async|defer)(?:=(["\']).*?\1)?/i', '', $tag );
	$tag = preg_replace( '/\sdata-wp-strategy=(["\']).*?\1/i', '', $tag );

	return $tag;
}
add_filter( 'script_loader_tag', 'dlt_daaf_script_loader_tag', 1000, 2 );

/**
 * Remove known admin asset manager scripts/styles on protected pages only.
 *
 * @return void
 */
function dlt_daaf_dequeue_conflicting_admin_managers() {
	if ( ! dlt_daaf_is_target_page() ) {
		return;
	}

	$script_handles = array(
		'wpassetcleanup-script-cache-manager',
	);

	foreach ( $script_handles as $handle ) {
		wp_dequeue_script( $handle );
	}

	$style_handles = array(
		'wpassetcleanup-style',
	);

	foreach ( $style_handles as $handle ) {
		wp_dequeue_style( $handle );
	}
}
add_action( 'admin_enqueue_scripts', 'dlt_daaf_dequeue_conflicting_admin_managers', PHP_INT_MAX );

/**
 * Hide the empty Settings page spacer created before the rendered app wrapper.
 *
 * Directorist's redesigned settings CSS gives .wrap a viewport-height flex
 * layout. On affected installs, WordPress outputs an empty .wrap before the
 * real settings wrapper, which pushes the app below the visible screen.
 *
 * @return void
 */
function dlt_daaf_print_settings_spacer_fix() {
	if ( 'atbdp-settings' !== dlt_daaf_current_page() ) {
		return;
	}
	?>
	<style id="dlt-directorist-settings-spacer-fix">
		body.at_biz_dir_page_atbdp-settings #wpbody-content > .wrap:empty {
			display: none !important;
			height: 0 !important;
			min-height: 0 !important;
			margin: 0 !important;
			padding: 0 !important;
		}
	</style>
	<?php
}
add_action( 'admin_head', 'dlt_daaf_print_settings_spacer_fix', 100 );

/**
 * Add no-optimize markers for admin optimizers that honor these constants.
 *
 * @return void
 */
function dlt_daaf_define_no_optimize_constants() {
	if ( ! dlt_daaf_is_target_page() ) {
		return;
	}

	$constants = array(
		'DONOTCACHEPAGE',
		'DONOTMINIFY',
		'DONOTDEFER',
		'DONOTCDN',
		'DONOTOPTIMIZE',
	);

	foreach ( $constants as $constant ) {
		if ( ! defined( $constant ) ) {
			define( $constant, true );
		}
	}
}
add_action( 'admin_init', 'dlt_daaf_define_no_optimize_constants', 0 );
add_action( 'current_screen', 'dlt_daaf_define_no_optimize_constants', 0 );

/**
 * Rewrite relative CSS URLs so proxied stylesheets still resolve assets.
 *
 * @param string $css           CSS contents.
 * @param string $relative_path CSS path relative to the Directorist plugin.
 * @return string
 */
function dlt_daaf_rewrite_css_urls( $css, $relative_path ) {
	$css_dir_url = dlt_daaf_directorist_url() . trailingslashit( dirname( $relative_path ) );

	return preg_replace_callback(
		'/url\((["\']?)([^"\')]+)\1\)/i',
		function ( $matches ) use ( $css_dir_url ) {
			$url = trim( $matches[2] );
			if (
				'' === $url ||
				0 === strpos( $url, 'data:' ) ||
				0 === strpos( $url, '#' ) ||
				0 === strpos( $url, 'http://' ) ||
				0 === strpos( $url, 'https://' ) ||
				0 === strpos( $url, '/' )
			) {
				return $matches[0];
			}

			return 'url("' . esc_url_raw( $css_dir_url . $url ) . '")';
		},
		$css
	);
}

/**
 * Serve a whitelisted Directorist admin asset through authenticated WP admin.
 *
 * @return void
 */
function dlt_daaf_serve_admin_asset() {
	if ( ! function_exists( 'dlt_current_user_can' ) || ! dlt_current_user_can() ) {
		status_header( 403 );
		wp_die( esc_html__( 'Forbidden.', 'directorist-listing-tools' ) );
	}

	check_ajax_referer( 'dlt_directorist_admin_asset', 'nonce' );

	$asset_key = isset( $_GET['asset'] ) ? sanitize_key( wp_unslash( $_GET['asset'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$asset     = dlt_daaf_get_asset_by_key( $asset_key );
	if ( ! $asset ) {
		status_header( 404 );
		wp_die( esc_html__( 'Asset not found.', 'directorist-listing-tools' ) );
	}

	$file = dlt_daaf_resolve_asset_file( $asset['path'] );
	if ( '' === $file ) {
		status_header( 404 );
		wp_die( esc_html__( 'Asset file not readable.', 'directorist-listing-tools' ) );
	}

	$contents = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	if ( false === $contents ) {
		status_header( 500 );
		wp_die( esc_html__( 'Could not read asset file.', 'directorist-listing-tools' ) );
	}

	$modified = filemtime( $file );
	$etag     = '"' . md5( $file . '|' . $modified . '|' . filesize( $file ) ) . '"';

	if ( isset( $_SERVER['HTTP_IF_NONE_MATCH'] ) && trim( wp_unslash( $_SERVER['HTTP_IF_NONE_MATCH'] ) ) === $etag ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		status_header( 304 );
		exit;
	}

	if ( 'style' === $asset['type'] ) {
		$contents = dlt_daaf_rewrite_css_urls( $contents, $asset['path'] );
		header( 'Content-Type: text/css; charset=UTF-8' );
	} else {
		header( 'Content-Type: application/javascript; charset=UTF-8' );
	}

	header( 'X-Content-Type-Options: nosniff' );
	header( 'Cache-Control: private, max-age=3600' );
	header( 'ETag: ' . $etag );
	header( 'Last-Modified: ' . gmdate( 'D, d M Y H:i:s', $modified ) . ' GMT' );

	echo $contents; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	exit;
}
add_action( 'wp_ajax_dlt_directorist_admin_asset', 'dlt_daaf_serve_admin_asset' );
