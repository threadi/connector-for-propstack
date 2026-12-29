<?php
/**
 * File for handling the fields.
 *
 * @package connector-for-propstack
 */

namespace ConnectorForPropstack\Propstack;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

use easySettingsForWordPress\Fields\TextInfo;
use easySettingsForWordPress\Page;
use easySettingsForWordPress\Section;
use easySettingsForWordPress\Setting;
use ConnectorForPropstack\Plugin\Helper;
use ConnectorForPropstack\Plugin\Languages;
use ConnectorForPropstack\Plugin\Log;
use ConnectorForPropstack\Plugin\Settings;
use ConnectorForPropstack\Propstack\Fields\Main\DescriptionNote;
use ConnectorForPropstack\Propstack\Fields\Main\ObjectId;
use ConnectorForPropstack\Propstack\Fields\Main\ShortAddress;
use ConnectorForPropstack\Propstack\Taxonomies\ObjectType;
use ConnectorForPropstack\Propstack\Taxonomies\ObjectTypes\Object_Type_Base;

/**
 * Object to handle the fields.
 */
class Fields {
	/**
	 * List of fields already logged during the running import.
	 *
	 * @var array<string,bool>
	 */
	private array $logged_field_errors = array();

	/**
	 * Additional meta values collected by the fields during the running import.
	 *
	 * @var array<string,mixed>
	 */
	private array $collected_field_meta = array();

	/**
	 * The class names of the fields of objects, used as keys.
	 *
	 * @var array<string,bool>|null
	 */
	private ?array $object_field_classes = null;

	/**
	 * The amount of callbacks on the hook for the list of fields, when the list of class names has been built.
	 *
	 * @var int
	 */
	private int $object_field_callbacks = 0;

	/**
	 * The names of the fields the API v2 delivers for objects, used as keys.
	 *
	 * @var array<string,bool>|null
	 */
	private ?array $api_v2_object_fields = null;

	/**
	 * Marker whether the fields for an object are actually requested for its import.
	 *
	 * @var bool
	 */
	private bool $importing_fields = false;

	/**
	 * Cache of object types per post-ID for the frontend visibility check during this request.
	 *
	 * @var array<int,Object_Type_Base|false>
	 */
	private array $object_types_by_post_id = array();

	/**
	 * The example values of fields from the imported objects, loaded on demand.
	 *
	 * @var array<string,string>|null
	 */
	private ?array $examples = null;

	/**
	 * The amount of objects, which are used to get example values.
	 */
	private const EXAMPLE_OBJECTS = 50;

	/**
	 * Variable for the instance of this Singleton object.
	 *
	 * @var ?Fields
	 */
	private static ?Fields $instance = null;

	/**
	 * Constructor, not used as this a Singleton object.
	 */
	protected function __construct() {}

	/**
	 * Prevent cloning of this object.
	 *
	 * @return void
	 */
	private function __clone() {}

	/**
	 * Return the instance of this Singleton object.
	 */
	public static function get_instance(): Fields {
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
		// initialize the field categories.
		FieldCategories::get_instance()->init();

		// initialize the settings for the visibility of fields.
		Field_Visibility::get_instance()->init();

		// use hooks.
		add_action( 'init', array( $this, 'add_settings' ), 20 );

		// use our own hooks.
		add_action( 'cfprop_import_object', array( $this, 'import_fields' ), 10, 4 );
		add_action( 'cfprop_import_object_field', array( $this, 'set_post_content' ), 10, 4 );
		add_filter( 'cfprop_import_object_field_value', array( $this, 'clean_field_value_during_import' ), 10, 2 );
		add_action( 'cfprop_import_object_before_start', array( $this, 'reset_logged_field_errors' ) );
		add_filter( 'cfprop_rest_fields', array( $this, 'sort_rest_fields' ) );
	}

	/**
	 * Add the object settings.
	 *
	 * @return void
	 */
	public function add_settings(): void {
		// get the settings object.
		$settings_obj = Settings::get_instance()->get_settings_obj();

		// get the settings page.
		$settings_page = Settings::get_instance()->get_settings_page();

		// bail if the page could not be found.
		if ( ! $settings_page instanceof Page ) {
			return;
		}

		// add a tab on this page.
		$fields_tab = $settings_page->add_tab( 'propstack_connector_fields', 50 );
		$fields_tab->set_title( __( 'Fields', 'connector-for-propstack' ) );

		// add a sub tab to show all fields from Propstack we support.
		$all_fields_tab = $fields_tab->add_tab( 'propstack_connector_fields_all', 10 );
		$all_fields_tab->set_title( __( 'All fields', 'connector-for-propstack' ) );
		$all_fields_tab->set_hide_save( true );
		$fields_tab->set_default_tab( $all_fields_tab );

		// add a section.
		$all_fields_section = $all_fields_tab->add_section( 'propstack_connector_fields_all', 10 );
		$all_fields_section->set_title( __( 'List of Propstack objects fields', 'connector-for-propstack' ) );

		// add setting.
		$setting = $settings_obj->add_setting( 'propstack_connector_fields_all' );
		$setting->set_type( 'array' );
		$setting->set_default( array() );
		$setting->set_section( $all_fields_section );
		$setting->set_show_in_rest( array( 'schema' => array( 'items' => array( 'type' => 'string' ) ) ) );
		$field = new TextInfo( $settings_obj );
		$field->set_title( __( 'The fields', 'connector-for-propstack' ) );
		$field->set_callback( array( $this, 'get_list_of_all_fields' ) );
		$setting->set_field( $field );

		// get the list of object types.
		$object_types = ObjectType::get_instance()->get_object_types_as_objects();

		// add one sub tab for each object type to configure their fields.
		foreach ( $object_types as $index => $object_type ) {
			$object_type_fields_tab = $fields_tab->add_tab( 'propstack_connector_fields_' . $object_type->get_slug(), ( $index * 10 + 10 ) );
			$object_type_fields_tab->set_title( $object_type->get_label() );

			// add a section.
			$section = $object_type_fields_tab->add_section( 'propstack_connector_fields_' . $object_type->get_slug(), 10 );
			$section->set_title( $object_type->get_label() );

			// add the settings.
			$setting = $this->add_visibility_setting( Field_Visibility::DISABLED, $object_type, $section, __( 'Hide in frontend', 'connector-for-propstack' ) );
			$field   = $setting->get_field();
			if ( $field instanceof Fields_Table ) {
				$field->set_description( __( 'Set configuration for fields for your objects of this object type.', 'connector-for-propstack' ) );
				$field->set_additional_setting( $this->add_visibility_setting( Field_Visibility::CONTENT, $object_type, $section, __( 'Use as object content', 'connector-for-propstack' ) ) );
			}
		}

		// add additional tabs for each taxonomie with support for fields.
		foreach ( Taxonomies::get_instance()->get_taxonomies_as_objects() as $index => $taxonomy ) {
			// bail if this taxonomy does not support fields, or it is the object type taxonomy.
			if ( empty( $taxonomy->get_fields() ) || $taxonomy->get_name() === ObjectType::get_instance()->get_name() ) {
				continue;
			}

			// add a tab.
			$object_type_fields_tab = $fields_tab->add_tab( 'propstack_connector_fields_' . $taxonomy->get_name(), ( $index * 10 + count( $object_types ) * 10 ) );
			$object_type_fields_tab->set_title( $taxonomy->get_title() );

			// add a section.
			$section = $object_type_fields_tab->add_section( 'propstack_connector_fields_' . $taxonomy->get_name(), 10 );
			$section->set_title( $taxonomy->get_title() );

			// add the setting.
			$setting = $this->add_visibility_setting( Field_Visibility::DISABLED, $taxonomy, $section, __( 'Hide in frontend', 'connector-for-propstack' ) );
			$field   = $setting->get_field();
			if ( $field instanceof Fields_Table ) {
				$field->set_description( __( 'Set configuration for fields for this taxonomy.', 'connector-for-propstack' ) );
			}

			// support older versions of Connector for Propstack Pro, which read the previous options.
			foreach ( $taxonomy->get_fields() as $immo_field ) {
				add_filter( 'default_option_' . Field_Visibility::get_instance()->get_previous_option_name( $immo_field, $taxonomy ), static fn( mixed $value ): int => Field_Visibility::get_instance()->get_previous_option( $value, $immo_field, $taxonomy ) );
			}
		}

		// add a tab for the custom fields from Propstack.
		Custom_Fields::get_instance()->add_settings( $settings_obj, $fields_tab );

		// add a tab.
		$fields_pro_tab = $fields_tab->add_tab( 'propstack_connector_fields_pro', 2000 );
		$fields_pro_tab->set_title( __( 'Use more object types with Connector for Propstack Pro', 'connector-for-propstack' ) );
		$fields_pro_tab->set_url( Helper::get_pro_url() );
		$fields_pro_tab->set_url_target( '_blank' );
		$fields_pro_tab->set_tab_class( 'cfprop-pro-hint' );
	}

