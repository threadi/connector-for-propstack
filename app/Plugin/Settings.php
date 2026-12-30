<?php
/**
 * File to hold the main settings for this plugin.
 *
 * @package connector-for-propstack
 */

namespace ConnectorForPropstack\Plugin;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

use easySettingsForWordPress\Fields\Button;
use easySettingsForWordPress\Fields\Checkbox;
use easySettingsForWordPress\Fields\MultiSelect;
use easySettingsForWordPress\Fields\Number;
use easySettingsForWordPress\Fields\Password;
use easySettingsForWordPress\Fields\Radio;
use easySettingsForWordPress\Fields\Select;
use easySettingsForWordPress\Fields\TextInfo;
use easySettingsForWordPress\Page;
use easySettingsForWordPress\Section;
use easySettingsForWordPress\Tab;
use ConnectorForPropstack\Dependencies\easyTransientsForWordPress\Transients;
use ConnectorForPropstack\Propstack\KnowledgeCenter\InsufficientPermissions;
use ConnectorForPropstack\Propstack\PostTypes\ImmoObject;

/**
 * Initialize this plugin.
 */
class Settings {
	/**
	 * The order of the sub-tabs in the main tabs, which collect tabs from different parts of the plugins.
	 *
	 * Each tab is registered by its own class, see arrange_tabs() for how they get to their place. The first available
	 * sub-tab is the default of its main tab.
	 *
	 * @var array<string,array<int,string>>
	 */
	private const TAB_STRUCTURE = array(
		'propstack_connector_connection' => array(
			'propstack_connector_basic',
			'license',
		),
		'propstack_connector_import'     => array(
			'propstack_connector_objects_import',
			'propstack_connector_import_restrictions',
			'propstack_connector_prevented_imports',
			'propstack_connector_files_import',
			'propstack_connector_documents_import',
			'propstack_connector_tags',
			'propstack_connector_webhooks',
		),
		'propstack_connector_objects'    => array(
			'propstack_connector_objects_list',
			'propstack_connector_objects_single',
			'propstack_connector_filters',
			'propstack_connector_sortings',
			'propstack_connector_maps',
			'propstack_connector_example_image',
			'propstack_connector_schema',
			'cfprop_avada',
			'cfprop_breakdance',
			'cfprop_bricks',
			'cfprop_brizy',
			'cfprop_divi4',
			'cfprop_divi5',
			'cfprop_elementor',
			'cfprop_gpp',
			'cfprop_wpbakery',
		),
		'propstack_connector_advanced'   => array(
			'propstack_connector_advanced_plugin_settings',
			'propstack_connector_advanced_objects',
			'propstack_connector_permissions',
			'propstack_connector_abilities',
			'propstack_connector_queue',
			'propstack_connector_diagnostics',
		),
	);

	/**
	 * The tabs whose sections are shown in another tab (name of the tab => name of the other tab).
	 *
	 * @var array<string,string>
	 */
	private const MERGED_TABS = array(
		'propstack_connector_advanced_images'   => 'propstack_connector_advanced_objects',
		'propstack_connector_advanced_projects' => 'propstack_connector_advanced_objects',
		'propstack_connector_advanced_settings' => 'propstack_connector_advanced_plugin_settings',
	);

	/**
	 * The arranged main tabs.
	 *
	 * @var array<int,Tab>
	 */
	private array $arranged_tabs = array();

	/**
	 * The arranged sub-tabs (name of the main tab => list of its sub-tabs).
	 *
	 * @var array<string,array<int,Tab>>
	 */
	private array $arranged_sub_tabs = array();

	/**
	 * All tabs, which have been considered by the arrangement.
	 *
	 * @var array<int,Tab>
	 */
	private array $known_tabs = array();

	/**
	 * The settings object.
	 *
	 * @var ?\easySettingsForWordPress\Settings
	 */
	private ?\easySettingsForWordPress\Settings $settings_obj = null;

