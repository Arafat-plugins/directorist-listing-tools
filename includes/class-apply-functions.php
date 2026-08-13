<?php
/**
 * Apply Functions — optional compatibility / fix toggles (extensible for future features).
 *
 * @package DirectoristListingTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Option key for stored toggles.
 */
define( 'DLT_APPLY_FUNCTIONS_OPTION', 'dlt_apply_functions' );

/**
 * Class Directorist_Listing_Tools_Apply_Functions
 */
class Directorist_Listing_Tools_Apply_Functions {

	/** @var Directorist_Listing_Tools_Apply_Functions|null */
	private static $instance = null;

	/**
	 * Feature definitions: id => [ label, description ].
	 *
	 * @var array
	 */
	private $features = array();

	/**
	 * @return Directorist_Listing_Tools_Apply_Functions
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
		$this->define_features();
		add_action( 'admin_post_dlt_save_apply_functions', array( $this, 'handle_form_save' ) );
		add_action( 'wp_ajax_dlt_get_apply_function_why', array( $this, 'ajax_get_feature_why' ) );
		// After this plugin (plugins_loaded 20): run early but not before callbacks registered on this hook finish.
		add_action( 'plugins_loaded', array( $this, 'maybe_load_features' ), 25 );
	}

	/**
	 * Register feature list (migrated from former mu-plugins; add new slugs here only with a matching compat/apply-features file).
	 */
	private function define_features() {
		$this->features = array(
			'directory_taxonomy_sync'          => array(
				'label'       => __( 'Directory column & taxonomy sync', 'directorist-listing-tools' ),
				'description' => __( 'Syncs “Directory” column from meta and aligns taxonomy on save.', 'directorist-listing-tools' ),
			),
			'wc_plan_checkout_bridge'          => array(
				'label'       => __( 'WooCommerce plan checkout bridge', 'directorist-listing-tools' ),
				'description' => __( 'Bridges cart + checkout summary for WC Pricing Plans.', 'directorist-listing-tools' ),
				'requires_wc' => true,
			),
			'wc_checkout_endpoint_conflict_fix' => array(
				'label'       => __( 'WooCommerce checkout endpoint conflict fix', 'directorist-listing-tools' ),
				'description' => __( 'Restores WooCommerce order-received and order-pay routes when generic Directorist checkout rewrites hijack them.', 'directorist-listing-tools' ),
				'requires_wc' => true,
			),
			'directorist_classic_editor'       => array(
				'label'       => __( 'Classic editor & link dialog', 'directorist-listing-tools' ),
				'description' => __( 'Uses classic editor for listings with TinyMCE link dialog.', 'directorist-listing-tools' ),
			),
			'dlist_listing_bg_lazyfix'          => array(
				'label'       => __( 'Listing hero background lazy-load fix', 'directorist-listing-tools' ),
				'description' => __( 'Fixes hero background when image optimizers replace src.', 'directorist-listing-tools' ),
			),
			'fix_directorist_google_signin'     => array(
				'label'       => __( 'Google sign-in fallback', 'directorist-listing-tools' ),
				'description' => __( 'Renders Google Identity button if default render fails.', 'directorist-listing-tools' ),
			),
			'directorist_directory_type_guard'  => array(
				'label'       => __( 'Directory type guard', 'directorist-listing-tools' ),
				'description' => __( 'Re-applies directory type after create/update and self-heals URLs.', 'directorist-listing-tools' ),
			),
			'directorist_term_directory_assignment_fix' => array(
				'label'       => __( 'Term directory assignment fix', 'directorist-listing-tools' ),
				'description' => __( 'Preserves multiple directory types on category/location term save.', 'directorist-listing-tools' ),
			),
			'directorist_wordfence_fix'         => array(
				'label'       => __( 'Wordfence / AJAX login fix', 'directorist-listing-tools' ),
				'description' => __( 'Fixes Directorist AJAX login with Wordfence active.', 'directorist-listing-tools' ),
			),
			'wpml_rewritebase_fix'              => array(
				'label'       => __( 'WPML .htaccess fix', 'directorist-listing-tools' ),
				'description' => __( 'Normalizes rewrite rules when WPML modifies .htaccess.', 'directorist-listing-tools' ),
			),
			'directorist_css_variables_fix'     => array(
				'label'       => __( 'CSS variables in wp_head', 'directorist-listing-tools' ),
				'description' => __( 'Outputs Directorist :root CSS variables early on frontend.', 'directorist-listing-tools' ),
			),
			'directorist_listing_expiration_fix' => array(
				'label'       => __( 'Listing expiration fix', 'directorist-listing-tools' ),
				'description' => __( 'Fixes expired meta handling and renewal queries.', 'directorist-listing-tools' ),
			),
			'enqueue_line_awesome'              => array(
				'label'       => __( 'Load Line Awesome icons', 'directorist-listing-tools' ),
				'description' => __( 'Enqueues Line Awesome CSS on the frontend.', 'directorist-listing-tools' ),
			),
			'enqueue_font_awesome'              => array(
				'label'       => __( 'Load Font Awesome icons', 'directorist-listing-tools' ),
				'description' => __( 'Enqueues Font Awesome CSS on the frontend.', 'directorist-listing-tools' ),
			),
			'fix_directorist_bh_add_time_slot' => array(
				'label'       => __( 'Business hours Select2 fix', 'directorist-listing-tools' ),
				'description' => __( 'Fixes Select2 conflict with WooCommerce on listing edit.', 'directorist-listing-tools' ),
				'requires_wc' => true,
			),
			'hide_elementor_loading_state'      => array(
				'label'       => __( 'Hide Elementor loading overlay', 'directorist-listing-tools' ),
				'description' => __( 'Hides the Elementor editor loading state panel.', 'directorist-listing-tools' ),
				'requires_elementor' => true,
			),
			'conflict_wp_rocket_pagination'   => array(
				'label'       => __( 'WP Rocket pagination fix', 'directorist-listing-tools' ),
				'description' => __( 'Excludes Directorist JS from WP Rocket optimization.', 'directorist-listing-tools' ),
			),
			'directorist_admin_assets_fix'     => array(
				'label'       => __( 'Directorist admin assets fix', 'directorist-listing-tools' ),
				'description' => __( 'Restores blank Directorist Settings and broken Directory Builder screens when admin asset optimization or server rules block Directorist admin JS/CSS.', 'directorist-listing-tools' ),
				'why'         => implode(
					'',
					array(
						'<p><strong>' . esc_html__( 'Why this exists:', 'directorist-listing-tools' ) . '</strong> ' . esc_html__( 'Some sites load Directorist Settings and Directory Builder as JavaScript admin apps. If an optimization/security layer blocks or rewrites the Directorist admin build assets, WordPress can still output the settings payload while the visible app stays blank.', 'directorist-listing-tools' ) . '</p>',
						'<p><strong>' . esc_html__( 'What this fix does:', 'directorist-listing-tools' ) . '</strong> ' . esc_html__( 'It runs only on the Directorist Settings and Directory Builder admin pages, removes the Asset CleanUp admin cache-manager UI from those pages, and serves the critical Directorist admin JS/CSS through authenticated WordPress URLs so blocked static plugin files cannot leave the app root empty.', 'directorist-listing-tools' ) . '</p>',
						'<p><strong>' . esc_html__( 'What it should not affect:', 'directorist-listing-tools' ) . '</strong> ' . esc_html__( 'It does not change listings, directory data, frontend pages, payment flows, or Directorist settings. It only changes how selected Directorist admin assets are delivered on the affected admin screens.', 'directorist-listing-tools' ) . '</p>',
					)
				),
			),
			'directorist_category_filter_fix' => array(
				'label'       => __( 'Category filter fix', 'directorist-listing-tools' ),
				'description' => __( 'Shows all listings in a category regardless of directory type.', 'directorist-listing-tools' ),
			),
			'directorist_all_categories_page_fix' => array(
				'label'       => __( 'All categories page fix', 'directorist-listing-tools' ),
				'description' => __( 'Makes the Directorist all-categories page respect shortcode directory type settings and show all categories when no directory type is selected.', 'directorist-listing-tools' ),
			),
			'directorist_keyword_search_fix' => array(
				'label'       => __( 'Keyword search fix', 'directorist-listing-tools' ),
				'description' => __( 'Improves Directorist keyword search for AJAX and archive results by matching title, key meta fields, and taxonomies only.', 'directorist-listing-tools' ),
			),
			'directorist_zip_prefix_search_fix' => array(
				'label'       => __( 'ZIP prefix search fix', 'directorist-listing-tools' ),
				'description' => __( 'When ZIP radius search is based on a short ZIP prefix like "70", match listings whose postal code starts with that prefix instead of matching the digits anywhere.', 'directorist-listing-tools' ),
			),
			'fix_builder_title_toggle_save' => array(
				'label'       => __( 'Builder title toggle save fix', 'directorist-listing-tools' ),
				'description' => __( 'Fixes listing header toggles not saving in directory builder.', 'directorist-listing-tools' ),
			),
			'directorist_list_view_custom_field_key_fix' => array(
				'label'       => __( 'All Listing Layout custom field save fix', 'directorist-listing-tools' ),
				'description' => __( 'Preserves multiple custom fields of the same type in Directory Builder All Listing Layout Grid and List views.', 'directorist-listing-tools' ),
			),
			'directorist_auto_approve_author' => array(
				'label'       => __( 'Auto-approve author registration', 'directorist-listing-tools' ),
				'description' => __( 'Automatically approves author accounts on registration — removes the pending approve/deny step from the admin user list.', 'directorist-listing-tools' ),
			),
			'pricing_type_tabs_open_add_listing_page' => array(
				'label'       => __( 'Pricing type tabs open add listing page', 'directorist-listing-tools' ),
				'description' => __( 'Makes pricing plan directory type tabs open the configured Add Listing page with the clicked directory type.', 'directorist-listing-tools' ),
			),
			'directorist_pricing_plans_dashboard_views_fix' => array(
				'label'       => __( 'Pricing plans dashboard views fix', 'directorist-listing-tools' ),
				'description' => __( 'Scopes heavy Directorist Pricing Plans dashboard modal and tabs to the real user dashboard so Elementor-edited pages do not become slow.', 'directorist-listing-tools' ),
				'why'         => implode(
					'',
					array(
						'<p><strong>' . esc_html__( 'Why this exists:', 'directorist-listing-tools' ) . '</strong> ' . esc_html__( 'Some Directorist Pricing Plans versions attach heavy ATPP_Views callbacks too broadly.', 'directorist-listing-tools' ) . '</p>',
						'<p>' . esc_html__( 'The two problem callbacks are the footer plan-change modal and the dashboard tabs renderer. When they are active everywhere, Elementor preview/editor requests also load them, and the modal renderer performs expensive pricing-plan queries before anyone even clicks anything.', 'directorist-listing-tools' ) . '</p>',
						'<p>' . esc_html__( 'That makes Elementor-edited pages become extremely slow or appear blank on weaker/live hosting.', 'directorist-listing-tools' ) . '</p>',
						'<p><strong>' . esc_html__( 'What this fix does:', 'directorist-listing-tools' ) . '</strong> ' . esc_html__( 'It removes those ATPP_Views callbacks from global page loads and adds them back only on the real Directorist user dashboard page. Elementor editor and preview requests are intentionally skipped.', 'directorist-listing-tools' ) . '</p>',
						'<p><strong>' . esc_html__( 'What it should not affect:', 'directorist-listing-tools' ) . '</strong> ' . esc_html__( 'Pricing plan purchase logic, plan restrictions, payments, subscriptions, and normal dashboard pricing-plan features should still work. The change is only about where the heavy dashboard/modal UI is allowed to render.', 'directorist-listing-tools' ) . '</p>',
					)
				),
			),
			'directorist_pricing_plans_tag_field_key_fix' => array(
				'label'       => __( 'Pricing plans Tags save fix', 'directorist-listing-tools' ),
				'description' => __( 'Normalizes malformed Directorist Tags field keys so Pricing Plans can save and display the Tags allowance correctly.', 'directorist-listing-tools' ),
				'why'         => implode(
					'',
					array(
						'<p><strong>' . esc_html__( 'Why this exists:', 'directorist-listing-tools' ) . '</strong> ' . esc_html__( 'Some directory builder data stores the Tags preset field key as tax_input[at_biz_dir-tags] instead of tax_input[at_biz_dir-tags][]. Directorist Pricing Plans only maps the bracketed key to the plan meta key tag.', 'directorist-listing-tools' ) . '</p>',
						'<p>' . esc_html__( 'When the malformed key is present, enabling Tags and hiding it on the pricing plan can appear to do nothing after Update because the plan form submits the wrong field name, so _tag and _hide_tag are not saved/read consistently.', 'directorist-listing-tools' ) . '</p>',
						'<p><strong>' . esc_html__( 'What this fix does:', 'directorist-listing-tools' ) . '</strong> ' . esc_html__( 'It normalizes the Tags field key at runtime when submission_form_fields term meta is read. Existing Pricing Plans code can then save form_fields[tag] and form_fields[hide_tag] normally.', 'directorist-listing-tools' ) . '</p>',
						'<p><strong>' . esc_html__( 'What it should not affect:', 'directorist-listing-tools' ) . '</strong> ' . esc_html__( 'It does not edit listings, pricing plan posts, payments, orders, or taxonomy terms. It only normalizes the malformed Tags field definition while Directorist reads builder data.', 'directorist-listing-tools' ) . '</p>',
						'<p><strong>' . esc_html__( 'Developer note:', 'directorist-listing-tools' ) . '</strong> ' . esc_html__( 'This is separate from the Pricing plans dashboard views fix. That feature scopes heavy dashboard/modal rendering for speed; this feature fixes the Tags field key used by Pricing Plans when saving plan allowances.', 'directorist-listing-tools' ) . '</p>',
					)
				),
			),
			'directorist_pricing_plan_admin_package_email' => array(
				'label'       => __( 'Pricing plan admin package email', 'directorist-listing-tools' ),
				'description' => __( 'Emails the Directorist admin recipients when a paid Pricing Plans package becomes active.', 'directorist-listing-tools' ),
				'why'         => implode(
					'',
					array(
						'<p><strong>' . esc_html__( 'Why this exists:', 'directorist-listing-tools' ) . '</strong> ' . esc_html__( 'Directorist Pricing Plans v4 sends the package activation email to the purchaser, but the v4 order/package flow does not trigger the older Directorist admin order email hooks.', 'directorist-listing-tools' ) . '</p>',
						'<p>' . esc_html__( 'That means the customer can receive "your package is active" while the site owner does not receive a matching admin notification that a package was purchased.', 'directorist-listing-tools' ) . '</p>',
						'<p><strong>' . esc_html__( 'What this fix does:', 'directorist-listing-tools' ) . '</strong> ' . esc_html__( 'It listens only to Directorist package activation/update events and sends one admin email per paid order/package activation. It does not poll orders or add frontend queries.', 'directorist-listing-tools' ) . '</p>',
					)
				),
			),
			'header_signin_modal_fallback' => array(
				'label'       => __( 'Header Sign In modal fallback', 'directorist-listing-tools' ),
				'description' => __( 'Opens the header Sign In popup when the theme has a Bootstrap modal API mismatch.', 'directorist-listing-tools' ),
				'why'         => implode(
					'',
					array(
						'<p><strong>' . esc_html__( 'Why this exists:', 'directorist-listing-tools' ) . '</strong> ' . esc_html__( 'The Road Ready RV header Sign In button points to #theme-login-modal, and the modal markup exists, but the click can fail because the site mixes Bootstrap modal systems.', 'directorist-listing-tools' ) . '</p>',
						'<p>' . esc_html__( 'The header uses Bootstrap 5 attributes like data-bs-toggle and data-bs-target, while the theme JavaScript also contains older jQuery modal usage such as $("#theme-login-modal").modal("show"). On affected pages the browser can throw an error like window.bootstrap.Modal.getOrCreateInstance is not a function, so the popup never opens.', 'directorist-listing-tools' ) . '</p>',
						'<p><strong>' . esc_html__( 'What this fix does:', 'directorist-listing-tools' ) . '</strong> ' . esc_html__( 'It intercepts clicks for links/buttons targeting #theme-login-modal, stops the broken Bootstrap/theme click handler, and opens the existing modal manually with a backdrop, scroll lock, close button support, outside-click close, and Escape-key close.', 'directorist-listing-tools' ) . '</p>',
						'<p><strong>' . esc_html__( 'What it should not affect:', 'directorist-listing-tools' ) . '</strong> ' . esc_html__( 'It does not change login validation, registration, user permissions, Directorist account logic, or the modal content. It only fixes the frontend action that opens and closes the already-rendered login modal.', 'directorist-listing-tools' ) . '</p>',
						'<p><strong>' . esc_html__( 'Developer note:', 'directorist-listing-tools' ) . '</strong> ' . esc_html__( 'The original theme files involved are onelisting-pro/assets/js/main.js, onelisting-pro/assets/vendors/bootstrap/js/bootstrap.bundle.min.js, and onelisting-pro/directorist/custom/content-header-login-modal.php.', 'directorist-listing-tools' ) . '</p>',
					)
				),
			),
			'directorist_ads_search_result_after_filter_ajax_fix' => array(
				'label'       => __( 'Search result after-filter ad AJAX fix', 'directorist-listing-tools' ),
				'description' => __( 'Keeps Directorist Ads Manager after-filter ads visible after instant search refreshes the Search Result page.', 'directorist-listing-tools' ),
			),
			'directorist_preview_image_no_crop' => array(
				'label'       => __( 'Directorist preview image no-crop', 'directorist-listing-tools' ),
				'description' => __( 'Prevents Directorist preview thumbnails from hard-cropping wide logos while keeping lightweight generated preview images.', 'directorist-listing-tools' ),
				'why'         => implode(
					'',
					array(
						'<p><strong>' . esc_html__( 'Why this exists:', 'directorist-listing-tools' ) . '</strong> ' . esc_html__( 'Directorist registers its default preview image size as 640x360 with hard crop enabled. Wide logo images can be permanently cropped when WordPress generates the directorist_preview thumbnail, so changing object-fit or container height later cannot recover the missing left/right parts.', 'directorist-listing-tools' ) . '</p>',
						'<p><strong>' . esc_html__( 'What this fix does:', 'directorist-listing-tools' ) . '</strong> ' . esc_html__( 'It keeps the same 640x360 preview size target but disables hard crop for Directorist preview thumbnails. New or regenerated previews keep the full logo proportion instead of cutting the image.', 'directorist-listing-tools' ) . '</p>',
						'<p><strong>' . esc_html__( 'Why not use full image quality:', 'directorist-listing-tools' ) . '</strong> ' . esc_html__( 'Loading full-size uploads on archive cards makes listing pages heavier. This fix keeps the optimized preview image path, which is better for site speed.', 'directorist-listing-tools' ) . '</p>',
						'<p><strong>' . esc_html__( 'Important:', 'directorist-listing-tools' ) . '</strong> ' . esc_html__( 'Existing cropped thumbnails must be regenerated after enabling this. Purge cache after regeneration.', 'directorist-listing-tools' ) . '</p>',
					)
				),
			),
			'directorist_frontend_listing_approval_guard' => array(
				'label'       => __( 'Frontend listing approval guard', 'directorist-listing-tools' ),
				'description' => __( 'Keeps frontend-created Directorist listings pending when the directory builder New listing status requires admin approval.', 'directorist-listing-tools' ),
				'why'         => implode(
					'',
					array(
						'<p><strong>' . esc_html__( 'Why this exists:', 'directorist-listing-tools' ) . '</strong> ' . esc_html__( 'On some migrated sites a frontend Directorist submission can become published even though Directory Builder has New listing set to Pending.', 'directorist-listing-tools' ) . '</p>',
						'<p>' . esc_html__( 'That makes the listing visible before an admin approves it. The issue can happen when another submission, preview, or pricing-plan hook changes the post status after Directorist reads the builder setting.', 'directorist-listing-tools' ) . '</p>',
						'<p><strong>' . esc_html__( 'What this fix does:', 'directorist-listing-tools' ) . '</strong> ' . esc_html__( 'During frontend listing submit and preview-finish requests, it forces a new listing back to pending only when the directory builder New listing status is pending.', 'directorist-listing-tools' ) . '</p>',
						'<p><strong>' . esc_html__( 'What it should not affect:', 'directorist-listing-tools' ) . '</strong> ' . esc_html__( 'It does not run on normal listing archive queries, search pages, single listing pages, or backend admin publishing. It only hooks into listing save/status transitions during the submission request.', 'directorist-listing-tools' ) . '</p>',
					)
				),
			),
		);
	}