	/**
	 * Add the setting for the fields of an object type or taxonomy.
	 *
	 * @param string                    $prefix  The prefix of the option (one of the constants in Field_Visibility).
	 * @param Object_Type_Base|Taxonomy $owner   The object type or taxonomy.
	 * @param Section                   $section The section to use.
	 * @param string                    $title   The title.
	 *
	 * @return Setting
	 */
	private function add_visibility_setting( string $prefix, Object_Type_Base|Taxonomy $owner, Section $section, string $title ): Setting {
		$settings_obj     = Settings::get_instance()->get_settings_obj();
		$field_visibility = Field_Visibility::get_instance();

		// add the setting.
		$setting = $settings_obj->add_setting( $field_visibility->add_option( $prefix, $owner ) );
		$setting->set_type( 'array' );
		$setting->set_default( $field_visibility->get_defaults( $prefix, $owner ) );
		$setting->set_section( $section );

		// add the field, it could only be changed with Connector for Propstack Pro.
		$field = new Fields_Table( $settings_obj );
		$field->set_title( $title );
		$field->set_owner( $prefix, $owner );
		$field->set_readonly( true );
		$setting->set_field( $field );

		// return the setting.
		return $setting;
	}

	/**
	 * Return the HTML-code for the list of all fields in the settings.
	 *
	 * @return string
	 */
	public function get_list_of_all_fields(): string {
		// collect the fields.
		$fields = array();
		foreach ( $this->get_fields_as_objects() as $immo_field ) {
			// bail if the field should not be able to configure or visible in the frontend.
			if ( $immo_field->hide() || $immo_field->hide_in_frontend() || empty( $immo_field->get_name() ) ) {
				continue;
			}
			$fields[] = $immo_field;
		}

		// create the description.
		$html = '<p>' . esc_html__( 'These are the fields we get from Propstack for your objects. They are assigned to specific object types for use on the website.', 'connector-for-propstack' ) . '</p>';
		if ( Helper::show_pro_hints() ) {
			/* translators: %1$s: link to the Connector for Propstack Pro page */
			$html .= '<p class="cfprop-pro-hint">' . sprintf( __( 'Get more fields with support for other object types like "Stores" with <a href="%1$s" target="_blank">Connector for Propstack Pro</a>.', 'connector-for-propstack' ), esc_url( Helper::get_pro_url() ) ) . '</p>';
		}

		// return the description with the list.
		return $html . Fields_Table::get_html( $fields );
	}