	/**
	 * Instance of this object.
	 *
	 * @var ?Settings
	 */
	private static ?Settings $instance = null;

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
	public static function get_instance(): Settings {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Initialize this plugin.
	 *
	 * @return void
	 */
	public function init(): void {
		// add the settings.
		add_action( 'init', array( $this, 'add_main_settings' ) );
		add_action( 'init', array( $this, 'add_additional_settings' ), 20 );
		add_action( 'init', array( $this, 'add_trademark_hint' ), 20 );
		add_action( 'init', array( $this, 'arrange_tabs' ), 200 ); // after all tabs have been added.

		// use admin actions.
		add_action( 'admin_action_cfprop_reset', array( $this, 'reset_plugin_by_request' ) );
		add_action( 'wp_ajax_cfprop_reset_plugin', array( $this, 'reset_plugin_by_ajax' ) );

		// never return the API key via the REST API.
		add_filter( 'rest_pre_get_setting', array( $this, 'hide_api_key_in_rest' ), 10, 3 );

		// misc.
		add_filter( 'admin_footer_text', array( $this, 'show_plugin_hint_in_footer' ), 0 );
		add_filter( 'connector_for_propstack_enqueue_styles_and_scripts', array( $this, 'enqueue_styles_and_scripts' ), 10, 2 );
		add_action( 'admin_action_propstack_connector_use_classic_view', array( $this, 'use_classic_view' ) );
		add_action( 'admin_init', array( $this, 'redirect_moved_tabs' ) );
	}

	/**
	 * Forward requests of tabs, which have been moved to another place in the settings, to their new place.
	 *
	 * E.g. the filters and the sortings are sub-tabs since 3.2.0 and the maps since 4.0.0, older links still work.
	 *
	 * @return void
	 */
	public function redirect_moved_tabs(): void {
		// bail if this is not our settings page.
		if ( $this->get_settings_obj()->get_menu_slug() !== filter_input( INPUT_GET, 'page', FILTER_SANITIZE_FULL_SPECIAL_CHARS ) ) {
			return;
		}

		// get the moved tabs (old name => array with new tab and sub-tab).
		$moved_tabs = array();
		foreach ( self::TAB_STRUCTURE as $main_tab_name => $sub_tab_names ) {
			foreach ( $sub_tab_names as $sub_tab_name ) {
				$moved_tabs[ $sub_tab_name ] = array( $main_tab_name, $sub_tab_name );
			}
		}
		foreach ( array_keys( self::MERGED_TABS ) as $merged_tab_name ) {
			$moved_tabs[ $merged_tab_name ] = $this->get_tab_place( $merged_tab_name );
		}

		/**
		 * Filter the list of tabs in the settings, which have been moved to another place.
		 *
		 * @since 3.2.0 Available since 3.2.0.
		 *
		 * @param array<string,array<int,string>> $moved_tabs The moved tabs (old name => array with new tab and sub-tab).
		 */
		$moved_tabs = apply_filters( 'cfprop_settings_moved_tabs', $moved_tabs );

		// get the requested tab and sub-tab.
		$tab     = filter_input( INPUT_GET, 'tab', FILTER_SANITIZE_FULL_SPECIAL_CHARS );
		$sub_tab = filter_input( INPUT_GET, 'subtab', FILTER_SANITIZE_FULL_SPECIAL_CHARS );

		// get the new place.
		$place = $this->get_new_place_of_request( $moved_tabs, is_string( $tab ) ? $tab : '', is_string( $sub_tab ) ? $sub_tab : '' );

		// bail if the tab has not been moved.
		if ( empty( $place ) ) {
			return;
		}

		// forward the user to the new place and keep all other parameters.
		wp_safe_redirect(
			add_query_arg(
				array(
					'tab'    => $place[0],
					'subtab' => '' !== $place[1] ? $place[1] : false,
				)
			)
		);
		exit;
	}

	/**
	 * Return the new place for a requested tab.
	 *
	 * @param array<string,array<int,string>> $moved_tabs The moved tabs (old name => array with new tab and sub-tab).
	 * @param string                          $tab        The requested tab.
	 * @param string                          $sub_tab    The requested sub-tab.
	 *
	 * @return array<int,string> The new tab and sub-tab or an empty array if the request does not need to be forwarded.
	 */
	public function get_new_place_of_request( array $moved_tabs, string $tab, string $sub_tab ): array {
		// the most specific name decides.
		$name = '' !== $sub_tab ? $sub_tab : $tab;

		// bail if the tab has not been moved.
		if ( ! isset( $moved_tabs[ $name ][0] ) ) {
			return array();
		}

		// get the new place.
		$place = array( $moved_tabs[ $name ][0], $moved_tabs[ $name ][1] ?? '' );

		// bail if it is already requested.
		if ( array( $tab, $sub_tab ) === $place ) {
			return array();
		}

		// return the new place.
		return $place;
	}

	/**
	 * Return the place of a tab in the settings.
	 *
	 * @param string $tab     The name of the tab.
	 * @param string $sub_tab The name of the sub-tab (optional).
	 *
	 * @return array<int,string> The names of the main tab and of the sub-tab (could be empty).
	 */
	private function get_tab_place( string $tab, string $sub_tab = '' ): array {
		// the most specific name decides.
		$name = '' !== $sub_tab ? $sub_tab : $tab;

		// use the tab in which the sections of this tab are shown.
		$name = self::MERGED_TABS[ $name ] ?? $name;

		// search for its main tab.
		foreach ( self::TAB_STRUCTURE as $main_tab_name => $sub_tab_names ) {
			if ( in_array( $name, $sub_tab_names, true ) ) {
				return array( $main_tab_name, $name );
			}
		}

		// return the given names, if the tab has no other place.
		return array( $tab, $sub_tab );
	}

	/**
	 * Arrange the tabs in the settings.
	 *
	 * The tabs are added by their own classes in this plugin and in Connector for Propstack Pro. They are moved to their
	 * place here after all of them exist, so this also works with older versions of Connector for Propstack Pro.
	 *
	 * @return void
	 */
	public function arrange_tabs(): void {
		// get the settings page.
		$settings_page = $this->get_settings_page();

		// bail if the page could not be found or if the tabs are already arranged.
		if ( ! $settings_page instanceof Page || ! empty( $this->arranged_tabs ) ) {
			return;
		}

		// add the tab for the connection, all other main tabs already exist.
		$connection_tab = $settings_page->add_tab( 'propstack_connector_connection', 5 );
		$connection_tab->set_title( __( 'Connection', 'connector-for-propstack' ) );
		$settings_page->set_default_tab( $connection_tab );

		// collect all tabs by their names.
		$main_tabs = $settings_page->get_tabs();
		$sub_tabs  = array();
		$tabs      = array();
		foreach ( $main_tabs as $main_tab ) {
			$tabs[ $main_tab->get_name() ]     = $main_tab;
			$sub_tabs[ $main_tab->get_name() ] = $main_tab->get_tabs();
			foreach ( $sub_tabs[ $main_tab->get_name() ] as $sub_tab ) {
				$tabs[ $sub_tab->get_name() ] = $sub_tab;
			}
		}

		// show the sections of merged tabs in their new tab.
		$removed_tabs = array();
		foreach ( self::MERGED_TABS as $name => $target_name ) {
			// bail if one of the tabs does not exist.
			if ( ! isset( $tabs[ $name ], $tabs[ $target_name ] ) ) {
				continue;
			}

			// move the sections behind the existing ones.
			foreach ( $tabs[ $name ]->get_sections() as $section ) {
				$tabs[ $target_name ]->add_section( $section, 100 );
			}
			$removed_tabs[] = $name;
		}

		// collect the sub-tabs for each main tab.
		$arranged_sub_tabs = array();
		foreach ( self::TAB_STRUCTURE as $main_tab_name => $sub_tab_names ) {
			// bail if the main tab does not exist.
			if ( ! isset( $sub_tabs[ $main_tab_name ] ) ) {
				continue;
			}

			// add the existing tabs in the given order.
			$arranged_sub_tabs[ $main_tab_name ] = array();
			foreach ( $sub_tab_names as $index => $sub_tab_name ) {
				if ( isset( $tabs[ $sub_tab_name ] ) ) {
					$arranged_sub_tabs[ $main_tab_name ][ ( $index + 1 ) * 10 ] = $tabs[ $sub_tab_name ];
					$removed_tabs[] = $sub_tab_name;
				}
			}
		}

		// remove the moved tabs from their old places.
		foreach ( $main_tabs as $index => $main_tab ) {
			if ( in_array( $main_tab->get_name(), $removed_tabs, true ) ) {
				unset( $main_tabs[ $index ] );
			}
		}

		// add all other sub-tabs (e.g. from third party plugins) behind the arranged ones.
		foreach ( $sub_tabs as $main_tab_name => $list ) {
			foreach ( $list as $index => $sub_tab ) {
				if ( ! in_array( $sub_tab->get_name(), $removed_tabs, true ) ) {
					$arranged_sub_tabs[ $main_tab_name ][ isset( self::TAB_STRUCTURE[ $main_tab_name ] ) ? $index + 1000 : $index ] = $sub_tab;
				}
			}
		}

		// use the first sub-tab as default.
		foreach ( array_keys( self::TAB_STRUCTURE ) as $main_tab_name ) {
			if ( ! empty( $arranged_sub_tabs[ $main_tab_name ] ) ) {
				$tabs[ $main_tab_name ]->set_default_tab( reset( $arranged_sub_tabs[ $main_tab_name ] ) );
			}
		}

		// save the arrangement and use it from now on.
		$this->known_tabs        = array_values( $tabs );
		$this->arranged_tabs     = $main_tabs;
		$this->arranged_sub_tabs = $arranged_sub_tabs;
		add_filter( $this->get_settings_obj()->get_slug() . '_settings_tabs', array( $this, 'use_arranged_tabs' ), 1, 2 );
		add_filter( $this->get_settings_obj()->get_slug() . '_settings_subtabs', array( $this, 'use_arranged_sub_tabs' ), 1, 2 );
	}

	/**
	 * Use the arranged main tabs for the settings page.
	 *
	 * @param array<int,Tab> $tabs List of tabs.
	 * @param mixed          $page The page.
	 *
	 * @return array<int,Tab>
	 */
	public function use_arranged_tabs( array $tabs, mixed $page ): array {
		// bail if this is not our settings page.
		if ( $page !== $this->get_settings_page() ) {
			return $tabs;
		}

		// return the arranged tabs.
		return $this->add_unknown_tabs( $this->arranged_tabs, $tabs );
	}

	/**
	 * Use the arranged sub-tabs for the main tabs of the settings page.
	 *
	 * @param array<int,Tab> $tabs     List of tabs.
	 * @param Tab            $main_tab The main tab.
	 *
	 * @return array<int,Tab>
	 */
	public function use_arranged_sub_tabs( array $tabs, Tab $main_tab ): array {
		// bail if this is not one of the arranged main tabs.
		if ( ! in_array( $main_tab, $this->arranged_tabs, true ) ) {
			return $tabs;
		}

		// return the arranged tabs.
		return $this->add_unknown_tabs( $this->arranged_sub_tabs[ $main_tab->get_name() ] ?? array(), $tabs );
	}

	/**
	 * Add tabs, which have been added after the arrangement, to the given list.
	 *
	 * @param array<int,Tab> $arranged_tabs The arranged tabs.
	 * @param array<int,Tab> $tabs          The original list of tabs.
	 *
	 * @return array<int,Tab>
	 */
	private function add_unknown_tabs( array $arranged_tabs, array $tabs ): array {
		foreach ( $tabs as $index => $tab ) {
			// bail if this tab is already arranged.
			if ( in_array( $tab, $this->known_tabs, true ) ) {
				continue;
			}

			// use the next free position.
			while ( isset( $arranged_tabs[ $index ] ) ) {
				++$index;
			}
			$arranged_tabs[ $index ] = $tab;
		}

		// return the resulting list.
		return $arranged_tabs;
	}

	/**
	 * Return the settings object.
	 *
	 * @return \easySettingsForWordPress\Settings
	 */
	public function get_settings_obj(): \easySettingsForWordPress\Settings {
		if ( null === $this->settings_obj ) {
			$this->settings_obj = new \easySettingsForWordPress\Settings( CFPROP_PLUGIN );
		}

		// return the settings object.
		return $this->settings_obj;
	}

	/**
	 * Add the settings.
	 *
	 * @return void
	 */
	public function add_main_settings(): void {
		/**
		 * Configure the basic settings object.
		 */
		$settings_obj = $this->get_settings_obj();
		$settings_obj->set_slug( 'connector_for_propstack' ); // use a slug to use intern.
		$settings_obj->set_menu_title( _x( 'Connector for Propstack', 'settings menu title', 'connector-for-propstack' ) ); // set the menu title.
		$settings_obj->set_title( __( 'Settings for Connector for Propstack', 'connector-for-propstack' ) ); // set the settings title.
		$settings_obj->set_menu_slug( 'connector-for-propstack' ); // set the menu slug.
		$settings_obj->set_menu_parent_slug( 'options-general.php' ); // set where the settings are assigned to, e.g., 'options-general.php' for the WordPress-own settings menu.
		if ( Setup::get_instance()->is_completed() ) {
			$settings_obj->show_settings_link_in_plugin_list( true );
		}
		if ( method_exists( $settings_obj, 'set_view' ) ) { // @phpstan-ignore function.alreadyNarrowedType
			$settings_obj->set_view( get_option( 'propstack_connector_setting_view', 'classic' ) );
		}
		if ( method_exists( $settings_obj, 'set_update_version' ) ) { // @phpstan-ignore function.alreadyNarrowedType
			$settings_obj->set_update_version( CFPROP_VERSION );
		}
		if ( method_exists( $settings_obj, 'set_persist_section_collapse' ) ) { // @phpstan-ignore function.alreadyNarrowedType
			$settings_obj->set_persist_section_collapse( true );
		}
		if ( method_exists( $settings_obj, 'set_search' ) ) { // @phpstan-ignore function.alreadyNarrowedType
			$settings_obj->set_search( true );
		}

		// create help in case of error during loading of the settings.
		if ( method_exists( $settings_obj, 'set_error_help' ) ) { // @phpstan-ignore function.alreadyNarrowedType
			$url = add_query_arg(
				array(
					'action' => 'propstack_connector_use_classic_view',
					'nonce'  => wp_create_nonce( 'propstack-connector-use-classic-view' ),
				),
				admin_url( 'admin.php' )
			);
			/* translators: %1$s will be replaced by a URL */
			$error_help = '<div class="propstack-connector-transient notice notice-success"><h3>' . wp_kses_post( Helper::get_logo_img() ) . ' ' . esc_html( Helper::get_plugin_name() ) . '</h3><p><strong>' . __( 'Page is loading', 'connector-for-propstack' ) . '</strong><br>' . __( 'Please wait while we load the page.', 'connector-for-propstack' ) . '<br>' . __( 'This may take a moment.', 'connector-for-propstack' ) . '<br>' . sprintf( __( '<a href="%1$s">Click this link</a> to switch to the classic view.', 'connector-for-propstack' ), $url ) . '</p></div>';
			$settings_obj->set_error_help( $error_help );
		}

		// get the settings page.
		$settings_page = $settings_obj->get_page( 'connector-for-propstack' );

		// bail if the page could not be found.
		if ( ! $settings_page instanceof Page ) {
			return;
		}

		// add a tab on this page.
		$api_tab = $settings_page->add_tab( 'propstack_connector_basic', 10 );
		$api_tab->set_title( __( 'API', 'connector-for-propstack' ) );
		$settings_page->set_default_tab( $api_tab );

		// add a section.
		$section = $api_tab->add_section( 'propstack_connector_api', 10 );
		$section->set_title( __( 'Your API key', 'connector-for-propstack' ) );

		// add setting for the API key.
		$setting = $settings_obj->add_setting( 'propstack_connector_api_key' );
		$setting->set_section( $section );
		$setting->set_type( 'string' );
		$setting->set_default( '' );
		// only use the REST API for the API key if the library hides the stored value there and keeps it on empty submit.
		$setting->set_show_in_rest( current_user_can( $settings_obj->get_capability() ) && method_exists( Password::class, 'mask_rest_value' ) ); // @phpstan-ignore function.alreadyNarrowedType
		$setting->prevent_export( true );
		$setting->set_read_callback( Crypt::get_instance()->get_read_callback( $setting->get_name() ) );
		$setting->set_save_callback( Crypt::get_instance()->get_save_callback( $setting->get_name() ) );
		$field = new Password( $settings_obj );
		$field->set_title( __( 'API Key', 'connector-for-propstack' ) );
		/* translators: %1$s will be replaced by a URL. */
		$description  = sprintf( __( 'Get the API key in your Propstack account <a href="%1$s" target="_blank">here (open new window)</a>.', 'connector-for-propstack' ), Helper::get_propstack_api_page_url() );
		$description .= ' ' . __( 'Please make sure that the permissions of the API key are set accordingly, as they differ between the API v1 and the API v2.', 'connector-for-propstack' ) . ' ' . ( new InsufficientPermissions() )->get_link( __( 'Show the required permissions', 'connector-for-propstack' ) ) . '.';
		/* translators: %1$s will be replaced by a URL. */
		$description .= ' ' . sprintf( __( 'You can also <a href="%1$s" target="_blank">create a new API key with all required permissions (opens new window)</a> in Propstack.', 'connector-for-propstack' ), esc_url( Api_Key::get_instance()->get_setup_link() ) );
		$field->set_description( $description );
		if ( Api_Key::get_instance()->is_defined_by_constant() ) {
			// show the field readonly with a hint, if the API key is defined via constant.
			/* translators: %1$s will be replaced by the name of the constant. */
			$field->set_description( sprintf( __( 'The API key is defined by the constant %1$s in the wp-config.php and can only be changed there.', 'connector-for-propstack' ), '<code>' . Api_Key::CONSTANT . '</code>' ) . ' ' . $description );
			$field->set_readonly( true );
		} elseif ( ! Setup::get_instance()->is_completed() ) {
			$field->set_placeholder( __( 'Enter your API key', 'connector-for-propstack' ) );
		}
		$setting->set_field( $field );

		// detect the default language depending on actual WordPress settings.
		$default_language = Languages::get_instance()->get_current_lang();
		if ( ! isset( Languages::get_instance()->get_languages()[ $default_language ] ) ) {
			$default_language = Languages::get_instance()->get_fallback_language_name();
		}

		// add setting.
		$setting = $settings_obj->add_setting( 'propstack_connector_languages' );
		$setting->set_section( $section );
		$setting->set_type( 'string' );
		$setting->set_show_in_rest( true );
		$setting->set_default( $default_language );
		$field = new Radio( $settings_obj );
		$field->set_title( __( 'Languages', 'connector-for-propstack' ) );
		$field->set_options( Languages::get_instance()->get_languages() );
		$field->set_sanitize_callback( array( $this, 'validate_language' ) );
		$setting->set_field( $field );

		// set the API versions.
		$api_versions = array(
			'v1' => __( 'v1', 'connector-for-propstack' ),
		);
		if ( Helper::is_development_mode() ) {
			$api_versions['v2'] = __( 'v2 (Beta)', 'connector-for-propstack' );
		}

		// add setting.
		$setting = $settings_obj->add_setting( 'propstack_connector_api_version' );
		$setting->set_section( $section );
		$setting->set_type( 'string' );
		$setting->set_default( 'v1' );
		$field = new Select( $settings_obj );
		$field->set_title( __( 'API version', 'connector-for-propstack' ) );
		$field->set_options( $api_versions );
		if ( isset( $api_versions['v2'] ) ) {
			$field->set_description( __( 'The support for the API v2 is still beta. Propstack delivers fewer fields for an object via the API v2 than via the API v1. Fields which are not delivered are hidden in this plugin as long as you use the API v2. If you miss data in the API v2, please contact the Propstack support. After changing the API version, you should run the import of objects again.', 'connector-for-propstack' ) );
		}
		$setting->set_field( $field );

		// create a hidden page for hidden settings.
		$hidden_page = $settings_obj->add_page( 'hidden_page' );

		// create a hidden tab on this page.
		$hidden_tab = $hidden_page->add_tab( 'hidden_tab', 10 );
		$hidden_tab->set_tab_class( 'nav-tab-hidden' );

		// create a hidden section.
		$hidden_section = $hidden_tab->add_section( 'propstack_connector_hidden', 10 );
		$hidden_section->set_hidden( true );

		// add setting.
		$setting = $settings_obj->add_setting( 'cfprop_main_object_type' );
		$setting->set_section( $hidden_section );
		$setting->set_type( 'string' );
		$setting->set_default( '' );

		// add setting.
		$setting = $settings_obj->add_setting( 'cfprop_update_slugs' );
		$setting->set_section( $hidden_section );
		$setting->set_type( 'integer' );
		$setting->set_default( 0 );

		// add setting.
		$setting = $settings_obj->add_setting( 'cfprop_example_image_id' );
		$setting->set_section( $hidden_section );
		$setting->set_type( 'integer' );
		$setting->set_default( 0 );

		// the log tab.
		$logs_tab = $settings_page->add_tab( 'propstack_connector_logs', 80 );
		$logs_tab->set_title( __( 'Logs', 'connector-for-propstack' ) );
		$logs_tab->set_hide_save( true );
		$logs_tab->set_tab_class( 1 === absint( get_option( 'cfprop_enable_log_error_count' ) ) && absint( get_option( 'cfprop_log_error_count' ) ) > 0 ? 'errors' : '' );
		$logs_tab->set_callback( array( $this, 'show_logs' ) );

		// add setting.
		$setting = $settings_obj->add_setting( 'cfprop_log_error_count' );
		$setting->set_section( $hidden_section );
		$setting->set_type( 'integer' );
		$setting->set_default( 0 );
		$setting->prevent_export( true );

		// add setting.
		$setting = $settings_obj->add_setting( 'cfprop_objects_to_import' );
		$setting->set_section( $hidden_section );
		$setting->set_type( 'array' );
		$setting->set_default( array() );
		$setting->prevent_export( true );
		$setting->set_show_in_rest( array( 'schema' => array( 'items' => array( 'type' => 'object' ) ) ) );

		// add setting.
		$setting = $settings_obj->add_setting( 'cfprop_objects_import_offset' );
		$setting->set_section( $hidden_section );
		$setting->set_type( 'integer' );
		$setting->set_default( 0 );
		$setting->prevent_export( true );

		// initialize these settings.
		$settings_obj->init();
	}

	/**
	 * Return the hidden section for invisible settings.
	 *
	 * @return Section|false
	 */
	public function get_hidden_section(): Section|false {
		// get the hidden settings page.
		$page = $this->get_settings_obj()->get_page( 'hidden_page' );

		// bail if the page could not be loaded.
		if ( ! $page instanceof Page ) {
			return false;
		}

		// add a hidden tab.
		$hidden_tab = $page->get_tab( 'hidden_tab' );

		// bail if the tab could not be found.
		if ( ! $hidden_tab instanceof Tab ) {
			return false;
		}

		// return the hidden section.
		return $hidden_tab->get_section( 'propstack_connector_hidden' );
	}

	/**
	 * Add additional settings.
	 *
	 * @return void
	 */
	public function add_additional_settings(): void {
		// get the settings page.
		$settings_page = $this->get_settings_page();

		// bail if the page could not be found.
		if ( ! $settings_page instanceof Page ) {
			return;
		}

		// add a tab for additional settings.
		$advanced_tab = $settings_page->add_tab( 'propstack_connector_advanced', 70 );
		$advanced_tab->set_title( __( 'System', 'connector-for-propstack' ) );

		// add a tab for additional settings for objects.
		$additional_object_settings_tab = $advanced_tab->add_tab( 'propstack_connector_advanced_objects', 10 );
		$additional_object_settings_tab->set_title( __( 'Objects & images', 'connector-for-propstack' ) );
		$advanced_tab->set_default_tab( $additional_object_settings_tab );

		// add section.
		$additional_object_settings_section = $additional_object_settings_tab->add_section( 'propstack_connector_advanced_objects', 10 );
		$additional_object_settings_section->set_title( __( 'For objects', 'connector-for-propstack' ) );

		// add a tab for additional settings for objects.
		$additional_images_settings_tab = $advanced_tab->add_tab( 'propstack_connector_advanced_images', 20 );
		$additional_images_settings_tab->set_title( __( 'For images', 'connector-for-propstack' ) );

		// add section.
		$additional_image_settings_section = $additional_images_settings_tab->add_section( 'propstack_connector_advanced_images', 10 );
		$additional_image_settings_section->set_title( __( 'For images', 'connector-for-propstack' ) );

		// add a tab for additional plugin settings.
		$additional_plugin_settings_tab = $advanced_tab->add_tab( 'propstack_connector_advanced_plugin_settings', 30 );
		$additional_plugin_settings_tab->set_title( __( 'General', 'connector-for-propstack' ) );

		// add a tab for additional settings.
		$additional_settings_tab = $advanced_tab->add_tab( 'propstack_connector_advanced_settings', 40 );
		$additional_settings_tab->set_title( __( 'Miscellaneous', 'connector-for-propstack' ) );

		// add a section: the most used one, so it is the first in the general settings (sections are shown in the order they are added).
		$advanced_section = $additional_plugin_settings_tab->add_section( 'propstack_connector_advanced', 5 );
		$advanced_section->set_title( __( 'Advanced settings', 'connector-for-propstack' ) );

		// add setting.
		$setting = $this->get_settings_obj()->add_setting( 'propstack_connector_disable_archive_slug' );
		$setting->set_default( 0 );
		$setting->set_section( $additional_object_settings_section );
		$setting->set_save_callback( array( $this, 'update_slugs' ) );
		$field = new Checkbox( $this->get_settings_obj() );
		$field->set_title( __( 'Disable archive view', 'connector-for-propstack' ) );
		$setting->set_field( $field );

		// add setting.
		$setting = $this->get_settings_obj()->add_setting( 'propstack_connector_disable_single_slug' );
		$setting->set_default( 0 );
		$setting->set_section( $additional_object_settings_section );
		$setting->set_save_callback( array( $this, 'update_slugs' ) );
		$field = new Checkbox( $this->get_settings_obj() );
		$field->set_title( __( 'Disable single view', 'connector-for-propstack' ) );
		$setting->set_field( $field );

		// add setting.
		$setting = $this->get_settings_obj()->add_setting( 'propstack_connector_show_help' );
		$setting->set_section( $advanced_section );
		$setting->set_default( 1 );
		$field = new Checkbox( $this->get_settings_obj() );
		$field->set_title( __( 'Show help', 'connector-for-propstack' ) );
		$field->set_description( __( 'If enabled we will show hints in your page builder.', 'connector-for-propstack' ) );
		$setting->set_field( $field );

		// add setting.
		$setting = $this->get_settings_obj()->add_setting( 'propstack_connector_show_frontend_hints' );
		$setting->set_section( $advanced_section );
		$setting->set_default( 1 );
		$field = new Checkbox( $this->get_settings_obj() );
		$field->set_title( __( 'Show hints in frontend', 'connector-for-propstack' ) );
		$field->set_description( __( 'If enabled administrators will see an entry in the admin bar on the detail view and the list of objects. It shows which template is used and where you can edit it. Visitors of your website will never see it.', 'connector-for-propstack' ) );
		$setting->set_field( $field );

		// add setting.
		$setting = $this->get_settings_obj()->add_setting( 'propstack_connector_max_age_log_entries' );
		$setting->set_section( $advanced_section );
		$setting->set_default( 20 );
		$field = new Number( $this->get_settings_obj() );
		$field->set_title( __( 'max. Age for log entries in days', 'connector-for-propstack' ) );
		$field->set_min( 1 );
		$field->set_sanitize_callback( array( $this, 'sanitize_max_age_log_entries' ) );
		$setting->set_field( $field );

		// add setting.
		$setting = $this->get_settings_obj()->add_setting( 'propstack_connector_setting_view' );
		$setting->set_section( $advanced_section );
		$setting->set_type( 'string' );
		$setting->set_default( 'dataview' );
		$field = new Select( $this->get_settings_obj() );
		$field->set_title( __( 'Settings view', 'connector-for-propstack' ) );
		$field->set_description( __( 'Choose the view for the settings of this plugin. DataView is only available for WordPress 7 or newer and should be considered as beta.', 'connector-for-propstack' ) );
		$field->set_options(
			array(
				'classic'  => __( 'Classic', 'connector-for-propstack' ),
				'dataview' => __( 'DataView', 'connector-for-propstack' ),
			)
		);
		if ( method_exists( $setting, 'set_reload_on_save' ) ) { // @phpstan-ignore function.alreadyNarrowedType
			$setting->set_reload_on_save( true );
		}
		$setting->set_field( $field );

		// add setting.
		$setting = $this->get_settings_obj()->add_setting( 'propstack_connector_timeout' );
		$setting->set_type( 'integer' );
		$setting->set_default( 30 );
		$setting->set_section( $advanced_section );
		$field = new Number( $this->get_settings_obj() );
		$field->set_title( __( 'Default timeout', 'connector-for-propstack' ) );
		$field->set_description( __( 'This timeout will be used for any API connection.', 'connector-for-propstack' ) );
		$setting->set_field( $field );

		// add setting.
		$setting = $this->get_settings_obj()->add_setting( 'cfprop_enable_log_error_count' );
		$setting->set_section( $advanced_section );
		$setting->set_default( 1 );
		$field = new Checkbox( $this->get_settings_obj() );
		$field->set_title( __( 'Show error marker', 'connector-for-propstack' ) );
		$field->set_description( __( 'When enabled, a marker appears in the backend menu as soon as any error is logged. Clicking the markers path takes you directly to the log, where you can review the error.', 'connector-for-propstack' ) );
		$setting->set_field( $field );

		// add a section.
		$debug_section = $additional_plugin_settings_tab->add_section( 'propstack_connector_debug_section', 10 );
		$debug_section->set_title( __( 'Debug', 'connector-for-propstack' ) );
		if ( method_exists( $debug_section, 'set_collapsed' ) ) { // @phpstan-ignore function.alreadyNarrowedType
			$debug_section->set_collapsible( true );
			$debug_section->set_collapsed( 1 !== absint( get_option( 'propstack_connector_debug' ) ) );
		}

		// add setting.
		$debug_setting = $this->get_settings_obj()->add_setting( 'propstack_connector_debug' );
		$debug_setting->set_section( $debug_section );
		$debug_setting->set_default( Helper::is_development_mode() ? 1 : 0 );
		$field = new Checkbox( $this->get_settings_obj() );
		$field->set_title( __( 'Enable debug mode', 'connector-for-propstack' ) );
		$field->set_description( __( 'If enabled the plugin will log much more events. Do not use this in a production environment.', 'connector-for-propstack' ) );
		$debug_setting->set_field( $field );

		// add setting.
		$setting = $this->get_settings_obj()->add_setting( 'cfprop_debug_categories' );
		$setting->set_section( $debug_section );
		$setting->set_type( 'array' );
		$setting->set_default( array() );
		$setting->set_show_in_rest( array( 'schema' => array( 'items' => array( 'type' => 'string' ) ) ) );
		$field = new MultiSelect( $this->get_settings_obj() );
		$field->set_title( __( 'Categories to debug', 'connector-for-propstack' ) );
		$field->set_description( __( 'Select the topics for which you want to see debug output in the log. If nothing is selected, everything will be logged.', 'connector-for-propstack' ) );
		$field->set_options( Log::get_instance()->get_categories() );
		$field->add_depend( $debug_setting, 1 );
		$setting->set_field( $field );

		// add a section.
		$import_export_section = $additional_plugin_settings_tab->add_section( 'propstack_connector_import_export_section', 20 );
		$import_export_section->set_title( __( 'Secure settings', 'connector-for-propstack' ) );
		if ( method_exists( $import_export_section, 'set_collapsible' ) ) { // @phpstan-ignore function.alreadyNarrowedType
			$import_export_section->set_collapsible( true );
		}

		// create import dialog.
		$dialog = array(
			'className' => 'cfprop-dialog',
			'title'     => __( 'Import settings', 'connector-for-propstack' ),
			'texts'     => array(
				'<p><strong>' . __( 'Choose the JSON-file with the settings for this plugin.', 'connector-for-propstack' ) . '</strong></p>',
				'<input type="file" accept="application/json" name="import_settings_file" id="import_settings_file">',
			),
			'buttons'   => array(
				array(
					'action'  => 'esefw_settings_import_file();',
					'variant' => 'primary',
					'text'    => __( 'Import now', 'connector-for-propstack' ),
				),
				array(
					'action'  => 'closeDialog();',
					'variant' => 'secondary',
					'text'    => __( 'Cancel', 'connector-for-propstack' ),
				),
			),
		);

		// add setting.
		$setting = $this->get_settings_obj()->add_setting( 'import_settings' );
		$setting->set_section( $import_export_section );
		$setting->set_autoload( false );
		$setting->prevent_export( true );
		$field = new Button( $this->get_settings_obj() );
		$field->set_title( __( 'Import', 'connector-for-propstack' ) );
		$field->set_button_title( __( 'Import now', 'connector-for-propstack' ) );
		$field->add_class( 'easy-dialog-for-wordpress' );
		$field->add_data( 'dialog', Helper::get_json( $dialog ) );
		$setting->set_field( $field );

		// create export dialog.
		$dialog = array(
			'className' => 'cfprop-dialog',
			'title'     => __( 'Export settings', 'connector-for-propstack' ),
			'texts'     => array(
				'<p><strong>' . __( 'Click on the following button to download the settings as JSON-file.', 'connector-for-propstack' ) . '</strong></p>',
				'<p>' . __( 'You can import this JSON-file in other projects using this WordPress plugin or theme.', 'connector-for-propstack' ) . '</p>',
			),
			'buttons'   => array(
				array(
					'action'  => 'closeDialog();location.href="' . $this->get_settings_obj()->get_export_obj()->get_download_url() . '";',
					'variant' => 'primary',
					'text'    => __( 'Export now', 'connector-for-propstack' ),
				),
				array(
					'action'  => 'closeDialog();',
					'variant' => 'secondary',
					'text'    => __( 'Cancel', 'connector-for-propstack' ),
				),
			),
		);

		// add setting.
		$setting = $this->get_settings_obj()->add_setting( 'export_settings' );
		$setting->set_section( $import_export_section );
		$setting->set_autoload( false );
		$setting->prevent_export( true );
		$field = new Button( $this->get_settings_obj() );
		$field->set_title( __( 'Export', 'connector-for-propstack' ) );
		$field->set_button_title( __( 'Export now', 'connector-for-propstack' ) );
		$field->set_button_url( $this->get_settings_obj()->get_export_obj()->get_download_url() );
		$field->add_class( 'easy-dialog-for-wordpress' );
		$field->add_data( 'dialog', Helper::get_json( $dialog ) );
		$setting->set_field( $field );

		// add a section.
		$plugin_handling_section = $additional_plugin_settings_tab->add_section( 'propstack_connector_plugin_section', 30 );
		$plugin_handling_section->set_title( __( 'Plugin handling', 'connector-for-propstack' ) );
		if ( method_exists( $plugin_handling_section, 'set_collapsed' ) ) { // @phpstan-ignore function.alreadyNarrowedType
			$plugin_handling_section->set_collapsed( true );
		}

		// create reset URL.
		$reset_url = add_query_arg(
			array(
				'action' => 'cfprop_reset',
				'nonce'  => wp_create_nonce( 'cfprop-reset' ),
			),
			get_admin_url() . 'admin.php'
		);

		// create dialog.
		$reset_dialog = array(
			'className' => 'cfprop-dialog',
			'title'     => __( 'Reset plugin', 'connector-for-propstack' ),
			'texts'     => array(
				'<p><strong>' . __( 'Do you really want to reset any settings and data for the plugin Connector for Propstack?', 'connector-for-propstack' ) . '</strong></p>',
				'<p>' . __( 'This will not only reset all settings, but also remove all objects and associated data.', 'connector-for-propstack' ) . '</p>',
				'<p>' . __( 'You can then setup the plugin again.', 'connector-for-propstack' ) . '</p>',
				'<p>' . __( 'With many objects and images this may take a while. Please keep this page open until the reset has been finished.', 'connector-for-propstack' ) . '</p>',
				'<p><strong>' . __( 'We recommend creating a backup before resetting the plugin.', 'connector-for-propstack' ) . '</strong></p>',
			),
			'buttons'   => array(
				array(
					'action'  => 'propstack_connector_reset("' . esc_attr( ProcessHandler::get_instance()->create_id() ) . '");',
					'variant' => 'primary',
					'text'    => __( 'Yes, reset it', 'connector-for-propstack' ),
				),
				array(
					'action'  => 'closeDialog();',
					'variant' => 'primary',
					'text'    => __( 'Cancel', 'connector-for-propstack' ),
				),
			),
		);

		// add setting.
		$setting = $this->get_settings_obj()->add_setting( 'propstack_connector_reset' );
		$setting->set_section( $plugin_handling_section );
		$setting->prevent_export( true );
		$field = new Button( $this->get_settings_obj() );
		$field->set_title( __( 'Reset plugin', 'connector-for-propstack' ) );
		$field->set_button_title( __( 'Reset plugin', 'connector-for-propstack' ) );
		$field->set_button_url( $reset_url );
		$field->add_data( 'dialog', Helper::get_json( $reset_dialog ) );
		$field->add_class( 'easy-dialog-for-wordpress' );
		$setting->set_field( $field );

		// the help tab.
		$help_tab = $settings_page->add_tab( 'help', 1000 );
		$help_tab->set_title( __( 'Questions? Check our forum!', 'connector-for-propstack' ) );
		$help_tab->set_tab_class( 'nav-tab-help' );
		$help_tab->set_url( Helper::get_plugin_support_url() );
		$help_tab->set_url_target( '_blank' );
	}

	/**
	 * Add a trademark hint in the settings.
	 *
	 * @return void
	 */
	public function add_trademark_hint(): void {
		// get the settings page.
		$settings_page = $this->get_settings_page();

		// bail if the page could not be found.
		if ( ! $settings_page instanceof Page ) {
			return;
		}

		// add a tab on this page to show trademark hints.
		$trademark_tab = $settings_page->add_tab( 'propstack_connector_trademark', 200 );
		$trademark_tab->set_title( ' ' );
		$trademark_tab->set_tab_class( 'copyright' );
		$trademark_tab->set_hide_save( true );

		// add a section.
		$trademark_section = $trademark_tab->add_section( 'propstack_connector_trademark', 10 );
		$trademark_section->set_title( __( 'Trademarks', 'connector-for-propstack' ) );

		// add setting for a TextInfo.
		$setting = $this->get_settings_obj()->add_setting( 'propstack_connector_trademark' );
		$setting->prevent_export( true );
		$setting->set_section( $trademark_section );
		$field = new TextInfo( $this->get_settings_obj() );
		$field->set_title( __( 'Propstack', 'connector-for-propstack' ) );
		/* translators: %1$s will be replaced by a URL. */
		$field->set_description( sprintf( __( 'The Propstack logo as part of all distributed icons is a trademark of <a href="%1$s" target="_blank">Propstack GmbH (open new window)</a>.', 'connector-for-propstack' ), 'https://www.propstack.de' ) );
		$setting->set_field( $field );
	}

	/**
	 * Return the settings page.
	 *
	 * @return Page|false
	 */
	public function get_settings_page(): Page|false {
		// get the settings object.
		$settings_obj = $this->get_settings_obj();

		// get the settings page.
		$settings_page = $settings_obj->get_page( 'connector-for-propstack' );

		// bail if the page could not be found.
		if ( ! $settings_page instanceof Page ) {
			return false;
		}

		// return the page.
		return $settings_page;
	}

	/**
	 * Return the settings URL for a specific tab.
	 *
	 * @param string $tab The slug of the tab (optional).
	 * @param string $subtab The slug of the subtab (optional).
	 *
	 * @return string
	 */
	public function get_url( string $tab = '', string $subtab = '' ): string {
		if ( empty( $tab ) ) {
			return $this->get_settings_obj()->get_settings_link();
		}

		// use the actual place of the tab, so the names could be used independent of their main tab.
		list( $tab, $subtab ) = $this->get_tab_place( $tab, $subtab );

		if ( empty( $subtab ) ) {
			return add_query_arg(
				array(
					'tab' => $tab,
				),
				$this->get_settings_obj()->get_settings_link()
			);
		}
		return add_query_arg(
			array(
				'tab'    => $tab,
				'subtab' => $subtab,
			),
			$this->get_settings_obj()->get_settings_link()
		);
	}

	/**
	 * Show the log table.
	 *
	 * @return void
	 */
	public function show_logs(): void {
		// bail if the user has not the capability for this.
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// get the page from request.
		$page = filter_input( INPUT_GET, 'page', FILTER_SANITIZE_FULL_SPECIAL_CHARS );

		// if WP_List_Table is not loaded automatically, we need to load it.
		if ( ! class_exists( 'WP_List_Table' ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
		}

		// get the table object.
		$log = new Log_Table();
		$log->prepare_items();

		// output.
		?>
		<div class="wrap">
			<h2><?php echo esc_html__( 'Logs', 'connector-for-propstack' ); ?></h2>
			<form action="<?php echo esc_url( get_admin_url() . 'edit.php' ); ?>" method="get">
				<input type="hidden" name="page" value="<?php echo esc_attr( $page ); ?>">
				<input type="hidden" name="tab" value="logs">
				<input type="hidden" name="post_type" value="<?php echo esc_attr( ImmoObject::get_instance()->get_name() ); ?>">
				<?php
				$log->views();
				$log->display();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Reset the plugin by request.
	 *
	 * Fallback for the dialog, which resets the plugin via AJAX: deletes the entries until the
	 * time limit is reached. If entries remain, a hint asks to reset the plugin again.
	 *
	 * @return void
	 * @noinspection PhpNoReturnAttributeCanBeAddedInspection
	 */
	public function reset_plugin_by_request(): void {
		// check nonce.
		check_admin_referer( 'cfprop-reset', 'nonce' );

		// bail if capability is not granted.
		if ( ! current_user_can( $this->get_settings_obj()->get_capability() ) ) {
			wp_safe_redirect( (string) wp_get_referer() );
			exit;
		}

		// delete the entries of the current site only (not network-wide) until the time limit is reached.
		$remaining = Uninstaller::get_instance()->delete_bulk_data( Uninstaller::get_instance()->get_deadline() );

		// show a hint and forward the user back, if entries remain.
		if ( $remaining > 0 ) {
			$transient_obj = Transients::get_instance()->add();
			$transient_obj->set_name( 'propstack_connector_reset_not_finished' );
			/* translators: %1$d will be replaced by a number. */
			$transient_obj->set_message( '<strong>' . __( 'The plugin has not been reset yet.', 'connector-for-propstack' ) . '</strong> ' . sprintf( _n( '%1$d entry (e.g. an object or an image) could not be deleted in the available time. Please reset the plugin again: the reset goes on where it stopped.', '%1$d entries (e.g. objects or images) could not be deleted in the available time. Please reset the plugin again: the reset goes on where it stopped.', $remaining, 'connector-for-propstack' ), $remaining ) );
			$transient_obj->set_type( 'error' );
			$transient_obj->save();
			wp_safe_redirect( (string) wp_get_referer() );
			exit;
		}

		// remove all other data and run the installer tasks.
		$this->finish_reset();

		// forward user to the dashboard.
		wp_safe_redirect( Setup::get_instance()->get_setup_link() );
		exit;
	}

	/**
	 * Reset the plugin via AJAX in multiple requests.
	 *
	 * Each request deletes entries (objects, images and further entries) until the time limit is
	 * reached and answers with "load_more", as long as entries remain. If no entries remain, all
	 * other data are removed and the installer runs.
	 *
	 * @return void
	 */
	public function reset_plugin_by_ajax(): void {
		// check nonce.
		check_ajax_referer( 'cfprop-reset', 'nonce' );

		// bail if capability is not granted.
		if ( ! current_user_can( $this->get_settings_obj()->get_capability() ) ) {
			wp_send_json_error();
		}

		// get the process ID from the request.
		$process_id = filter_input( INPUT_POST, 'process_id', FILTER_SANITIZE_FULL_SPECIAL_CHARS );
		if ( ! is_string( $process_id ) ) {
			$process_id = '';
		}

		// get the uninstaller and the deadline.
		$uninstaller = Uninstaller::get_instance();
		$deadline    = $uninstaller->get_deadline();

		// get the process handler.
		$process_handler = ProcessHandler::get_instance();
		$process_handler->set_id( $process_id );

		// initialize the progress with the first request.
		if ( 0 === $process_handler->get_max_count() ) {
			$process_handler->set_count( 0 );
			$process_handler->set_max_count( $uninstaller->count_bulk_data() );
		}
		$process_handler->set_status( __( 'Reset of the plugin is running', 'connector-for-propstack' ) );
		$process_handler->set_running( time() );

		// delete the entries of the current site only (not network-wide) until the time limit is reached.
		$remaining = $uninstaller->delete_bulk_data(
			$deadline,
			false,
			static function ( string $label ) use ( $process_handler ): void {
				$process_handler->set_status( $label );
				$process_handler->update_count( 1 );
			}
		);

		// correct the progress: entries could be deleted with others (e.g. images with their object).
		$process_handler->set_count( max( 0, $process_handler->get_max_count() - $remaining ) );

		// go on with the next request, if entries remain.
		if ( $remaining > 0 ) {
			wp_send_json( array( 'load_more' => 1 ) );
		}

		// get the number of entries, which could not be deleted, before the uninstaller removes this list.
		$skipped = $uninstaller->count_skipped();

		// remove all other data and run the installer tasks.
		$this->finish_reset();

		// collect the texts for the result.
		$texts = array(
			'<p><strong>' . __( 'The plugin has been reset.', 'connector-for-propstack' ) . '</strong></p>',
			'<p>' . __( 'All settings, objects and associated data have been removed. You can now setup the plugin again.', 'connector-for-propstack' ) . '</p>',
		);
		if ( $skipped > 0 ) {
			/* translators: %1$d will be replaced by a number. */
			$texts[] = '<p>' . sprintf( _n( '%1$d entry could not be deleted, e.g. because another plugin prevented it.', '%1$d entries could not be deleted, e.g. because another plugin prevented it.', $skipped, 'connector-for-propstack' ), $skipped ) . '</p>';
		}

		// set the result (the values of the process have been removed with the other data, so they are set again).
		$process_handler->set_id( $process_id );
		$process_handler->set_max_count( max( 1, $process_handler->get_max_count() ) );
		$process_handler->set_count( $process_handler->get_max_count() );
		$process_handler->set_status( __( 'The plugin has been reset.', 'connector-for-propstack' ) );
		$process_handler->set_message(
			array(
				'detail' => array(
					'className' => 'cfprop-dialog',
					'title'     => __( 'Reset plugin', 'connector-for-propstack' ),
					'texts'     => $texts,
					'buttons'   => array(
						array(
							'action'  => 'location.href="' . esc_url( Setup::get_instance()->get_setup_link() ) . '";',
							'variant' => 'primary',
							'text'    => __( 'Setup the plugin', 'connector-for-propstack' ),
						),
					),
				),
			)
		);
		$process_handler->set_running( 0 );

		// send ok.
		wp_send_json( array( 'load_more' => 0 ) );
	}

	/**
	 * Finish the reset: remove all other data of the current site and run the installer tasks.
	 *
	 * @return void
	 */
	private function finish_reset(): void {
		// remove all other data of the current site only (not network-wide).
		Uninstaller::get_instance()->finish( false );

		// run installer tasks for the current site only.
		Installer::get_instance()->activation( false );
	}

	/**
	 * Sanitize the max. age for log entries: it must be at least 1 day.
	 *
	 * @param mixed $value The value from the settings field.
	 *
	 * @return int
	 */
	public function sanitize_max_age_log_entries( mixed $value ): int {
		return max( 1, abs( is_scalar( $value ) ? (int) $value : 0 ) );
	}

	/**
	 * Hide the API key in GET-requests to the REST settings endpoint.
	 *
	 * @param mixed               $result The value to return, null to use the default handling.
	 * @param string              $name   The REST name of the setting.
	 * @param array<string,mixed> $args   The arguments of the setting.
	 *
	 * @return mixed
	 */
	public function hide_api_key_in_rest( mixed $result, string $name, array $args ): mixed {
		// bail if this is not the API key.
		if ( ! isset( $args['option_name'] ) || 'propstack_connector_api_key' !== $args['option_name'] ) {
			return $result;
		}

		// return an empty string instead of the API key.
		return '';
	}

	/**
	 * Validate the configured language.
	 *
	 * @param mixed $value The value from the settings field.
	 *
	 * @return string
	 */
	public function validate_language( mixed $value ): string {
		if ( ! is_string( $value ) ) {
			$value = (string) $value;
		}
		return $value;
	}

	/**
	 * Trigger a permalink refresh on change of slugs.
	 *
	 * @param string|null $value The new value.
	 *
	 * @return string|null
	 */
	public function update_slugs( string|null $value ): string|null {
		update_option( 'cfprop_update_slugs', 1 );
		return $value;
	}

	/**
	 * Show hint in footer in the backend on listing and single view of objects there.
	 *
	 * @param string $content The actual footer content.
	 *
	 * @return string
	 */
	public function show_plugin_hint_in_footer( string $content ): string {
		// get the requested page.
		$page = (string) filter_input( INPUT_GET, 'page', FILTER_SANITIZE_FULL_SPECIAL_CHARS );

		// bail if no page is requested.
		if ( empty( $page ) ) {
			return $content;
		}

		// bail if this is not the settings page.
		if ( 'connector-for-propstack' !== $page ) {
			return $content;
		}

		// show hint for our plugin.
		/* translators: %1$s will be replaced by the plugin name. */
		return $content . ' ' . sprintf( __( 'This page is provided by the plugin %1$s.', 'connector-for-propstack' ), '<em>' . Helper::get_plugin_name() . '</em>' );
	}

	/**
	 * Return whether the settings styles and scripts should be loaded.
	 *
	 * @param bool   $result The result.
	 * @param string $hook The used hook.
	 *
	 * @return bool
	 */
	public function enqueue_styles_and_scripts( bool $result, string $hook ): bool {
		if ( 'options-permalink.php' !== $hook ) {
			return $result;
		}
		return true;
	}

	/**
	 * Set to use the classic view by request.
	 *
	 * @return void
	 * @noinspection PhpNoReturnAttributeCanBeAddedInspection
	 */
	public function use_classic_view(): void {
		// check nonce.
		check_admin_referer( 'propstack-connector-use-classic-view', 'nonce' );

		// bail if capability is not granted.
		if ( ! current_user_can( $this->get_settings_obj()->get_capability() ) ) {
			wp_safe_redirect( (string) wp_get_referer() );
			exit;
		}

		// change the setting.
		update_option( 'propstack_connector_setting_view', 'classic' );

		// forward user to the dashboard.
		wp_safe_redirect( (string) wp_get_referer() );
		exit;
	}
}
