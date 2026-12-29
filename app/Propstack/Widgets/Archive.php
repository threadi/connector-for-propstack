<?php
/**
 * File to handle the archive widget.
 *
 * @package connector-for-propstack
 */

namespace ConnectorForPropstack\Propstack\Widgets;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

use ConnectorForPropstack\Plugin\Languages;
use ConnectorForPropstack\Plugin\Templates;
use ConnectorForPropstack\Propstack\ImmoObjects;
use ConnectorForPropstack\Propstack\Sortings;
use ConnectorForPropstack\Propstack\Widget_Base;

/**
 * Object to handle the archive widget.
 */
class Archive extends Widget_Base {
	/**
	 * The internal name for this object.
	 *
	 * @var string
	 */
	protected string $name = 'widget_archive';

	/**
	 * Name if the setting tab where the setting field is visible.
	 *
	 * @var string
	 */
	protected string $setting_tab = '';

	/**
	 * Path to Block object.
	 *
	 * @var string
	 */
	protected string $gutenberg = '\ConnectorForPropstack\PageBuilder\Gutenberg\Blocks\Archive';

	/**
	 * Instance of this object.
	 *
	 * @var ?Archive
	 */
	private static ?Archive $instance = null;

	/**
	 * Number of lists, which are rendered at the moment (they could be nested).
	 *
	 * @var int
	 */
	private int $rendering = 0;