	/**
	 * Return the list of object fields with their class names.
	 *
	 * @return array<int,string>
	 */
	public function get_fields(): array {
		$fields = array(
			'\ConnectorForPropstack\Propstack\Fields\Main\AdditionalArea',
			'\ConnectorForPropstack\Propstack\Fields\Main\ApartmentNumber',
			'\ConnectorForPropstack\Propstack\Fields\Main\ApartmentType',
			'\ConnectorForPropstack\Propstack\Fields\Main\Address',
			'\ConnectorForPropstack\Propstack\Fields\Main\AirConditioning',
			'\ConnectorForPropstack\Propstack\Fields\Main\AlarmSystem',
			'\ConnectorForPropstack\Propstack\Fields\Main\ApiResponse',
			'\ConnectorForPropstack\Propstack\Fields\Main\AutoLift',
			'\ConnectorForPropstack\Propstack\Fields\Main\Balcony',
			'\ConnectorForPropstack\Propstack\Fields\Main\BarrierFree',
			'\ConnectorForPropstack\Propstack\Fields\Main\BalconySpace',
			'\ConnectorForPropstack\Propstack\Fields\Main\BaseRent',
			'\ConnectorForPropstack\Propstack\Fields\Main\BaseRentNet',
			'\ConnectorForPropstack\Propstack\Fields\Main\BaseRentVat',
			'\ConnectorForPropstack\Propstack\Fields\Main\Bathroom',
			'\ConnectorForPropstack\Propstack\Fields\Main\BuildingEnergyRatingType',
			'\ConnectorForPropstack\Propstack\Fields\Main\BuildingType',
			'\ConnectorForPropstack\Propstack\Fields\Main\CellarSpace',
			'\ConnectorForPropstack\Propstack\Fields\Main\Co2Emission',
			'\ConnectorForPropstack\Propstack\Fields\Main\CommercializationType',
			'\ConnectorForPropstack\Propstack\Fields\Main\BuiltInKitchen',
			'\ConnectorForPropstack\Propstack\Fields\Main\Cellar',
			'\ConnectorForPropstack\Propstack\Fields\Main\CertificateOfEligibilityNeeded',
			'\ConnectorForPropstack\Propstack\Fields\Main\Chimney',
			'\ConnectorForPropstack\Propstack\Fields\Main\City',
			'\ConnectorForPropstack\Propstack\Fields\Main\Condition',
			'\ConnectorForPropstack\Propstack\Fields\Main\ConnectedLoad',
			'\ConnectorForPropstack\Propstack\Fields\Main\ConstructionPhase',
			'\ConnectorForPropstack\Propstack\Fields\Main\ConstructionType',
			'\ConnectorForPropstack\Propstack\Fields\Main\ContractType',
			'\ConnectorForPropstack\Propstack\Fields\Main\CoOwnershipShare',
			'\ConnectorForPropstack\Propstack\Fields\Main\Corridor',
			'\ConnectorForPropstack\Propstack\Fields\Main\CostBalcony',
			'\ConnectorForPropstack\Propstack\Fields\Main\CostLift',
			'\ConnectorForPropstack\Propstack\Fields\Main\CostOther',
			'\ConnectorForPropstack\Propstack\Fields\Main\ConstructionYear',
			'\ConnectorForPropstack\Propstack\Fields\Main\ConstructionYearUnknown',
			'\ConnectorForPropstack\Propstack\Fields\Main\Country',
			'\ConnectorForPropstack\Propstack\Fields\Main\Courtage',
			'\ConnectorForPropstack\Propstack\Fields\Main\CourtageNote',
			'\ConnectorForPropstack\Propstack\Fields\Main\CreatedAt',
			'\ConnectorForPropstack\Propstack\Fields\Main\CreatedAtFormatted',
			'\ConnectorForPropstack\Propstack\Fields\Main\Currency',
			'\ConnectorForPropstack\Propstack\Fields\Main\CustomField',
			'\ConnectorForPropstack\Propstack\Fields\Main\Demolition',
			'\ConnectorForPropstack\Propstack\Fields\Main\Deposit',
			'\ConnectorForPropstack\Propstack\Fields\Main\DistanceToAirport',
			'\ConnectorForPropstack\Propstack\Fields\Main\DistanceToAirportInKm',
			'\ConnectorForPropstack\Propstack\Fields\Main\DistanceToAirportLength',
			'\ConnectorForPropstack\Propstack\Fields\Main\DistanceToFm',
			'\ConnectorForPropstack\Propstack\Fields\Main\DistanceToFmInKm',
			'\ConnectorForPropstack\Propstack\Fields\Main\DistanceToFmLength',
			'\ConnectorForPropstack\Propstack\Fields\Main\DistanceToMrs',
			'\ConnectorForPropstack\Propstack\Fields\Main\DistanceToMrsInKm',
			'\ConnectorForPropstack\Propstack\Fields\Main\DistanceToMrsLength',
			'\ConnectorForPropstack\Propstack\Fields\Main\DistanceToPt',
			'\ConnectorForPropstack\Propstack\Fields\Main\DistanceToPtInKm',
			'\ConnectorForPropstack\Propstack\Fields\Main\DistanceToPtLength',
			'\ConnectorForPropstack\Propstack\Fields\Main\District',
			'\ConnectorForPropstack\Propstack\Fields\Main\Duration',
			'\ConnectorForPropstack\Propstack\Fields\Main\DurationFrom',
			'\ConnectorForPropstack\Propstack\Fields\Main\DurationUntil',
			'\ConnectorForPropstack\Propstack\Fields\Main\EndRentalDate',
			'\ConnectorForPropstack\Propstack\Fields\Main\EnergyEfficiencyValue',
			'\ConnectorForPropstack\Propstack\Fields\Main\EquipmentTechnologyConstructionYear',
			'\ConnectorForPropstack\Propstack\Fields\Main\DescriptionNote',
			'\ConnectorForPropstack\Propstack\Fields\Main\EnergyCertificateAvailability',
			'\ConnectorForPropstack\Propstack\Fields\Main\EnergyCertificateCreationDate',
			'\ConnectorForPropstack\Propstack\Fields\Main\EnergyCertificateEndDate',
			'\ConnectorForPropstack\Propstack\Fields\Main\EnergyCertificateStartDate',
			'\ConnectorForPropstack\Propstack\Fields\Main\EnergyEfficiencyClass',
			'\ConnectorForPropstack\Propstack\Fields\Main\EnergyConsumptionContainsWarmWater',
			'\ConnectorForPropstack\Propstack\Fields\Main\ExposeId',
			'\ConnectorForPropstack\Propstack\Fields\Main\FinancialContribution',
			'\ConnectorForPropstack\Propstack\Fields\Main\FlooringType',
			'\ConnectorForPropstack\Propstack\Fields\Main\FloorLoad',
			'\ConnectorForPropstack\Propstack\Fields\Main\Floorplans',
			'\ConnectorForPropstack\Propstack\Fields\Main\FloorPosition',
			'\ConnectorForPropstack\Propstack\Fields\Main\ForBidding',
			'\ConnectorForPropstack\Propstack\Fields\Main\FreeFrom',
			'\ConnectorForPropstack\Propstack\Fields\Main\FreeUntil',
			'\ConnectorForPropstack\Propstack\Fields\Main\GardenSpace',
			'\ConnectorForPropstack\Propstack\Fields\Main\Gender',
			'\ConnectorForPropstack\Propstack\Fields\Main\FiringTypes',
			'\ConnectorForPropstack\Propstack\Fields\Main\FlatShareSuitable',
			'\ConnectorForPropstack\Propstack\Fields\Main\Floor',
			'\ConnectorForPropstack\Propstack\Fields\Main\FurnishingNote',
			'\ConnectorForPropstack\Propstack\Fields\Main\GarageType',
			'\ConnectorForPropstack\Propstack\Fields\Main\Garden',
			'\ConnectorForPropstack\Propstack\Fields\Main\GuestToilet',
			'\ConnectorForPropstack\Propstack\Fields\Main\HallHeight',
			'\ConnectorForPropstack\Propstack\Fields\Main\HeatingCosts',
			'\ConnectorForPropstack\Propstack\Fields\Main\HeatingCostsNet',
			'\ConnectorForPropstack\Propstack\Fields\Main\HeatingCostsVat',
			'\ConnectorForPropstack\Propstack\Fields\Main\HideAddress',
			'\ConnectorForPropstack\Propstack\Fields\Main\HasCanteen',
			'\ConnectorForPropstack\Propstack\Fields\Main\HasFurniture',
			'\ConnectorForPropstack\Propstack\Fields\Main\HeatingCostsInServiceCharge',
			'\ConnectorForPropstack\Propstack\Fields\Main\HeatingType',
			'\ConnectorForPropstack\Propstack\Fields\Main\HeightGarage',
			'\ConnectorForPropstack\Propstack\Fields\Main\HouseNumber',
			'\ConnectorForPropstack\Propstack\Fields\Main\IndustrialArea',
			'\ConnectorForPropstack\Propstack\Fields\Main\InteriorQuality',
			'\ConnectorForPropstack\Propstack\Fields\Main\InvestmentType',
			'\ConnectorForPropstack\Propstack\Fields\Main\KitchenComplete',
			'\ConnectorForPropstack\Propstack\Fields\Main\LanCables',
			'\ConnectorForPropstack\Propstack\Fields\Main\LastRefurbishment',
			'\ConnectorForPropstack\Propstack\Fields\Main\Latitude',
			'\ConnectorForPropstack\Propstack\Fields\Main\LengthGarage',
			'\ConnectorForPropstack\Propstack\Fields\Main\Lift',
			'\ConnectorForPropstack\Propstack\Fields\Main\LivingSpace',
			'\ConnectorForPropstack\Propstack\Fields\Main\LocationClassificationType',
			'\ConnectorForPropstack\Propstack\Fields\Main\LocationName',
			'\ConnectorForPropstack\Propstack\Fields\Main\LocationNote',
			'\ConnectorForPropstack\Propstack\Fields\Main\LodgerFlat',
			'\ConnectorForPropstack\Propstack\Fields\Main\Loggia',
			'\ConnectorForPropstack\Propstack\Fields\Main\Longitude',
			'\ConnectorForPropstack\Propstack\Fields\Main\LongDescriptionNote',
			'\ConnectorForPropstack\Propstack\Fields\Main\LongFurnishingNote',
			'\ConnectorForPropstack\Propstack\Fields\Main\LongLocationNote',
			'\ConnectorForPropstack\Propstack\Fields\Main\LongOtherNote',
			'\ConnectorForPropstack\Propstack\Fields\Main\MaintenanceReserve',
			'\ConnectorForPropstack\Propstack\Fields\Main\MarketingStartDate',
			'\ConnectorForPropstack\Propstack\Fields\Main\MaxNumberOfPersons',
			'\ConnectorForPropstack\Propstack\Fields\Main\MaxRentalTime',
			'\ConnectorForPropstack\Propstack\Fields\Main\MinDivisible',
			'\ConnectorForPropstack\Propstack\Fields\Main\MinRentalTime',
			'\ConnectorForPropstack\Propstack\Fields\Main\NumberBeds',
			'\ConnectorForPropstack\Propstack\Fields\Main\NumberOfCommercials',
			'\ConnectorForPropstack\Propstack\Fields\Main\NumberSeats',
			'\ConnectorForPropstack\Propstack\Fields\Main\Monument',
			'\ConnectorForPropstack\Propstack\Fields\Main\NetFloorSpace',
			'\ConnectorForPropstack\Propstack\Fields\Main\NonSmoker',
			'\ConnectorForPropstack\Propstack\Fields\Main\Note',
			'\ConnectorForPropstack\Propstack\Fields\Main\NumberOfApartments',
			'\ConnectorForPropstack\Propstack\Fields\Main\NumberOfBalconies',
			'\ConnectorForPropstack\Propstack\Fields\Main\NumberOfBathRooms',
			'\ConnectorForPropstack\Propstack\Fields\Main\NumberOfBedRooms',
			'\ConnectorForPropstack\Propstack\Fields\Main\NumberOfFloors',
			'\ConnectorForPropstack\Propstack\Fields\Main\NumberOfRooms',
			'\ConnectorForPropstack\Propstack\Fields\Main\NumberOfParkingSpaces',
			'\ConnectorForPropstack\Propstack\Fields\Main\NumberOfTerraces',
			'\ConnectorForPropstack\Propstack\Fields\Main\NumberOfUnits',
			'\ConnectorForPropstack\Propstack\Fields\Main\ObjectId',
			'\ConnectorForPropstack\Propstack\Fields\Main\OtherNote',
			'\ConnectorForPropstack\Propstack\Fields\Main\OtherCosts',
			'\ConnectorForPropstack\Propstack\Fields\Main\OtherCostsNet',
			'\ConnectorForPropstack\Propstack\Fields\Main\OtherCostsVat',
			'\ConnectorForPropstack\Propstack\Fields\Main\OtherRent',
			'\ConnectorForPropstack\Propstack\Fields\Main\OtherRentNet',
			'\ConnectorForPropstack\Propstack\Fields\Main\OtherRentVat',
			'\ConnectorForPropstack\Propstack\Fields\Main\ParkingSpaceNumber',
			'\ConnectorForPropstack\Propstack\Fields\Main\ParkingSpacePrice',
			'\ConnectorForPropstack\Propstack\Fields\Main\ParkingSpaceType',
			'\ConnectorForPropstack\Propstack\Fields\Main\ParkingSpaceTypes',
			'\ConnectorForPropstack\Propstack\Fields\Main\PlotNumber',
			'\ConnectorForPropstack\Propstack\Fields\Main\PlusVat',
			'\ConnectorForPropstack\Propstack\Fields\Main\PriceNet',
			'\ConnectorForPropstack\Propstack\Fields\Main\PriceType',
			'\ConnectorForPropstack\Propstack\Fields\Main\PriceVat',
			'\ConnectorForPropstack\Propstack\Fields\Main\PetsAllowed',
			'\ConnectorForPropstack\Propstack\Fields\Main\PlotArea',
			'\ConnectorForPropstack\Propstack\Fields\Main\Price',
			'\ConnectorForPropstack\Propstack\Fields\Main\PriceMultiplier',
			'\ConnectorForPropstack\Propstack\Fields\Main\PriceMultiplierTarget',
			'\ConnectorForPropstack\Propstack\Fields\Main\PriceOnInquiry',
			'\ConnectorForPropstack\Propstack\Fields\Main\PricePerSqm',
			'\ConnectorForPropstack\Propstack\Fields\Main\ProjectId',
			'\ConnectorForPropstack\Propstack\Fields\Main\PropertySpaceValue',
			'\ConnectorForPropstack\Propstack\Fields\Main\RecurringCosts',
			'\ConnectorForPropstack\Propstack\Fields\Main\RecurringCostsNet',
			'\ConnectorForPropstack\Propstack\Fields\Main\RecurringCostsVat',
			'\ConnectorForPropstack\Propstack\Fields\Main\RecommendedUseTypes',
			'\ConnectorForPropstack\Propstack\Fields\Main\Region',
			'\ConnectorForPropstack\Propstack\Fields\Main\Rented',
			'\ConnectorForPropstack\Propstack\Fields\Main\RentDuration',
			'\ConnectorForPropstack\Propstack\Fields\Main\RentDurations',
			'\ConnectorForPropstack\Propstack\Fields\Main\Renter',
			'\ConnectorForPropstack\Propstack\Fields\Main\RentalIncome',
			'\ConnectorForPropstack\Propstack\Fields\Main\RentalIncomeActual',
			'\ConnectorForPropstack\Propstack\Fields\Main\RentalIncomeTarget',
			'\ConnectorForPropstack\Propstack\Fields\Main\RentSubsidy',
			'\ConnectorForPropstack\Propstack\Fields\Main\Sauna',
			'\ConnectorForPropstack\Propstack\Fields\Main\ServiceCharge',
			'\ConnectorForPropstack\Propstack\Fields\Main\ServiceChargeNet',
			'\ConnectorForPropstack\Propstack\Fields\Main\ServiceChargeVat',
			'\ConnectorForPropstack\Propstack\Fields\Main\ShortAddress',
			'\ConnectorForPropstack\Propstack\Fields\Main\SiteConstructibleType',
			'\ConnectorForPropstack\Propstack\Fields\Main\SiteDevelopmentType',
			'\ConnectorForPropstack\Propstack\Fields\Main\SoldPrice',
			'\ConnectorForPropstack\Propstack\Fields\Main\StartRentalDate',
			'\ConnectorForPropstack\Propstack\Fields\Main\StatusUpdatedAt',
			'\ConnectorForPropstack\Propstack\Fields\Main\StoreType',
			'\ConnectorForPropstack\Propstack\Fields\Main\Street',
			'\ConnectorForPropstack\Propstack\Fields\Main\SummerResidencePractical',
			'\ConnectorForPropstack\Propstack\Fields\Main\SwimmingPool',
			'\ConnectorForPropstack\Propstack\Fields\Main\Tenancy',
			'\ConnectorForPropstack\Propstack\Fields\Main\ThermalCharacteristic',
			'\ConnectorForPropstack\Propstack\Fields\Main\ThermalCharacteristicElectricity',
			'\ConnectorForPropstack\Propstack\Fields\Main\ThermalCharacteristicHeating',
			'\ConnectorForPropstack\Propstack\Fields\Main\Terrace',
			'\ConnectorForPropstack\Propstack\Fields\Main\TotalCommission',
			'\ConnectorForPropstack\Propstack\Fields\Main\TotalFloorSpace',
			'\ConnectorForPropstack\Propstack\Fields\Main\TotalRent',
			'\ConnectorForPropstack\Propstack\Fields\Main\TotalRentNet',
			'\ConnectorForPropstack\Propstack\Fields\Main\TotalRentVat',
			'\ConnectorForPropstack\Propstack\Fields\Main\UnitId',
			'\ConnectorForPropstack\Propstack\Fields\Main\UpdatedAt',
			'\ConnectorForPropstack\Propstack\Fields\Main\UpdatedAtFormatted',
			'\ConnectorForPropstack\Propstack\Fields\Main\UsableFloorSpace',
			'\ConnectorForPropstack\Propstack\Fields\Main\ValuationPrice',
			'\ConnectorForPropstack\Propstack\Fields\Main\ValuationPriceFrom',
			'\ConnectorForPropstack\Propstack\Fields\Main\ValuationPriceTo',
			'\ConnectorForPropstack\Propstack\Fields\Main\Vat',
			'\ConnectorForPropstack\Propstack\Fields\Main\WellnessArea',
			'\ConnectorForPropstack\Propstack\Fields\Main\WinterGarden',
			'\ConnectorForPropstack\Propstack\Fields\Main\WidthGarage',
			'\ConnectorForPropstack\Propstack\Fields\Main\YieldActual',
			'\ConnectorForPropstack\Propstack\Fields\Main\YieldTarget',
			'\ConnectorForPropstack\Propstack\Fields\Main\ZipCode',
		);

		/**
		 * Filter the list of available fields.
		 *
		 * @since 1.0.0 Available since 1.0.0.
		 * @param array<int,string> $fields List of field categories.
		 */
		return apply_filters( 'cfprop_fields', $fields );
	}

