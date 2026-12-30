<?php
/**
 * Tests for the check of the permissions of the API key.
 *
 * @package connector-for-propstack
 */

namespace ConnectorForPropstack\Tests\Unit\Plugin;

use ConnectorForPropstack\Dependencies\easyTransientsForWordPress\Transients;
use ConnectorForPropstack\Plugin\Api_Key_Permissions;
use ConnectorForPropstack\Propstack\Propstack;
use ConnectorForPropstack\Tests\ConnectorForPropstackTestCase;

/**
 * Object to test the check of the permissions of the API key.
 */
class ApiKeyPermissions extends ConnectorForPropstackTestCase {
	/**
	 * The permissions the simulated Propstack returns.
	 *
	 * @var array<int,string>
	 */
	private array $permissions = array( 'units#index', 'property_statuses#index' );

	/**
	 * The HTTP status the simulated Propstack returns.
	 *
	 * @var int
	 */
	private int $status = 200;

	/**
	 * The requested URLs.
	 *
	 * @var array<int,string>
	 */
	private array $requests = array();

	/**
	 * Prepare each test.
	 *
	 * @return void
	 */
	public function set_up(): void {
		parent::set_up();
		update_option( 'propstack_connector_api_version', 'v1' );
		update_option( 'propstack_connector_api_key', '' );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		add_filter( 'pre_http_request', array( $this, 'simulate_propstack' ), 1, 3 );
	}

	/**
	 * Clean up after each test.
	 *
	 * @return void
	 */
	public function tear_down(): void {
		remove_filter( 'pre_http_request', array( $this, 'simulate_propstack' ), 1 );
		remove_all_filters( 'cfprop_api_key_expected_permissions' );
		update_option( 'propstack_connector_api_key', '' );
		Api_Key_Permissions::get_instance()->delete_hint();
		wp_set_current_user( 0 );
		parent::tear_down();
	}

	/**
	 * Simulate the answers of Propstack.
	 *
	 * @param mixed               $response The response.
	 * @param array<string,mixed> $args     The arguments.
	 * @param string              $url      The URL.
	 *
	 * @return mixed
	 */
	public function simulate_propstack( mixed $response, array $args, string $url ): mixed {
		if ( ! str_starts_with( $url, 'https://api.propstack.de/' ) ) {
			return $response;
		}
		$this->requests[] = $url;
		return array(
			'headers'  => array(),
			'body'     => (string) wp_json_encode( array( 'data' => array( 'name' => 'Test', 'permissions' => $this->permissions ) ) ),
			'response' => array( 'code' => $this->status, 'message' => '' ),
			'cookies'  => array(),
			'filename' => null,
		);
	}

	/**
	 * Return the message of the hint, empty if it does not exist.
	 *
	 * @return string
	 */
	private function get_hint(): string {
		$hint = get_transient( Api_Key_Permissions::HINT );
		return is_array( $hint ) ? (string) $hint['message'] : '';
	}

	/**
	 * Return a key with a valid format.
	 *
	 * @param string $char The character to use.
	 *
	 * @return string
	 */
	private function get_key( string $char = 'a' ): string {
		return str_repeat( $char, 40 );
	}

	/**
	 * Test that the setup saves a complete key with a single request.
	 *
	 * @return void
	 */
	public function test_complete_key_is_saved_with_one_request(): void {
		$this->assertSame( array(), Propstack::rest_validate_key( $this->get_key() ) );
		$this->assertSame( $this->get_key(), get_option( 'propstack_connector_api_key' ) );
		$this->assertSame( array( Api_Key_Permissions::API_URL ), $this->requests );
		$this->assertSame( '', $this->get_hint() );
	}

