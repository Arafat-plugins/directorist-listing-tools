<?php
/**
 * Fix Directorist All Listing Layout custom-field persistence.
 *
 * Directorist dynamically clones card-builder custom fields in the browser.
 * Card views later validate/save against the raw widget map, so cloned
 * fields such as text_2/date_2/radio_2 can disappear after saving.
 *
 * @package DirectoristListingTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'directorist_builder_localize_data', 'dlt_lvcf_patch_builder_data', 9999 );
add_filter( 'cptm_fields_before_update', 'dlt_lvcf_normalize_fields_before_update', 20 );

/**
 * Patch the localized builder data before the Vue app mounts.
 *
 * @param array $data Builder data.
 * @return array
 */
function dlt_lvcf_patch_builder_data( $data ) {
	if ( empty( $data['fields']['submission_form_fields']['value']['fields'] ) || ! is_array( $data['fields']['submission_form_fields']['value']['fields'] ) ) {
		return $data;
	}

	$field_index = dlt_lvcf_build_field_index( $data['fields']['submission_form_fields']['value']['fields'] );
	if ( empty( $field_index['fields'] ) ) {
		return $data;
	}

	foreach ( dlt_lvcf_card_field_keys() as $card_field_key ) {
		if ( empty( $data['fields'][ $card_field_key ]['card_templates'] ) || ! is_array( $data['fields'][ $card_field_key ]['card_templates'] ) ) {
			continue;
		}

		foreach ( $data['fields'][ $card_field_key ]['card_templates'] as &$template ) {
			if ( empty( $template['widgets'] ) || ! is_array( $template['widgets'] ) ) {
				continue;
			}

			$template['widgets'] = dlt_lvcf_add_static_custom_widgets( $template['widgets'], $field_index );

			if ( ! empty( $template['layout'] ) && is_array( $template['layout'] ) ) {
				$template['layout'] = dlt_lvcf_expand_layout_accepted_widgets( $template['layout'], $field_index );
			}
		}
		unset( $template );

		if ( ! empty( $data['fields'][ $card_field_key ]['value'] ) && is_array( $data['fields'][ $card_field_key ]['value'] ) ) {
			$data['fields'][ $card_field_key ]['value'] = dlt_lvcf_normalize_saved_card_value(
				$data['fields'][ $card_field_key ]['value'],
				$field_index
			);
		}
	}

	return $data;
}

/**
 * Normalize submitted card values before Directorist writes term meta.
 *
 * @param array $fields Submitted builder fields.
 * @return array
 */
function dlt_lvcf_normalize_fields_before_update( $fields ) {
	if ( ! is_array( $fields ) ) {
		return $fields;
	}

	if ( empty( $fields['submission_form_fields']['fields'] ) || ! is_array( $fields['submission_form_fields']['fields'] ) ) {
		return $fields;
	}

	$field_index = dlt_lvcf_build_field_index( $fields['submission_form_fields']['fields'] );
	if ( empty( $field_index['fields'] ) ) {
		return $fields;
	}

	foreach ( dlt_lvcf_card_field_keys() as $card_field_key ) {
		if ( empty( $fields[ $card_field_key ] ) || ! is_array( $fields[ $card_field_key ] ) ) {
			continue;
		}

		$fields[ $card_field_key ] = dlt_lvcf_normalize_saved_card_value( $fields[ $card_field_key ], $field_index );
	}

	return $fields;
}

/**
 * Card-builder field keys that share the custom-field key collision.
 *
 * @return array
 */
function dlt_lvcf_card_field_keys() {
	return array(
		'listings_card_grid_view',
		'listings_card_list_view',
	);
}

/**
 * Build indexes of submission fields that card views can render.
 *
 * @param array $submission_fields Submission form fields.
 * @return array
 */