	/**
	 * Return the list of fields as objects.
	 *
	 * @return array<int,Field_Base>
	 */
	public function get_fields_as_objects(): array {
		// prepare the list.
		$list = array();

		// add them to the list.
		foreach ( $this->get_fields() as $field_class_name ) {
			// bail if class does not exist.
			if ( ! class_exists( $field_class_name ) ) {
				continue;
			}

			// get the object.
			$obj = new $field_class_name();

			// bail if the object is not an instance of type "Field_Base".
			if ( ! $obj instanceof Field_Base ) {
				continue;
			}

			// add it to the list.
			$list[] = $obj;
		}

		// add the custom fields from Propstack (only if their output is supported).
		foreach ( Custom_Fields::get_instance()->get_fields_for_output() as $custom_field ) {
			$list[] = $custom_field;
		}

		// return the resulting list.
		return $list;
	}

	/**
	 * Return the names of the fields the API v2 delivers for an object.
	 *
	 * The API v2 delivers fewer fields than the API v1. This list contains every field of an
	 * object in the response of the API v2.
	 *
	 * @source https://api.propstack.de/docs/index.html
	 *
	 * @return array<int,string>
	 */
	public function get_api_v2_object_fields(): array {
		$fields = array(
			'id',
			'name',
			'title',
			'unit_id',
			'exposee_id',
			'project_id',
			'broker_id',
			'archived',
			'token',
			'parent_id',
			'children_count',
			'street',
			'house_number',
			'zip_code',
			'city',
			'lat',
			'lng',
			'country',
			'region',
			'hide_address',
			'location_name',
			'property_space_value',
			'for_bidding',
			'group_ids',
			'property_status_id',
			'price_on_inquiry',
			'marketing_type',
			'object_type',
			'rs_type',
			'rs_category',
			'custom_fields',
			'sold_date',
			'sold_price',
			'total_commission',
			'internal_commission',
			'external_commission',
			'internal_commission_percentage',
			'external_commission_percentage',
			'valuation_price',
			'valuation_price_from',
			'valuation_price_to',
			'openimmo_firstname',
			'openimmo_lastname',
			'openimmo_email',
			'openimmo_phone',
			'short_address',
			'number_of_rooms',
			'price',
			'base_rent',
			'living_space',
			'number_of_bed_rooms',
			'number_of_bath_rooms',
			'currency',
			'free_from',
			'rented',
			'construction_year',
			'energy_certificate_construction_year',
			'energy_efficiency_class',
			'energy_efficiency_value',
			'thermal_characteristic',
			'plot_area',
			'additional_area',
			'heating_costs',
			'heating_type',
			'address',
			'apartment_number',
			'building_energy_rating_type',
			'condition',
			'courtage',
			'courtage_note',
			'deposit',
			'description_note',
			'short_note',
			'energy_certificate_availability',
			'firing_types',
			'furnishing_note',
			'land_registry',
			'local_court',
			'location_note',
			'long_description_note',
			'long_furnishing_note',
			'long_location_note',
			'long_other_note',
			'other_note',
			'net_floor_space',
			'parking_space_price',
			'price_per_sqm',
			'service_charge',
			'total_rent',
			'usable_floor_space',
			'warning_notice',
			'system_warning_notice',
			'floor',
			'number_of_floors',
			'number_of_parking_spaces',
			'number_of_ev_charging',
			'cellar',
			'balcony',
			'garden',
			'suitable_for_investment',
			'window_shutter',
			'bicycle_storage',
			'laundry_room',
			'smart_home',
			'conflict_of_interest_type',
			'dual_agency',
			'guest_toilet',
			'kitchen_complete',
			'ramp',
			'site_development_type',
			'site_constructible_type',
			'aut_building_certificates',
			'primary_outdoor_orientation',
			'barrier_free',
			'built_in_kitchen',
			'energy_certificate_creation_date',
			'energy_certificate_end_date',
			'energy_certificate_start_date',
			'equipment_technology_construction_year',
			'heating_costs_in_service_charge',
			'interior_quality',
			'last_refurbishment',
			'lift',
			'number_of_apartments',
			'number_of_vacancies',
			'pets_allowed',
			'price_multiplier',
			'price_multiplier_target',
			'rental_income_actual',
			'rental_income_target',
			'storeroom',
			'total_floor_space',
			'yield_actual',
			'yield_target',
			'is24_id',
			'is24_contact_id',
			'translations',
			'images',
			'documents',
			'links',
			'rent_subsidy',
			'maintenance_reserve',
			'fork_ids',
			'fork_id',
			'location_id',
			'public_expose_url',
			'created_at',
			'updated_at',
		);

		/**
		 * Filter the names of the fields the API v2 delivers for an object.
		 *
		 * Fields of objects, which are not in this list, are hidden if the API v2 is used.
		 *
		 * @since 3.0.0 Available since 3.0.0.
		 * @param array<int,string> $fields The names of the fields in the API.
		 */
		return apply_filters( 'cfprop_api_v2_object_fields', $fields );
	}

