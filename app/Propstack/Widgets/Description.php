<?php
/**
 * File to handle the description widget.
 *
 * @package connector-for-propstack
 */

namespace ConnectorForPropstack\Propstack\Widgets;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

use ConnectorForPropstack\Plugin\Templates;
use ConnectorForPropstack\Propstack\Field_Base;
use ConnectorForPropstack\Propstack\Fields;
use ConnectorForPropstack\Propstack\Widget_Base;

/**
 * Object to handle the description widget.
 */
class Description extends Widget_Base {
	/**
	 * The internal name for this object.
	 *
	 * @var string
	 */
	protected string $name = 'widget_description';

	/**
	 * Name if the setting tab where the setting field is visible.
	 *
	 * @var string
	 */
	protected string $setting_tab = '';

	/**
	 * Path to the Block object.
	 *
	 * @var string
	 */
	protected string $gutenberg = '\ConnectorForPropstack\PageBuilder\Gutenberg\Blocks\Description';

	/**
	 * Instance of this object.
	 *
	 * @var ?Description
	 */
	private static ?Description $instance = null;

	/**
	 * Return the instance of this Singleton object.
	 */
	public static function get_instance(): Description {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Return the rendered widget.
	 *
	 * @param array<string,mixed> $attributes Attributes to configure the rendering.
	 *
	 * @return string
	 */
	public function render( array $attributes ): string {
		// bail if no field is selected.
		if ( empty( $attributes['description_type'] ) ) {
			return '';
		}

		// get the object to use (given as attribute or by request).
		$immo_object = $this->get_immo_object( $attributes );

		// bail if no object could be found.
		if ( ! $immo_object instanceof \ConnectorForPropstack\Propstack\ImmoObject ) {
			return '';
		}

		// get the field object.
		$field = Fields::get_instance()->get_field_by_name( $attributes['description_type'] );

		// bail if field could not be found.
		if ( ! $field instanceof Field_Base ) {
			return '';
		}

		// bail if the field should not be visible in frontend for this object (checks hidden, hidden address and the filter "cfprop_show_field_in_frontend"; the disabled-setting is only for lists of fields).
		if ( ! Fields::get_instance()->is_field_visible_in_frontend( $field, $immo_object, false ) ) {
			return '';
		}

		// return the value of the given description type in this object.
		$description_text = Fields::get_instance()->get_field_value( $immo_object->get_id(), $field, false );

		// if we got no text and are in an editor, show placeholder.
		if ( empty( $description_text ) && $this->show_placeholders() ) {
			$description_text = '<em>' . __( 'No description set.', 'connector-for-propstack' ) . '</em>';
		}

		// add the name of the description as class.
		$attributes['classes'] = trim( ( isset( $attributes['classes'] ) && is_string( $attributes['classes'] ) ? $attributes['classes'] : '' ) . ' cfprop-description cfprop-description-' . sanitize_html_class( $field->get_name() ) );

		// return the template with this value.
		ob_start();

		/**
		 * Run custom actions before the output of the archive listing.
		 *
		 * @since 1.0.0 Available since 1.0.0.
		 * @param array $attributes List of attributes.
		 */
		do_action( 'cfprop_get_template_before', $attributes );

		// use the template to generate the output.
		include Templates::get_instance()->get_template( 'parts/part-description.php' );
		$content = ob_get_clean();
		if ( ! $content ) {
			return '';
		}
		return $content;
	}
}
