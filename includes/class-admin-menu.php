<?php
/**
 * Admin Menu Class
 *
 * @package DirectoristListingTools
 */

// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin menu handler class.
 */
class Directorist_Listing_Tools_Admin_Menu {

	/**
	 * Instance of this class.
	 *
	 * @var Directorist_Listing_Tools_Admin_Menu
	 */
	private static $instance = null;

	/**
	 * Get instance of this class.
	 *
	 * @return Directorist_Listing_Tools_Admin_Menu
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
	}

	/**
	 * Add admin menu items.
	 */
	public function add_admin_menu() {
		// Check if Directorist menu exists, if not create parent.
		$parent_slug = 'edit.php?post_type=' . dlt_get_post_type();
		$tools_cap   = dlt_get_listing_tools_page_capability();
		$file_cap    = dlt_get_listing_tools_page_capability( 'directorist-listing-tools-file-manager' );
		$trash_cap   = dlt_get_listing_tools_page_capability( 'directorist-listing-tools-trash' );

		// Bulk Delete.
		add_submenu_page(
			$parent_slug,
			esc_html__( 'Bulk Delete', 'directorist-listing-tools' ),
			esc_html__( 'Bulk Delete', 'directorist-listing-tools' ),
			$tools_cap,
			'directorist-listing-tools-bulk-delete',
			array( $this, 'render_bulk_delete_page' )
		);

		// Pending Manager.
		add_submenu_page(
			$parent_slug,
			esc_html__( 'Pending', 'directorist-listing-tools' ),
			esc_html__( 'Pending', 'directorist-listing-tools' ),
			$tools_cap,
			'directorist-listing-tools-pending',
			array( $this, 'render_pending_manager_page' )
		);

		// Listing Refresh.
		add_submenu_page(
			$parent_slug,
			esc_html__( 'Refresh Listings', 'directorist-listing-tools' ),
			esc_html__( 'Refresh Listings', 'directorist-listing-tools' ),
			$tools_cap,
			'directorist-listing-tools-refresh',
			array( $this, 'render_listing_refresh_page' )
		);

		// Type Manager.
		add_submenu_page(
			$parent_slug,
			esc_html__( 'Types', 'directorist-listing-tools' ),
			esc_html__( 'Types', 'directorist-listing-tools' ),
			$tools_cap,
			'directorist-listing-tools-type-manager',
			array( $this, 'render_type_manager_page' )
		);

		// Location Manager.
		add_submenu_page(
			$parent_slug,
			esc_html__( 'Locations', 'directorist-listing-tools' ),
			esc_html__( 'Locations', 'directorist-listing-tools' ),
			$tools_cap,
			'directorist-listing-tools-location-manager',
			array( $this, 'render_location_manager_page' )
		);

		// Display Settings.
		add_submenu_page(
			$parent_slug,
			esc_html__( 'Directorist Tools', 'directorist-listing-tools' ),
			esc_html__( 'Directorist Tools', 'directorist-listing-tools' ),
			$tools_cap,
			'directorist-listing-tools-display-settings',
			array( $this, 'render_display_settings_page' )
		);

		// Apply functions (optional Directorist / WC compatibility toggles).
		add_submenu_page(
			$parent_slug,
			esc_html__( 'Apply functions', 'directorist-listing-tools' ),
			esc_html__( 'Apply functions', 'directorist-listing-tools' ),
			$tools_cap,
			'directorist-listing-tools-apply-functions',
			array( $this, 'render_apply_functions_page' )
		);

		// Plan Price Manager.
		add_submenu_page(
			$parent_slug,
			esc_html__( 'Plan Price Manager', 'directorist-listing-tools' ),
			esc_html__( 'Plan Price Manager', 'directorist-listing-tools' ),
			$tools_cap,
			'directorist-listing-tools-plan-manager',
			array( $this, 'render_plan_manager_page' )
		);

		// File Managing.
		add_submenu_page(
			$parent_slug,
			esc_html__( 'File Managing', 'directorist-listing-tools' ),
			esc_html__( 'File Managing', 'directorist-listing-tools' ),
			$file_cap,
			'directorist-listing-tools-file-manager',
			array( $this, 'render_file_manager_page' )
		);

		// Add Listing Form Inspector.
		add_submenu_page(
			$parent_slug,
			esc_html__( 'Form Inspector', 'directorist-listing-tools' ),
			esc_html__( 'Form Inspector', 'directorist-listing-tools' ),
			$tools_cap,
			'directorist-listing-tools-form-inspector',
			array( $this, 'render_form_inspector_page' )
		);

		// Add Listing Form repairs.
		add_submenu_page(
			$parent_slug,
			esc_html__( 'Form Repairs', 'directorist-listing-tools' ),
			esc_html__( 'Form Repairs', 'directorist-listing-tools' ),
			$tools_cap,
			'directorist-listing-tools-form-repairs',
			array( $this, 'render_form_repairs_page' )
		);

		// Builder Preset Reload.
		add_submenu_page(
			$parent_slug,
			esc_html__( 'Builder Presets', 'directorist-listing-tools' ),
			esc_html__( 'Builder Presets', 'directorist-listing-tools' ),
			$tools_cap,
			'directorist-listing-tools-builder-presets',
			array( $this, 'render_builder_presets_page' )
		);

		// Migration repairs.
		add_submenu_page(
			$parent_slug,
			esc_html__( 'Migration Repairs', 'directorist-listing-tools' ),
			esc_html__( 'Migration Repairs', 'directorist-listing-tools' ),
			$tools_cap,
			'directorist-listing-tools-migration-repairs',
			array( $this, 'render_migration_repairs_page' )
		);

		if ( dlt_is_social_login_active() ) {
			add_submenu_page(
				$parent_slug,
				esc_html__( 'Social Login', 'directorist-listing-tools' ),
				esc_html__( 'Social Login', 'directorist-listing-tools' ),
				$tools_cap,
				'directorist-listing-tools-social-login',
				array( $this, 'render_social_login_page' )
			);
		}

		// Fatal Error Logger.
		add_submenu_page(
			$parent_slug,
			esc_html__( 'Error Log', 'directorist-listing-tools' ),
			esc_html__( 'Error Log', 'directorist-listing-tools' ),
			$tools_cap,
			'directorist-listing-tools-fatal-error-log',
			array( $this, 'render_fatal_error_log_page' )
		);

		// File Trash.
		add_submenu_page(
			$parent_slug,
			esc_html__( 'Trash', 'directorist-listing-tools' ),
			esc_html__( 'Trash', 'directorist-listing-tools' ),
			$trash_cap,
			'directorist-listing-tools-trash',
			array( $this, 'render_trash_page' )
		);

		// Hide the individual tools from the Directorist menu so only "Directorist Tools"
		// appears; users can navigate between tools using the tab bar rendered on each page.
		remove_submenu_page( $parent_slug, 'directorist-listing-tools-bulk-delete' );
		remove_submenu_page( $parent_slug, 'directorist-listing-tools-pending' );
		remove_submenu_page( $parent_slug, 'directorist-listing-tools-refresh' );
		remove_submenu_page( $parent_slug, 'directorist-listing-tools-type-manager' );
		remove_submenu_page( $parent_slug, 'directorist-listing-tools-location-manager' );
		remove_submenu_page( $parent_slug, 'directorist-listing-tools-apply-functions' );
		remove_submenu_page( $parent_slug, 'directorist-listing-tools-plan-manager' );
		remove_submenu_page( $parent_slug, 'directorist-listing-tools-file-manager' );
		remove_submenu_page( $parent_slug, 'directorist-listing-tools-form-inspector' );
		remove_submenu_page( $parent_slug, 'directorist-listing-tools-form-repairs' );
		remove_submenu_page( $parent_slug, 'directorist-listing-tools-builder-presets' );
		remove_submenu_page( $parent_slug, 'directorist-listing-tools-migration-repairs' );
		if ( dlt_is_social_login_active() ) {
			remove_submenu_page( $parent_slug, 'directorist-listing-tools-social-login' );
		}
		remove_submenu_page( $parent_slug, 'directorist-listing-tools-fatal-error-log' );
		remove_submenu_page( $parent_slug, 'directorist-listing-tools-trash' );
	}