	/**
	 * Return whether the API v2 delivers an object field with the given name.
	 *
	 * @param string $api_name The name of the field in the API.
	 *
	 * @return bool
	 */
	public function is_api_v2_object_field( string $api_name ): bool {
		// build the list once per request.
		if ( null === $this->api_v2_object_fields ) {
			$this->api_v2_object_fields = array_fill_keys( $this->get_api_v2_object_fields(), true );
		}

		// return whether the field is in the list.
		return isset( $this->api_v2_object_fields[ $api_name ] );
	}

	/**
	 * Return whether the given field is a field of an object (and not a field of a term, e.g. of a broker).
	 *
	 * @param Field_Base $field The field object.
	 *
	 * @return bool
	 */
	private function is_object_field( Field_Base $field ): bool {
		global $wp_filter;

		// the list of fields can be extended via hook (e.g. by the Pro plugin), so we rebuild our list if the callbacks changed.
		$callbacks = isset( $wp_filter['cfprop_fields'] ) ? count( $wp_filter['cfprop_fields']->callbacks, COUNT_RECURSIVE ) : 0;

		// build the list of the class names of all object fields.
		if ( null === $this->object_field_classes || $callbacks !== $this->object_field_callbacks ) {
			$this->object_field_classes = array();
			foreach ( $this->get_fields() as $field_class_name ) {
				$this->object_field_classes[ ltrim( $field_class_name, '\\' ) ] = true;
			}
			$this->object_field_callbacks = $callbacks;
		}

		// return whether the field is in the list.
		return isset( $this->object_field_classes[ $field::class ] );
	}

	/**
	 * Return whether the used API version delivers the given field.
	 *
	 * The API v1 delivers every field we support. The API v2 delivers fewer fields for an object.
	 * Fields which are not delivered are hidden, as they would always be empty.
	 *
	 * @param Field_Base $field The field object.
	 *
	 * @return bool
	 */
	public function is_field_available_in_api( Field_Base $field ): bool {
		// the API v1 delivers every field.
		if ( 'v2' !== get_option( 'propstack_connector_api_version' ) ) {
			return true;
		}

		// only the fields of objects depend on the API version, the fields of terms (e.g. brokers) do not.
		if ( ! $this->is_object_field( $field ) ) {
			return true;
		}

		// ask the field whether the API v2 delivers it.
		$available = $field->is_delivered_by_api_v2();

		/**
		 * Filter whether the used API version delivers a field of an object.
		 *
		 * This filter is only used if the API v2 is used. Fields which are not delivered are hidden.
		 *
		 * @since 3.0.0 Available since 3.0.0.
		 * @param bool       $available True if the field is delivered.
		 * @param Field_Base $field     The field object.
		 */
		return (bool) apply_filters( 'cfprop_field_available_in_api', $available, $field );
	}

	/**
	 * Return the value of a single field on an immo object.
	 *
	 * This function also checks the datatype of the value.
	 *
	 * @param int        $post_id      The post-ID.
	 * @param Field_Base $field        The field object.
	 * @param bool       $without_html Return the values with HTML or not.
	 * @param bool       $plain Return the plain value.
	 *
	 * @return mixed
	 */
	public function get_field_value( int $post_id, Field_Base $field, bool $without_html = true, bool $plain = false ): mixed {
		// get the formatted output for this field.
		return $this->format_field( $field, get_post_meta( $post_id, $field->get_name(), true ), $without_html, $plain );
	}

	/**
	 * Import the fields depending on the used object type during the import of a single immo object.
	 *
	 * @param array<string,mixed> $immo_object The object data from API.
	 * @param int                 $post_id     The post-ID.
	 * @param string              $language The language code.
	 * @param bool                $is_new_object True if this is a new object.
	 *
	 * @return void
	 * @noinspection PhpUnusedParameterInspection
	 */
	public function import_fields( array $immo_object, int $post_id, string $language, bool $is_new_object ): void {
		// get the immo object title.
		$title = '';
		if ( is_array( $immo_object['title'] ) ) {
			$title = $immo_object['title']['value'];
		} elseif ( ! empty( $immo_object['title'] ) ) {
			$title = $immo_object['title'];
		}

		// get the object type.
		$object_type_object = ObjectType::get_instance()->get_object_type_by_object_post_id( $post_id );

		// bail if the object type is missing.
		if ( ! $object_type_object instanceof Object_Type_Base ) {
			// add a log entry.
			/* translators: %1$s will be replaced by the object title. */
			Log::get_instance()->add( sprintf( __( 'Unknown object type used by the object %1$s. The object type may only be supported by <a href="%2$s" target="_blank">Connector for Propstack Pro</a>.', 'connector-for-propstack' ), '<em>' . esc_html( (string) $title ) . '</em>', Helper::get_pro_url() ), 'info', 'import' );
			return;
		}

		// add a log entry.
		/* translators: %1$s will be replaced by the object title. */
		Log::get_instance()->add( sprintf( __( 'Import the fields for the object %1$s.', 'connector-for-propstack' ), '<em>' . esc_html( (string) $title ) . '</em>' ), 'info', 'import' );

		// get the list of fields, marked as import so no field is filtered out for the frontend.
		$this->importing_fields = true;
		try {
			$fields = $object_type_object->get_fields();
		} finally {
			$this->importing_fields = false;
		}

		// collect the values first instead of writing each one on its own.
		$values = array();

		// update the object data in its fields.
		foreach ( $fields as $field ) {
			// bail if the field has no name, it could not be saved.
			if ( empty( $field->get_name() ) ) {
				continue;
			}

			// get the field value from API.
			$value = $field->get_value_from_api_response( $post_id, $immo_object );

			/**
			 * Filter the value of a single field on an immo object during import.
			 *
			 * @since 1.0.0 Available since 1.0.0.
			 * @param mixed $value The value.
			 * @param Field_Base $field The field.
			 * @param int $post_id The post-ID of the object.
			 */
			$value = apply_filters( 'cfprop_import_object_field_value', $value, $field, $post_id );

			$values[ $field->get_name() ] = $value;
		}

		// add the values the fields collected on their own.
		$values = array_merge( $values, $this->collected_field_meta );

		// reset the collection for the next object.
		$this->collected_field_meta = array();

		// add the values of the custom fields of this object (values which are no longer used are removed there).
		$values = array_merge( $values, Custom_Fields::get_instance()->get_values_for_import( $immo_object, $post_id, $is_new_object, $values ) );

		// write the values of a new object in a single statement, update them one by one otherwise.
		if ( $is_new_object ) {
			$this->save_field_values( $post_id, $values );
		} else {
			foreach ( $values as $meta_key => $meta_value ) {
				// bail if the meta key is empty.
				if ( '' === (string) $meta_key ) {
					continue;
				}

				$written = update_post_meta( $post_id, (string) $meta_key, $meta_value );

				if ( $written && Helper::is_development_mode() ) {
					Log::get_instance()->add( sprintf( 'Changed: %1$s (%2$s)', $meta_key, get_debug_type( $meta_value ) ), 'info', 'import' );
				}
			}
		}

		// run the per field actions afterwards.
		foreach ( $fields as $field ) {
			$value = isset( $values[ $field->get_name() ] ) ? $values[ $field->get_name() ] : null;
			/**
			 * Run additional tasks for a single field on an object during the import of them.
			 *
			 * @since 1.0.0 Available since 1.0.0.
			 * @param Field_Base $field The field.
			 * @param mixed $value The value.
			 * @param int $post_id The post-ID of the object.
			 * @param Object_Type_Base $object_type_object The object type.
			 * @param array<string,mixed> $immo_object The data from API.
			 */
			do_action( 'cfprop_import_object_field', $field, $value, $post_id, $object_type_object, $immo_object );
		}

		/**
		 * Run additional tasks for fields on an object during the import of them.
		 *
		 * @since 1.0.0 Available since 1.0.0.
		 * @param array<int,Field_Base> $fields The list of fields.
		 * @param int $post_id The post-ID of the object.
		 * @param Object_Type_Base $object_type_object The object type.
		 * @param array<string,mixed> $immo_object The data from API.
		 */
		do_action( 'cfprop_import_object_fields', $fields, $post_id, $object_type_object, $immo_object );
	}

