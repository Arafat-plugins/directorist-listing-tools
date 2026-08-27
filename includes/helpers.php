<?php
/**
 * Helper Functions
 *
 * @package DirectoristListingTools
 */

// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Check if current user has required capability.
 *
 * @return bool
 */
function dlt_current_user_can() {
	// Core capability for full admin control.
	if ( current_user_can( 'manage_options' ) ) {
		return true;
	}

	// Optional, plugin-specific capability that can be granted to non-admin roles
	// via the "User Roles" tab in the Listing Tools settings.
	return current_user_can( 'dlt_manage_listing_tools' );
}

/**
 * Get Listing Tools pages that must stay administrator-only.
 *
 * @return string[]
 */
function dlt_get_listing_tools_admin_only_pages() {
	return array(
		'directorist-listing-tools-file-manager',
		'directorist-listing-tools-trash',
	);
}

/**
 * Get the WordPress capability required for a Listing Tools admin page.
 *
 * @param string $page_slug Admin page slug.
 * @return string
 */
function dlt_get_listing_tools_page_capability( $page_slug = '' ) {
	if ( in_array( $page_slug, dlt_get_listing_tools_admin_only_pages(), true ) ) {
		return 'manage_options';
	}

	return 'dlt_manage_listing_tools';
}

/**
 * Check whether the current user can access a Listing Tools admin page.
 *
 * @param string $page_slug Admin page slug.
 * @return bool
 */
function dlt_current_user_can_listing_tools_page( $page_slug = '' ) {
	if ( current_user_can( 'manage_options' ) ) {
		return true;
	}

	return current_user_can( dlt_get_listing_tools_page_capability( $page_slug ) );
}

/**
 * Get the capabilities that Listing Tools can manage per role.
 *
 * The keys map to actual WP capabilities that will be added to roles.
 *
 * @return array
 */
function dlt_get_role_capabilities_schema() {
	return array(
		'read'                    => array(
			'label'       => __( 'Can access account and listing preview', 'directorist-listing-tools' ),
			'description' => __( 'Restore the core WordPress read capability when a role can submit listings but cannot view the post-submit preview page.', 'directorist-listing-tools' ),
		),
		'upload_files'            => array(
			'label'       => __( 'Can upload media for listings', 'directorist-listing-tools' ),
			'description' => __( 'Allow this role to upload images and files when creating or editing listings on the front end.', 'directorist-listing-tools' ),
		),
		'dlt_manage_listing_tools' => array(
			'label'       => __( 'Can access standard Listing Tools pages', 'directorist-listing-tools' ),
			'description' => __( 'Allow this role to access non-filesystem Directorist Listing Tools pages in the WordPress admin. File Manager and Trash remain administrator-only.', 'directorist-listing-tools' ),
		),
	);
}

/**
 * Get saved role capability settings.
 *
 * Stored as option:
 *  dlt_role_settings = [ role_slug => [ cap_key => bool ] ].
 *
 * @return array
 */
function dlt_get_role_settings() {
	$settings = get_option( 'dlt_role_settings', array() );

	if ( ! is_array( $settings ) ) {
		$settings = array();
	}

	return $settings;
}

/**
 * Apply saved role settings to WordPress roles.
 *
 * We only ever ADD capabilities; we never remove existing caps to avoid
 * interfering with other plugins or core defaults.
 *
 * This runs on every request (hooked to init) so changes applied via AJAX
 * take effect immediately.
 */
