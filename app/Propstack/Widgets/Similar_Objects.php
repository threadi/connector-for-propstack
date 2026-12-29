<?php
/**
 * File to handle the widget for similar objects.
 *
 * @package connector-for-propstack
 */

namespace ConnectorForPropstack\Propstack\Widgets;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

use ConnectorForPropstack\Plugin\Templates;
use ConnectorForPropstack\Propstack\ImmoObject;
use ConnectorForPropstack\Propstack\Similar_Objects as Similar_Objects_Search;
use ConnectorForPropstack\Propstack\Sortings;
use ConnectorForPropstack\Propstack\Widget_Base;
use WP_Post;

/**
 * Object to handle the widget for similar objects.
 *
 * It shows up to 3 objects, which are similar to the actual one, in the design of the list of objects. This widget has
 * no settings, Connector for Propstack Pro adds them via hooks. It is not part of our templates, users have to add it.
 */
class Similar_Objects extends Widget_Base {
	/**
	 * The internal name for this object.
	 *
	 * @var string
	 */
	protected string $name = 'widget_similar_objects';

	/**
	 * Path to the Block object.
	 *
	 * @var string
	 */
	protected string $gutenberg = '\ConnectorForPropstack\PageBuilder\Gutenberg\Blocks\Similar_Objects';

	/**
	 * Marker if this widget is actually rendered.
	 *
	 * @var bool
	 */
	private static bool $is_rendering = false;

	/**
	 * Instance of this object.
	 *
	 * @var ?Similar_Objects
	 */
	private static ?Similar_Objects $instance = null;

	/**
	 * Return the instance of this Singleton object.
	 */
	public static function get_instance(): Similar_Objects {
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
		// bail if this widget is part of the design of the entries in its own list, as this would never end.
		if ( self::$is_rendering ) {
			return '';
		}

		// get the object for this request.
		$immo_object = $this->get_immo_object( $attributes );

		// bail if no object could be found.
		if ( ! $immo_object instanceof ImmoObject ) {
			return '';
		}

		$settings = Similar_Objects_Search::get_instance()->get_default_settings();
		/**
		 * Filter the settings to find similar objects. The maximum number of objects could not be changed.
		 *
		 * Used by Connector for Propstack Pro to use the settings of the widget.
		 *
		 * @since 3.3.0 Available since 3.3.0.
		 * @param array<string,mixed> $settings   The settings, see Similar_Objects::get_default_settings().
		 * @param array<string,mixed> $attributes The attributes of the widget.
		 */
		$settings = (array) apply_filters( 'cfprop_similar_objects_settings', $settings, $attributes );

		$texts = array(
			'title' => '',
			'empty' => '',
		);
		/**
		 * Filter the texts of the widget for similar objects: the title above the objects and the text if there are none.
		 *
		 * @since 3.3.0 Available since 3.3.0.
		 * @param array<string,string> $texts      The texts ("title" and "empty").
		 * @param array<string,mixed>  $attributes The attributes of the widget.
		 */
		$texts = array_merge( $texts, (array) apply_filters( 'cfprop_similar_objects_texts', $texts, $attributes ) );

		// get the similar objects.
		$list = $this->get_list( $immo_object, Similar_Objects_Search::get_instance()->get_ids( $immo_object, $settings ) );

		// use the text, if no objects are available.
		if ( '' === $list ) {
			$texts['title'] = '';

			// show a hint in editors, as an empty widget could not be found there.
			if ( '' === $texts['empty'] && $this->show_placeholders() ) {
				$texts['empty'] = __( 'No similar objects found for this object. Visitors do not see this hint.', 'connector-for-propstack' );
			}

			// bail if there is nothing to show.
			if ( '' === $texts['empty'] ) {
				return '';
			}
		}

		// set the classes.
		$attributes['classes'] = trim( 'cfprop-similar-objects ' . ( isset( $attributes['classes'] ) && is_string( $attributes['classes'] ) ? $attributes['classes'] : '' ) );

		// collect the output.
		ob_start();

		/** This action is documented in app/Propstack/Widgets/Archive.php */
		do_action( 'cfprop_get_template_before', $attributes );

		// use the template to generate the output.
		include Templates::get_instance()->get_template( 'parts/part-similar-objects.php' );
		return (string) ob_get_clean();
	}

	/**
	 * Return the list of the given objects in the design of the list of objects.
	 *
	 * @param ImmoObject     $immo_object The actual object.
	 * @param array<int,int> $post_ids    The post-IDs of the objects to show.
	 *
	 * @return string
	 */
	private function get_list( ImmoObject $immo_object, array $post_ids ): string {
		// bail if no objects are given.
		if ( empty( $post_ids ) ) {
			return '';
		}

		$query_params = array(
			'post__in'       => $post_ids,
			'orderby'        => 'post__in',
			'posts_per_page' => Similar_Objects_Search::MAX_OBJECTS,
			'no_found_rows'  => true,
		);
		/** This filter is documented in app/Propstack/Similar_Objects.php */
		$query_params = apply_filters( 'cfprop_similar_objects_query_params', $query_params, $immo_object );

		// remember the actual post, as the list changes it.
		$previous_post = $GLOBALS['post'] ?? null;

		self::$is_rendering = true;
		try {
			$output = Archive::get_instance()->render_objects( $query_params, array( 'per_page' => Similar_Objects_Search::MAX_OBJECTS ) );
		} finally {
			self::$is_rendering = false;

			// restore the post for the content after this widget.
			if ( $previous_post instanceof WP_Post ) {
				$GLOBALS['post'] = $previous_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- restores the previous value.
				setup_postdata( $previous_post );
			}
		}

		// return the output.
		return $output;
	}

	/**
	 * Return the params this widget supports (for the shortcode description).
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public function get_params(): array {
		$params = array();
		/**
		 * Filter the params of the widget for similar objects (for the shortcode description).
		 *
		 * @since 3.3.0 Available since 3.3.0.
		 * @param array<string,array<string,mixed>> $params The params.
		 */
		return apply_filters( 'cfprop_widget_similar_objects_params', $params );
	}

	/**
	 * Return the allowed HTML for the output of this widget (like the list of objects).
	 *
	 * @return array<string,mixed>
	 */
	public function get_allowed_html(): array {
		return Sortings::get_instance()->get_allowed_html();
	}
}