	/**
	 * Return whether the fields for an object are actually requested for its import.
	 *
	 * @return bool
	 */
	public function is_importing_fields(): bool {
		return $this->importing_fields;
	}

	/**
	 * Return the list of meta keys which are used by the fields of this plugin.
	 *
	 * Used to never remove these meta keys with the values of custom fields in the format up to version 2.0.x.
	 *
	 * @return array<string,bool>
	 */
	public function get_reserved_meta_keys(): array {
		// collect the names of all known fields.
		$list = array();
		foreach ( $this->get_fields_as_objects() as $field ) {
			$list[ $field->get_name() ] = true;
		}

		// add the keys we use for our own purposes.
		foreach ( array( 'object_id', 'language_code', 'images', 'changed', 'custom_fields', 'api_response' ) as $key ) {
			$list[ $key ] = true;
		}

		/**
		 * Filter the list of meta keys which are used by the fields of this plugin.
		 *
		 * These meta keys are never removed with the values of custom fields in the format up to version 2.0.x.
		 *
		 * @since 3.0.0 Available since 3.0.0.
		 * @param array<string,bool> $list List of meta keys as keys.
		 */
		return apply_filters( 'cfprop_reserved_meta_keys', $list );
	}

	/**
	 * Return the object of a field by its given name.
	 *
	 * @param string $field_name The field name.
	 *
	 * @return Field_Base|false
	 */
	public function get_field_by_name( string $field_name ): Field_Base|false {
		// get the field by its name.
		foreach ( $this->get_fields_as_objects() as $field ) {
			// bail if the name does not match.
			if ( $field_name !== $field->get_name() ) {
				continue;
			}

			// return this field object.
			return $field;
		}

		// return false if no field could be found.
		return false;
	}

	/**
	 * Return the most important fields as objects.
	 *
	 * @return array<int,Field_Base>
	 */
	public function get_important_fields_as_objects(): array {
		return array(
			new ObjectId(),
			new DescriptionNote(),
			new ShortAddress(),
		);
	}

	/**
	 * Format the value of a field before output depending on its format.
	 *
	 * @param Field_Base $field The field.
	 * @param mixed      $value The value.
	 * @param bool       $without_html True if we do not use HTML code in output of this value (will be stripped).
	 * @param bool       $plain Return the plain value.
	 *
	 * @return mixed
	 */
	public function format_field( Field_Base $field, mixed $value, bool $without_html = true, bool $plain = false ): mixed {
		// return the plain value, if requested.
		if ( $plain ) {
			return $value;
		}

		// format the value depending on its type.
		$field_type = FieldTypes::get_instance()->get_field_type_by_name( $field->get_type() );

		/**
		 * Filter the detected field-type of a single field.
		 *
		 * @since 1.0.0 Available since 1.0.0.
		 * @param FieldType_Base|false $field_type The field type.
		 * @param Field_Base $field The field.
		 */
		$field_type = apply_filters( 'cfprop_field_type', $field_type, $field );

		// bail if no field type could be found.
		if ( ! $field_type instanceof FieldType_Base ) {
			return $value;
		}

		// set the value on the type object.
		$field_type->set_value( $value );

		// get the output for this value.
		$output = $field_type->get_value();

		// check if the value should be used with HTML code.
		if ( $field_type->is_with_html() ) {
			$without_html = false;
		}

		// get the field format.
		$field_format = FieldFormats::get_instance()->get_field_format_by_name( $field->get_output_format() );

		// use the format, if one could be found.
		if ( $field_format ) {
			// set the output on the format object.
			$field_format->set_value( $output );

			// get the output for this value.
			$output = $field_format->get_value();
		}

		// strip all tags if parameter is set.
		$true = true;
		if ( $without_html ) {
			/**
			 * Filter the output of a hint if a field has no output.
			 *
			 * @since 1.0.5 Available since 1.0.5.
			 * @param bool $true True to show the hint.
			 *
			 * @noinspection PhpConditionAlreadyCheckedInspection
			 */
			if ( empty( $output ) && is_admin() && apply_filters( 'cfprop_show_not_set_hint', $true ) ) {
				return __( 'not set', 'connector-for-propstack' );
			}
			return wp_strip_all_tags( $output );
		}

		// use hint if the value is not set.
		/**
		 * Filter the output of a hint if a field has no output.
		 *
		 * @since 1.0.5 Available since 1.0.5.
		 * @param bool $true True to show the hint.
		 *
		 * @noinspection PhpConditionAlreadyCheckedInspection
		 */
		if ( empty( $output ) && is_admin() && apply_filters( 'cfprop_show_not_set_hint', $true ) ) {
			$output = '<em>' . __( 'not set', 'connector-for-propstack' ) . '</em>';
		}

		// return the resulting output.
		return $output;
	}

	/**
	 * Return the list of fields by request.
	 *
	 * @param string $field_category The field category.
	 * @param string $query The query for a name.
	 * @param bool   $load_all True if all fields should be loaded.
	 *
	 * @return array<int,mixed>
	 */
	public function get_fields_by_request( mixed $field_category, mixed $query, bool $load_all = false ): array {
		// prepare the list of fields.
		$fields = array();

		// if no query and "field_category" is set, return the most important fields.
		if ( empty( $query ) && empty( $field_category ) && ! $load_all ) {
			foreach ( self::get_instance()->get_important_fields_as_objects() as $index => $field ) {
				// add the field to the list.
				$fields[] = array(
					'id'    => ( $index + 1 ),
					'label' => $field->get_label(),
					'value' => $field->get_name(),
				);
			}

			// return this list.
			return $fields;
		}

		// add them to the list.
		foreach ( self::get_instance()->get_fields_as_objects() as $field ) {
			// bail if the field is hidden.
			if ( $field->hide() || $field->hide_in_frontend() ) {
				continue;
			}

			// bail if the category does not match, if set.
			if ( ! empty( $field_category ) && $field_category !== $field->get_category()->get_name() ) {
				continue;
			}

			// bail if no field name is set.
			if ( empty( $field->get_name() ) ) {
				continue;
			}

			// bail if the query does not match, if set.
			if ( ! empty( $query ) && ! str_contains( strtolower( $field->get_label() ), strtolower( $query ) ) && ! str_contains( strtolower( $field->get_name() ), strtolower( $query ) ) ) {
				continue;
			}

			// add the field to the list.
			$fields[] = array(
				'id'    => count( $fields ) + 1,
				'label' => $field->get_label(),
				'value' => $field->get_name(),
			);
		}

		/**
		 * Filter the available details-templates for REST API.
		 *
		 * @since 1.0.0 Available since 1.0.0
		 *
		 * @param array<int,mixed> $fields The fields.
		 */
		return apply_filters( 'cfprop_rest_fields', $fields );
	}

