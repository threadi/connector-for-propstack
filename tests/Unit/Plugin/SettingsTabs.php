<?php
/**
 * Tests for the arrangement of the tabs in the settings.
 *
 * @package connector-for-propstack
 */

namespace ConnectorForPropstack\Tests\Unit\Plugin;

use ConnectorForPropstack\Plugin\Settings;
use ConnectorForPropstack\Tests\ConnectorForPropstackTestCase;
use easySettingsForWordPress\Page;
use easySettingsForWordPress\Tab;

/**
 * Object to test the arrangement of the tabs in the settings.
 */
class SettingsTabs extends ConnectorForPropstackTestCase {
	/**
	 * Prepare the test environment for each test: register the settings exactly once, like in a normal request.
	 *
	 * The preparation of the test classes runs the activation of the plugin after "init", which adds each tab again
	 * after the tabs have already been arranged.
	 *
	 * @return void
	 */
	public function set_up(): void {
		parent::set_up();

		// forget all settings and their arrangement.
		$settings = Settings::get_instance();
		foreach ( array( 'settings_obj' => null, 'arranged_tabs' => array(), 'arranged_sub_tabs' => array(), 'known_tabs' => array() ) as $name => $value ) {
			( new \ReflectionProperty( Settings::class, $name ) )->setValue( $settings, $value );
		}

		// register them again.
		do_action( 'init' );
	}

	/**
	 * Return the names of the main tabs with the names of their sub-tabs.
	 *
	 * @return array<string,array<int,string>>
	 */
	private function get_names(): array {
		$page = Settings::get_instance()->get_settings_page();
		$this->assertInstanceOf( Page::class, $page );

		$names = array();
		foreach ( $page->get_tabs() as $tab ) {
			$names[ $tab->get_name() ] = array_values( array_map( static fn( Tab $sub_tab ): string => $sub_tab->get_name(), $tab->get_tabs() ) );
		}
		return $names;
	}

	/**
	 * Test that the tabs are found at their places and only there.
	 *
	 * @return void
	 */
	public function test_places(): void {
		$names = $this->get_names();

		$this->assertContains( 'propstack_connector_basic', $names['propstack_connector_connection'] );
		$this->assertContains( 'propstack_connector_import_restrictions', $names['propstack_connector_import'] );
		$this->assertContains( 'propstack_connector_maps', $names['propstack_connector_objects'] );
		$this->assertContains( 'propstack_connector_queue', $names['propstack_connector_advanced'] );
		$this->assertArrayHasKey( 'propstack_connector_logs', $names );

		foreach ( array( 'propstack_connector_basic', 'propstack_connector_maps', 'propstack_connector_queue' ) as $name ) {
			$this->assertArrayNotHasKey( $name, $names );
		}

		// no tab is used twice.
		$sub_tabs = array_merge( ...array_values( $names ) );
		$this->assertSame( array_unique( $sub_tabs ), $sub_tabs );
	}

	/**
	 * Test that the sections of merged tabs are found in their new tab.
	 *
	 * @return void
	 */
	public function test_merged_tabs(): void {
		$setting = Settings::get_instance()->get_settings_obj()->get_setting( 'propstack_connector_timeout' );
		$this->assertNotFalse( $setting );
		$this->assertSame( 'propstack_connector_advanced_plugin_settings', $setting->get_section()->get_tab()->get_name() );
	}

	/**
	 * Test the order of the sections in the general settings: the most used ones first.
	 *
	 * @return void
	 */
	public function test_order_of_general_sections(): void {
		$section = Settings::get_instance()->get_settings_obj()->get_setting( 'propstack_connector_timeout' )->get_section();
		$names   = array_map( static fn( $section ): string => $section->get_name(), $section->get_tab()->get_sections() );
		$this->assertSame(
			array( 'propstack_connector_advanced', 'propstack_connector_debug_section', 'propstack_connector_import_export_section', 'propstack_connector_plugin_section' ),
			array_values( $names )
		);
	}

	/**
	 * Test that the help is still the last tab.
	 *
	 * @return void
	 */
	public function test_help_tab_is_unchanged(): void {
		$this->assertSame( 'help', array_key_last( $this->get_names() ) );
		$help_tab = Settings::get_instance()->get_settings_page()->get_tab( 'help' );
		$this->assertSame( 1000, $help_tab->get_position() );
		$this->assertSame( 'nav-tab-help', $help_tab->get_tab_class() );
	}

	/**
	 * Test that URLs with the previous places point to the new places.
	 *
	 * @return void
	 */
	public function test_urls(): void {
		$settings = Settings::get_instance();
		$this->assertStringContainsString( 'tab=propstack_connector_connection&subtab=propstack_connector_basic', $settings->get_url( 'propstack_connector_basic' ) );
		$this->assertStringContainsString( 'tab=propstack_connector_import&subtab=propstack_connector_import_restrictions', $settings->get_url( 'propstack_connector_objects', 'propstack_connector_import_restrictions' ) );
		$this->assertStringContainsString( 'subtab=propstack_connector_advanced_objects', $settings->get_url( 'propstack_connector_advanced', 'propstack_connector_advanced_images' ) );
		$this->assertStringEndsWith( 'tab=propstack_connector_logs', $settings->get_url( 'propstack_connector_logs' ) );
	}

	/**
	 * Test the detection of requests, which must be forwarded.
	 *
	 * @return void
	 */
	public function test_new_place_of_request(): void {
		$settings = Settings::get_instance();
		$moved    = array( 'maps' => array( 'display', 'maps' ) );
		$this->assertSame( array( 'display', 'maps' ), $settings->get_new_place_of_request( $moved, 'maps', '' ) );
		$this->assertSame( array( 'display', 'maps' ), $settings->get_new_place_of_request( $moved, 'other', 'maps' ) );
		$this->assertSame( array(), $settings->get_new_place_of_request( $moved, 'display', 'maps' ) );
		$this->assertSame( array(), $settings->get_new_place_of_request( $moved, 'logs', '' ) );
	}
}
