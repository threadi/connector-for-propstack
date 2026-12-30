<?php
/**
 * File to check the permissions of the API key for Propstack.
 *
 * @package connector-for-propstack
 */

namespace ConnectorForPropstack\Plugin;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

use ConnectorForPropstack\Dependencies\easyTransientsForWordPress\Transients;
use ConnectorForPropstack\Propstack\ApiRequest;

/**
 * Object to check the permissions of the API key for Propstack.
 *
 * Propstack returns all permissions of an API key with a single request. We compare them with the necessary ones and
 * show a hint if some are missing, so the user does not have to search for the reason of a failed import.
 *
 * Connector for Propstack Pro uses this check, too. It adds its own permissions via filter.
 */
class Api_Key_Permissions {
	/**
	 * The URL which returns the permissions of the used API key. It also returns the ones for the API v1.
	 *
	 * @source https://api.propstack.de/docs/index.html
	 */
	public const API_URL = 'https://api.propstack.de/v2/rights';

	/**
	 * The name of the hint about missing permissions.
	 *
	 * Hint: the name was introduced by Connector for Propstack Pro 4.0.0, it is kept to replace its hints.
	 */
	public const HINT = 'propstack_connector_pro_api_key_permissions';

	/**
	 * The result of the last request, used only once.
	 *
	 * The setup checks an API key before it is saved, saving it starts the next check in the same request.
	 *
	 * @var array{key:string,permissions:array<int,string>}|null
	 */
	private ?array $last_result = null;

	/**
	 * The HTTP status of the last request.
	 *
	 * @var int
	 */
	private int $http_status = 0;

	/**
	 * Instance of this object.
	 *
	 * @var ?Api_Key_Permissions
	 */
	private static ?Api_Key_Permissions $instance = null;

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
	public static function get_instance(): Api_Key_Permissions {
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
		// check a new API key.
		add_action( 'update_option_' . Api_Key::OPTION, array( $this, 'check_changed_key' ), 20 );
		add_action( 'add_option_' . Api_Key::OPTION, array( $this, 'check_new_key' ), 20, 0 );
		add_action( 'cfprop_api_key_changed', array( $this, 'check_new_key' ), 20, 0 );

		// check whether an existing hint is still valid.
		add_action( 'cfprop_import_object_before_start', array( $this, 'check_existing_hint' ), 10, 0 );
	}

	/**
	 * Return the permissions the import needs in any case.
	 *
	 * @return array<int,string>
	 */
	public function get_mandatory_permissions(): array {
		// hint: with API v2 the import also works without the data of the brokers.
		return array_values( array_diff( Api_Key::get_instance()->get_own_permissions(), array( 'v2_brokers#index' ) ) );
	}

	/**
	 * Return the permissions the API key should have, incl. the ones of other plugins.
	 *
	 * @return array<int,string>
	 */
	private function get_expected_permissions(): array {
		$permissions = Api_Key::get_instance()->get_own_permissions();

		/**
		 * Filter the permissions the API key should have. If one is missing, a hint is shown.
		 *
		 * @since 4.1.0 Available since 4.1.0.
		 * @param array<int,string> $permissions The permissions, format of each entry: "controller#action".
		 */
		return array_values( array_filter( (array) apply_filters( 'cfprop_api_key_expected_permissions', $permissions ), 'is_string' ) );
	}