	/**
	 * Return an example value of a field from the imported objects.
	 *
	 * @param string $field_name The name of the field.
	 *
	 * @return string
	 */
	public function get_example( string $field_name ): string {
		// load all examples on the first call.
		if ( null === $this->examples ) {
			$this->examples = $this->load_examples();
		}

		// return the example.
		return $this->examples[ $field_name ] ?? '';
	}

	/**
	 * Load the example values from the objects in the actual language, which have been changed last.
	 *
	 * The first object with a value for a field is used as its example.
	 *
	 * @return array<string,string>
	 */
	private function load_examples(): array {
		global $wpdb;

		// get the objects.
		$post_ids = get_posts(
			array(
				'post_type'      => PostTypes\ImmoObject::get_instance()->get_name(),
				'post_status'    => 'publish',
				'posts_per_page' => self::EXAMPLE_OBJECTS,
				'orderby'        => 'modified',
				'order'          => 'DESC',
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_key'       => 'language_code', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => Languages::get_instance()->get_current_lang(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);

		// get the fields.
		$fields = array();
		foreach ( $this->get_fields_as_objects() as $field ) {
			if ( ! $field->hide() && ! $field->hide_in_frontend() && '' !== $field->get_name() ) {
				$fields[ $field->get_name() ] = $field;
			}
		}

		// bail if there is nothing to load.
		if ( empty( $post_ids ) || empty( $fields ) ) {
			return array();
		}

		// load only the values of these fields, not all meta data of the objects (the API response is very large).
		$field_names = array_map( 'strval', array_keys( $fields ) );
		$results     = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'SELECT post_id, meta_key, meta_value FROM ' . $wpdb->postmeta . ' WHERE post_id IN (' . implode( ',', array_fill( 0, count( $post_ids ), '%d' ) ) . ') AND meta_key IN (' . implode( ',', array_fill( 0, count( $field_names ), '%s' ) ) . ") AND meta_value != ''", // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
				array_merge( $post_ids, $field_names )
			),
			ARRAY_A
		);
		$values      = array();
		foreach ( (array) $results as $result ) {
			$values[ (int) $result['post_id'] ][ $result['meta_key'] ] = $result['meta_value']; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		}

		// use the first value for each field.
		$examples = array();
		foreach ( $post_ids as $post_id ) {
			foreach ( $values[ $post_id ] ?? array() as $field_name => $value ) {
				// bail if an example for this field already exists.
				if ( isset( $examples[ $field_name ] ) || ! isset( $fields[ $field_name ] ) ) {
					continue;
				}

				// bail if the value is empty (another object may have one).
				$value = maybe_unserialize( $value );
				if ( empty( $value ) ) {
					continue;
				}

				// format it like in the frontend.
				$example = $this->format_field( $fields[ $field_name ], $value, false );
				if ( is_scalar( $example ) && '' !== (string) $example ) {
					$examples[ $field_name ] = (string) $example;
				}
			}
		}

		// return the resulting list.
		return $examples;
	}

	/**
	 * Set the post-content depending on settings.
	 *
	 * @param Field_Base       $field The field object.
	 * @param mixed            $value The value.
	 * @param int              $post_id The post ID.
	 * @param Object_Type_Base $object_type_object The object type for the object.
	 *
	 * @return void
	 */
	public function set_post_content( Field_Base $field, mixed $value, int $post_id, Object_Type_Base $object_type_object ): void {
		// bail if setting has not been enabled for this object type on this field.
		if ( ! Field_Visibility::get_instance()->is_content( $field, $object_type_object ) ) {
			return;
		}

		// bail if value is empty or not a string.
		if ( empty( $value ) || ! is_scalar( $value ) ) {
			return;
		}

		// save it, only with HTML-code allowed in posts.
		$query = array(
			'ID'           => $post_id,
			'post_content' => wp_kses_post( (string) $value ),
		);
		wp_update_post( $query );
	}

	/**
	 * Clean the value of a field before saving it during import.
	 *
	 * @param mixed      $value The value.
	 * @param Field_Base $field The field.
	 *
	 * @return mixed
	 */
	public function clean_field_value_during_import( mixed $value, Field_Base $field ): mixed {
		// get the field type.
		$field_type = FieldTypes::get_instance()->get_field_type_by_name( $field->get_type() );

		// bail if no field type could be found.
		if ( ! $field_type ) {
			return $value;
		}

		// log if Propstack delivered something this field type cannot handle.
		$this->log_unexpected_field_value( $field, $value );

		// set the value on the type.
		$field_type->set_value( $value );

		// return the cleaned value.
		return $field_type->get_cleaned_value();
	}

	/**
	 * Log if Propstack delivered a non-scalar value for a field which does not expect one.
	 *
	 * @param Field_Base $field The field object.
	 * @param mixed      $value The value from the API.
	 *
	 * @return void
	 */
	private function log_unexpected_field_value( Field_Base $field, mixed $value ): void {
		// bail if the value is scalar or not set - that is what we expect.
		if ( is_scalar( $value ) || is_null( $value ) ) {
			return;
		}

		// bail for field types which do expect structured values.
		if ( in_array( $field->get_type(), array( 'array', 'code' ), true ) ) {
			return;
		}

		// log each field only once per request.
		if ( isset( $this->logged_field_errors[ $field->get_name() ] ) ) {
			return;
		}
		$this->logged_field_errors[ $field->get_name() ] = true;

		// log this error.
		Log::get_instance()->add(
			sprintf(
			/* translators: %1$s is the field name, %2$s the configured type, %3$s the delivered type. */
				__( 'Propstack delivered <code>%3$s</code> for field <code>%1$s</code>, which is configured as type <code>%2$s</code>. The value has been ignored. Please <a href="%4$s">contact our support</a> about this problem.', 'connector-for-propstack' ),
				esc_html( $field->get_name() ),
				esc_html( $field->get_type() ),
				esc_html( get_debug_type( $value ) ),
				esc_url( Helper::get_plugin_support_url() )
			),
			'error',
			'import'
		);
	}

	/**
	 * Reset the list of logged field errors.
	 *
	 * @return void
	 */
	public function reset_logged_field_errors(): void {
		$this->logged_field_errors = array();
	}

	/**
	 * Return whether the given field is disabled for the given object type.
	 *
	 * Reads the setting directly (not via cache) so the check can never fail open.
	 *
	 * @param Field_Base       $field       The field.
	 * @param Object_Type_Base $object_type The object type.
	 *
	 * @return bool
	 */
	public function is_field_disabled_for_object_type( Field_Base $field, Object_Type_Base $object_type ): bool {
		return Field_Visibility::get_instance()->is_disabled( $field, $object_type );
	}

	/**
	 * Return whether the address of the given object should be hidden (via "hide_address" from Propstack).
	 *
	 * @param ImmoObject $immo_object The object.
	 *
	 * @return bool
	 */
	public function is_address_hidden( ImmoObject $immo_object ): bool {
		$respect = true;
		/**
		 * Filter whether the "hide address" flag from Propstack should be respected in the frontend.
		 *
		 * @since 3.0.0 Available since 3.0.0.
		 * @param bool       $respect     True to respect the flag.
		 * @param ImmoObject $immo_object The object.
		 *
		 * @noinspection PhpConditionAlreadyCheckedInspection
		 */
		if ( ! apply_filters( 'cfprop_respect_hide_address', $respect, $immo_object ) ) {
			return false;
		}

		// get the raw value.
		$value = get_post_meta( $immo_object->get_id(), 'hide_address', true );

		// return whether it is set.
		return is_scalar( $value ) && filter_var( $value, FILTER_VALIDATE_BOOLEAN );
	}

	/**
	 * Return the list of field names which contain the exact address of an object.
	 *
	 * @return array<int,string>
	 */
	public function get_exact_address_field_names(): array {
		$list = array( 'street', 'house_number', 'address', 'short_address', 'latitude', 'longitude' );

		/**
		 * Filter the list of fields which are hidden if the address of an object should be hidden.
		 *
		 * @since 3.0.0 Available since 3.0.0.
		 * @param array<int,string> $list List of field names.
		 */
		return apply_filters( 'cfprop_exact_address_fields', $list );
	}