	/**
	 * Render Social Login diagnostics page.
	 */
	public function render_social_login_page() {
		if ( ! dlt_current_user_can() ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'directorist-listing-tools' ) );
		}

		dlt_render_main_settings_tabs();

		Directorist_Listing_Tools_Social_Login_Diagnostics::get_instance()->render_page();
	}

	/**
	 * Render file manager page.
	 */
	public function render_file_manager_page() {
		if ( ! dlt_current_user_can_listing_tools_page( 'directorist-listing-tools-file-manager' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'directorist-listing-tools' ) );
		}

		dlt_render_main_settings_tabs();

		$file_manager = Directorist_Listing_Tools_File_Manager::get_instance();
		$file_manager->render_page();
	}

	/**
	 * Render bulk delete page.
	 */
	public function render_bulk_delete_page() {
		if ( ! dlt_current_user_can() ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'directorist-listing-tools' ) );
		}

		dlt_render_main_settings_tabs();

		$bulk_delete = Directorist_Listing_Tools_Bulk_Delete::get_instance();
		$bulk_delete->render_page();
	}

	/**
	 * Render pending manager page.
	 */
	public function render_pending_manager_page() {
		if ( ! dlt_current_user_can() ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'directorist-listing-tools' ) );
		}

		dlt_render_main_settings_tabs();

		$pending_manager = Directorist_Listing_Tools_Pending_Manager::get_instance();
		$pending_manager->render_page();
	}

	/**
	 * Render listing refresh page.
	 */
	public function render_listing_refresh_page() {
		if ( ! dlt_current_user_can() ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'directorist-listing-tools' ) );
		}

		dlt_render_main_settings_tabs();

		$listing_refresh = Directorist_Listing_Tools_Listing_Refresh::get_instance();
		$listing_refresh->render_page();
	}

	/**
	 * Render type manager page.
	 */
	public function render_type_manager_page() {
		if ( ! dlt_current_user_can() ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'directorist-listing-tools' ) );
		}

		dlt_render_main_settings_tabs();

		$type_manager = Directorist_Listing_Tools_Type_Manager::get_instance();
		$type_manager->render_page();
	}

	/**
	 * Render location manager page.
	 */
	public function render_location_manager_page() {
		if ( ! dlt_current_user_can() ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'directorist-listing-tools' ) );
		}

		dlt_render_main_settings_tabs();

		$location_manager = Directorist_Listing_Tools_Location_Manager::get_instance();
		$location_manager->render_page();
	}

	/**
	 * Render plan price manager page.
	 */
	public function render_plan_manager_page() {
		if ( ! dlt_current_user_can() ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'directorist-listing-tools' ) );
		}

		dlt_render_main_settings_tabs();

		$plan_manager = Directorist_Listing_Tools_Plan_Manager::get_instance();
		$plan_manager->render_page();
	}

	/**
	 * Render add listing form inspector page.
	 */
	public function render_form_inspector_page() {
		if ( ! dlt_current_user_can() ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'directorist-listing-tools' ) );
		}

		dlt_render_main_settings_tabs();

		Directorist_Listing_Tools_Form_Inspector::get_instance()->render_page();
	}

	/**
	 * Render add listing form repairs page.
	 */
	public function render_form_repairs_page() {
		if ( ! dlt_current_user_can() ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'directorist-listing-tools' ) );
		}

		dlt_render_main_settings_tabs();

		Directorist_Listing_Tools_Submission_Form_Repairs::get_instance()->render_page();
	}

	/**
	 * Render builder preset reload page.
	 */
	public function render_builder_presets_page() {
		if ( ! dlt_current_user_can() ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'directorist-listing-tools' ) );
		}

		dlt_render_main_settings_tabs();

		Directorist_Listing_Tools_Builder_Preset_Restore::get_instance()->render_page();
	}

	/**
	 * Render migration repairs page.
	 */
	public function render_migration_repairs_page() {
		if ( ! dlt_current_user_can() ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'directorist-listing-tools' ) );
		}

		dlt_render_main_settings_tabs();

		Directorist_Listing_Tools_Migration_Repairs::get_instance()->render_page();
	}

	/**
	 * Render display settings page.
	 */
	public function render_display_settings_page() {
		if ( ! dlt_current_user_can() ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'directorist-listing-tools' ) );
		}

		dlt_render_main_settings_tabs();

		$display_settings = Directorist_Listing_Tools_Display_Settings::get_instance();
		$display_settings->render_page();
	}

	/**
	 * Render Apply functions page (optional compatibility toggles).
	 */
	public function render_apply_functions_page() {
		if ( ! dlt_current_user_can() ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'directorist-listing-tools' ) );
		}

		Directorist_Listing_Tools_Apply_Functions::get_instance()->render_page();
	}

	/**
	 * Render fatal error logger page.
	 */
	public function render_fatal_error_log_page() {
		if ( ! dlt_current_user_can() ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'directorist-listing-tools' ) );
		}

		Directorist_Listing_Tools_Fatal_Error_Logger::get_instance()->render_page();
	}

	/**
	 * Render file trash page.
	 */
	public function render_trash_page() {
		if ( ! dlt_current_user_can_listing_tools_page( 'directorist-listing-tools-trash' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'directorist-listing-tools' ) );
		}

		Directorist_Listing_Tools_Trash_Manager::get_instance()->render_page();
	}
}