function dlt_apply_role_settings() {
	$schema   = dlt_get_role_capabilities_schema();
	$settings = dlt_get_role_settings();

	if ( empty( $schema ) ) {
		return;
	}

	if ( ! function_exists( 'get_editable_roles' ) ) {
		require_once ABSPATH . 'wp-admin/includes/user.php';
	}

	$roles = get_editable_roles();

	foreach ( $roles as $role_slug => $role_data ) {
		$role_obj = get_role( $role_slug );

		if ( ! $role_obj ) {
			continue;
		}

		// Administrators should always have all capabilities; no UI override.
		$is_admin_role = ( 'administrator' === $role_slug );

		foreach ( $schema as $cap_key => $meta ) {
			// If the role already has the capability, leave it alone.
			if ( $role_obj->has_cap( $cap_key ) ) {
				continue;
			}

			$should_add = false;

			if ( $is_admin_role ) {
				// Admins always get full control.
				$should_add = true;
			} elseif ( ! empty( $settings[ $role_slug ][ $cap_key ] ) ) {
				// For non-admin roles, only add when explicitly enabled in settings.
				$should_add = true;
			}

			if ( $should_add ) {
				$role_obj->add_cap( $cap_key );
			}
		}
	}
}

// Apply role settings on init so that capabilities are ready for both admin and frontend.
add_action( 'init', 'dlt_apply_role_settings', 20 );

/**
 * Sanitize listing IDs from comma-separated string.
 *
 * @param string $ids_string Comma-separated IDs.
 * @return array Array of sanitized integer IDs.
 */
function dlt_sanitize_listing_ids( $ids_string ) {
	if ( empty( $ids_string ) ) {
		return array();
	}

	$ids = explode( ',', $ids_string );
	$ids = array_map( 'trim', $ids );
	$ids = array_map( 'absint', $ids );
	$ids = array_filter( $ids );

	return array_unique( $ids );
}

/**
 * Verify nonce.
 *
 * @param string $nonce Nonce value.
 * @param string $action Nonce action.
 * @return bool
 */
function dlt_verify_nonce( $nonce, $action ) {
	return wp_verify_nonce( $nonce, $action );
}

/**
 * Get Directorist post type.
 *
 * @return string
 */
function dlt_get_post_type() {
	return defined( 'ATBDP_POST_TYPE' ) ? ATBDP_POST_TYPE : 'at_biz_dir';
}

/**
 * Get listing types taxonomy.
 *
 * @return string
 */
function dlt_get_listing_types_taxonomy() {
	return defined( 'ATBDP_DIRECTORY_TYPE' ) ? ATBDP_DIRECTORY_TYPE : 'atbdp_listing_types';
}

/**
 * Render top-level Listing Tools settings tabs (Display, Apply functions, Bulk, Pending, etc.).
 *
 * This appears above each tools page so they feel like a single tabbed interface.
 */
/**
 * Check if Directorist Social Login extension is active.
 *
 * @return bool
 */
function dlt_is_social_login_active() {
	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	return is_plugin_active( 'directorist-social-login/directorist-social-login.php' ) || class_exists( 'Directorist_Social_Login' );
}