	/**
	 * Return the instance of this Singleton object.
	 */
	public static function get_instance(): Archive {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Return the number of objects per page in the archive widget.
	 *
	 * This value is also used for the main query of the archive of our objects, so that
	 * the pages of a paginated archive are resolvable.
	 *
	 * @return int
	 */
	public function get_posts_per_page(): int {
		$posts_per_page = 10;

		/**
		 * Filter the number of objects per page in the archive widget and the main query of the object archive.
		 *
		 * Hint: changing "posts_per_page" via "cfprop_archive_query_params" only affects the widget, not the main query.
		 *
		 * @since 3.0.0 Available since 3.0.0.
		 * @param int $posts_per_page The number of objects per page.
		 */
		return max( 1, absint( apply_filters( 'cfprop_archive_posts_per_page', $posts_per_page ) ) );
	}

	/**
	 * Return the rendered widget.
	 *
	 * @param array<string,mixed> $attributes Attributes to configure the rendering.
	 *
	 * @return string
	 */
	public function render( array $attributes ): string {
		// get the actual page number (on a static front page it is in "page", otherwise in "paged").
		$current_page = max( 1, absint( get_query_var( 'paged' ) ), absint( get_query_var( 'page' ) ) );

		// set the page to show and the number of objects per page.
		$query_params = array(
			'paged'          => $current_page,
			'posts_per_page' => $this->get_posts_per_page(),
		);
		/**
		 * Filter the archive query params, e.g., to filter the list.
		 *
		 * @param array<string,mixed> $query_params The additional query parameters for "WP_Query".
		 * @param array<string,mixed> $attributes The attributes.
		 */
		$query_params = apply_filters( 'cfprop_archive_query_params', $query_params, $attributes );

		// add settings to use the templates.
		$attributes            = $this->prepare_attributes( $attributes );
		$attributes['query']   = ImmoObjects::get_instance()->get_objects_query( $query_params );
		$attributes['sorting'] = $this->show_sorting( $attributes ) ? Sortings::get_instance()->get_output( $query_params, array( 'classes' => $this->get_sorting_classes( $attributes ) ) ) : '';

		// get pagination.
		$query                    = array(
			'base'    => str_replace( (string) PHP_INT_MAX, '%#%', esc_url( get_pagenum_link( PHP_INT_MAX ) ) ),
			'format'  => '?paged=%#%',
			'current' => $current_page,
			'total'   => $attributes['query']->max_num_pages,
		);
		$attributes['pagination'] = paginate_links( $query );
		if ( is_null( $attributes['pagination'] ) ) {
			$attributes['pagination'] = '';
		}

		// get the output.
		$content = $this->get_output( $attributes );

		// return the content.
		if ( '' === $content ) {
			return '';
		}

		/**
		 * Filter the output of the archive widget.
		 *
		 * Used by Connector for Propstack Pro, e.g. to wrap the list so it could be updated via AJAX.
		 *
		 * @since 3.0.0 Available since 3.0.0.
		 * @param string              $content    The output (sorting, list and pagination).
		 * @param array<string,mixed> $attributes The attributes of the archive widget, incl. the query ("query").
		 */
		return (string) apply_filters( 'cfprop_widget_archive_output', $content, $attributes );
	}

	/**
	 * Return the output of the given objects in the design of the list, without sorting and pagination.
	 *
	 * The list does not depend on the request: filters, sorting and page number of the visitor are not used.
	 * Without any objects, an empty string is returned.
	 *
	 * @since 3.3.0 Available since 3.3.0.
	 * @param array<string,mixed> $query_params The parameters for "WP_Query".
	 * @param array<string,mixed> $attributes   The attributes, like for the archive widget.
	 *
	 * @return string
	 */
	public function render_objects( array $query_params, array $attributes = array() ): string {
		$attributes               = $this->prepare_attributes( $attributes );
		$attributes['query']      = ImmoObjects::get_instance()->get_objects_query( $query_params );
		$attributes['sorting']    = '';
		$attributes['pagination'] = '';

		// bail if no objects are available.
		if ( ! $attributes['query']->have_posts() ) {
			return '';
		}

		// return the output.
		return $this->get_output( $attributes );
	}

	/**
	 * Return the attributes with the settings for the templates.
	 *
	 * @param array<string,mixed> $attributes The attributes.
	 *
	 * @return array<string,mixed>
	 */
	private function prepare_attributes( array $attributes ): array {
		$attributes['classes']          = trim( 'cfprop-objects default-max-width ' . ( isset( $attributes['classes'] ) && is_string( $attributes['classes'] ) ? $attributes['classes'] : '' ) );
		$attributes['listing_template'] = ! empty( $attributes['listing_template'] ) && is_string( $attributes['listing_template'] ) && array_key_exists( $attributes['listing_template'], Templates::get_instance()->get_archive_templates() ) ? $attributes['listing_template'] : 'default';
		$attributes['templates']        = ! empty( $attributes['templates'] ) ? $this->get_list_attribute( $attributes['templates'] ) : $this->get_default_templates( $attributes );
		$attributes['lang']             = Languages::get_instance()->get_current_lang();
		return $attributes;
	}

	/**
	 * Return the output of the list with the given attributes.
	 *
	 * @param array<string,mixed> $attributes The attributes, incl. the query ("query"). Contains the filtered ones afterwards.
	 *
	 * @return string
	 */
	private function get_output( array &$attributes ): string {
		/**
		 * Filter the attributes for the archive widget.
		 *
		 * @param array<string,mixed> $attributes The attributes for the archive widget.
		 */
		$attributes = apply_filters( 'cfprop_widget_archive_attributes', $attributes );

		// use only allowed template names (as they are used for hooks).
		$attributes['templates'] = \ConnectorForPropstack\Propstack\Templates::get_instance()->get_allowed_template_names( $this->get_list_attribute( $attributes['templates'] ?? array() ) );

		// collect the output.
		ob_start();

		/**
		 * Run custom actions before the output of the archive listing.
		 *
		 * @since 1.0.0 Available since 1.0.0.
		 * @param array $attributes List of attributes.
		 */
		do_action( 'cfprop_get_template_before', $attributes );

		// show the selection for the sorting above the list.
		if ( ! empty( $attributes['sorting'] ) && is_string( $attributes['sorting'] ) ) {
			echo wp_kses( $attributes['sorting'], Sortings::get_instance()->get_allowed_html() );
		}

		// use the template to generate the output.
		++$this->rendering;
		try {
			include Templates::get_instance()->get_template( 'parts/archive.php' );
		} finally {
			--$this->rendering;
		}

		// return the content.
		return (string) ob_get_clean();
	}

	/**
	 * Return whether a list of objects is rendered at the moment.
	 *
	 * @return bool
	 */
	public function is_rendering(): bool {
		return $this->rendering > 0;
	}

	/**
	 * Return the default list of template parts for each object in the list, in their order.
	 *
	 * They are used if the attribute "templates" of the widget is empty.
	 *
	 * @param array<string,mixed> $attributes The attributes of the archive widget.
	 *
	 * @return array<int,string>
	 */
	public function get_default_templates( array $attributes = array() ): array {
		$templates = array(
			'thumbnail',
			'location_object_type',
			'title',
			'values',
			'detail_link',
		);

		/**
		 * Filter the default list of template parts for each object in the list of objects.
		 *
		 * Each name is used for the action "cfprop_template_<name>". The list is only used if the widget,
		 * block or shortcode does not set its own list via the attribute "templates".
		 *
		 * @since 3.3.0 Available since 3.3.0.
		 * @param array<int,string>   $templates  List of template parts in their order.
		 * @param array<string,mixed> $attributes The attributes of the archive widget.
		 */
		$filtered = apply_filters( 'cfprop_archive_default_templates', $templates, $attributes );

		// use the list only if it is not empty.
		return empty( $filtered ) ? $templates : array_values( $filtered );
	}

	/**
	 * Return whether the selection for the sorting should be shown above the list.
	 *
	 * It could be disabled per widget via the attribute "show_sorting" (e.g. "0" in the shortcode).
	 *
	 * @param array<string,mixed> $attributes The attributes of the widget.
	 *
	 * @return bool
	 */
	private function show_sorting( array $attributes ): bool {
		$show = ! isset( $attributes['show_sorting'] ) || ! in_array( $attributes['show_sorting'], array( false, 0, '0', 'no', 'off', 'false' ), true );

		/**
		 * Filter whether the selection for the sorting is shown above the list of objects.
		 *
		 * @since 3.0.0 Available since 3.0.0.
		 * @param bool                $show       True to show it (if the sorting is enabled and useful for the list).
		 * @param array<string,mixed> $attributes The attributes of the archive widget.
		 */
		return (bool) apply_filters( 'cfprop_archive_show_sorting', $show, $attributes );
	}

	/**
	 * Return the CSS classes for the selection of the sorting, e.g. for its position.
	 *
	 * The sorting is shown on the right side above the list. With the attribute "sorting_position"
	 * set to "left" it is shown on the left side.
	 *
	 * @since 3.3.0 Available since 3.3.0.
	 * @param array<string,mixed> $attributes The attributes of the widget.
	 *
	 * @return string
	 */
	public function get_sorting_classes( array $attributes ): string {
		$position = isset( $attributes['sorting_position'] ) && is_string( $attributes['sorting_position'] ) && 'left' === $attributes['sorting_position'] ? 'left' : 'right';

		/**
		 * Filter the CSS classes for the selection of the sorting above the list of objects.
		 *
		 * @since 3.3.0 Available since 3.3.0.
		 * @param string              $classes    The CSS classes (separated by spaces).
		 * @param array<string,mixed> $attributes The attributes of the archive widget.
		 */
		return (string) apply_filters( 'cfprop_archive_sorting_classes', 'cfprop-sorting-' . $position, $attributes );
	}

	/**
	 * Return the params this widget supports (for the shortcode description).
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public function get_params(): array {
		$params = array(
			'show_sorting'     => array(
				'label'    => __( 'Set to "0" to hide the selection for the sorting above this list.', 'connector-for-propstack' ),
				'required' => false,
			),
			'sorting_position' => array(
				'label'    => __( 'Set to "left" to show the selection for the sorting on the left side above this list (default: right).', 'connector-for-propstack' ),
				'required' => false,
			),
		);

		/**
		 * Filter the params of the archive widget (for the shortcode description).
		 *
		 * @since 3.0.0 Available since 3.0.0.
		 *
		 * @param array<string,array<string,mixed>> $params The params.
		 */
		return apply_filters( 'cfprop_widget_archive_params', $params );
	}

	/**
	 * Return the allowed HTML for the output of this widget (including the form elements of the sorting).
	 *
	 * @return array<string,mixed>
	 */
	public function get_allowed_html(): array {
		return Sortings::get_instance()->get_allowed_html();
	}
}
