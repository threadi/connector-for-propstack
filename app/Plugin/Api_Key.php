<?php
/**
 * File to handle the API key for Propstack, if it is defined as constant.
 *
 * @package connector-for-propstack
 */

namespace ConnectorForPropstack\Plugin;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

/**
 * Object to handle the API key for Propstack, if it is defined as constant.
 *
 * The API key could be defined in the wp-config.php with:
 *
 * define( 'CFPROP_API_KEY', 'your-api-key' );
 *
 * In this case the constant is used instead of the setting: every get_option() of the
 * setting returns the constant, the setting is shown readonly and is never saved, so the
 * key will not be stored in the database. This also applies to Connector for Propstack Pro,
 * as it reads the key via get_option(), too.
 */
class Api_Key {
	/**
	 * The name of the constant for the API key.
	 */
	public const CONSTANT = 'CFPROP_API_KEY';

	/**
	 * The name of the option for the API key.
	 */
	public const OPTION = 'propstack_connector_api_key';

	/**
	 * The name of the option for the fingerprint of the last used API key.
	 *
	 * Hint: it contains only a keyed hash of the API key, never the API key itself.
	 */
	public const FINGERPRINT_OPTION = 'cfprop_api_key_fingerprint';

	/**
	 * Instance of this object.
	 *
	 * @var ?Api_Key
	 */
	private static ?Api_Key $instance = null;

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
	public static function get_instance(): Api_Key {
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
		// use the constant instead of the setting.
		$this->add_filters();

		// detect a changed API key in the constant.
		add_action( 'wp_loaded', array( $this, 'check_for_changed_key' ) );
	}

	/**
	 * Add the filters which use the constant instead of the setting.
	 *
	 * @return void
	 */
	public function add_filters(): void {
		add_filter( 'pre_option_' . self::OPTION, array( $this, 'get_key_from_constant' ) );
		add_filter( 'sanitize_option_' . self::OPTION, array( $this, 'prevent_add' ), PHP_INT_MAX );
		add_filter( 'pre_update_option_' . self::OPTION, array( $this, 'prevent_save' ), PHP_INT_MAX, 2 );
	}

	/**
	 * Remove the filters which use the constant instead of the setting.
	 *
	 * Used to access the stored value of the setting, e.g. during updates of the plugin.
	 *
	 * @return void
	 */
	public function remove_filters(): void {
		remove_filter( 'pre_option_' . self::OPTION, array( $this, 'get_key_from_constant' ) );
		remove_filter( 'sanitize_option_' . self::OPTION, array( $this, 'prevent_add' ), PHP_INT_MAX );
		remove_filter( 'pre_update_option_' . self::OPTION, array( $this, 'prevent_save' ), PHP_INT_MAX );
	}

	/**
	 * Return whether the API key is defined via constant.
	 *
	 * @return bool
	 */
	public function is_defined_by_constant(): bool {
		return '' !== $this->get_constant_value();
	}

	/**
	 * Return the API key from the constant or an empty string, if it is not defined.
	 *
	 * @return string
	 */
	private function get_constant_value(): string {
		// bail if the constant is not defined.
		if ( ! defined( self::CONSTANT ) ) {
			return '';
		}

		// get the value.
		$value = constant( self::CONSTANT );

		// bail if the value is not a string.
		if ( ! is_string( $value ) ) {
			return '';
		}

		// return the cleaned value.
		return trim( $value );
	}

	/**
	 * Return the API key from the constant instead of the stored setting.
	 *
	 * @param mixed $pre_option The value to return instead of the stored value (false to use the stored value).
	 *
	 * @return mixed
	 */
	public function get_key_from_constant( mixed $pre_option ): mixed {
		// bail if the API key is not defined via constant.
		if ( ! $this->is_defined_by_constant() ) {
			return $pre_option;
		}

		// return the API key from the constant.
		return $this->get_constant_value();
	}