function dlt_lvcf_build_field_index( $submission_fields ) {
	$fields         = array();
	$by_key         = array();
	$by_widget_name = array();
	$by_label       = array();
	$supported      = dlt_lvcf_supported_widget_names();

	foreach ( $submission_fields as $field_key => $field ) {
		if ( ! is_array( $field ) ) {
			continue;
		}

		$widget_name = isset( $field['widget_name'] ) ? sanitize_key( (string) $field['widget_name'] ) : '';
		if ( '' === $widget_name || ! in_array( $widget_name, $supported, true ) ) {
			continue;
		}

		$field_key = sanitize_key( (string) $field_key );
		if ( '' === $field_key ) {
			continue;
		}

		$label = '';
		if ( isset( $field['label'] ) && is_scalar( $field['label'] ) ) {
			$label = trim( wp_strip_all_tags( (string) $field['label'] ) );
		}

		$item = array(
			'field_key'   => $field_key,
			'widget_name' => $widget_name,
			'label'       => $label,
			'field'       => $field,
		);

		$fields[]                             = $item;
		$by_key[ $field_key ]                 = $item;
		$by_widget_name[ $widget_name ][]     = $item;
		$label_key                            = dlt_lvcf_normalize_label( $label );
		if ( '' !== $label_key ) {
			$by_label[ $label_key ][] = $item;
		}
	}

	return array(
		'fields'         => $fields,
		'by_key'         => $by_key,
		'by_widget_name' => $by_widget_name,
		'by_label'       => $by_label,
	);
}

/**
 * Widget names that are safe to expose as card selectable static fields.
 *
 * @return array
 */
function dlt_lvcf_supported_widget_names() {
	return array(
		'phone',
		'phone2',
		'website',
		'zip',
		'fax',
		'address',
		'email',
		'text',
		'textarea',
		'number',
		'url',
		'date',
		'time',
		'color',
		'color_picker',
		'select',
		'checkbox',
		'radio',
		'file',
		'button',
	);
}

/**
 * Add real custom-field keys to the raw card widget map.
 *
 * @param array $widgets Existing template widgets.
 * @param array $field_index Submission field index.
 * @return array
 */
function dlt_lvcf_add_static_custom_widgets( $widgets, $field_index ) {
	foreach ( $field_index['fields'] as $item ) {
		$base_key = dlt_lvcf_get_base_widget_key( $widgets, $item['widget_name'] );
		if ( '' === $base_key ) {
			continue;
		}

		$widgets[ $item['field_key'] ] = dlt_lvcf_build_static_widget( $widgets[ $base_key ], $item, $base_key );
	}

	return $widgets;
}

/**
 * Find the base card widget key for a submission field type.
 *
 * @param array  $widgets Available card widgets.
 * @param string $widget_name Submission widget name.
 * @return string
 */
function dlt_lvcf_get_base_widget_key( $widgets, $widget_name ) {
	foreach ( dlt_lvcf_widget_type_aliases( $widget_name ) as $candidate ) {
		if ( isset( $widgets[ $candidate ] ) && is_array( $widgets[ $candidate ] ) ) {
			return $candidate;
		}
	}

	return '';
}

/**
 * Build a static card widget that saves render-safe generic widget_name values.
 *
 * @param array  $base_widget Base card widget.
 * @param array  $item Submission field item.
 * @param string $base_key Base widget key.
 * @return array
 */
function dlt_lvcf_build_static_widget( $base_widget, $item, $base_key ) {
	$widget      = $base_widget;
	$field_key   = $item['field_key'];
	$widget_name = $base_key;

	unset( $widget['show_if'] );

	if ( '' !== $item['label'] ) {
		$widget['label'] = $item['label'];
	}

	$widget['widget_name']         = $widget_name;
	$widget['widget_key']          = $field_key;
	$widget['original_widget_key'] = $field_key;

	if ( empty( $widget['options'] ) || ! is_array( $widget['options'] ) ) {
		$widget['options'] = array();
	}

	if ( empty( $widget['options']['fields'] ) || ! is_array( $widget['options']['fields'] ) ) {
		$widget['options']['fields'] = array();
	}

	$widget['options']['fields']['widget_name'] = array(
		'type'   => 'hidden',
		'value'  => $widget_name,
		'hidden' => true,
	);

	$widget['options']['fields']['widget_key'] = array(
		'type'   => 'hidden',
		'value'  => $field_key,
		'hidden' => true,
	);

	$widget['options']['fields']['original_widget_key'] = array(
		'type'   => 'hidden',
		'value'  => $field_key,
		'hidden' => true,
	);

	return $widget;
}

/**
 * Replace generic accepted widget types with the concrete field keys.
 *
 * @param array $layout Card layout.
 * @param array $field_index Submission field index.
 * @return array
 */
function dlt_lvcf_expand_layout_accepted_widgets( $layout, $field_index ) {
	foreach ( $layout as $key => $value ) {
		if ( 'acceptedWidgets' === $key && is_array( $value ) ) {
			$layout[ $key ] = dlt_lvcf_expand_accepted_widgets( $value, $field_index );
			continue;
		}

		if ( is_array( $value ) ) {
			$layout[ $key ] = dlt_lvcf_expand_layout_accepted_widgets( $value, $field_index );
		}
	}

	return $layout;
}

