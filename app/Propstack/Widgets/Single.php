<?php
/**
 * File to handle the single widget.
 *
 * @package connector-for-propstack
 */

namespace ConnectorForPropstack\Propstack\Widgets;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

use ConnectorForPropstack\Plugin\Languages;
use ConnectorForPropstack\Plugin\Templates;
use ConnectorForPropstack\Propstack\ImmoObject;
use ConnectorForPropstack\Propstack\ImmoObjects;
use ConnectorForPropstack\Propstack\Widget_Base;

/**
 * Object to handle the single widget.
 */
class Single extends Widget_Base {
	/**
	 * The internal name for this object.
	 *
	 * @var string
	 */
	protected string $name = 'widget_single';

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
	protected string $gutenberg = '\ConnectorForPropstack\PageBuilder\Gutenberg\Blocks\Single';

	/**
	 * Instance of this object.
	 *
	 * @var ?Single
	 */
	private static ?Single $instance = null;

	/**
	 * Return the instance of this Singleton object.
	 */
	public static function get_instance(): Single {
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
		// get the object for the selected object ID.
		if ( ! empty( $attributes['object_id'] ) ) {
			$attributes['object'] = ImmoObjects::get_instance()->get_object_by_object_id( (string) $attributes['object_id'], Languages::get_instance()->get_current_lang() );
		} elseif ( ! empty( $attributes['preview'] ) ) {
			// use the newest object for the preview in the block inserter (only available for editors during REST requests).
			$attributes['object'] = $this->get_object_by_request();
		} else {
			// bail if no object ID is set.
			return '';
		}

		// bail if no object could be found.
		if ( ! $attributes['object'] instanceof ImmoObject ) {
			return '';
		}

		// set some attributes to configure the rendering.
		$attributes['classes']   = trim( 'cfprop-object default-max-width ' . ( isset( $attributes['classes'] ) && is_string( $attributes['classes'] ) ? $attributes['classes'] : '' ) );
		$attributes['template']  = ! empty( $attributes['template'] ) && is_string( $attributes['template'] ) ? sanitize_key( $attributes['template'] ) : 'default';
		$attributes['templates'] = ! empty( $attributes['templates'] ) ? $this->get_list_attribute( $attributes['templates'] ) : $this->get_default_templates( $attributes );
		$attributes['lang']      = Languages::get_instance()->get_current_lang();

		/**
		 * Filter the attributes for the single widget.
		 *
		 * @param array<string,mixed> $attributes The attributes for the single widget.
		 */
		$attributes = apply_filters( 'cfprop_widget_single_attributes', $attributes );

		// use only allowed template names (as they are used for hooks).
		$attributes['templates'] = \ConnectorForPropstack\Propstack\Templates::get_instance()->get_allowed_template_names( $this->get_list_attribute( $attributes['templates'] ?? array() ) );

		// use only existing single templates (prevents path traversal).
		$attributes['template'] = sanitize_key( (string) $attributes['template'] );
		if ( empty( $attributes['template'] ) || ! Templates::get_instance()->has_template( 'parts/single/' . $attributes['template'] . '.php' ) ) {
			$attributes['template'] = 'default';
		}

		// secure the post-ID for the template.
		$post_id = $attributes['object']->get_id();

		// get the object for the Immo objects.
		$immo_object = \ConnectorForPropstack\Propstack\ImmoObjects::get_instance()->get_object( $attributes['object']->get_id(), $attributes['lang'] );

		// collect the output.
		ob_start();

		/**
		 * Run custom actions before the output of the archive listing.
		 *
		 * @since 1.0.0 Available since 1.0.0.
		 * @param array $attributes List of attributes.
		 */
		do_action( 'cfprop_get_template_before', $attributes );

		// use the template to generate the output.
		include Templates::get_instance()->get_template( 'parts/single/' . $attributes['template'] . '.php' );

		// return the resulting code.
		$content = ob_get_clean();
		if ( ! $content ) {
			return '';
		}
		return $content;
	}

	/**
	 * Return the default list of template parts for the single view of an object, in their order.
	 *
	 * They are used if the attribute "templates" of the widget is empty.
	 *
	 * @param array<string,mixed> $attributes The attributes of the single widget.
	 *
	 * @return array<int,string>
	 */
	public function get_default_templates( array $attributes = array() ): array {
		$templates = array(
			'thumbnail',
			'marketing_type',
			'key_facts',
			'property_details',
			'2column_content',
			'gallery',
		);

		/**
		 * Filter the default list of template parts for the single view of an object.
		 *
		 * Each name is used for the action "cfprop_template_<name>". The list is only used if the widget,
		 * block or shortcode does not set its own list via the attribute "templates".
		 *
		 * @since 3.3.0 Available since 3.3.0.
		 * @param array<int,string>   $templates  List of template parts in their order.
		 * @param array<string,mixed> $attributes The attributes of the single widget.
		 */
		$filtered = apply_filters( 'cfprop_single_default_templates', $templates, $attributes );

		// use the list only if it is not empty.
		return empty( $filtered ) ? $templates : array_values( $filtered );
	}
}