	/**
	 * Apply Functions sub-tabs.
	 *
	 * @return array
	 */
	private function get_feature_tabs() {
		return array(
			'general'  => array(
				'label'       => __( 'General', 'directorist-listing-tools' ),
				'description' => __( 'Admin, data, builder, taxonomy, and back-office compatibility fixes.', 'directorist-listing-tools' ),
			),
			'frontend' => array(
				'label'       => __( 'Frontend', 'directorist-listing-tools' ),
				'description' => __( 'Public page, archive/search, dashboard, login, checkout, and cache-safe frontend fixes.', 'directorist-listing-tools' ),
			),
		);
	}

	/**
	 * Frontend-facing apply function IDs.
	 *
	 * @return string[]
	 */
	private function get_frontend_feature_ids() {
		return array(
			'wc_plan_checkout_bridge',
			'wc_checkout_endpoint_conflict_fix',
			'dlist_listing_bg_lazyfix',
			'fix_directorist_google_signin',
			'directorist_directory_type_guard',
			'directorist_wordfence_fix',
			'directorist_css_variables_fix',
			'enqueue_line_awesome',
			'enqueue_font_awesome',
			'conflict_wp_rocket_pagination',
			'directorist_category_filter_fix',
			'directorist_all_categories_page_fix',
			'directorist_keyword_search_fix',
			'directorist_zip_prefix_search_fix',
			'directorist_auto_approve_author',
			'pricing_type_tabs_open_add_listing_page',
			'directorist_pricing_plans_dashboard_views_fix',
			'directorist_pricing_plans_tag_field_key_fix',
			'directorist_pricing_plan_admin_package_email',
			'header_signin_modal_fallback',
			'directorist_ads_search_result_after_filter_ajax_fix',
			'directorist_preview_image_no_crop',
			'directorist_frontend_listing_approval_guard',
		);
	}

