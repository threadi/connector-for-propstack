<?php
/**
 * File for tests against \ConnectorForPropstack\Propstack\Field_Visibility.
 *
 * @package connector-for-propstack
 */

namespace ConnectorForPropstack\Tests\Unit\Propstack;

use ConnectorForPropstack\Plugin\Settings;
use ConnectorForPropstack\Propstack\Field_Visibility;
use ConnectorForPropstack\Propstack\Fields;
use ConnectorForPropstack\Propstack\Fields_Table;
use ConnectorForPropstack\Propstack\Taxonomies\ObjectTypes\Apartment;
use ConnectorForPropstack\Tests\ConnectorForPropstackTestCase;

/**
 * Object for tests against \ConnectorForPropstack\Propstack\Field_Visibility.
 */
class FieldVisibility extends ConnectorForPropstackTestCase {
	/**
	 * The option for the hidden fields of apartments.
	 *
	 * @var string
	 */
	private const OPTION = 'cfprop_disabled_fields_apartment';

	/**
	 * Return the value as it is saved in the database.
	 *
	 * @param string $name The name of the option.
	 *
	 * @return mixed
	 */
	private function get_saved( string $name = self::OPTION ): mixed {
		global $wpdb;
		return maybe_unserialize( $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM $wpdb->options WHERE option_name = %s", $name ) ) );
	}

	/**
	 * Return whether a field is hidden for apartments.
	 *
	 * @param string $name The name of the field.
	 *
	 * @return bool
	 */
	private function is_disabled( string $name ): bool {
		$fields = Field_Visibility::get_instance()->get_configurable_fields( new Apartment() );
		$this->assertArrayHasKey( $name, $fields );
		return Fields::get_instance()->is_field_disabled_for_object_type( $fields[ $name ], new Apartment() );
	}

	/**
	 * Test that only the differences to the defaults are saved, while the option returns all checked fields.
	 *
	 * @return void
	 */
	public function test_only_differences_are_saved(): void {
		$defaults = Field_Visibility::get_instance()->get_defaults( Field_Visibility::DISABLED, new Apartment() );
		$this->assertArrayHasKey( 'address', $defaults );
		delete_option( self::OPTION );
		$this->assertTrue( $this->is_disabled( 'address' ) );
		$this->assertFalse( $this->is_disabled( 'city' ) );

		// show the address and hide the city.
		$checked = $defaults;
		unset( $checked['address'] );
		$checked['city'] = 1;
		update_option( self::OPTION, $checked );
		$this->assertEquals( array( 'address' => 'off', 'city' => 'on' ), $this->get_saved() );
		$this->assertEquals( $checked, get_option( self::OPTION ) );
		$this->assertFalse( $this->is_disabled( 'address' ) );
		$this->assertTrue( $this->is_disabled( 'city' ) );

		// use the defaults again.
		update_option( self::OPTION, $defaults );
		$this->assertEmpty( $this->get_saved() );
		$this->assertEquals( $defaults, get_option( self::OPTION ) );
	}

	/**
	 * Test that all changes are saved if no default is used and then all defaults are used in addition.
	 *
	 * @return void
	 */
	public function test_defaults_could_be_added_again(): void {
		$defaults = Field_Visibility::get_instance()->get_defaults( Field_Visibility::DISABLED, new Apartment() );
		update_option( self::OPTION, array( 'city' => 1 ) );
		$this->assertFalse( $this->is_disabled( 'address' ) );
		update_option( self::OPTION, array_merge( $defaults, array( 'city' => 1 ) ) );
		$this->assertTrue( $this->is_disabled( 'address' ) );
		$this->assertTrue( $this->is_disabled( 'city' ) );

		// nothing is hidden.
		update_option( self::OPTION, array() );
		$this->assertFalse( $this->is_disabled( 'address' ) );

		// the same for the content: uncheck the only default and check it again.
		$option = 'cfprop_content_fields_apartment';
		update_option( $option, array() );
		$this->assertSame( array( 'description_note' => 'off' ), $this->get_saved( $option ) );
		$this->assertSame( array(), get_option( $option ) );
		update_option( $option, array( 'description_note' => 1 ) );
		$this->assertSame( array( 'description_note' => 1 ), get_option( $option ) );
	}

	/**
	 * Test the values as they are submitted by the form.
	 *
	 * @return void
	 */
	public function test_sanitizing(): void {
		update_option( self::OPTION, array( 'city' => 1 ) );
		$field = Settings::get_instance()->get_settings_obj()->get_setting( self::OPTION )->get_field();

		// readonly fields are not submitted: the value is kept.
		$this->assertArrayHasKey( 'city', $field->default_sanitize_callback( null ) );

		// nothing is checked.
		$this->assertSame( array(), $field->default_sanitize_callback( '' ) );

		// unknown and unchecked fields are ignored.
		$this->assertSame( array( 'city' => 1 ), $field->default_sanitize_callback( array( 'city' => '1', 'zip_code' => '0', 'unknown' => '1' ) ) );

		// the differences are not changed.
		$this->assertSame( array( 'city' => 'off' ), $field->default_sanitize_callback( array( 'city' => 'off' ) ) );
	}

	/**
	 * Test all with completely registered settings, like in the backend.
	 *
	 * @return void
	 */
	public function test_with_registered_settings(): void {
		$field = Settings::get_instance()->get_settings_obj()->get_setting( self::OPTION )->get_field();
		foreach ( array( self::OPTION, 'cfprop_content_fields_apartment' ) as $option ) {
			register_setting( 'cfprop_test', $option, array( 'type' => 'array', 'default' => Settings::get_instance()->get_settings_obj()->get_setting( $option )->get_default(), 'sanitize_callback' => array( Settings::get_instance()->get_settings_obj()->get_setting( $option )->get_field(), 'default_sanitize_callback' ) ) );
		}
		$this->assertInstanceOf( Fields_Table::class, $field );
		$this->test_defaults_could_be_added_again();
		$this->test_migration();
		foreach ( array( self::OPTION, 'cfprop_content_fields_apartment' ) as $option ) {
			unregister_setting( 'cfprop_test', $option );
		}
	}

	/**
	 * Test the migration of the previous options.
	 *
	 * @return void
	 */
	public function test_migration(): void {
		$prefix = 'propstack_connector_fields_';
		$values = array(
			$prefix . 'apartment'                            => array(),
			$prefix . 'apartment_address_disabled'           => '0',
			$prefix . 'apartment_short_address_disabled'     => '1',
			$prefix . 'apartment_city_disabled'              => '1',
			$prefix . 'apartment_zip_code_disabled'          => '0',
			$prefix . 'apartment_description_note_content'   => '1',
			$prefix . 'apartment_location_note_content'      => '1',
			$prefix . 'cfprop_object_broker_name_disabled'   => '1',
			$prefix . 'unknown_type_short_address_disabled'  => '1',
			'cfprop_example_city_de'                         => 'Leipzig',
		);
		foreach ( $values as $name => $value ) {
			update_option( $name, $value );
		}
		update_option( 'cfprop_example_image_id', 42 );

		Field_Visibility::get_instance()->migrate();

		// the values are taken over.
		$this->assertFalse( $this->is_disabled( 'address' ) );
		$this->assertTrue( $this->is_disabled( 'city' ) );
		$this->assertFalse( $this->is_disabled( 'zip_code' ) );
		$this->assertArrayNotHasKey( 'zip_code', $this->get_saved() );
		$this->assertSame( array( 'location_note' => 'on' ), $this->get_saved( 'cfprop_content_fields_apartment' ) );
		$this->assertSame( array( 'name' => 'on' ), $this->get_saved( 'cfprop_disabled_fields_cfprop_object_broker' ) );

		// the values of unknown object types are kept, with the longest matching name of a field.
		$this->assertSame( array( 'short_address' => 'on' ), $this->get_saved( 'cfprop_disabled_fields_unknown_type' ) );

		// the previous options are deleted, but not the example image.
		foreach ( array_keys( $values ) as $name ) {
			$this->assertNull( $this->get_saved( $name ) );
		}
		$this->assertSame( 42, absint( get_option( 'cfprop_example_image_id' ) ) );

		// another run does not change anything.
		$saved = $this->get_saved();
		Field_Visibility::get_instance()->migrate();
		$this->assertSame( $saved, $this->get_saved() );
	}

	/**
	 * Test that settings from an export of an older version are used.
	 *
	 * @return void
	 */
	public function test_import_of_previous_settings(): void {
		do_action( 'connector_for_propstack_settings_import', array( 'propstack_connector_fields_apartment_city_disabled' => 1 ) );
		$this->assertTrue( $this->is_disabled( 'city' ) );
	}

	/**
	 * Test that older versions of the Pro plugin get the state of the fields of a broker.
	 *
	 * @return void
	 */
	public function test_previous_options_of_broker(): void {
		$prefix = 'propstack_connector_fields_cfprop_object_broker_';

		$this->assertSame( 0, absint( get_option( $prefix . 'name_disabled' ) ) );
		update_option( 'cfprop_disabled_fields_cfprop_object_broker', array( 'name' => 1 ) );
		$this->assertSame( 1, absint( get_option( $prefix . 'name_disabled' ) ) );
	}

	/**
	 * Test the table and that the values are kept as long as the field is readonly.
	 *
	 * @return void
	 */
	public function test_table(): void {
		$setting = Settings::get_instance()->get_settings_obj()->get_setting( self::OPTION );
		$this->assertNotFalse( $setting );
		$field = $setting->get_field();
		$this->assertInstanceOf( Fields_Table::class, $field );
		$this->assertTrue( $field->is_readonly() );

		ob_start();
		$field->display( array( 'setting' => $setting ) );
		$html = (string) ob_get_clean();
		$this->assertStringContainsString( '<details class="cfprop-fields-group" open>', $html );
		$this->assertStringContainsString( 'name="cfprop_disabled_fields_apartment[city]"', $html );
		$this->assertStringContainsString( 'name="cfprop_content_fields_apartment[city]"', $html );
		$this->assertSame( count( Field_Visibility::get_instance()->get_configurable_fields( new Apartment() ) ), substr_count( $html, '<tr data-field=' ) );

		// the checked fields are marked.
		$this->assertMatchesRegularExpression( '/name="cfprop_disabled_fields_apartment\[address\]"[^>]* checked=/', $html );
		$this->assertDoesNotMatchRegularExpression( '/name="cfprop_disabled_fields_apartment\[city\]"[^>]* checked=/', $html );
		$this->assertMatchesRegularExpression( '/name="cfprop_content_fields_apartment\[description_note\]"[^>]* checked=/', $html );

		// the DataView gets the category and the internal name of each field.
		$this->assertStringContainsString( '<code>city</code>', $field->get_options()['city']['description'] );

		// the second column is not shown twice.
		$content = Settings::get_instance()->get_settings_obj()->get_setting( 'cfprop_content_fields_apartment' );
		ob_start();
		$content->get_field()->display( array( 'setting' => $content ) );
		$this->assertSame( '', ob_get_clean() );
	}

	/**
	 * Test that the examples are read from the imported objects, starting with the object changed last.
	 *
	 * @return void
	 */
	public function test_examples(): void {
		$lang = \ConnectorForPropstack\Plugin\Languages::get_instance()->get_current_lang();
		foreach ( array( array( '2026-01-02', $lang, 'Leipzig', '' ), array( '2026-01-01', $lang, 'Dresden', '04107' ), array( '2026-01-03', 'xx', 'Paris', '75001' ) ) as $object ) {
			$post_id = self::factory()->post->create( array( 'post_type' => 'cfprop_object', 'post_status' => 'publish', 'post_date' => $object[0] . ' 10:00:00' ) );
			update_post_meta( $post_id, 'language_code', $object[1] );
			update_post_meta( $post_id, 'city', $object[2] );
			update_post_meta( $post_id, 'zip_code', $object[3] );
		}

		// use a new object, as the examples are only loaded once.
		$fields = ( new \ReflectionClass( Fields::class ) )->newInstanceWithoutConstructor();
		$this->assertSame( 'Leipzig', $fields->get_example( 'city' ) );
		$this->assertSame( '04107', $fields->get_example( 'zip_code' ) );
		$this->assertSame( '', $fields->get_example( 'region' ) );
	}
}
