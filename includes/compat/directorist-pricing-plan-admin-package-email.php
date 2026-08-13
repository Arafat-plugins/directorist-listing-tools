<?php
/**
 * Directorist Pricing Plans: notify admin when a package purchase activates.
 *
 * @package DirectoristListingTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Bootstrap hooks (call once).
 */
function dlt_af_bootstrap_directorist_pricing_plan_admin_package_email() {
	if ( defined( 'DLT_AF_PP_ADMIN_PACKAGE_EMAIL_BOOTSTRAPPED' ) ) {
		return;
	}
	define( 'DLT_AF_PP_ADMIN_PACKAGE_EMAIL_BOOTSTRAPPED', true );

	add_action( 'directorist_package_created', 'dlt_af_pp_admin_package_email_created', 20, 1 );
	add_action( 'directorist_package_updated', 'dlt_af_pp_admin_package_email_updated', 20, 2 );
}

/**
 * @param object $package_dto Package DTO.
 */
function dlt_af_pp_admin_package_email_created( $package_dto ) {
	dlt_af_pp_admin_package_email_maybe_send( $package_dto, null );
}

/**
 * @param object $new_package_dto New package DTO.
 * @param object $old_package_dto Old package DTO.
 */
function dlt_af_pp_admin_package_email_updated( $new_package_dto, $old_package_dto ) {
	if ( ! dlt_af_pp_admin_package_email_should_send_for_update( $new_package_dto, $old_package_dto ) ) {
		return;
	}

	dlt_af_pp_admin_package_email_maybe_send( $new_package_dto, $old_package_dto );
}

/**
 * Send on first activation, or when an already-active package receives a new paid order.
 *
 * @param object      $new_package_dto New package DTO.
 * @param object|null $old_package_dto Old package DTO.
 * @return bool
 */
function dlt_af_pp_admin_package_email_should_send_for_update( $new_package_dto, $old_package_dto ) {
	if ( 'active' !== dlt_af_pp_admin_package_email_dto_value( $new_package_dto, 'get_status' ) ) {
		return false;
	}

	if ( ! $old_package_dto || 'active' !== dlt_af_pp_admin_package_email_dto_value( $old_package_dto, 'get_status' ) ) {
		return true;
	}

	$new_order_id = absint( dlt_af_pp_admin_package_email_dto_value( $new_package_dto, 'get_last_order_id' ) );
	$old_order_id = absint( dlt_af_pp_admin_package_email_dto_value( $old_package_dto, 'get_last_order_id' ) );

	return $new_order_id > 0 && $new_order_id !== $old_order_id;
}

/**
 * @param object      $package_dto Package DTO.
 * @param object|null $old_package_dto Old package DTO.
 */
function dlt_af_pp_admin_package_email_maybe_send( $package_dto, $old_package_dto = null ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
	if ( 'active' !== dlt_af_pp_admin_package_email_dto_value( $package_dto, 'get_status' ) ) {
		return;
	}

	if ( true === dlt_af_pp_admin_package_email_dto_value( $package_dto, 'is_is_legacy', false ) ) {
		return;
	}

	$package_id = absint( dlt_af_pp_admin_package_email_dto_value( $package_dto, 'get_id' ) );
	$order_id   = absint( dlt_af_pp_admin_package_email_dto_value( $package_dto, 'get_last_order_id' ) );
	$user_id    = absint( dlt_af_pp_admin_package_email_dto_value( $package_dto, 'get_user_id' ) );
	$plan_id    = absint( dlt_af_pp_admin_package_email_dto_value( $package_dto, 'get_plan_id' ) );

	if ( ! $package_id || ! $user_id || ! $plan_id ) {
		return;
	}

	$dedupe_key = $order_id
		? 'dlt_pp_admin_package_email_sent_order_' . $order_id
		: 'dlt_pp_admin_package_email_sent_package_' . $package_id;

	if ( get_option( $dedupe_key ) ) {
		return;
	}

	$recipients = dlt_af_pp_admin_package_email_recipients();
	if ( empty( $recipients ) ) {
		return;
	}

	$user = get_userdata( $user_id );
	$plan = function_exists( 'directorist_get_pricing_plan_by_id' ) ? directorist_get_pricing_plan_by_id( $plan_id ) : null;

	if ( ! $user || ! $plan ) {
		return;
	}

	$order = ( $order_id && function_exists( 'directorist_get_order_by_id' ) ) ? directorist_get_order_by_id( $order_id ) : null;

	$site_name = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	$plan_name = isset( $plan->title ) ? wp_specialchars_decode( $plan->title, ENT_QUOTES ) : __( 'Pricing package', 'directorist-listing-tools' );
	$subject   = sprintf(
		/* translators: 1: site name, 2: plan name, 3: order id. */
		__( '[%1$s] Package purchased: %2$s (Order #%3$d)', 'directorist-listing-tools' ),
		$site_name,
		$plan_name,
		$order_id
	);

	$sent = wp_mail(
		$recipients,
		$subject,
		dlt_af_pp_admin_package_email_body( $package_dto, $package_id, $order_id, $user, $plan, $order ),
		array( 'Content-Type: text/html; charset=UTF-8' )
	);

	if ( $sent ) {
		add_option( $dedupe_key, current_time( 'mysql' ), '', 'no' );
	}
}

