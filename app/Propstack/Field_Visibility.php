<?php
/**
 * File to handle which fields are hidden in the frontend and which are used as content of the objects.
 *
 * @package connector-for-propstack
 */

namespace ConnectorForPropstack\Propstack;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

use ConnectorForPropstack\Plugin\Cache;
use ConnectorForPropstack\Propstack\Taxonomies\ObjectType;
use ConnectorForPropstack\Propstack\Taxonomies\ObjectTypes\Object_Type_Base;

/**
 * Object to handle which fields are hidden in the frontend and which are used as content of the objects.
 *
 * Each object type (and each taxonomy with fields) has one option per setting. It only contains the fields whose value
 * differs from the default ("on" or "off"), so new fields and changed defaults are used without any update.
 *
 * The settings work with the list of all checked fields (name => 1), which is converted on reading and saving.
 */
class Field_Visibility {
	/**
	 * Prefix of the options with the fields, which are hidden in the frontend.
	 */
	public const DISABLED = 'cfprop_disabled_fields_';

	/**
	 * Prefix of the options with the fields, which are used as content of the object.
	 */
	public const CONTENT = 'cfprop_content_fields_';

	/**
	 * Prefix of the options before version 4.0.0, which had one option per field and object type.
	 */
	private const PREVIOUS_PREFIX = 'propstack_connector_fields_';

	/**
	 * Marker to read the options without conversion.
	 *
	 * @var bool
	 */
	private bool $read_stored = false;

	/**
	 * The options (name of the option => prefix and object type or taxonomy).
	 *
	 * @var array<string,array{prefix:string,owner:Object_Type_Base|Taxonomy}>
	 */
	private array $options = array();

	/**
	 * Instance of this object.
	 *
	 * @var ?Field_Visibility
	 */
	private static ?Field_Visibility $instance = null;

	/**
	 * Constructor for this object.
	 */
	private function __construct() {}

	/**
	 * Prevent cloning of this object.
	 *
	 * @return void
	 */
	private function __clone() {}