	/**
	 * Prevent storing an API key via add_option() while the API key is defined via constant.
	 *
	 * Hint:
	 * add_option() does not use the filter "pre_update_option_{$option}", but it sanitizes the
	 * value. update_option() is handled by prevent_save().
	 *
	 * @param mixed $value The value to save.
	 *
	 * @return mixed
	 */
	public function prevent_add( mixed $value ): mixed {
		// bail if the API key is not defined via constant.
		if ( ! $this->is_defined_by_constant() ) {
			return $value;
		}

		// store no API key.
		return '';
	}

	/**
	 * Prevent saving the setting while the API key is defined via constant.
	 *
	 * Hint:
	 * Runs after the encryption of the value. The old value is the API key from the constant
	 * (via get_option()). If the old value is returned, WordPress does not save anything.
	 *
	 * @param mixed $value     The new value.
	 * @param mixed $old_value The old value.
	 *
	 * @return mixed
	 */
	public function prevent_save( mixed $value, mixed $old_value ): mixed {
		// bail if the API key is not defined via constant.
		if ( ! $this->is_defined_by_constant() ) {
			return $value;
		}

		// return the old value to prevent the save.
		return $old_value;
	}

	/**
	 * Return the permissions an API key needs for this plugin alone, in the format "controller#action" of Propstack.
	 *
	 * @param string $api_version The API version ("v1" or "v2"), empty to use the configured one.
	 *
	 * @return array<int,string>
	 */
	public function get_own_permissions( string $api_version = '' ): array {
		// use the configured API version.
		if ( '' === $api_version ) {
			$api_version = 'v2' === get_option( 'propstack_connector_api_version' ) ? 'v2' : 'v1';
		}

		// these are necessary for both versions, as each API key is checked by requesting the statuses via API v1.
		$permissions = array( 'units#index', 'property_statuses#index' );

		// add the permissions for API v2.
		if ( 'v2' === $api_version ) {
			$permissions = array_merge( $permissions, array( 'v2_properties#index', 'v2_properties_options#index', 'v2_property_statuses#index', 'v2_brokers#index' ) );
		}

		// return the resulting list.
		return $permissions;
	}

	/**
	 * Return the permissions which are requested for a new API key, in the format "controller#action" of Propstack.
	 *
	 * Hint: Propstack rejects the complete setup link if it contains a single unknown permission. Only use names
	 * from the catalogs of Propstack. The API returns the names an API key has via GET /v2/rights.
	 *
	 * @source https://docs.propstack.de/reference/api-key-setup-link
	 *
	 * @return array<int,string>
	 */
	public function get_required_permissions(): array {
		// get the used API version.
		$api_version = 'v2' === get_option( 'propstack_connector_api_version' ) ? 'v2' : 'v1';

		// get our own permissions.
		$permissions = $this->get_own_permissions( $api_version );

		/**
		 * Filter the permissions, which are requested for a new API key via the setup link of Propstack.
		 *
		 * Format of each entry: "controller#action". Propstack rejects the complete link if one of them is unknown.
		 *
		 * @since 4.0.0 Available since 4.0.0.
		 * @param array<int,string> $permissions The permissions.
		 * @param string            $api_version The used API version ("v1" or "v2").
		 */
		$permissions = (array) apply_filters( 'cfprop_api_key_permissions', $permissions, $api_version );

		// remove entries Propstack does not accept, incl. the not allowed "all" and "controller#all".
		$permissions = array_filter( $permissions, static fn( mixed $permission ): bool => is_string( $permission ) && 1 === preg_match( '/^[a-z0-9_]+#(?!all$)[a-z0-9_]+$/', $permission ) ); // @phpstan-ignore function.alreadyNarrowedType

		// return each permission only once.
		return array_values( array_unique( $permissions ) );
	}