/**
 * @param object $package_dto Package DTO.
 * @param int    $package_id Package ID.
 * @param int    $order_id Order ID.
 * @param WP_User $user User.
 * @param object $plan Plan.
 * @param object|null $order Order.
 * @return string
 */
function dlt_af_pp_admin_package_email_body( $package_dto, $package_id, $order_id, $user, $plan, $order ) {
	$plan_name = isset( $plan->title ) ? $plan->title : __( 'Pricing package', 'directorist-listing-tools' );
	$amount    = $order && isset( $order->amount ) ? (float) $order->amount : ( isset( $plan->price ) ? (float) $plan->price : 0.0 );
	$currency  = $order && ! empty( $order->currency ) ? $order->currency : ( function_exists( 'get_directorist_option' ) ? get_directorist_option( 'g_currency', 'GBP' ) : 'GBP' );
	$status    = $order && ! empty( $order->status ) ? $order->status : __( 'paid', 'directorist-listing-tools' );
	$directory = dlt_af_pp_admin_package_email_directory_name( absint( dlt_af_pp_admin_package_email_dto_value( $package_dto, 'get_directory_type_id' ) ) );
	$order_url = admin_url( 'edit.php?post_type=at_biz_dir&page=directorist-orders' );

	$rows = array(
		__( 'Package', 'directorist-listing-tools' )     => $plan_name,
		__( 'Package ID', 'directorist-listing-tools' )  => $package_id,
		__( 'Order ID', 'directorist-listing-tools' )    => $order_id ? $order_id : __( 'N/A', 'directorist-listing-tools' ),
		__( 'Order status', 'directorist-listing-tools' ) => $status,
		__( 'Amount', 'directorist-listing-tools' )      => trim( number_format_i18n( $amount, 2 ) . ' ' . $currency ),
		__( 'Directory', 'directorist-listing-tools' )   => $directory,
		__( 'Customer', 'directorist-listing-tools' )    => $user->display_name,
		__( 'Customer email', 'directorist-listing-tools' ) => $user->user_email,
		__( 'Customer user ID', 'directorist-listing-tools' ) => $user->ID,
	);

	$html  = '<p>' . esc_html__( 'A Directorist pricing package has been activated after payment.', 'directorist-listing-tools' ) . '</p>';
	$html .= '<table cellspacing="0" cellpadding="8" border="1" style="border-collapse:collapse;border-color:#dcdcde;">';

	foreach ( $rows as $label => $value ) {
		$html .= '<tr>';
		$html .= '<th align="left" scope="row">' . esc_html( $label ) . '</th>';
		$html .= '<td>' . esc_html( (string) $value ) . '</td>';
		$html .= '</tr>';
	}

	$html .= '</table>';
	$html .= '<p><a href="' . esc_url( $order_url ) . '">' . esc_html__( 'View Directorist orders', 'directorist-listing-tools' ) . '</a></p>';

	return $html;
}

/**
 * @return string[]
 */
function dlt_af_pp_admin_package_email_recipients() {
	$raw = function_exists( 'get_directorist_option' ) ? get_directorist_option( 'admin_email_lists' ) : array();
	if ( empty( $raw ) ) {
		$raw = get_option( 'admin_email' );
	}

	$emails = dlt_af_pp_admin_package_email_extract_emails( $raw );
	if ( empty( $emails ) ) {
		$emails = dlt_af_pp_admin_package_email_extract_emails( get_option( 'admin_email' ) );
	}

	return array_values( array_unique( $emails ) );
}

/**
 * @param mixed $raw Raw recipient data.
 * @return string[]
 */
function dlt_af_pp_admin_package_email_extract_emails( $raw ) {
	$emails = array();

	if ( is_array( $raw ) ) {
		foreach ( $raw as $item ) {
			$emails = array_merge( $emails, dlt_af_pp_admin_package_email_extract_emails( $item ) );
		}
		return $emails;
	}

	$parts = preg_split( '/[\s,;]+/', (string) $raw );
	foreach ( (array) $parts as $part ) {
		$email = sanitize_email( $part );
		if ( $email && is_email( $email ) ) {
			$emails[] = $email;
		}
	}

	return $emails;
}

/**
 * @param int $directory_type_id Directory term ID.
 * @return string
 */
function dlt_af_pp_admin_package_email_directory_name( $directory_type_id ) {
	if ( ! $directory_type_id ) {
		return __( 'N/A', 'directorist-listing-tools' );
	}

	$term = get_term( $directory_type_id );
	if ( ! $term || is_wp_error( $term ) ) {
		return (string) $directory_type_id;
	}

	return $term->name;
}

/**
 * @param object $dto DTO.
 * @param string $method Getter method.
 * @param mixed  $default Default value.
 * @return mixed
 */
function dlt_af_pp_admin_package_email_dto_value( $dto, $method, $default = null ) {
	if ( is_object( $dto ) && method_exists( $dto, $method ) ) {
		return $dto->{$method}();
	}

	return $default;
}
