<?php
/**
 * Template to show multiple fields with their values for a single object.
 *
 * @param array<int,array<string,mixed>> $fields     The fields with their name, label, value and classes.
 * @param array<string,mixed>            $attributes List of attributes (optional).
 *
 * @package connector-for-propstack
 * @version: 1.1.0
 */

// prevent direct access.
defined( 'ABSPATH' ) || exit;

foreach ( $fields as $cfprop_field ) {
	// get the classes for the row (fields added via hook could have no name).
	$cfprop_classes = 'cfprop-field-row';
	if ( ! empty( $cfprop_field['name'] ) ) {
		$cfprop_classes .= ' cfprop-field-row-' . sanitize_html_class( $cfprop_field['name'] );
	}
	if ( ! empty( $attributes['classes'] ) && is_string( $attributes['classes'] ) ) {
		$cfprop_classes .= ' ' . trim( $attributes['classes'] );
	}

	// get the value, an empty value gets no element.
	$cfprop_value = wp_kses_post( $cfprop_field['value'] );
	if ( '' !== trim( $cfprop_value ) ) {
		$cfprop_value = '<span class="' . esc_attr( $cfprop_field['classes'] ?? 'cfprop-field' ) . '">' . $cfprop_value . '</span>';
	}

	echo '<p class="' . esc_attr( $cfprop_classes ) . '"><strong class="cfprop-field-label">' . esc_html( $cfprop_field['label'] ) . ':</strong> ' . wp_kses_post( $cfprop_value ) . '</p>';
}
