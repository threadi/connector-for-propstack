<?php
/**
 * Tests for the choice how to get the API key during the setup and the setup link of Propstack.
 *
 * @package connector-for-propstack
 */

namespace ConnectorForPropstack\Tests\Unit\Plugin;

use ConnectorForPropstack\Plugin\Api_Key;
use ConnectorForPropstack\Plugin\Setup;
use ConnectorForPropstack\Tests\ConnectorForPropstackTestCase;

/**
 * Object to test the choice how to get the API key during the setup.
 */
class SetupMode extends ConnectorForPropstackTestCase {
	/**
	 * Return the steps of the setup, for the given choice in the first step.
	 *
	 * @param string $mode The choice.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	private function get_steps( string $mode ): array {
		update_option( Setup::MODE_OPTION, $mode );
		$setup = Setup::get_instance();
		$setup->set_config();
		return ( new \ReflectionProperty( Setup::class, 'setup' ) )->getValue( $setup );
	}

	/**
	 * Return the values of the parameter "permission" in the setup link.
	 *
	 * @return array<int,string>
	 */
	private function get_permissions_from_link(): array {
		$link = Api_Key::get_instance()->get_setup_link();
		$this->assertStringNotContainsString( '#', $link );
		preg_match_all( '/&permission=([^&]+)/', $link, $matches );
		return array_map( 'rawurldecode', $matches[1] );
	}

	/**
	 * Test that the first step offers both ways.
	 *
	 * @return void
	 */
	public function test_first_step_offers_both_ways(): void {
		$steps = $this->get_steps( '' );
		$this->assertSame( array( 1, 2, 3 ), array_keys( $steps ) );
		$this->assertSame( array( 'existing', 'auto' ), array_column( $steps[1][ Setup::MODE_OPTION ]['options'], 'value' ) );
		$this->assertArrayHasKey( 'runSetup', $steps[3] );
	}

	/**
	 * Test that the second step always asks for the API key and shows the link only for the automatic way.
	 *
	 * @return void
	 */
	public function test_second_step_depends_on_choice(): void {
		$existing = $this->get_steps( 'existing' )[2];
		$this->assertTrue( $existing[ Api_Key::OPTION ]['required'] );
		$this->assertArrayNotHasKey( 'cfprop_setup_link', $existing );

		$auto = $this->get_steps( 'auto' )[2];
		$this->assertTrue( $auto[ Api_Key::OPTION ]['required'] );
		$this->assertStringContainsString( 'permission=units%23index', $auto['cfprop_setup_link']['text'] );
	}

	/**
	 * Test that only known choices are saved.
	 *
	 * @return void
	 */
	public function test_sanitize_mode(): void {
		$setup = Setup::get_instance();
		$this->assertSame( 'auto', $setup->sanitize_mode( 'auto' ) );
		$this->assertSame( 'existing', $setup->sanitize_mode( 'existing' ) );
		$this->assertSame( '', $setup->sanitize_mode( 'other' ) );
		$this->assertSame( '', $setup->sanitize_mode( array( 'auto' ) ) );
	}

	/**
	 * Test the link for both API versions.
	 *
	 * @return void
	 */
	public function test_setup_link(): void {
		update_option( 'propstack_connector_api_version', 'v1' );
		$this->assertStringStartsWith( 'https://crm.propstack.de/app/admin/api_keys?create=1&name=Connector%20for%20Propstack%20%28', Api_Key::get_instance()->get_setup_link() );
		$this->assertSame( array( 'units#index', 'property_statuses#index' ), $this->get_permissions_from_link() );

		update_option( 'propstack_connector_api_version', 'v2' );
		$this->assertSame( array( 'units#index', 'property_statuses#index', 'v2_properties#index', 'v2_properties_options#index', 'v2_property_statuses#index', 'v2_brokers#index' ), $this->get_permissions_from_link() );
	}

	/**
	 * Test that permissions, which would let Propstack reject the link, are removed.
	 *
	 * @return void
	 */
	public function test_not_allowed_permissions_are_removed(): void {
		update_option( 'propstack_connector_api_version', 'v1' );
		$filter = static fn( array $permissions ): array => array_merge( $permissions, array( 'all', 'units#all', 'units#index', 'Units Index', 5, 'projects#index' ) );
		add_filter( 'cfprop_api_key_permissions', $filter );
		$this->assertSame( array( 'units#index', 'property_statuses#index', 'projects#index' ), $this->get_permissions_from_link() );
		remove_filter( 'cfprop_api_key_permissions', $filter );
	}
}