	/**
	 * @param string $feature_id Feature ID.
	 * @return string
	 */
	private function get_feature_tab( $feature_id ) {
		return in_array( $feature_id, $this->get_frontend_feature_ids(), true ) ? 'frontend' : 'general';
	}

	/**
	 * @param array $features Feature definitions.
	 * @return array
	 */
	private function group_features_by_tab( $features ) {
		$tabs    = $this->get_feature_tabs();
		$grouped = array_fill_keys( array_keys( $tabs ), array() );

		foreach ( $features as $id => $meta ) {
			$tab = $this->get_feature_tab( $id );
			if ( ! isset( $grouped[ $tab ] ) ) {
				$tab = 'general';
			}
			$grouped[ $tab ][ $id ] = $meta;
		}

		return $grouped;
	}

	/**
	 * @return string
	 */
	private function get_current_tab() {
		$tabs = $this->get_feature_tabs();
		$tab  = isset( $_GET['dlt_af_tab'] ) ? sanitize_key( wp_unslash( $_GET['dlt_af_tab'] ) ) : 'general'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		return isset( $tabs[ $tab ] ) ? $tab : 'general';
	}

	/**
	 * @return array
	 */
	public function get_features() {
		return $this->features;
	}

	/**
	 * @return array
	 */
	public static function get_defaults() {
		return array(
			'directory_taxonomy_sync'           => false,
			'wc_plan_checkout_bridge'          => false,
			'wc_checkout_endpoint_conflict_fix' => false,
			'directorist_classic_editor'        => false,
			'dlist_listing_bg_lazyfix'          => false,
			'fix_directorist_google_signin'     => false,
			'directorist_directory_type_guard' => false,
			'directorist_term_directory_assignment_fix' => false,
			'directorist_wordfence_fix'         => false,
			'wpml_rewritebase_fix'              => false,
			'directorist_css_variables_fix'      => false,
			'directorist_listing_expiration_fix' => false,
			'enqueue_line_awesome'              => false,
			'enqueue_font_awesome'              => false,
			'fix_directorist_bh_add_time_slot'  => false,
			'hide_elementor_loading_state'      => false,
			'conflict_wp_rocket_pagination'    => false,
			'directorist_admin_assets_fix'      => false,
			'directorist_category_filter_fix'  => false,
			'directorist_all_categories_page_fix' => false,
			'directorist_keyword_search_fix'   => false,
			'directorist_zip_prefix_search_fix' => false,
			'fix_builder_title_toggle_save'    => false,
			'directorist_list_view_custom_field_key_fix' => false,
			'directorist_auto_approve_author'  => false,
			'pricing_type_tabs_open_add_listing_page' => false,
			'directorist_pricing_plans_dashboard_views_fix' => false,
			'directorist_pricing_plans_tag_field_key_fix' => false,
			'directorist_pricing_plan_admin_package_email' => false,
			'header_signin_modal_fallback'     => false,
			'directorist_ads_search_result_after_filter_ajax_fix' => false,
			'directorist_preview_image_no_crop' => false,
			'directorist_frontend_listing_approval_guard' => false,
		);
	}