	/**
	 * Return the instance of this Singleton object.
	 */
	public static function get_instance(): Field_Visibility {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Initialize this object.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'connector_for_propstack_settings_import', array( $this, 'import_previous_settings' ) );
	}

	/**
	 * Convert the value of an option on each reading and saving, independent of the registration of the settings (which
	 * are not registered in the frontend or during the activation).
	 *
	 * @param string                    $prefix The prefix (one of the constants DISABLED and CONTENT).
	 * @param Object_Type_Base|Taxonomy $owner  The object type or taxonomy.
	 *
	 * @return string The name of the option.
	 */
	public function add_option( string $prefix, Object_Type_Base|Taxonomy $owner ): string {
		$option_name                   = $this->get_option_name( $prefix, $owner );
		$this->options[ $option_name ] = array(
			'prefix' => $prefix,
			'owner'  => $owner,
		);
		add_filter( 'option_' . $option_name, array( $this, 'convert_on_reading' ), 20, 2 );
		add_filter( 'pre_update_option_' . $option_name, array( $this, 'convert_on_saving' ), 20, 3 );

		return $option_name;
	}

	/**
	 * Return the name of an option.
	 *
	 * @param string                    $prefix The prefix (one of the constants DISABLED and CONTENT).
	 * @param Object_Type_Base|Taxonomy $owner  The object type or taxonomy.
	 *
	 * @return string
	 */
	public function get_option_name( string $prefix, Object_Type_Base|Taxonomy $owner ): string {
		return $prefix . $this->get_key( $owner );
	}

	/**
	 * Return the key of an object type or taxonomy.
	 *
	 * @param Object_Type_Base|Taxonomy $owner The object type or taxonomy.
	 *
	 * @return string
	 */
	private function get_key( Object_Type_Base|Taxonomy $owner ): string {
		return $owner instanceof Object_Type_Base ? $owner->get_slug() : $owner->get_name();
	}

	/**
	 * Return whether a field is hidden in the frontend.
	 *
	 * @param Field_Base                $field The field.
	 * @param Object_Type_Base|Taxonomy $owner The object type or taxonomy.
	 *
	 * @return bool
	 */
	public function is_disabled( Field_Base $field, Object_Type_Base|Taxonomy $owner ): bool {
		// fields which could not be configured are never disabled.
		if ( $field->do_not_configure() ) {
			return false;
		}

		// use the saved value, if it differs from the default.
		$stored = $this->get_stored( $this->get_option_name( self::DISABLED, $owner ) );
		if ( isset( $stored[ $field->get_name() ] ) ) {
			return $this->is_on( $stored[ $field->get_name() ] );
		}

		// return the default.
		return $owner->is_field_default_disabled( $field );
	}

	/**
	 * Return whether a field is used as content of the objects.
	 *
	 * @param Field_Base       $field       The field.
	 * @param Object_Type_Base $object_type The object type.
	 *
	 * @return bool
	 */
	public function is_content( Field_Base $field, Object_Type_Base $object_type ): bool {
		// use the saved value, if it differs from the default.
		$stored = $this->get_stored( $this->get_option_name( self::CONTENT, $object_type ) );
		if ( isset( $stored[ $field->get_name() ] ) ) {
			return $this->is_on( $stored[ $field->get_name() ] );
		}

		// return the default.
		return $object_type->get_default_content_field()->get_name() === $field->get_name();
	}

	/**
	 * Return the fields of an object type or taxonomy, which could be configured.
	 *
	 * @param Object_Type_Base|Taxonomy $owner The object type or taxonomy.
	 *
	 * @return array<string,Field_Base>
	 */
	public function get_configurable_fields( Object_Type_Base|Taxonomy $owner ): array {
		$fields = array();
		foreach ( $owner->get_fields() as $field ) {
			// bail if the field should not be able to configure or visible in the frontend.
			if ( $field->hide() || $field->hide_in_frontend() || $field->do_not_configure() || '' === $field->get_name() ) {
				continue;
			}
			$fields[ $field->get_name() ] = $field;
		}
		return $fields;
	}

	/**
	 * Return the fields, which are checked by default (name => 1).
	 *
	 * @param string                    $prefix The prefix (one of the constants DISABLED and CONTENT).
	 * @param Object_Type_Base|Taxonomy $owner  The object type or taxonomy.
	 *
	 * @return array<string,int>
	 */
	public function get_defaults( string $prefix, Object_Type_Base|Taxonomy $owner ): array {
		// the fields which are used as content.
		if ( self::CONTENT === $prefix ) {
			return $owner instanceof Object_Type_Base ? array( $owner->get_default_content_field()->get_name() => 1 ) : array();
		}

		// the fields which are hidden.
		return array_fill_keys( $owner->get_default_disabled_field_names(), 1 );
	}

	/**
	 * Convert the saved value to the list of all checked fields if the option is read.
	 *
	 * @param mixed  $value       The saved value.
	 * @param string $option_name The name of the option.
	 *
	 * @return mixed
	 */
	public function convert_on_reading( mixed $value, string $option_name ): mixed {
		// bail if the saved value is requested or the option is unknown.
		if ( $this->read_stored || ! isset( $this->options[ $option_name ] ) ) {
			return $value;
		}

		// apply the saved differences on the defaults.
		$checked = $this->get_defaults( $this->options[ $option_name ]['prefix'], $this->options[ $option_name ]['owner'] );
		foreach ( is_array( $value ) ? $value : array() as $name => $state ) {
			if ( $this->is_on( $state ) ) {
				$checked[ $name ] = 1;
			} else {
				unset( $checked[ $name ] );
			}
		}

		// return the list.
		return $checked;
	}

	/**
	 * Convert the list of all checked fields to the differences to the defaults if the option is saved.
	 *
	 * @param mixed  $value       The list of all checked fields.
	 * @param mixed  $old_value   The previous list of all checked fields.
	 * @param string $option_name The name of the option.
	 *
	 * @return mixed
	 */
	public function convert_on_saving( mixed $value, mixed $old_value, string $option_name ): mixed { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed
		// bail if the option is unknown.
		if ( ! isset( $this->options[ $option_name ] ) ) {
			return $value;
		}
		$owner = $this->options[ $option_name ]['owner'];
		$value = is_array( $value ) ? $value : array();

		// the cached output depends on this setting.
		Cache::get_instance()->clear_cache();

		// bail if the value has already been converted.
		if ( $this->is_converted( $value ) ) {
			return $value;
		}

		// get the actual state.
		$defaults    = $this->get_defaults( $this->options[ $option_name ]['prefix'], $owner );
		$stored      = $this->get_stored( $option_name );
		$fields      = $this->get_configurable_fields( $owner );
		$differences = array();

		// keep the values of fields, which could not be changed at the moment (e.g. not delivered by the used API).
		foreach ( $stored as $name => $state ) {
			if ( ! isset( $fields[ $name ] ) || $fields[ $name ]->do_not_disable() ) {
				$differences[ $name ] = $this->is_on( $state ) ? 'on' : 'off';
			}
		}

		// collect all fields which differ from their default.
		foreach ( $fields as $name => $field ) {
			$checked = ! empty( $value[ $name ] );
			if ( ! $field->do_not_disable() && isset( $defaults[ $name ] ) !== $checked ) {
				$differences[ $name ] = $checked ? 'on' : 'off';
			}
		}

		// WordPress compares this with the list of all checked fields to detect a change: an empty list would be the same
		// as "no field is checked" and not be saved, so use an empty string if there is no difference.
		return empty( $differences ) ? '' : $differences;
	}

	/**
	 * Return whether the given value only contains differences to the defaults.
	 *
	 * @param mixed $value The value.
	 *
	 * @return bool
	 */
	public function is_converted( mixed $value ): bool {
		if ( ! is_array( $value ) || empty( $value ) ) {
			return false;
		}
		foreach ( $value as $state ) {
			if ( ! in_array( $state, array( 'on', 'off' ), true ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Return the value of an option as it is saved.
	 *
	 * @param string $option_name The name of the option.
	 *
	 * @return array<string,mixed>
	 */
	private function get_stored( string $option_name ): array {
		$this->read_stored = true;
		$value             = get_option( $option_name, array() );
		$this->read_stored = false;

		// ignore everything which is not the state of a field.
		return is_array( $value ) ? array_filter( $value, static fn( mixed $state ): bool => is_scalar( $state ) && '' !== $state ) : array();
	}

	/**
	 * Return whether the given saved state means "checked".
	 *
	 * @param mixed $state The state.
	 *
	 * @return bool
	 */
	private function is_on( mixed $state ): bool {
		return 'on' === $state || ( is_scalar( $state ) && 1 === absint( $state ) );
	}

	/**
	 * Return all object types and all taxonomies with fields.
	 *
	 * @return array<string,Object_Type_Base|Taxonomy>
	 */
	private function get_owners(): array {
		$owners = array();
		foreach ( ObjectType::get_instance()->get_object_types_as_objects() as $object_type ) {
			$owners[ $object_type->get_slug() ] = $object_type;
		}
		foreach ( Taxonomies::get_instance()->get_taxonomies_as_objects() as $taxonomy ) {
			if ( ! empty( $taxonomy->get_fields() ) && $taxonomy->get_name() !== ObjectType::get_instance()->get_name() ) {
				$owners[ $taxonomy->get_name() ] = $taxonomy;
			}
		}
		return $owners;
	}

	/**
	 * Return the state of a field of a taxonomy for its option before version 4.0.0.
	 *
	 * Older versions of Connector for Propstack Pro still read these options. Without this, fields which are hidden by
	 * the user (e.g. the phone number of a broker) would be visible until the Pro plugin is updated, too.
	 *
	 * @param mixed      $default_value The default value.
	 * @param Field_Base $field         The field.
	 * @param Taxonomy   $taxonomy      The taxonomy.
	 *
	 * @return int
	 */
	public function get_previous_option( mixed $default_value, Field_Base $field, Taxonomy $taxonomy ): int { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed
		return $this->is_disabled( $field, $taxonomy ) ? 1 : 0;
	}

	/**
	 * Return the name of the option for a field of a taxonomy before version 4.0.0.
	 *
	 * @param Field_Base $field    The field.
	 * @param Taxonomy   $taxonomy The taxonomy.
	 *
	 * @return string
	 */
	public function get_previous_option_name( Field_Base $field, Taxonomy $taxonomy ): string {
		return self::PREVIOUS_PREFIX . $taxonomy->get_name() . '_' . $field->get_name() . '_disabled';
	}

	/**
	 * Move the options with one value per field to one option per object type and delete the previous options.
	 *
	 * Could be run multiple times: without any previous option nothing is changed.
	 *
	 * @return void
	 */
	public function migrate(): void {
		global $wpdb;

		// get the previous options directly from the database, as these are thousands of entries.
		$results = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare( 'SELECT option_name, option_value FROM ' . $wpdb->options . ' WHERE option_name LIKE %s', $wpdb->esc_like( self::PREVIOUS_PREFIX ) . '%' ),
			ARRAY_A
		);
		$values  = array_column( (array) $results, 'option_value', 'option_name' );

		// save the values in their new options.
		$this->save_converted( $values );

		// delete the previous options and the examples, which are now read from the objects.
		$examples = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare( 'SELECT option_name FROM ' . $wpdb->options . ' WHERE option_name LIKE %s AND option_name != %s', $wpdb->esc_like( 'cfprop_example_' ) . '%', 'cfprop_example_image_id' )
		);
		$names    = array_merge( array_keys( $values ), array_map( 'strval', $examples ) );
		foreach ( array_chunk( $names, 500 ) as $chunk ) {
			$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare( 'DELETE FROM ' . $wpdb->options . ' WHERE option_name IN (' . implode( ',', array_fill( 0, count( $chunk ), '%s' ) ) . ')', $chunk ) // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
			);
			wp_cache_delete_multiple( $chunk, 'options' );
		}
		if ( ! empty( $names ) ) {
			wp_cache_delete( 'alloptions', 'options' );
		}
	}

	/**
	 * Use the values for single fields from an export of the settings before version 4.0.0.
	 *
	 * @param mixed $settings The imported settings.
	 *
	 * @return void
	 */
	public function import_previous_settings( mixed $settings ): void {
		if ( is_array( $settings ) ) {
			$this->save_converted( $settings );
		}
	}

	/**
	 * Save the given values of the previous options in the new options.
	 *
	 * @param array<int|string,mixed> $values List of values (name of the previous option => value).
	 *
	 * @return void
	 */
	private function save_converted( array $values ): void {
		foreach ( $this->convert( $values ) as $option_name => $differences ) {
			// without any difference no option is necessary.
			if ( empty( $differences ) ) {
				delete_option( $option_name );
				continue;
			}
			update_option( $option_name, $differences, true );
		}
	}

	/**
	 * Convert the values of the previous options.
	 *
	 * @param array<int|string,mixed> $values List of values (name of the previous option => value).
	 *
	 * @return array<string,array<string,string>> List of the new options with their values.
	 */
	private function convert( array $values ): array {
		$options  = array();
		$suffixes = array(
			'_disabled' => self::DISABLED,
			'_content'  => self::CONTENT,
		);

		// first use the known object types and taxonomies.
		$owners      = $this->get_owners();
		$field_names = array();
		foreach ( $owners as $key => $owner ) {
			$defaults = array(
				self::DISABLED => $this->get_defaults( self::DISABLED, $owner ),
				self::CONTENT  => $this->get_defaults( self::CONTENT, $owner ),
			);
			foreach ( $owner->get_fields() as $field ) {
				$name                 = $field->get_name();
				$field_names[ $name ] = strlen( $name );
				foreach ( $suffixes as $suffix => $prefix ) {
					$previous_name = self::PREVIOUS_PREFIX . $key . '_' . $name . $suffix;
					if ( ! array_key_exists( $previous_name, $values ) ) {
						continue;
					}

					// save only the difference to the default.
					$options[ $prefix . $key ] = $options[ $prefix . $key ] ?? array();
					$checked                   = $this->is_on( $values[ $previous_name ] );
					if ( isset( $defaults[ $prefix ][ $name ] ) !== $checked ) {
						$options[ $prefix . $key ][ $name ] = $checked ? 'on' : 'off';
					}
					unset( $values[ $previous_name ] );
				}
			}
		}

		// then keep the values of object types, which are not available at the moment (e.g. without a valid Pro license).
		unset( $field_names[''] );
		arsort( $field_names );
		foreach ( $values as $previous_name => $value ) {
			$previous_name = (string) $previous_name;
			if ( 1 !== preg_match( '/^' . self::PREVIOUS_PREFIX . '(.+)(_disabled|_content)$/', $previous_name, $matches ) ) {
				continue;
			}
			foreach ( array_keys( $field_names ) as $name ) {
				if ( str_ends_with( $matches[1], '_' . $name ) ) {
					$key = substr( $matches[1], 0, -strlen( '_' . $name ) );
					if ( ! isset( $owners[ $key ] ) ) {
						$options[ $suffixes[ $matches[2] ] . $key ][ $name ] = $this->is_on( $value ) ? 'on' : 'off';
					}
					break;
				}
			}
		}

		// return the resulting list.
		return $options;
	}
}