	/**
	 * Return the link which opens the dialog to create an API key in Propstack, with all necessary permissions preselected.
	 *
	 * The user has to save the dialog in Propstack and to copy the API key, Propstack does not send it back. The
	 * link always creates a new API key, it does not change an existing one.
	 *
	 * @return string
	 */
	public function get_setup_link(): string {
		// the name helps the user to recognize the API key in the list in Propstack.
		$host = wp_parse_url( home_url(), PHP_URL_HOST );
		$name = 'Connector for Propstack' . ( is_string( $host ) ? ' (' . $host . ')' : '' );

		// create the URL by hand, as the parameter "permission" is used multiple times.
		$url = Helper::get_propstack_api_page_url() . '?create=1&name=' . rawurlencode( $name );
		foreach ( $this->get_required_permissions() as $permission ) {
			$url .= '&permission=' . rawurlencode( $permission );
		}
		return $url;
	}

	/**
	 * Return the API key which is stored in the setting, regardless of the constant.
	 *
	 * @return string
	 */
	private function get_stored_key(): string {
		// take our filter out of the way.
		remove_filter( 'pre_option_' . self::OPTION, array( $this, 'get_key_from_constant' ) );

		// get the stored (decrypted) value.
		$value = get_option( self::OPTION, '' );

		// put our filter back.
		add_filter( 'pre_option_' . self::OPTION, array( $this, 'get_key_from_constant' ) );

		// return the value.
		return is_string( $value ) ? $value : '';
	}

	/**
	 * Return the fingerprint of an API key.
	 *
	 * @param string $key The API key.
	 *
	 * @return string
	 */
	private function get_fingerprint( string $key ): string {
		// bail if no key is given.
		if ( '' === $key ) {
			return '';
		}

		// return the keyed hash of the API key.
		return hash_hmac( 'sha256', $key, wp_salt( 'auth' ) );
	}

	/**
	 * Detect a changed API key in the constant and inform other components about it.
	 *
	 * Changes of the setting are detected by the hooks of WordPress for options. Changes of
	 * the constant are not, so we compare a fingerprint of the API key in the constant with
	 * the fingerprint of the API key used before. Cases:
	 * - the constant is defined for the first time: compare with the stored setting.
	 * - the value of the constant has been changed: compare with the last fingerprint.
	 * - the constant has been removed: compare the last fingerprint with the stored setting.
	 *
	 * @return void
	 */
	public function check_for_changed_key(): void {
		// get the last fingerprint.
		$last_fingerprint = get_option( self::FINGERPRINT_OPTION, '' );
		$last_fingerprint = is_string( $last_fingerprint ) ? $last_fingerprint : '';

		// bail if the API key is not defined via constant and was not defined via constant before.
		if ( ! $this->is_defined_by_constant() && '' === $last_fingerprint ) {
			return;
		}

		// the constant has been removed: the stored setting is used again.
		if ( ! $this->is_defined_by_constant() ) {
			delete_option( self::FINGERPRINT_OPTION );

			// bail if the stored setting contains the same key.
			if ( hash_equals( $last_fingerprint, $this->get_fingerprint( $this->get_stored_key() ) ) ) {
				return;
			}

			// inform about the change.
			$this->fire_change();
			return;
		}

		// get the fingerprint of the API key in the constant.
		$fingerprint = $this->get_fingerprint( $this->get_constant_value() );

		// bail if the API key has not been changed.
		if ( hash_equals( $fingerprint, $last_fingerprint ) ) {
			return;
		}

		// save the new fingerprint.
		update_option( self::FINGERPRINT_OPTION, $fingerprint, true );

		// on first use of the constant: compare with the stored setting.
		if ( '' === $last_fingerprint && hash_equals( $fingerprint, $this->get_fingerprint( $this->get_stored_key() ) ) ) {
			return;
		}

		// inform about the change.
		$this->fire_change();
	}

	/**
	 * Inform other components about the changed API key.
	 *
	 * @return void
	 */
	private function fire_change(): void {
		/**
		 * Run if the used API key has been changed via the constant "CFPROP_API_KEY".
		 *
		 * Hint: changes of the setting are announced by the hooks "add_option_propstack_connector_api_key"
		 * and "update_option_propstack_connector_api_key" of WordPress.
		 *
		 * @since 4.0.0 Available since 4.0.0.
		 */
		do_action( 'cfprop_api_key_changed' );
	}
}
