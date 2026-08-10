<?php
/**
 * Directorist frontend listing approval guard.
 *
 * Forces frontend-created listings back to pending when the directory builder
 * new-listing status requires approval.
 *
 * @package DirectoristListingTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'DLT_AF_LOADED_DIRECTORIST_FRONTEND_LISTING_APPROVAL_GUARD' ) ) {
	return;
}
define( 'DLT_AF_LOADED_DIRECTORIST_FRONTEND_LISTING_APPROVAL_GUARD', true );

/**
 * Check whether the current request is a frontend Directorist submission flow.
 *
 * @return bool
 */
function dlt_frontend_listing_approval_guard_is_submission_request() {
	$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	if ( wp_doing_ajax() ) {
		return in_array( $action, array( 'add_listing', 'add_listing_action' ), true );
	}

	if ( is_admin() ) {
		return false;
	}

	if ( isset( $_GET['reviewed'] ) || isset( $_GET['listing_status'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return true;
	}

	return isset( $_POST['directory_type'] ) || isset( $_POST['add_listing_nonce'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
}

/**
 * Check whether the current frontend submission is editing an existing listing.
 *
 * @return bool
 */
function dlt_frontend_listing_approval_guard_is_edit_request() {
	if ( ! empty( $_POST['listing_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		return true;
	}

	if ( ! isset( $_GET['edited'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return false;
	}

	$edited = sanitize_key( wp_unslash( $_GET['edited'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	return in_array( $edited, array( '1', 'true', 'yes' ), true );
}

/**
 * Get the Directorist listing post type.
 *
 * @return string
 */
function dlt_frontend_listing_approval_guard_post_type() {
	if ( function_exists( 'dlt_get_post_type' ) ) {
		return dlt_get_post_type();
	}

	return defined( 'ATBDP_POST_TYPE' ) ? ATBDP_POST_TYPE : 'at_biz_dir';
}

/**
 * Resolve the directory type ID from submitted data, post data, or saved meta.
 *
 * @param int   $listing_id Listing ID.
 * @param array $postarr    Raw post array.
 * @return int
 */
function dlt_frontend_listing_approval_guard_get_directory_id( $listing_id = 0, $postarr = array() ) {
	$directory_id = 0;

	if ( ! empty( $postarr['meta_input']['_directory_type'] ) ) {
		$directory_id = absint( $postarr['meta_input']['_directory_type'] );
	}

	if ( ! $directory_id && ! empty( $postarr['tax_input'] ) && defined( 'ATBDP_DIRECTORY_TYPE' ) ) {
		$tax_input = $postarr['tax_input'];
		if ( ! empty( $tax_input[ ATBDP_DIRECTORY_TYPE ] ) ) {
			$terms        = (array) $tax_input[ ATBDP_DIRECTORY_TYPE ];
			$directory_id = absint( reset( $terms ) );
		}
	}

	if ( ! $directory_id && isset( $_POST['directory_type'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$directory_id = absint( wp_unslash( $_POST['directory_type'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	}

	if ( ! $directory_id && $listing_id && function_exists( 'directorist_get_listing_directory' ) ) {
		$directory_id = absint( directorist_get_listing_directory( $listing_id ) );
	}

	if ( ! $directory_id && $listing_id ) {
		$directory_id = absint( get_post_meta( $listing_id, '_directory_type', true ) );
	}

	if ( ! $directory_id && function_exists( 'directorist_get_default_directory' ) ) {
		$directory_id = absint( directorist_get_default_directory() );
	}

	return $directory_id;
}

/**
 * Check whether the directory builder setting expects new listings to be pending.
 *
 * @param int $directory_id Directory type ID.
 * @return bool
 */
function dlt_frontend_listing_approval_guard_requires_pending( $directory_id ) {
	$directory_id = absint( $directory_id );

	if ( ! $directory_id ) {
		return false;
	}

	if ( function_exists( 'directorist_get_listing_create_status' ) ) {
		$status = directorist_get_listing_create_status( $directory_id );
	} else {
		$status = get_term_meta( $directory_id, 'new_listing_status', true );
	}

	if ( '' === $status || null === $status ) {
		return false;
	}

	$status = is_scalar( $status ) ? sanitize_key( (string) $status ) : '';

	return 'pending' === $status;
}

/**
 * Check whether a post is a Directorist listing.
 *
 * @param int|WP_Post $post Post object or ID.
 * @return bool
 */
function dlt_frontend_listing_approval_guard_is_listing( $post ) {
	$post = get_post( $post );

	if ( ! $post ) {
		return false;
	}

	return dlt_frontend_listing_approval_guard_post_type() === $post->post_type;
}

/**
 * Force a listing to pending.
 *
 * @param int $listing_id Listing ID.
 * @return void
 */
function dlt_frontend_listing_approval_guard_set_pending( $listing_id ) {
	static $updating = false;

	$listing_id = absint( $listing_id );

	if ( $updating || ! $listing_id || 'publish' !== get_post_status( $listing_id ) ) {
		return;
	}

	$updating = true;

	if ( function_exists( 'directorist_set_listing_status' ) ) {
		directorist_set_listing_status( $listing_id, 'pending' );
	} else {
		wp_update_post(
			array(
				'ID'          => $listing_id,
				'post_status' => 'pending',
			)
		);
	}

	$updating = false;
}

/**
 * Force publish status to pending in post data before insert.
 *
 * @param array $data    Sanitized post data.
 * @param array $postarr Raw post data.
 * @return array
 */
function dlt_frontend_listing_approval_guard_insert_post_data( $data, $postarr ) {
	if ( ! dlt_frontend_listing_approval_guard_is_submission_request() ) {
		return $data;
	}

	if ( dlt_frontend_listing_approval_guard_is_edit_request() ) {
		return $data;
	}

	if ( dlt_frontend_listing_approval_guard_post_type() !== ( $data['post_type'] ?? '' ) ) {
		return $data;
	}

	if ( ! empty( $postarr['ID'] ) || 'publish' !== ( $data['post_status'] ?? '' ) ) {
		return $data;
	}

	$directory_id = dlt_frontend_listing_approval_guard_get_directory_id( 0, $postarr );

	if ( dlt_frontend_listing_approval_guard_requires_pending( $directory_id ) ) {
		$data['post_status'] = 'pending';
	}

	return $data;
}
add_filter( 'wp_insert_post_data', 'dlt_frontend_listing_approval_guard_insert_post_data', 999, 2 );

/**
 * Force Directorist's insert payload to pending before wp_insert_post().
 *
 * @param array $listing_data Listing data.
 * @param array $posted_data  Posted form data.
 * @return array
 */
function dlt_frontend_listing_approval_guard_directorist_insert_data( $listing_data, $posted_data ) {
	if ( ! dlt_frontend_listing_approval_guard_is_submission_request() ) {
		return $listing_data;
	}

	if ( dlt_frontend_listing_approval_guard_is_edit_request() ) {
		return $listing_data;
	}

	if ( 'publish' !== ( $listing_data['post_status'] ?? '' ) ) {
		return $listing_data;
	}

	$directory_id = 0;

	if ( ! empty( $posted_data['directory_type'] ) ) {
		$directory_id = absint( $posted_data['directory_type'] );
	}

	if ( ! $directory_id ) {
		$directory_id = dlt_frontend_listing_approval_guard_get_directory_id( 0, $listing_data );
	}

	if ( dlt_frontend_listing_approval_guard_requires_pending( $directory_id ) ) {
		$listing_data['post_status'] = 'pending';
	}

	return $listing_data;
}
add_filter( 'directorist_insert_listing_data', 'dlt_frontend_listing_approval_guard_directorist_insert_data', 999, 2 );

/**
 * Re-check after Directorist inserts a frontend listing.
 *
 * @param int $listing_id Listing ID.
 * @return void
 */
function dlt_frontend_listing_approval_guard_after_insert( $listing_id ) {
	if ( ! dlt_frontend_listing_approval_guard_is_submission_request() ) {
		return;
	}

	if ( dlt_frontend_listing_approval_guard_is_edit_request() ) {
		return;
	}

	if ( ! dlt_frontend_listing_approval_guard_is_listing( $listing_id ) ) {
		return;
	}

	$directory_id = dlt_frontend_listing_approval_guard_get_directory_id( $listing_id );

	if ( dlt_frontend_listing_approval_guard_requires_pending( $directory_id ) ) {
		dlt_frontend_listing_approval_guard_set_pending( $listing_id );
	}
}
add_action( 'atbdp_listing_inserted', 'dlt_frontend_listing_approval_guard_after_insert', 999 );
add_action( 'atbdp_after_created_listing', 'dlt_frontend_listing_approval_guard_after_insert', 999 );

/**
 * Re-check frontend preview/continue status updates.
 *
 * @param string  $new_status New post status.
 * @param string  $old_status Old post status.
 * @param WP_Post $post       Post object.
 * @return void
 */
function dlt_frontend_listing_approval_guard_transition_status( $new_status, $old_status, $post ) {
	if ( 'publish' !== $new_status || $old_status === $new_status ) {
		return;
	}

	if ( ! dlt_frontend_listing_approval_guard_is_submission_request() || ! dlt_frontend_listing_approval_guard_is_listing( $post ) ) {
		return;
	}

	if ( dlt_frontend_listing_approval_guard_is_edit_request() ) {
		return;
	}

	$directory_id = dlt_frontend_listing_approval_guard_get_directory_id( $post->ID );

	if ( dlt_frontend_listing_approval_guard_requires_pending( $directory_id ) ) {
		dlt_frontend_listing_approval_guard_set_pending( $post->ID );
	}
}
add_action( 'transition_post_status', 'dlt_frontend_listing_approval_guard_transition_status', 999, 3 );