	/**
	 * Return whether a field of an object could be shown in the frontend.
	 *
	 * Central check used by all frontend outputs, the REST API and the abilities. It checks:
	 * - the field flags (hide, hide_in_frontend, empty name),
	 * - the disabled-setting of the object type of this object,
	 * - the "hide address" flag of the object,
	 * - the filter "cfprop_show_field_in_frontend".
	 *
	 * Widgets which show one explicitly chosen field on its own (e.g., the description or the energy scale)
	 * do not use the disabled-setting, as it controls the lists of fields (and is set by default e.g. for the
	 * description, which is used as content of the object).
	 *
	 * @param Field_Base $field          The field.
	 * @param ImmoObject $immo_object    The object.
	 * @param bool       $check_disabled Whether to check the disabled-setting of the object type.
	 *
	 * @return bool
	 */
	public function is_field_visible_in_frontend( Field_Base $field, ImmoObject $immo_object, bool $check_disabled = true ): bool {
		// bail if the field is not usable in frontend.
		if ( $field->hide() || $field->hide_in_frontend() || empty( $field->get_name() ) ) {
			return false;
		}

		// description texts are placed explicitly in templates and are disabled by default only because one of them is
		// used as content of the object, so the disabled-setting is not used for them.
		if ( $field->get_category() instanceof FieldCategories\Descriptions ) {
			$check_disabled = false;
		}

		// bail if the field is disabled for the object type of this object (object type is cached per request).
		if ( $check_disabled ) {
			$post_id = $immo_object->get_id();
			if ( ! array_key_exists( $post_id, $this->object_types_by_post_id ) ) {
				$this->object_types_by_post_id[ $post_id ] = ObjectType::get_instance()->get_object_type_by_object_post_id( $post_id );
			}
			$object_type = $this->object_types_by_post_id[ $post_id ];
			if ( $object_type instanceof Object_Type_Base && $this->is_field_disabled_for_object_type( $field, $object_type ) ) {
				return false;
			}
		}

		// bail if the address of this object should be hidden and this is an address field.
		if ( in_array( $field->get_name(), $this->get_exact_address_field_names(), true ) && $this->is_address_hidden( $immo_object ) ) {
			return false;
		}

		$show_field = true;
		/**
		 * Filter whether a field is shown in the frontend.
		 *
		 * @since 1.0.0 Available since 1.0.0.
		 *
		 * @param bool       $show_field  The result.
		 * @param Field_Base $field       The field.
		 * @param ImmoObject $immo_object The object.
		 *
		 * @noinspection PhpConditionAlreadyCheckedInspection
		 */
		return (bool) apply_filters( 'cfprop_show_field_in_frontend', $show_field, $field, $immo_object );
	}

	/**
	 * Sort the fields returned via REST API.
	 *
	 * @param array<string,mixed> $fields List of fields.
	 *
	 * @return array<string,mixed>
	 */
	public function sort_rest_fields( array $fields ): array {
		// order the list by their labels.
		usort(
			$fields,
			static function ( $a, $b ) {
				return strcmp( $a['label'], $b['label'] );
			}
		);

		// return the resulting list.
		return $fields; // @phpstan-ignore return.type
	}

	/**
	 * Save multiple field values of a single object in one statement.
	 *
	 * Hint:
	 * update_post_meta() drops the meta cache of the object after every write and reloads
	 * all of its meta rows before the next one. With more than 200 fields per object that
	 * results in a quadratic amount of queries during the first import of an object.
	 * This method writes them in a single statement instead. It must only be used for
	 * objects which do not have any of these meta keys yet, otherwise it would create
	 * duplicate rows.
	 *
	 * @param int                 $post_id The post-ID of the object.
	 * @param array<string,mixed> $values  The values to save, indexed by meta key.
	 *
	 * @return void
	 */
	private function save_field_values( int $post_id, array $values ): void {
		// bail if no values are given.
		if ( empty( $values ) ) {
			return;
		}

		global $wpdb;

		// prepare the rows to insert.
		$rows = array();
		foreach ( $values as $meta_key => $meta_value ) {
			// bail if the meta key is empty.
			if ( '' === (string) $meta_key ) {
				continue;
			}

			// run the same sanitizing the meta API would run.
			$meta_value = sanitize_meta( (string) $meta_key, $meta_value, 'post' );

			// collect the row.
			$rows[] = array(
				$post_id,
				(string) $meta_key,
				maybe_serialize( $meta_value ),
			);
		}

		// insert them in batches to stay below max_allowed_packet.
		$batch_size = 100;

		/**
		 * Filter the amount of meta rows written in a single statement.
		 *
		 * @since 1.0.0 Available since 1.0.0.
		 * @param int $batch_size The batch size.
		 */
		$batch_size = max( 1, absint( apply_filters( 'cfprop_field_values_batch_size', $batch_size ) ) );

		foreach ( array_chunk( $rows, $batch_size ) as $batch ) {
			// build one placeholder group per row.
			$placeholders = implode( ', ', array_fill( 0, count( $batch ), '(%d, %s, %s)' ) );

			// flatten the rows into a single argument list.
			$arguments = array();
			foreach ( $batch as $row ) {
				$arguments[] = $row[0];
				$arguments[] = $row[1];
				$arguments[] = $row[2];
			}

			// bail if the amount of arguments does not match the amount of placeholders.
			if ( count( $arguments ) !== ( count( $batch ) * 3 ) ) {
				continue;
			}

			// run the insert.
			// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWithoutPlaceholders -- Placeholders are generated above, values are passed as arguments.
			$sql = $wpdb->prepare(
				'INSERT INTO ' . $wpdb->postmeta . ' (post_id, meta_key, meta_value) VALUES ' . $placeholders,
				$arguments
			);
			// phpcs:enable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWithoutPlaceholders

			// bail if the statement could not be prepared.
			if ( ! is_string( $sql ) ) {
				continue;
			}

			$wpdb->query( $sql ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- Bulk insert of meta rows, see method description.

			// log any error.
			if ( $wpdb->last_error ) {
				Log::get_instance()->add(
					sprintf(
					/* translators: %1$d will be replaced by the post-ID, %2$s by the error message. */
						__( 'The field values of object %1$d could not be saved: %2$s', 'connector-for-propstack' ),
						$post_id,
						'<code>' . esc_html( $wpdb->last_error ) . '</code>'
					),
					'error',
					'import'
				);
			}
		}

		// drop the meta cache of this object once, instead of once per field.
		wp_cache_delete( $post_id, 'post_meta' );
	}

	/**
	 * Collect an additional meta value for the object which is currently imported.
	 *
	 * Hint:
	 * Used by the fields instead of writing the value on their own, so it can be written
	 * together with all other values in a single statement.
	 *
	 * @param string $meta_key   The meta key.
	 * @param mixed  $meta_value The value.
	 *
	 * @return void
	 */
	public function collect_field_meta( string $meta_key, mixed $meta_value ): void {
		$this->collected_field_meta[ $meta_key ] = $meta_value;
	}

	/**
	 * Return the CSS classes for the type and the format of a field, e.g. "cfprop-field-type-price".
	 *
	 * @param Field_Base $field The field.
	 *
	 * @return string
	 */
	public function get_field_type_classes( Field_Base $field ): string {
		$classes = array();

		// add the field type as class.
		$field_type = FieldTypes::get_instance()->get_field_type_by_name( $field->get_type() );
		if ( $field_type instanceof FieldType_Base && ! empty( $field_type->get_name() ) ) {
			$classes[] = 'cfprop-field-type-' . sanitize_html_class( $field_type->get_name() );
		}

		// add the field format as class.
		$field_format = FieldFormats::get_instance()->get_field_format_by_name( $field->get_output_format() );
		if ( $field_format instanceof FieldFormat_Base && ! empty( $field_format->get_name() ) ) {
			$classes[] = 'cfprop-field-format-' . sanitize_html_class( $field_format->get_name() );
		}

		// return the classes.
		return implode( ' ', $classes );
	}

	/**
	 * Return the CSS classes for the value of a field, the same ones as the field widget uses.
	 *
	 * @param Field_Base $field The field.
	 *
	 * @return string
	 */
	public function get_field_classes( Field_Base $field ): string {
		return trim( 'cfprop-field cfprop-field-' . sanitize_html_class( $field->get_name() ) . ' ' . $this->get_field_type_classes( $field ) );
	}
}