	/**
	 * Return the permissions of the given API key.
	 *
	 * @param string $api_key The API key.
	 *
	 * @return array<int,string>|null Null, if Propstack does not tell them, e.g. as it is not reachable.
	 */
	public function get_permissions( string $api_key ): ?array {
		// use the result of the check before saving this API key.
		if ( is_array( $this->last_result ) && $api_key === $this->last_result['key'] ) {
			$permissions       = $this->last_result['permissions'];
			$this->last_result = null;
			$this->http_status = 200;
			return $permissions;
		}
		$this->last_result = null;
		$this->http_status = 0;

		// bail if this could not be an API key.
		if ( 40 !== strlen( $api_key ) ) {
			return null;
		}

		// send the request.
		$request_object = new ApiRequest();
		$request_object->set_url( self::API_URL );
		$request_object->set_post_data( '' );
		$request_object->set_method( 'GET' );
		$request_object->set_md5( md5( self::API_URL ) );
		$request_object->set_header( array( 'X-API-KEY' => $api_key ) );
		$request_object->send();
		$this->http_status = $request_object->get_http_status();

		// bail if the request was not successful.
		if ( 200 !== $this->http_status ) {
			return null;
		}

		// get the permissions from the response.
		$data = json_decode( $request_object->get_response(), true );
		if ( ! is_array( $data ) || ! isset( $data['data'] ) || ! is_array( $data['data'] ) || ! isset( $data['data']['permissions'] ) || ! is_array( $data['data']['permissions'] ) ) {
			return null;
		}
		return array_values( array_filter( $data['data']['permissions'], 'is_string' ) );
	}

	/**
	 * Return the mandatory permissions the given API key does not have. Used before the API key is saved.
	 *
	 * @param string $api_key The API key.
	 *
	 * @return array<int,string>|null Null, if Propstack does not tell the permissions.
	 */
	public function get_missing_mandatory_permissions( string $api_key ): ?array {
		// get the permissions.
		$permissions = $this->get_permissions( $api_key );
		if ( is_null( $permissions ) ) {
			return null;
		}

		// get the missing ones.
		$missing = $this->get_missing( $this->get_mandatory_permissions(), $permissions );

		// remember the permissions for the check after saving this API key.
		if ( empty( $missing ) ) {
			$this->last_result = array(
				'key'         => $api_key,
				'permissions' => $permissions,
			);
		}

		// return the missing ones.
		return $missing;
	}

	/**
	 * Return the expected permissions, which are not part of the given ones.
	 *
	 * @param array<int,string> $expected    The expected permissions.
	 * @param array<int,string> $permissions The permissions of the API key.
	 *
	 * @return array<int,string>
	 */
	private function get_missing( array $expected, array $permissions ): array {
		return array_values(
			array_filter(
				$expected,
				static fn( string $permission ): bool => empty( array_intersect( array( $permission, strtok( $permission, '#' ) . '#all', 'all' ), $permissions ) )
			)
		);
	}

	/**
	 * Return the names of the given permissions as they are used in Propstack.
	 *
	 * @param array<int,string> $permissions The permissions.
	 *
	 * @return array<int,string>
	 */
	public function get_labels( array $permissions ): array {
		$labels = array(
			'units'                 => __( 'Objects', 'connector-for-propstack' ),
			'property_statuses'     => __( 'Object states', 'connector-for-propstack' ),
			'v2_properties'         => 'Properties',
			'v2_properties_options' => 'Properties_options',
			'v2_property_statuses'  => 'Properties_statuses',
			'v2_brokers'            => 'Brokers',
		);

		/**
		 * Filter the names of the permissions.
		 *
		 * @since 4.1.0 Available since 4.1.0.
		 * @param array<string,string> $labels The names, the index is the controller of the permission.
		 */
		$labels = (array) apply_filters( 'cfprop_api_key_permission_labels', $labels );

		// use the technical name for all others.
		$list = array();
		foreach ( $permissions as $permission ) {
			$list[] = $labels[ (string) strtok( $permission, '#' ) ] ?? $permission;
		}
		return array_values( array_unique( $list ) );
	}

	/**
	 * Check the API key if it has been changed.
	 *
	 * Hint: the API key is encrypted with a new nonce on every save, so this also runs if it has not been changed.
	 *
	 * @param mixed $old_value The API key before the update.
	 *
	 * @return void
	 */
	public function check_changed_key( mixed $old_value ): void {
		// bail if the API key has not been changed.
		if ( get_option( Api_Key::OPTION, '' ) === $old_value ) {
			return;
		}

		// check it.
		$this->check_new_key();
	}