	/**
	 * Test that the setup names the missing permission as plain text and does not save the key.
	 *
	 * @return void
	 */
	public function test_setup_names_missing_permission(): void {
		$this->permissions = array( 'property_statuses#index', 'projects#index' );
		$result            = Propstack::rest_validate_key( $this->get_key() );
		$this->assertSame( 'missing_permissions', $result['error'] );
		$this->assertStringContainsString( 'in Propstack: Objects.', $result['text'] );
		$this->assertSame( wp_strip_all_tags( $result['text'] ), $result['text'] );
		$this->assertSame( '', get_option( 'propstack_connector_api_key' ) );
	}

	/**
	 * Test the permissions with API v2: the brokers are not mandatory.
	 *
	 * @return void
	 */
	public function test_api_v2(): void {
		update_option( 'propstack_connector_api_version', 'v2' );
		$this->permissions = array( 'units#all', 'property_statuses#all', 'v2_property_statuses#index' );
		$this->assertStringContainsString( 'Properties, Properties_options.', Propstack::rest_validate_key( $this->get_key() )['text'] );

		$this->permissions = array( 'units#all', 'property_statuses#all', 'v2_property_statuses#index', 'v2_properties#index', 'v2_properties_options#index' );
		$this->assertSame( array(), Propstack::rest_validate_key( $this->get_key() ) );
		$this->assertStringContainsString( '<em>Brokers</em>', $this->get_hint() );
	}

	/**
	 * Test that a key saved in the settings is checked, incl. the permissions of other plugins.
	 *
	 * @return void
	 */
	public function test_hint_after_saving_the_settings(): void {
		add_filter( 'cfprop_api_key_expected_permissions', static fn( array $permissions ): array => array_merge( $permissions, array( 'projects#index' ) ) );
		update_option( 'propstack_connector_api_key', $this->get_key() );
		$this->assertStringContainsString( '<em>projects#index</em>', $this->get_hint() );
		$this->assertStringNotContainsString( $this->get_key(), $this->get_hint() );

		// the permission has been added in Propstack.
		$this->permissions[] = 'projects#index';
		do_action( 'cfprop_import_object_before_start', \ConnectorForPropstack\Plugin\ProcessHandler::get_instance(), new \ConnectorForPropstack\Propstack\Imports\v1\Objects() );
		$this->assertSame( '', $this->get_hint() );

		// without a hint, an import does not check the key.
		$amount = count( $this->requests );
		Api_Key_Permissions::get_instance()->check_existing_hint();
		$this->assertCount( $amount, $this->requests );
	}

	/**
	 * Test that a not accepted key is named, but not a problem of Propstack.
	 *
	 * @return void
	 */
	public function test_not_accepted_key_and_unreachable_propstack(): void {
		$this->status = 500;
		update_option( 'propstack_connector_api_key', $this->get_key( 'b' ) );
		$this->assertSame( '', $this->get_hint() );

		$this->status = 401;
		update_option( 'propstack_connector_api_key', $this->get_key( 'c' ) );
		$this->assertStringContainsString( 'does not accept your API key', $this->get_hint() );

		// removing the key also removes the hint, without a request.
		$amount = count( $this->requests );
		update_option( 'propstack_connector_api_key', '' );
		$this->assertSame( '', $this->get_hint() );
		$this->assertCount( $amount, $this->requests );
	}

	/**
	 * Test that a dismissed hint is only shown again for a new key.
	 *
	 * @return void
	 */
	public function test_dismissed_hint_is_shown_again_for_new_key(): void {
		$this->permissions = array( 'units#index' );
		update_option( 'propstack_connector_api_key', $this->get_key() );
		Transients::get_instance()->get_transient_by_name( Api_Key_Permissions::HINT )->set_dismissed_until( time() + DAY_IN_SECONDS );

		Api_Key_Permissions::get_instance()->check();
		$this->assertTrue( Transients::get_instance()->get_transient_by_name( Api_Key_Permissions::HINT )->is_dismissed() );

		update_option( 'propstack_connector_api_key', $this->get_key( 'd' ) );
		$this->assertFalse( Transients::get_instance()->get_transient_by_name( Api_Key_Permissions::HINT )->is_dismissed() );
		$this->assertNotSame( '', $this->get_hint() );
	}
}