/**
 * Expand one acceptedWidgets array.
 *
 * @param array $accepted_widgets Accepted widget keys.
 * @param array $field_index Submission field index.
 * @return array
 */
function dlt_lvcf_expand_accepted_widgets( $accepted_widgets, $field_index ) {
	$expanded = array();

	foreach ( $accepted_widgets as $accepted_key ) {
		$accepted_key = sanitize_key( (string) $accepted_key );
		if ( '' === $accepted_key ) {
			continue;
		}

		$matched_items = array();
		foreach ( dlt_lvcf_widget_type_aliases( $accepted_key ) as $lookup_key ) {
			if ( empty( $field_index['by_widget_name'][ $lookup_key ] ) ) {
				continue;
			}

			foreach ( $field_index['by_widget_name'][ $lookup_key ] as $item ) {
				$matched_items[ $item['field_key'] ] = $item;
			}
		}

		if ( ! empty( $matched_items ) ) {
			foreach ( $matched_items as $item ) {
				$expanded[] = $item['field_key'];
			}

			continue;
		}

		$expanded[] = $accepted_key;
	}

	return array_values( array_unique( $expanded ) );
}

/**
 * Normalize saved card data.
 *
 * @param array $value Saved card value.
 * @param array $field_index Submission field index.
 * @return array
 */
function dlt_lvcf_normalize_saved_card_value( $value, $field_index ) {
	foreach ( $value as $section_key => $section ) {
		if ( ! is_array( $section ) ) {
			continue;
		}

		foreach ( $section as $area_key => $widgets ) {
			if ( ! is_array( $widgets ) ) {
				continue;
			}

			foreach ( $widgets as $index => $widget ) {
				if ( is_array( $widget ) ) {
					$value[ $section_key ][ $area_key ][ $index ] = dlt_lvcf_normalize_saved_widget( $widget, $field_index );
				}
			}
		}
	}

	return $value;
}

/**
 * Normalize one saved card widget.
 *
 * @param array $widget Saved widget.
 * @param array $field_index Submission field index.
 * @return array
 */
function dlt_lvcf_normalize_saved_widget( $widget, $field_index ) {
	$item = null;

	foreach ( array( 'original_widget_key', 'widget_key' ) as $key_name ) {
		if ( ! empty( $widget[ $key_name ] ) ) {
			$key = sanitize_key( (string) $widget[ $key_name ] );
			if ( isset( $field_index['by_key'][ $key ] ) ) {
				$item = $field_index['by_key'][ $key ];
				break;
			}
		}
	}

	if ( null === $item && ! empty( $widget['label'] ) ) {
		$label_key = dlt_lvcf_normalize_label( (string) $widget['label'] );
		if ( isset( $field_index['by_label'][ $label_key ] ) ) {
			$current_widget_name = ! empty( $widget['widget_name'] ) ? sanitize_key( (string) $widget['widget_name'] ) : '';
			foreach ( $field_index['by_label'][ $label_key ] as $candidate ) {
				if ( '' === $current_widget_name || in_array( $candidate['widget_name'], dlt_lvcf_widget_type_aliases( $current_widget_name ), true ) ) {
					$item = $candidate;
					break;
				}
			}
		}
	}

	if ( null === $item ) {
		return $widget;
	}

	$widget['widget_name']         = $item['widget_name'];
	$widget['widget_key']          = $item['field_key'];
	$widget['original_widget_key'] = $item['field_key'];

	if ( '' !== $item['label'] ) {
		$widget['label'] = $item['label'];
	}

	return $widget;
}

/**
 * Return equivalent card-builder type keys for one widget type.
 *
 * @param string $widget_name Widget type.
 * @return array
 */
function dlt_lvcf_widget_type_aliases( $widget_name ) {
	$widget_name = sanitize_key( (string) $widget_name );

	if ( in_array( $widget_name, array( 'color', 'color_picker' ), true ) ) {
		return array( 'color_picker', 'color' );
	}

	return array( $widget_name );
}

/**
 * Normalize labels for safe matching.
 *
 * @param string $label Label.
 * @return string
 */
function dlt_lvcf_normalize_label( $label ) {
	$label = strtolower( trim( wp_strip_all_tags( (string) $label ) ) );
	$label = preg_replace( '/\s+/', ' ', $label );

	return is_string( $label ) ? $label : '';
}