	/**
	 * Check a new API key. A hint dismissed for the former API key is shown again.
	 *
	 * @return void
	 */
	public function check_new_key(): void {
		// remove the hint for the former API key.
		$this->delete_hint();
		Transients::get_instance()->get_transient_by_name( self::HINT )->delete_dismiss();

		// check the new one.
		$this->check();

		// show a hint if Propstack does not accept it.
		if ( 401 === $this->http_status ) {
			$this->show_hint( '<strong>' . __( 'Propstack does not accept your API key.', 'connector-for-propstack' ) . '</strong> ' . $this->get_replace_text() );
		}
	}

	/**
	 * Check the API key again if a hint is shown.
	 *
	 * @return void
	 */
	public function check_existing_hint(): void {
		// bail if no hint exists.
		if ( false === get_transient( self::HINT ) ) {
			return;
		}

		// check it.
		$this->check();
	}

	/**
	 * Check the permissions of the API key: show the hint if some are missing, remove it if not.
	 *
	 * Nothing is changed if Propstack does not tell us the permissions, e.g. as it is not reachable.
	 *
	 * @return void
	 */
	public function check(): void {
		// get the permissions.
		$api_key     = get_option( Api_Key::OPTION, '' );
		$permissions = $this->get_permissions( is_string( $api_key ) ? $api_key : '' );

		// bail if they are unknown.
		if ( is_null( $permissions ) ) {
			return;
		}

		// get the missing permissions.
		$missing = $this->get_missing( $this->get_expected_permissions(), $permissions );

		// remove the hint if nothing is missing.
		if ( empty( $missing ) ) {
			$this->delete_hint();
			return;
		}

		// show the hint.
		$text = '<strong>' . __( 'Your API key for Propstack does not have all required permissions.', 'connector-for-propstack' ) . '</strong><br>';
		/* translators: %1$s will be replaced by a list of names, e.g. "Objects, Object states". */
		$text .= sprintf( __( 'Missing permissions for: %1$s.', 'connector-for-propstack' ), '<em>' . esc_html( implode( ', ', $this->get_labels( $missing ) ) ) . '</em>' ) . '<br>';
		$text .= $this->get_replace_text() . ' ';
		/* translators: %1$s will be replaced by a URL. */
		$text .= sprintf( __( 'Or add the permissions to your existing API key <a href="%1$s" target="_blank">in Propstack (opens new window)</a>, this hint will then disappear with the next import.', 'connector-for-propstack' ), esc_url( Helper::get_propstack_api_page_url() ) );
		$this->show_hint( $text );
	}

	/**
	 * Return the text how to replace the API key.
	 *
	 * @return string
	 */
	private function get_replace_text(): string {
		// the API key could not be entered in the settings, if it is defined as constant.
		if ( Api_Key::get_instance()->is_defined_by_constant() ) {
			/* translators: %1$s will be replaced by the name of the constant. */
			return sprintf( __( 'Create a new API key with all required permissions and enter it in the constant %1$s in your wp-config.php.', 'connector-for-propstack' ), '<code>' . Api_Key::CONSTANT . '</code>' );
		}

		/* translators: %1$s will be replaced by a URL. */
		return sprintf( __( 'Create a new API key with all required permissions and enter it in <a href="%1$s">the settings</a>.', 'connector-for-propstack' ), esc_url( Settings::get_instance()->get_url( 'propstack_connector_basic' ) ) );
	}

	/**
	 * Show the hint.
	 *
	 * @param string $text The text.
	 *
	 * @return void
	 */
	private function show_hint( string $text ): void {
		$transient_obj = Transients::get_instance()->add();
		$transient_obj->set_name( self::HINT );
		$transient_obj->set_type( 'error' );
		$transient_obj->set_message( $text . '<br><br><a href="' . esc_url( Api_Key::get_instance()->get_setup_link() ) . '" class="button button-primary" target="_blank" rel="noopener">' . __( 'Create API key in Propstack (opens new window)', 'connector-for-propstack' ) . '</a>' );
		$transient_obj->set_dismissible_days( 180 );
		$transient_obj->save();
	}

	/**
	 * Remove the hint.
	 *
	 * @return void
	 */
	public function delete_hint(): void {
		Transients::get_instance()->get_transient_by_name( self::HINT )->delete();
	}
}