	/**
	 * @return array
	 */
	public static function get_options() {
		$opts = get_option( DLT_APPLY_FUNCTIONS_OPTION, array() );
		if ( ! is_array( $opts ) ) {
			$opts = array();
		}
		return wp_parse_args( $opts, self::get_defaults() );
	}

	/**
	 * Save toggles (admin-post.php — respects dlt_manage_listing_tools, not only manage_options).
	 */
	public function handle_form_save() {
		if ( ! dlt_current_user_can() ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'directorist-listing-tools' ) );
		}
		check_admin_referer( 'dlt_save_apply_functions' );

		$input = isset( $_POST['dlt_apply'] ) && is_array( $_POST['dlt_apply'] ) ? wp_unslash( $_POST['dlt_apply'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$prev  = get_option( DLT_APPLY_FUNCTIONS_OPTION, array() );
		$out   = self::get_defaults();
		foreach ( array_keys( $this->features ) as $key ) {
			$meta        = isset( $this->features[ $key ] ) ? $this->features[ $key ] : array();
			$needs_wc    = ! empty( $meta['requires_wc'] ) && ! class_exists( 'WooCommerce' );
			$needs_el    = ! empty( $meta['requires_elementor'] ) && ! defined( 'ELEMENTOR_VERSION' );
			if ( $needs_wc || $needs_el ) {
				$out[ $key ] = ! empty( $prev[ $key ] );
				continue;
			}
			$out[ $key ] = ! empty( $input[ $key ] );
		}

		update_option( DLT_APPLY_FUNCTIONS_OPTION, $out );

		$redirect = isset( $_POST['_wp_http_referer'] ) ? esc_url_raw( wp_unslash( $_POST['_wp_http_referer'] ) ) : '';
		if ( empty( $redirect ) ) {
			$redirect = admin_url( 'edit.php?post_type=' . dlt_get_post_type() . '&page=directorist-listing-tools-apply-functions' );
		}
		wp_safe_redirect( add_query_arg( 'dlt_apply_saved', '1', $redirect ) );
		exit;
	}

	/**
	 * Return the full "why this exists" note for one feature over AJAX.
	 *
	 * @return void
	 */
	public function ajax_get_feature_why() {
		if ( ! dlt_current_user_can() ) {
			wp_send_json_error(
				array(
					'message' => esc_html__( 'You do not have permission to view this note.', 'directorist-listing-tools' ),
				),
				403
			);
		}

		check_ajax_referer( 'dlt_admin_nonce', 'nonce' );

		$feature_id = isset( $_POST['feature_id'] ) ? sanitize_key( wp_unslash( $_POST['feature_id'] ) ) : '';
		$feature    = isset( $this->features[ $feature_id ] ) ? $this->features[ $feature_id ] : array();
		$why        = isset( $feature['why'] ) ? (string) $feature['why'] : '';

		if ( '' === $why ) {
			wp_send_json_error(
				array(
					'message' => esc_html__( 'No detailed note is available for this apply function yet.', 'directorist-listing-tools' ),
				),
				404
			);
		}

		wp_send_json_success(
			array(
				'html' => wp_kses_post( $why ),
			)
		);
	}

	/**
	 * Load feature files and bootstrap when enabled.
	 */
	public function maybe_load_features() {
		if ( ! function_exists( 'dlt_is_directorist_active' ) || ! dlt_is_directorist_active() ) {
			return;
		}

		$opts       = self::get_options();
		$compat_dir = DLT_DIR . 'includes/compat/';

		if ( ! empty( $opts['directory_taxonomy_sync'] ) ) {
			require_once DLT_DIR . 'includes/apply-features/directory-taxonomy-sync.php';
			dlt_af_bootstrap_directory_taxonomy_sync();
		}

		if ( ! empty( $opts['wc_plan_checkout_bridge'] ) && class_exists( 'WooCommerce' ) ) {
			require_once DLT_DIR . 'includes/apply-features/wc-plan-checkout-bridge.php';
			dlt_af_bootstrap_wc_plan_checkout_bridge();
		}
		if ( ! empty( $opts['wc_checkout_endpoint_conflict_fix'] ) && class_exists( 'WooCommerce' ) ) {
			require_once DLT_DIR . 'includes/apply-features/wc-checkout-endpoint-conflict-fix.php';
			dlt_af_bootstrap_wc_checkout_endpoint_conflict_fix();
		}

		if ( ! empty( $opts['directorist_classic_editor'] ) ) {
			require_once $compat_dir . 'directorist-classic-editor.php';
		}
		if ( ! empty( $opts['dlist_listing_bg_lazyfix'] ) ) {
			require_once $compat_dir . 'dlist-listing-bg-lazyfix.php';
		}
		if ( ! empty( $opts['fix_directorist_google_signin'] ) ) {
			require_once $compat_dir . 'fix-directorist-google-signin.php';
		}
		if ( ! empty( $opts['directorist_directory_type_guard'] ) ) {
			require_once $compat_dir . 'directorist-directory-type-guard.php';
		}
		if ( ! empty( $opts['directorist_term_directory_assignment_fix'] ) ) {
			require_once $compat_dir . 'directorist-term-directory-assignment-fix.php';
		}
		if ( ! empty( $opts['directorist_wordfence_fix'] ) ) {
			require_once $compat_dir . 'directorist-wordfence-fix.php';
		}
		if ( ! empty( $opts['wpml_rewritebase_fix'] ) ) {
			require_once $compat_dir . 'wpml-rewritebase-fix.php';
		}
		if ( ! empty( $opts['directorist_css_variables_fix'] ) ) {
			require_once $compat_dir . 'directorist-css-variables-fix.php';
		}
		if ( ! empty( $opts['directorist_listing_expiration_fix'] ) ) {
			require_once $compat_dir . 'directorist-listing-expiration-fix.php';
		}
		if ( ! empty( $opts['enqueue_line_awesome'] ) ) {
			require_once $compat_dir . 'enqueue-line-awesome.php';
		}
		if ( ! empty( $opts['enqueue_font_awesome'] ) ) {
			require_once $compat_dir . 'enqueue-font-awesome.php';
		}
		if ( ! empty( $opts['fix_directorist_bh_add_time_slot'] ) && class_exists( 'WooCommerce' ) ) {
			require_once $compat_dir . 'fix-directorist-bh-add-time-slot.php';
		}
		if ( ! empty( $opts['hide_elementor_loading_state'] ) ) {
			require_once $compat_dir . 'hide-elementor-loading-state.php';
		}
		if ( ! empty( $opts['conflict_wp_rocket_pagination'] ) ) {
			require_once $compat_dir . 'conflict-wp-rocket-pagination.php';
		}
		if ( ! empty( $opts['directorist_admin_assets_fix'] ) ) {
			require_once $compat_dir . 'directorist-admin-assets-fix.php';
		}
		if ( ! empty( $opts['directorist_category_filter_fix'] ) ) {
			require_once $compat_dir . 'directorist-category-filter-fix.php';
		}
		if ( ! empty( $opts['directorist_all_categories_page_fix'] ) ) {
			require_once $compat_dir . 'directorist-all-categories-page-fix.php';
		}
		if ( ! empty( $opts['directorist_keyword_search_fix'] ) ) {
			require_once $compat_dir . 'directorist-keyword-search-fix.php';
		}
		if ( ! empty( $opts['directorist_zip_prefix_search_fix'] ) ) {
			require_once $compat_dir . 'directorist-zip-prefix-search-fix.php';
		}
		if ( ! empty( $opts['fix_builder_title_toggle_save'] ) ) {
			require_once $compat_dir . 'fix-builder-title-toggle-save.php';
		}
		if ( ! empty( $opts['directorist_list_view_custom_field_key_fix'] ) ) {
			require_once $compat_dir . 'directorist-list-view-custom-field-key-fix.php';
		}
		if ( ! empty( $opts['directorist_auto_approve_author'] ) ) {
			require_once $compat_dir . 'directorist-auto-approve-author.php';
		}
		if ( ! empty( $opts['pricing_type_tabs_open_add_listing_page'] ) ) {
			require_once $compat_dir . 'pricing-type-tabs-open-add-listing-page.php';
		}
		if ( ! empty( $opts['directorist_pricing_plans_dashboard_views_fix'] ) ) {
			require_once $compat_dir . 'directorist-pricing-plans-dashboard-views-fix.php';
		}
		if ( ! empty( $opts['directorist_pricing_plans_tag_field_key_fix'] ) ) {
			require_once $compat_dir . 'directorist-pricing-plans-tag-field-key-fix.php';
		}
		if ( ! empty( $opts['directorist_pricing_plan_admin_package_email'] ) ) {
			require_once $compat_dir . 'directorist-pricing-plan-admin-package-email.php';
			dlt_af_bootstrap_directorist_pricing_plan_admin_package_email();
		}
		if ( ! empty( $opts['header_signin_modal_fallback'] ) ) {
			require_once $compat_dir . 'header-signin-modal-fallback.php';
		}
		if ( ! empty( $opts['directorist_ads_search_result_after_filter_ajax_fix'] ) ) {
			require_once $compat_dir . 'directorist-ads-search-result-after-filter-ajax-fix.php';
		}
		if ( ! empty( $opts['directorist_preview_image_no_crop'] ) ) {
			require_once $compat_dir . 'directorist-preview-image-no-crop.php';
		}
		if ( ! empty( $opts['directorist_frontend_listing_approval_guard'] ) ) {
			require_once $compat_dir . 'directorist-frontend-listing-approval-guard.php';
		}
	}

	/**
	 * Admin page output.
	 */
	public function render_page() {
		if ( ! dlt_current_user_can() ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'directorist-listing-tools' ) );
		}

		dlt_render_main_settings_tabs();

		if ( ! empty( $_GET['dlt_apply_saved'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Apply functions settings saved.', 'directorist-listing-tools' ) . '</p></div>';
		}

		$opts            = self::get_options();
		$features        = $this->get_features();
		$tabs            = $this->get_feature_tabs();
		$current_tab     = $this->get_current_tab();
		$features_by_tab = $this->group_features_by_tab( $features );
		$form_act        = admin_url( 'admin-post.php' );
		$return_url      = add_query_arg(
			'dlt_af_tab',
			$current_tab,
			admin_url( 'edit.php?post_type=' . dlt_get_post_type() . '&page=directorist-listing-tools-apply-functions' )
		);
		?>
		<div class="wrap dlt-apply-functions-wrap">
			<h2 class="screen-reader-text"><?php esc_html_e( 'Apply Functions', 'directorist-listing-tools' ); ?></h2>

			<form method="post" action="<?php echo esc_url( $form_act ); ?>" class="dlt-af-form">
				<input type="hidden" name="action" value="dlt_save_apply_functions" />
				<input type="hidden" name="_wp_http_referer" value="<?php echo esc_attr( $return_url ); ?>" />
				<?php wp_nonce_field( 'dlt_save_apply_functions' ); ?>

				<nav class="dlt-af-tab-nav nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Apply function groups', 'directorist-listing-tools' ); ?>">
					<?php foreach ( $tabs as $tab_id => $tab_meta ) : ?>
						<?php
						$tab_url = add_query_arg(
							'dlt_af_tab',
							$tab_id,
							admin_url( 'edit.php?post_type=' . dlt_get_post_type() . '&page=directorist-listing-tools-apply-functions' )
						);
						$count   = isset( $features_by_tab[ $tab_id ] ) ? count( $features_by_tab[ $tab_id ] ) : 0;
						?>
						<a
							href="<?php echo esc_url( $tab_url ); ?>"
							class="nav-tab <?php echo $current_tab === $tab_id ? 'nav-tab-active' : ''; ?>"
							aria-current="<?php echo $current_tab === $tab_id ? 'page' : 'false'; ?>"
						>
							<?php echo esc_html( $tab_meta['label'] ); ?>
							<span class="dlt-af-tab-count"><?php echo esc_html( (string) $count ); ?></span>
						</a>
					<?php endforeach; ?>
				</nav>

				<?php foreach ( $tabs as $tab_id => $tab_meta ) : ?>
					<section
						class="dlt-af-tab-panel"
						id="dlt-af-tab-<?php echo esc_attr( $tab_id ); ?>"
						<?php echo $current_tab === $tab_id ? '' : ' hidden'; ?>
					>
						<div class="dlt-af-tab-intro">
							<h3><?php echo esc_html( $tab_meta['label'] ); ?></h3>
							<p class="description"><?php echo esc_html( $tab_meta['description'] ); ?></p>
						</div>

				<ul class="dlt-af-feature-list">
					<?php foreach ( $features_by_tab[ $tab_id ] as $id => $meta ) : ?>
						<?php
						$disabled_note = '';
						if ( ! empty( $meta['requires_wc'] ) && ! class_exists( 'WooCommerce' ) ) {
							$disabled_note = __( 'WooCommerce is not active — enable WooCommerce to use this.', 'directorist-listing-tools' );
						}
						if ( $disabled_note === '' && ! empty( $meta['requires_elementor'] ) && ! defined( 'ELEMENTOR_VERSION' ) ) {
							$disabled_note = __( 'Elementor is not active — install Elementor to use this.', 'directorist-listing-tools' );
						}
						$checked = ! empty( $opts[ $id ] );
						$row_id  = 'dlt-af-' . sanitize_html_class( $id );
						?>
						<li class="dlt-af-card">
							<div class="dlt-af-card__body">
								<div class="dlt-af-card__header">
									<label class="dlt-ds-toggle dlt-af-toggle" for="<?php echo esc_attr( $row_id ); ?>">
										<span class="dlt-af-card__title"><?php echo esc_html( $meta['label'] ); ?></span>
										<input
											class="dlt-ds-toggle-input"
											type="checkbox"
											name="dlt_apply[<?php echo esc_attr( $id ); ?>]"
											id="<?php echo esc_attr( $row_id ); ?>"
											value="1"
											<?php checked( $checked ); ?>
											<?php echo $disabled_note ? ' disabled="disabled"' : ''; ?>
										/>
										<span class="dlt-ds-toggle-slider" aria-hidden="true"></span>
									</label>
								</div>
								<p class="dlt-af-card__desc description"><?php echo esc_html( $meta['description'] ); ?></p>
								<?php if ( ! empty( $meta['why'] ) ) : ?>
									<div class="dlt-af-card__why-wrap">
										<button
											type="button"
											class="button button-secondary dlt-af-why-button"
											data-feature-id="<?php echo esc_attr( $id ); ?>"
											data-expand-text="<?php echo esc_attr__( 'Why this..?', 'directorist-listing-tools' ); ?>"
											data-collapse-text="<?php echo esc_attr__( 'Hide details', 'directorist-listing-tools' ); ?>"
										>
											<?php esc_html_e( 'Why this..?', 'directorist-listing-tools' ); ?>
										</button>
										<div class="dlt-af-why-panel" hidden></div>
									</div>
								<?php endif; ?>
								<?php if ( $disabled_note ) : ?>
									<p class="dlt-af-card__notice"><strong><?php echo esc_html( $disabled_note ); ?></strong></p>
								<?php endif; ?>
							</div>
						</li>
					<?php endforeach; ?>
				</ul>
					</section>
				<?php endforeach; ?>

				<?php submit_button( __( 'Save apply functions', 'directorist-listing-tools' ), 'primary large', 'submit', true ); ?>
			</form>
		</div>
		<?php
	}
}