function dlt_render_main_settings_tabs() {
	$current_page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

	$parent_url = admin_url( 'edit.php?post_type=' . dlt_get_post_type() );

	$tabs = array(
		'directorist-listing-tools-display-settings' => array(
			'label' => __( 'Display', 'directorist-listing-tools' ),
			'icon'  => 'dashicons-visibility',
		),
		'directorist-listing-tools-apply-functions' => array(
			'label' => __( 'Apply Functions', 'directorist-listing-tools' ),
			'icon'  => 'dashicons-admin-plugins',
		),
		'directorist-listing-tools-bulk-delete' => array(
			'label' => __( 'Bulk Delete', 'directorist-listing-tools' ),
			'icon'  => 'dashicons-trash',
		),
		'directorist-listing-tools-pending' => array(
			'label' => __( 'Pending', 'directorist-listing-tools' ),
			'icon'  => 'dashicons-clock',
		),
		'directorist-listing-tools-refresh' => array(
			'label' => __( 'Refresh', 'directorist-listing-tools' ),
			'icon'  => 'dashicons-update',
		),
		'directorist-listing-tools-type-manager' => array(
			'label' => __( 'Types', 'directorist-listing-tools' ),
			'icon'  => 'dashicons-category',
		),
		'directorist-listing-tools-location-manager' => array(
			'label' => __( 'Locations', 'directorist-listing-tools' ),
			'icon'  => 'dashicons-location',
		),
		'directorist-listing-tools-plan-manager' => array(
			'label' => __( 'Plans', 'directorist-listing-tools' ),
			'icon'  => 'dashicons-money-alt',
		),
		'directorist-listing-tools-file-manager' => array(
			'label' => __( 'Files', 'directorist-listing-tools' ),
			'icon'  => 'dashicons-media-code',
		),
		'directorist-listing-tools-form-inspector' => array(
			'label' => __( 'Form Inspector', 'directorist-listing-tools' ),
			'icon'  => 'dashicons-search',
		),
		'directorist-listing-tools-form-repairs' => array(
			'label' => __( 'Form Repairs', 'directorist-listing-tools' ),
			'icon'  => 'dashicons-forms',
		),
		'directorist-listing-tools-builder-presets' => array(
			'label' => __( 'Builder Presets', 'directorist-listing-tools' ),
			'icon'  => 'dashicons-update',
		),
		'directorist-listing-tools-migration-repairs' => array(
			'label' => __( 'Migration Repairs', 'directorist-listing-tools' ),
			'icon'  => 'dashicons-database',
		),
		'directorist-listing-tools-fatal-error-log' => array(
			'label' => __( 'Error Log', 'directorist-listing-tools' ),
			'icon'  => 'dashicons-warning',
		),
		'directorist-listing-tools-trash' => array(
			'label' => __( 'Trash', 'directorist-listing-tools' ),
			'icon'  => 'dashicons-trash',
		),
	);
	if ( dlt_is_social_login_active() ) {
		$tabs['directorist-listing-tools-social-login'] = array(
			'label' => __( 'Social Login', 'directorist-listing-tools' ),
			'icon'  => 'dashicons-share',
		);
	}

	?>
	<div class="wrap dlt-main-settings-wrap">
		<h1 class="wp-heading-inline dlt-main-heading">
			<span class="dashicons dashicons-admin-tools dlt-main-heading__icon" aria-hidden="true"></span>
			<span class="dlt-automation-gradient-title"><?php esc_html_e( 'Directorist Tools', 'directorist-listing-tools' ); ?></span>
		</h1>
		<div class="nav-tab-wrapper dlt-main-tab-nav">
			<?php foreach ( $tabs as $slug => $tab ) : ?>
				<?php
				if ( ! dlt_current_user_can_listing_tools_page( $slug ) ) {
					continue;
				}

				$url       = add_query_arg( array( 'page' => $slug ), $parent_url );
				$is_active = ( $slug === $current_page );
				?>
				<a href="<?php echo esc_url( $url ); ?>"
				   class="nav-tab <?php echo $is_active ? 'nav-tab-active' : ''; ?>">
					<span class="dashicons <?php echo esc_attr( $tab['icon'] ); ?>" style="font-size:15px;width:15px;height:15px;vertical-align:middle;margin-right:3px;" aria-hidden="true"></span>
					<?php echo esc_html( $tab['label'] ); ?>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
}

/**
 * Check if Directorist is active.
 *
 * @return bool
 */
function dlt_is_directorist_active() {
	// Check if plugin file is active.
	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	
	if ( is_plugin_active( 'directorist/directorist-base.php' ) ) {
		return true;
	}
	
	// Fallback: check for class or constant.
	if ( class_exists( 'Directorist_Base' ) || defined( 'ATBDP_VERSION' ) ) {
		return true;
	}
	
	return false;
}

/**
 * Format admin notice HTML.
 *
 * @param string $message Message text.
 * @param string $type Notice type (success, error, warning, info).
 * @return string
 */
function dlt_format_notice( $message, $type = 'info' ) {
	$class = 'notice notice-' . esc_attr( $type );
	return '<div class="' . esc_attr( $class ) . '"><p>' . wp_kses_post( $message ) . '</p></div>';
}

