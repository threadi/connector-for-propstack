<?php
/**
 * File to handle our own custom taxonomy "cfprop_object_status".
 *
 * @package connector-for-propstack
 */

namespace ConnectorForPropstack\Propstack\Taxonomies;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

use ConnectorForPropstack\Propstack\Taxonomy;

/**
 * Object to handle this custom taxonomy.
 */
class Status extends Taxonomy {
	/**
	 * Define the taxonomy name.
	 *
	 * @var string
	 */
	protected string $name = 'cfprop_object_status';

	/**
	 * The API field name to assign a term of this taxonomy to an object.
	 *
	 * @var string
	 */
	protected string $api_field = 'property_status';

	/**
	 * The API field name to assign a term of this taxonomy to an object.
	 *
	 * @var string
	 */
	protected string $api_sub_field = 'id';

	/**
	 * Instance of this object.
	 *
	 * @var ?Status
	 */
	private static ?Status $instance = null;

	/**
	 * Constructor for this object.
	 */
	private function __construct() {}

	/**
	 * Prevent cloning of this object.
	 *
	 * @return void
	 */
	private function __clone() { }

	/**
	 * Return the instance of this Singleton object.
	 */
	public static function get_instance(): Status {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Hide this taxonomy in any menu.
	 *
	 * @return void
	 */
	public function register(): void {
		add_filter( 'cfprop_taxonomy_cfprop_object_status', array( $this, 'hide' ) );
		parent::register();
	}

	/**
	 * Return the labels for this taxonomy.
	 *
	 * @return array<string,string>
	 */
	protected function get_labels(): array {
		return array(
			'name' => _x( 'Object state', 'taxonomy general name', 'connector-for-propstack' ),
		);
	}

	/**
	 * Return the term ID by the given value from API.
	 *
	 * The import of states via API v2 saves the Propstack-ID of a state in the term meta "id",
	 * not in "api". This is used if no term with the value in "api" exists.
	 *
	 * @param mixed  $value The value from API.
	 * @param string $language_code The language code of the term.
	 *
	 * @return int|false
	 */
	public function get_term_id_by_api_value( mixed $value, string $language_code ): int|false {
		// get the term by its value in "api".
		$term_id = parent::get_term_id_by_api_value( $value, $language_code );

		// return it, if one has been found.
		if ( is_int( $term_id ) ) {
			return $term_id;
		}

		// bail if the value is not an ID.
		if ( ! is_numeric( $value ) ) {
			return false;
		}

		// get the term by the Propstack-ID of the state.
		return \ConnectorForPropstack\Propstack\States::get_instance()->get_term_id_by_id( absint( $value ), $language_code );
	}

	/**
	 * Change the setting for this taxonomy to hide it.
	 *
	 * @param array<string,mixed> $taxonomy_array The settings.
	 *
	 * @return array<string,mixed>
	 */
	public function hide( array $taxonomy_array ): array {
		$taxonomy_array['show_ui']           = false;
		$taxonomy_array['show_in_menu']      = false;
		$taxonomy_array['show_admin_column'] = false;
		$taxonomy_array['show_tagcloud']     = false;
		return $taxonomy_array;
	}
}
