<?php
/**
 * File for handling Propstack immo objects.
 *
 * @package connector-for-propstack
 */

namespace ConnectorForPropstack\Propstack;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

use ConnectorForPropstack\Plugin\Setup;
use easySettingsForWordPress\Fields\Button;
use easySettingsForWordPress\Fields\Checkbox;
use easySettingsForWordPress\Fields\MultiSelect;
use easySettingsForWordPress\Fields\Number;
use easySettingsForWordPress\Fields\Select;
use easySettingsForWordPress\Fields\TextInfo;
use easySettingsForWordPress\Fields\Value;
use easySettingsForWordPress\Page;
use easySettingsForWordPress\Section;
use ConnectorForPropstack\Dependencies\easyTransientsForWordPress\Transients;
use ConnectorForPropstack\Plugin\Cache;
use ConnectorForPropstack\Plugin\Helper;
use ConnectorForPropstack\Plugin\Languages;
use ConnectorForPropstack\Plugin\Log;
use ConnectorForPropstack\Plugin\ProcessHandler;
use ConnectorForPropstack\Plugin\Settings;
use ConnectorForPropstack\Plugin\Users;
use ConnectorForPropstack\Propstack\Fields\Main\ApiResponse;
use ConnectorForPropstack\Propstack\Taxonomies\ObjectType;
use easySettingsForWordPress\Tab;
use WP_Post;
use WP_Query;
use WP_Screen;
use WP_Term;

/**
 * Object to handle objects from Propstack.
 */
class ImmoObjects {

	/**
	 * Variable to hold the list of initialized objects.
	 *
	 * @var array<ImmoObject>
	 */
	private array $objects = array();

	/**
	 * List of field objects indexed by their names, used for the columns in the backend.
	 *
	 * @var array<string,Field_Base>|null
	 */
	private ?array $fields_by_name = null;

	/**
	 * Marker whether the cache has already been cleared after the deletion of an object during this request.
	 *
	 * @var bool
	 */
	private bool $cache_cleared_after_deletion = false;

	/**
	 * Variable for the instance of this Singleton object.
	 *
	 * @var ?ImmoObjects
	 */
	private static ?ImmoObjects $instance = null;

	/**
	 * Constructor, not used as this a Singleton object.
	 */
	protected function __construct() {}

	/**
	 * Prevent cloning of this object.
	 *
	 * @return void
	 */
	private function __clone() { }

	/**
	 * Return the instance of this Singleton object.
	 */
	public static function get_instance(): ImmoObjects {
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
		// define constants.
		if ( ! defined( 'CFPROP_IMPORT_RUNNING' ) ) {
			define( 'CFPROP_IMPORT_RUNNING', 'propstack_connector_import_running' );
		}
		if ( ! defined( 'CFPROP_DELETE_RUNNING' ) ) {
			define( 'CFPROP_DELETE_RUNNING', 'propstack_connector_delete_running' );
		}

		// use hooks.
		add_action( 'init', array( $this, 'add_settings' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'add_js' ) );
		add_action( 'deleted_post_' . \ConnectorForPropstack\Propstack\PostTypes\ImmoObject::get_instance()->get_name(), array( $this, 'after_deletion_of_object' ) );

		// use table hooks.
		add_filter( 'manage_edit-' . \ConnectorForPropstack\Propstack\PostTypes\ImmoObject::get_instance()->get_name() . '_columns', array( $this, 'add_columns' ) );
		add_action( 'manage_' . \ConnectorForPropstack\Propstack\PostTypes\ImmoObject::get_instance()->get_name() . '_posts_custom_column', array( $this, 'add_custom_column_contents' ), 10, 2 );
		add_filter( 'hidden_columns', array( $this, 'hide_columns' ), 10, 3 );
		add_action( 'pre_get_posts', array( $this, 'extend_search' ) );

		// use actions.
		add_action( 'wp_ajax_cfprop_import_objects', array( $this, 'import_by_ajax' ) );
		add_action( 'admin_action_cfprop_import_objects', array( $this, 'import_by_request' ) );
		add_action( 'wp_ajax_cfprop_delete_objects', array( $this, 'delete_by_ajax' ) );
		add_action( 'admin_action_cfprop_delete_objects', array( $this, 'delete_by_request' ) );
		add_action( 'wp_ajax_cfprop_get_import_dialog', array( $this, 'get_import_dialog_by_ajax' ) );

		// use our own hooks.
		add_filter( 'cfprop_prevent_import_of_object', array( $this, 'prevent_import_by_state' ), 10, 2 );
		add_filter( 'cfprop_prevent_import_of_object', array( $this, 'prevent_import_by_broker' ), 10, 2 );
		add_filter( 'cfprop_prevent_import_of_object', array( $this, 'prevent_import_by_marketing_type' ), 10, 2 );
		add_filter( 'cfprop_prevent_import_of_object', array( $this, 'prevent_import_by_object_type' ), 10, 2 );
		add_filter( 'cfprop_prevent_import_of_object', array( $this, 'prevent_import_by_property_type' ), 10, 2 );
		add_filter( 'cfprop_prevent_import_of_object', array( $this, 'prevent_import_by_missing_fields' ), 10, 2 );
		add_filter( 'cfprop_prevent_import_of_object', array( $this, 'prevent_import_by_missing_title' ), 10, 2 );
		add_action( 'cfprop_import_object_before_start', array( $this, 'import_object_states_before_objects' ), 10, 2 );
		add_action( 'cfprop_import_object_after', array( $this, 'set_has_objects' ), 10, 0 );
		add_action( 'cfprop_files_for_object_imported_via_ajax', array( $this, 'assign_feature_image' ) );
		add_action( 'cfprop_queue_after_processing', array( $this, 'assign_feature_image_via_queue' ), 10, 0 );
		add_action( 'cfprop_import_object', array( $this, 'assign_feature_image_during_import' ), 10, 2 );
		add_action( 'cfprop_import_object', array( $this, 'update_title_during_import' ), 5, 4 );
		add_action( 'cfprop_import_object_after', array( $this, 'set_main_object_type' ) );
		add_filter( 'cfprop_object_type_fields', array( $this, 'hide_object_type_fields' ) );
		add_filter( 'cfprop_object_import_response', array( $this, 'remove_document_from_response' ) );
		add_filter( 'cfprop_object_import_response', array( $this, 'save_response' ) );
		add_action( 'update_option_propstack_connector_debug', array( $this, 'remove_response_if_debug_disabled' ), 10, 2 );
		add_filter( 'cfprop_api_object_url', array( $this, 'add_marketing_type_to_import_url' ) );
		add_filter( 'cfprop_api_object_url', array( $this, 'add_object_type_to_import_url' ) );
		add_filter( 'cfprop_api_object_url', array( $this, 'add_status_to_import_url' ) );
		add_action( 'cfprop_import_content_not_change', array( $this, 'mark_as_updated' ), 10, 0 );
		add_action( 'cfprop_restriction_value_changed', array( $this, 'remove_changed_flag' ), 10, 0 );
		add_action( 'cfprop_object_field_metabox', array( $this, 'show_pro_hint_on_field' ), 10, 2 );
	}

	/**
	 * Return immo object of the given ID.
	 *
	 * @param int    $post_id The ID of the post-object.
	 * @param string $language_code The language-code to use for contents of the requested object (optional).
	 *
	 * @return ImmoObject
	 */
	public function get_object( int $post_id, string $language_code = '' ): ImmoObject {
		if ( empty( $this->objects[ $post_id . $language_code ] ) ) {
			$immo_object = new ImmoObject( $post_id );
			/**
			 * Filter the requested immo object.
			 *
			 * @since 1.0.0 Available since 1.0.0.
			 *
			 * @param ImmoObject $immo_object The object of the object.
			 * @param string $language_code The requested language.
			 */
			$this->objects[ $post_id . $language_code ] = apply_filters( 'cfprop_get_immo_obj', $immo_object, $language_code );
			if ( ! empty( $language_code ) ) {
				$this->objects[ $post_id . $language_code ]->set_lang( $language_code );
			}
		}
		return $this->objects[ $post_id . $language_code ];
	}

	/**
	 * Return the "WP_Query" object for immo objects.
	 *
	 * @param array<string,mixed> $query_params The query parameters (optional).
	 *
	 * @return WP_Query
	 */
	public function get_objects_query( array $query_params = array() ): WP_Query {
		$default_query = array(
			'post_type'      => \ConnectorForPropstack\Propstack\PostTypes\ImmoObject::get_instance()->get_name(),
			'post_status'    => 'publish',
			'posts_per_page' => 10,
			'fields'         => 'ids',
		);
		$query         = wp_parse_args( $query_params, $default_query );
		return new WP_Query( $query );
	}

	/**
	 * Return all immo objects as objects.
	 *
	 * @param array<string,mixed> $query_params The query parameters (optional).
	 *
	 * @return array<ImmoObject>
	 */
	public function get_objects( array $query_params = array() ): array {
		// get the results.
		$results = $this->get_objects_query( $query_params );

		// bail on no results.
		if ( 0 === $results->found_posts ) {
			return array();
		}

		// prepare the list.
		$list = array();

		// convert the results to an array with PropstackImmoObject (the cast covers "posts" being null on a failed query).
		foreach ( (array) $results->posts as $post_id ) {
			// bail on a wrong object.
			if ( ! is_int( $post_id ) ) {
				continue;
			}
			$list[] = $this->get_object( absint( $post_id ) );
		}

		// return the results.
		return $list;
	}

	/**
	 * Return a single position by its object ID.
	 *
	 * @param string $object_id The object ID.
	 * @param string $language_code The language of the object.
	 *
	 * @return ImmoObject|false
	 */
	public function get_object_by_object_id( string $object_id, string $language_code ): false|ImmoObject {
		// create the query.
		$query = array(
			'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Necessary meta lookup; admin/sync context.
				'relation' => 'AND',
				array(
					'key'     => 'object_id',
					'value'   => $object_id,
					'compare' => '=',
				),
				array(
					'key'     => 'language_code',
					'value'   => $language_code,
					'compare' => '=',
				),
			),
		);

		// get the objects.
		$objects = $this->get_objects( $query );
		if ( ! empty( $objects ) ) {
			return $objects[0];
		}
		return false;
	}

	/**
	 * Return the object with the given Propstack-ID for an import, in any post status.
	 *
	 * Unlike get_object_by_object_id() this also finds objects which are not published (e.g. drafts,
	 * private or pending objects), so an import never creates a second post for the same Propstack-ID.
	 * Only trashed objects and auto-drafts are ignored. If duplicates already exist, the oldest is used,
	 * so every import updates the same post.
	 *
	 * The query is marked with "cfprop_import_lookup", so handlers of "pre_get_posts" can skip it.
	 *
	 * @param string $object_id     The Propstack-ID of the object.
	 * @param string $language_code The language of the object.
	 *
	 * @return ImmoObject|false
	 */
	public function get_object_for_import( string $object_id, string $language_code ): false|ImmoObject {
		// create the query.
		$query = array(
			'post_status'            => 'any',
			'posts_per_page'         => 1,
			'orderby'                => 'ID',
			'order'                  => 'ASC',
			'no_found_rows'          => false,
			'update_post_term_cache' => false,
			'suppress_filters'       => true,
			// marker for "pre_get_posts" handlers, which must not restrict this lookup (e.g. to the objects of a broker).
			'cfprop_import_lookup'   => true,
			'meta_query'             => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Necessary meta lookup; sync context.
				'relation' => 'AND',
				array(
					'key'     => 'object_id',
					'value'   => $object_id,
					'compare' => '=',
				),
				array(
					'key'     => 'language_code',
					'value'   => $language_code,
					'compare' => '=',
				),
			),
		);

		// get the objects.
		$objects = $this->get_objects( $query );
		if ( ! empty( $objects ) ) {
			return $objects[0];
		}
		return false;
	}

	/**
	 * Return the meta data which identify a new object, to save it together with the creation of its post.
	 *
	 * Hint:
	 * These meta data are set in the same call as the post is created (via "meta_input"), so another
	 * process (e.g. a webhook or a second import) finds the object immediately. Without this, the object
	 * could not be found until all hooks of "cfprop_import_object" (including the download of images)
	 * have been run, and another process would create a duplicate in this time.
	 *
	 * @param string $object_id     The Propstack-ID of the object.
	 * @param string $language_code The language of the object.
	 *
	 * @return array<string,string>
	 */
	public function get_identifying_meta( string $object_id, string $language_code ): array {
		return array(
			'object_id'     => $object_id,
			'language_code' => $language_code,
		);
	}

	/**
	 * Delete all objects.
	 *
	 * @param string $process_id The process ID.
	 *
	 * @return void
	 */
	public function delete_all( string $process_id ): void {
		// bail if import or deletion are still running.
		if ( Helper::is_process_running( CFPROP_IMPORT_RUNNING ) || Helper::is_process_running( CFPROP_DELETE_RUNNING ) ) {
			return;
		}

		// get the process handler and set the process ID.
		$process_handler = ProcessHandler::get_instance();
		$process_handler->set_id( $process_id );

		// set initial value.
		$process_handler->set_count( 0 );
		$process_handler->set_max_count( 0 );
		$process_handler->set_status( __( 'Deletion of your objects is starting', 'connector-for-propstack' ) );
		$process_handler->set_running( time() );
		update_option( CFPROP_DELETE_RUNNING, time() );

		// add a log entry.
		Log::get_instance()->add( __( 'Delete of all Propstack objects has been started.', 'connector-for-propstack' ), 'info', 'system' );

		// get all objects, regardless of their status.
		$objects = $this->get_objects(
			array(
				'posts_per_page' => -1,
				'post_status'    => array( 'any', 'trash', 'auto-draft' ),
			)
		);

		// get the object count.
		$object_count = count( $objects );

		// update process values.
		$process_handler->set_max_count( $object_count );
		$process_handler->set_status( __( 'Deletion of your objects is running', 'connector-for-propstack' ) );

		// get marker if images should be preserved.
		$preserve_images = absint( get_option( 'propstack_connector_preserve_files' ) );

		// show cli hint.
		$progress = Helper::is_cli() ? \WP_CLI\Utils\make_progress_bar( 'Deleting objects', $object_count ) : false;

		// defer the term counting, it would run for every single object otherwise.
		wp_defer_term_counting( true );

		// loop through all objects and delete them.
		foreach ( $objects as $object ) {
			$object_start   = microtime( true );
			$queries_before = get_num_queries();

			// update marker.
			/* translators: a title will replace %1$s. */
			$process_handler->set_status( sprintf( __( 'Deleting object %1$s', 'connector-for-propstack' ), '<em>' . esc_html( $object->get_title() ) . '</em>' ) );

			// delete the object with its images, if not disabled.
			$this->delete_object( $object, 0 === $preserve_images );

			// update the counter.
			$process_handler->set_count( $process_handler->get_count() + 1 );

			// show progress.
			$progress ? $progress->tick() : '';

			if ( Helper::is_development_mode() ) {
				Log::get_instance()->add(
					sprintf( 'Deleted %1$d: %2$.2fs, %3$d queries, %4$d images', $object->get_id(), microtime( true ) - $object_start, get_num_queries() - $queries_before, count( $object->get_images() ) ),
					'info',
					'system'
				);
			}
		}

		// run the deferred term counting once.
		wp_defer_term_counting( false );

		// finish progress.
		$progress ? $progress->finish() : '';

		// update marker.
		$process_handler->set_status( __( 'Cleanup the database', 'connector-for-propstack' ) );

		// clean up the database.
		$this->remove_changed_flag();

		// add a log entry.
		Log::get_instance()->add( __( 'Delete of all Propstack objects has been ended.', 'connector-for-propstack' ), 'info', 'system' );

		// update the marker.
		$process_handler->set_message( $this->get_success_dialog_config() );
		$process_handler->set_running( 0 );
		update_option( CFPROP_DELETE_RUNNING, 0 );
	}

	/**
	 * Delete a single object with its metadata and optionally its images.
	 *
	 * @param ImmoObject $immo_object   The object.
	 * @param bool       $delete_images True to delete its images, too.
	 *
	 * @return void
	 */
	public function delete_object( ImmoObject $immo_object, bool $delete_images ): void {
		global $wpdb;

		// get the assigned images and delete them, if requested.
		if ( $delete_images ) {
			foreach ( $immo_object->get_images() as $attachment_id ) {
				$delete_result = wp_delete_post( absint( $attachment_id ), true );

				// add a log entry.
				if ( ! $delete_result instanceof WP_Post ) {
					/* translators: a title will replace %1$s. */
					Log::get_instance()->add( sprintf( __( 'Object %1$s could not be deleted.', 'connector-for-propstack' ), ' <em>' . esc_html( $immo_object->get_title() ) . '</em>' ), 'error', 'system' );
				}
			}
		}

		// delete the metadata in one statement, wp_delete_post() would remove every
		// single row on its own - with more than 200 fields per object that means
		// hundreds of queries.
		$wpdb->delete( $wpdb->postmeta, array( 'post_id' => $immo_object->get_id() ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Bulk delete, see comment above.

		// drop the meta cache of this object.
		wp_cache_delete( $immo_object->get_id(), 'post_meta' );

		// delete the object.
		wp_delete_post( $immo_object->get_id(), true );
	}

	/**
	 * Delete a single object by its post-ID during the uninstallation or the reset of this plugin.
	 *
	 * Its images are deleted, unless they should be preserved.
	 *
	 * @param int $post_id The post-ID of the object.
	 *
	 * @return void
	 */
	public function delete_object_for_uninstall( int $post_id ): void {
		$this->delete_object( new ImmoObject( $post_id ), 0 === absint( get_option( 'propstack_connector_preserve_files' ) ) );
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
		$import_tab = $settings_page->add_tab( 'propstack_connector_import', 20 );
		$import_tab->set_title( __( 'Import', 'connector-for-propstack' ) );

		// add a tab for the objects.
		$import_objects_tab = $import_tab->add_tab( 'propstack_connector_objects_import', 10 );
		$import_objects_tab->set_title( __( 'Objects', 'connector-for-propstack' ) );
		$import_tab->set_default_tab( $import_objects_tab );

		// add a section.
		$import_section = $import_objects_tab->add_section( 'propstack_connector_objects_import', 10 );
		$import_section->set_title( __( 'Import objects', 'connector-for-propstack' ) );

		// add setting for Button.
		$setting = $settings_obj->add_setting( 'propstack_connector_import' );
		$setting->set_section( $import_section );
		$setting->prevent_export( true );
		if ( empty( get_option( 'propstack_connector_api_key' ) ) ) {
			$field = new TextInfo( $settings_obj );
			$field->set_title( __( 'Import objects', 'connector-for-propstack' ) );
			/* translators: %1$s  will ber replaced by a URL. */
			$field->set_description( sprintf( __( 'Propstack API key is missing. Add it <a href="%1$s">here</a>.', 'connector-for-propstack' ), Settings::get_instance()->get_url() ) );
		} elseif ( defined( 'CFPROP_IMPORT_RUNNING' ) && absint( get_option( CFPROP_IMPORT_RUNNING ) ) > 0 ) {
			$field = new TextInfo( $settings_obj );
			$field->set_title( __( 'Import objects', 'connector-for-propstack' ) );
			$field->set_description( __( 'Import of objects is still running. Please wait.', 'connector-for-propstack' ) );
		} else {
			$field = new Button( $settings_obj );
			$field->set_button_title( __( 'Import now', 'connector-for-propstack' ) );
			$field->set_title( __( 'Import objects', 'connector-for-propstack' ) );
			/* translators: %1$s  will ber replaced by a URL. */
			$field->set_description( sprintf( __( 'Configure <a href="%1$s">here</a> which objects you would like to display on your website.', 'connector-for-propstack' ), Settings::get_instance()->get_url( 'propstack_connector_import', 'propstack_connector_import_restrictions' ) ) );
			$field->set_button_url( $this->get_import_url() );
			$field->add_data( 'dialog', (string) wp_json_encode( $this->get_import_dialog() ) );
			$field->add_class( 'easy-dialog-for-wordpress' );
		}
		$setting->set_field( $field );

		// create the import URL.
		$delete_url = add_query_arg(
			array(
				'action' => 'cfprop_delete_objects',
				'nonce'  => wp_create_nonce( 'delete-propstack-objects' ),
			),
			get_admin_url() . 'admin.php'
		);

		// add setting for Button.
		$setting = $settings_obj->add_setting( 'propstack_connector_delete' );
		$setting->set_section( $import_section );
		$setting->prevent_export( true );
		if ( defined( 'CFPROP_DELETE_RUNNING' ) && absint( get_option( CFPROP_DELETE_RUNNING ) ) > 0 ) {
			$field = new TextInfo( $settings_obj );
			$field->set_title( __( 'Delete objects', 'connector-for-propstack' ) );
			$field->set_description( __( 'Deletion of objects is still running. Please wait.', 'connector-for-propstack' ) );
		} elseif ( ! $this->has_objects() ) {
			$field = new TextInfo( $settings_obj );
			$field->set_title( __( 'Delete objects', 'connector-for-propstack' ) );
			$field->set_description( __( 'No objects imported.', 'connector-for-propstack' ) );
		} else {
			$field = new Button( $settings_obj );
			$field->set_button_title( __( 'Delete now', 'connector-for-propstack' ) );
			$field->set_title( __( 'Delete objects', 'connector-for-propstack' ) );
			$field->set_description( __( 'Delete all objects on your website. You will be asked to confirm before proceeding.', 'connector-for-propstack' ) );
			$field->set_button_url( $delete_url );
			$field->add_data(
				'dialog',
				(string) wp_json_encode(
					array(
						'className' => 'cfprop-dialog',
						'title'     => __( 'Delete your objects', 'connector-for-propstack' ),
						'texts'     => array(
							'<p><strong>' . __( 'Click on the button below to delete all objects in your WordPress website.', 'connector-for-propstack' ) . '</strong></p>',
							'<p>' . __( 'The objects will stay in your Propstack account.', 'connector-for-propstack' ) . '</p>',
						),
						'buttons'   => array(
							array(
								'action'  => 'propstack_connector_object_delete("' . esc_attr( ProcessHandler::get_instance()->create_id() ) . '");',
								'variant' => 'primary',
								'text'    => __( 'Delete them now', 'connector-for-propstack' ),
							),
							array(
								'action'  => 'closeDialog();',
								'variant' => 'primary',
								'text'    => __( 'Close', 'connector-for-propstack' ),
							),
						),
					)
				)
			);
			$field->add_class( 'easy-dialog-for-wordpress' );
		}
		$setting->set_field( $field );

		// add a section.
		$import_options_section = $import_objects_tab->add_section( 'propstack_connector_import_options', 30 );
		$import_options_section->set_title( __( 'Options', 'connector-for-propstack' ) );

		// add setting.
		$setting = $settings_obj->add_setting( 'propstack_connector_object_author' );
		$setting->set_section( $import_options_section );
		$setting->set_type( 'integer' );
		$setting->set_default( Users::get_instance()->get_first_administrator_user() );
		$field = new Select( $settings_obj );
		$field->set_title( __( 'Assign new objects to this user', 'connector-for-propstack' ) );
		$field->set_description( __( 'This is only a fallback if the actual user is not available (e.g., via WP CLI import or synchronisation). New files are normally assigned to the user who adds them.', 'connector-for-propstack' ) );
		$field->set_options( Users::get_instance()->get_users_for_settings() );
		$setting->set_field( $field );

		// add setting.
		$import_schedule_setting = $settings_obj->add_setting( 'propstack_connector_import_schedule' );
		$import_schedule_setting->set_section( $import_options_section );
		$import_schedule_setting->set_default( 1 );
		$field = new Checkbox( $settings_obj );
		$field->set_title( __( 'Enable automatic import', 'connector-for-propstack' ) );
		/* translators: %1$s: Connector for Propstack Pro URL */
		$field->set_description( '<span class="cfprop-pro-hint">' . sprintf( __( 'Use more options for automatic imports with <a href="%1$s" target="_blank">Connector for Propstack Pro</a>.', 'connector-for-propstack' ), Helper::get_pro_url() ) . '</span>' );
		$field->set_readonly( true );
		$import_schedule_setting->set_field( $field );

		// add setting.
		$setting = $settings_obj->add_setting( 'propstackConnectorObjectsScheduleInterval' );
		$setting->set_type( 'string' );
		$setting->set_default( 'cfprop_daily' );
		$setting->set_section( $import_options_section );
		$field = new Value( $settings_obj );
		$field->set_title( __( 'Interval for automatic import', 'connector-for-propstack' ) );
		$field->set_value( __( 'Daily', 'connector-for-propstack' ) );
		$setting->set_field( $field );

		// add hidden setting for each language.
		foreach ( Languages::get_instance()->get_languages() as $language_code => $name ) {
			$setting = $settings_obj->add_setting( 'cfprop_md5_' . $language_code );
			$setting->do_not_register( true ); // only an internal value without section, so it is not registered as setting.
			$setting->prevent_export( true );
			$setting->set_type( 'string' );
			$setting->set_default( '' );
		}

		// add a tab on this page.
		$objects_tab = $settings_page->add_tab( 'propstack_connector_objects', 30 );
		$objects_tab->set_title( __( 'Display', 'connector-for-propstack' ) );

		// add a sub tab for restrictions.
		$restrictions_tab = $objects_tab->add_tab( 'propstack_connector_import_restrictions', 10 );
		$restrictions_tab->set_title( __( 'Restrictions', 'connector-for-propstack' ) );
		/* translators: %1$s: Connector for Propstack Pro URL */
		$restrictions_tab->set_description( '<span class="cfprop-pro-hint">' . sprintf( __( 'With <a href="%1$s" target="_blank">Connector for Propstack Pro</a>, take advantage of more options for excluding objects from the import, such as by specifying the object ID to exclude.', 'connector-for-propstack' ), Helper::get_pro_url() ) . '</span>' );
		$objects_tab->set_default_tab( $restrictions_tab );

		// add a section.
		$import_restrictions_section = $restrictions_tab->add_section( 'propstack_connector_import_restrictions', 30 );
		$import_restrictions_section->set_title( __( 'Restrictions', 'connector-for-propstack' ) );

		// add setting.
		$setting = $settings_obj->add_setting( 'propstack_connector_import_states' );
		$setting->set_type( 'array' );
		$setting->set_default( array() );
		$setting->set_section( $import_restrictions_section );
		$setting->set_show_in_rest( array( 'schema' => array( 'items' => array( 'type' => 'string' ) ) ) );
		$field = new Value( $settings_obj );
		$field->set_title( __( 'States to import', 'connector-for-propstack' ) );
		/* translators: %1$s: Connector for Propstack Pro URL */
		$field->set_description( '<br><span class="cfprop-pro-hint">' . sprintf( __( 'Use more states with <a href="%1$s" target="_blank">Connector for Propstack Pro</a>.', 'connector-for-propstack' ), Helper::get_pro_url() ) . '</span>' );
		$field->set_value( __( 'Vermarktung', 'connector-for-propstack' ) );
		$setting->set_field( $field );

		// add a hint for the property groups ("Merkmale"), which are supported by the Pro plugin.
		if ( Helper::show_pro_hints() ) {
			$setting = $settings_obj->add_setting( 'propstack_connector_import_groups_pro_hint' );
			$setting->set_section( $import_restrictions_section );
			$setting->prevent_export( true );
			$field = new TextInfo( $settings_obj );
			$field->set_title( __( 'Property groups to import', 'connector-for-propstack' ) );
			/* translators: %1$s: Connector for Propstack Pro URL */
			$field->set_description( '<span class="cfprop-pro-hint">' . sprintf( __( 'Use property groups from Propstack, e.g. to show selected highlights, with <a href="%1$s" target="_blank">Connector for Propstack Pro</a>.', 'connector-for-propstack' ), Helper::get_pro_url() ) . '</span>' );
			$setting->set_field( $field );
		}

		// add a hint for the projects, which are supported by the Pro plugin.
		if ( Helper::show_pro_hints() ) {
			$setting = $settings_obj->add_setting( 'propstack_connector_import_projects_pro_hint' );
			$setting->set_section( $import_restrictions_section );
			$setting->prevent_export( true );
			$field = new TextInfo( $settings_obj );
			$field->set_title( __( 'Projects', 'connector-for-propstack' ) );
			/* translators: %1$s: Connector for Propstack Pro URL */
			$field->set_description( '<span class="cfprop-pro-hint">' . sprintf( __( 'Import your projects from Propstack and show them with their units, images and documents on own pages with <a href="%1$s" target="_blank">Connector for Propstack Pro</a>.', 'connector-for-propstack' ), Helper::get_pro_url() ) . '</span>' );
			$setting->set_field( $field );
		}

		// get the available brokers.
		$broker = Cache::get( Taxonomies\Broker::get_instance()->get_name() . '_non_empty_terms_for_settings' );
		if ( empty( $broker ) ) {
			$broker_terms = get_terms(
				array(
					'taxonomy'   => Taxonomies\Broker::get_instance()->get_name(),
					'hide_empty' => false,
				)
			);
			$broker       = array();
			if ( is_array( $broker_terms ) ) {
				foreach ( $broker_terms as $term ) {
					$broker[ get_term_meta( $term->term_id, 'api', true ) ] = $term->name;
				}
				Cache::set( Taxonomies\Broker::get_instance()->get_name() . '_non_empty_terms_for_settings', $broker );
			}
		}

		// add setting.
		$setting = $settings_obj->add_setting( 'propstack_connector_import_broker' );
		$setting->set_type( 'array' );
		$setting->set_default( array() );
		$setting->set_section( $import_restrictions_section );
		$setting->set_save_callback( array( $this, 'check_for_changed_restriction_value' ) );
		$setting->set_show_in_rest( array( 'schema' => array( 'items' => array( 'type' => 'string' ) ) ) );
		$field = new MultiSelect( $settings_obj );
		$field->set_title( __( 'Broker to import', 'connector-for-propstack' ) );
		$field->set_description( __( 'Only objects with the selected broker will be imported. All other will be ignored. Selecting none will import objects for each broker.', 'connector-for-propstack' ) );
		$field->set_options( $broker );
		$setting->set_field( $field );

		// get the available marketing types.
		$marketing_type = Cache::get( Taxonomies\MarketingType::get_instance()->get_name() . '_non_empty_terms_for_settings' );
		if ( empty( $marketing_type ) ) {
			$state_terms    = get_terms(
				array(
					'taxonomy'   => Taxonomies\MarketingType::get_instance()->get_name(),
					'hide_empty' => false,
				)
			);
			$marketing_type = array();
			if ( is_array( $state_terms ) ) {
				foreach ( $state_terms as $term ) {
					$marketing_type[ get_term_meta( $term->term_id, 'api', true ) ] = $term->name;
				}
				Cache::set( Taxonomies\MarketingType::get_instance()->get_name() . '_non_empty_terms_for_settings', $marketing_type );
			}
		}

		// add setting.
		$setting = $settings_obj->add_setting( 'propstack_connector_import_marketing_type' );
		$setting->set_type( 'array' );
		$setting->set_default( array() );
		$setting->set_section( $import_restrictions_section );
		$setting->set_save_callback( array( $this, 'check_for_changed_restriction_value' ) );
		$setting->set_show_in_rest( array( 'schema' => array( 'items' => array( 'type' => 'string' ) ) ) );
		$field = new MultiSelect( $settings_obj );
		$field->set_title( __( 'Marketing types to import', 'connector-for-propstack' ) );
		$field->set_description( __( 'Only objects with the selected marketing types will be imported. All other will be ignored. Selecting none will import objects for each marketing type.', 'connector-for-propstack' ) );
		$field->set_options( $marketing_type );
		$setting->set_field( $field );

		// get the available object types.
		$object_types = Cache::get( Taxonomies\ObjectType::get_instance()->get_name() . '_non_empty_terms_for_settings' );
		if ( empty( $object_types ) || ! Setup::get_instance()->is_completed() ) {
			$state_terms  = get_terms(
				array(
					'taxonomy'   => Taxonomies\ObjectType::get_instance()->get_name(),
					'hide_empty' => false,
				)
			);
			$object_types = array();
			if ( is_array( $state_terms ) ) {
				foreach ( $state_terms as $term ) {
					$object_types[ get_term_meta( $term->term_id, 'api', true ) ] = $term->name;
				}
				Cache::set( Taxonomies\ObjectType::get_instance()->get_name() . '_non_empty_terms_for_settings', $object_types );
			}
		}

		// add setting.
		$setting = $settings_obj->add_setting( 'propstack_connector_import_object_type' );
		$setting->set_type( 'array' );
		$setting->set_default( array() );
		$setting->set_section( $import_restrictions_section );
		$setting->set_show_in_rest(
			array(
				'schema' => array(
					'type'  => 'array',
					'items' => array(
						'type' => 'string',
					),
				),
			)
		);
		$setting->set_save_callback( array( $this, 'check_for_changed_restriction_value' ) );
		$field = new MultiSelect( $settings_obj );
		$field->set_title( __( 'Object types to import', 'connector-for-propstack' ) );
		/* translators: %1$s: Connector for Propstack Pro URL */
		$field->set_description( __( 'Only objects with the selected object types will be imported. All other will be ignored. Selecting none will import objects for each object type.', 'connector-for-propstack' ) . '<br><br><span class="cfprop-pro-hint">' . __( 'Use more object types with <a href="%1$s" target="_blank">Connector for Propstack Pro</a>.', 'connector-for-propstack' ) . '</span>' );
		$field->set_options( $object_types );
		$setting->set_field( $field );

		// get the available property types.
		$property_types = Cache::get( Taxonomies\PropertyType::get_instance()->get_name() . '_non_empty_terms_for_settings' );
		if ( empty( $property_types ) ) {
			$property_terms = get_terms(
				array(
					'taxonomy'   => Taxonomies\PropertyType::get_instance()->get_name(),
					'hide_empty' => false,
				)
			);
			$property_types = array();
			if ( is_array( $property_terms ) ) {
				foreach ( $property_terms as $term ) {
					$property_types[ get_term_meta( $term->term_id, 'api', true ) ] = $term->name;
				}
			}
			Cache::set( Taxonomies\PropertyType::get_instance()->get_name() . '_non_empty_terms_for_settings', $property_types );
		}

		// add setting.
		$setting = $settings_obj->add_setting( 'propstack_connector_import_property_type' );
		$setting->set_type( 'array' );
		$setting->set_default( array() );
		$setting->set_section( $import_restrictions_section );
		$setting->set_save_callback( array( $this, 'check_for_changed_restriction_value' ) );
		$setting->set_show_in_rest( array( 'schema' => array( 'items' => array( 'type' => 'string' ) ) ) );
		$field = new MultiSelect( $settings_obj );
		$field->set_title( __( 'Property types to import', 'connector-for-propstack' ) );
		$field->set_description( __( 'Only objects with the property types will be imported. All other will be ignored. Selecting none will import objects for each property type.', 'connector-for-propstack' ) );
		$field->set_options( $property_types );
		$setting->set_field( $field );

		// get the advanced settings tab.
		$advanced_tab = $settings_page->get_tab( 'propstack_connector_advanced' );
		if ( ! $advanced_tab instanceof Tab ) {
			return;
		}

		// get the advanced object settings tab.
		$advanced_object_settings_tab = $advanced_tab->get_tab( 'propstack_connector_advanced_objects' );
		if ( ! $advanced_object_settings_tab instanceof Tab ) {
			return;
		}

		// get the section.
		$section = $advanced_object_settings_tab->get_section( 'propstack_connector_advanced_objects' );
		if ( ! $section instanceof Section ) {
			return;
		}

		// add setting.
		$setting = $settings_obj->add_setting( 'propstack_connector_ajax_object_limit' );
		$setting->set_type( 'integer' );
		$setting->set_default( 20 );
		$setting->set_section( $section );
		$field = new Number( $settings_obj );
		$field->set_title( __( 'Limit for objects', 'connector-for-propstack' ) );
		$field->set_description( __( 'This limits the amount of objects during one import run. If the limit is reached, a new import run is started automatically. There is no hard limit to import objects. The higher this number is, the greater the likelihood of a timeout when importing objects.', 'connector-for-propstack' ) );
		$setting->set_field( $field );

		// add setting.
		$setting = $settings_obj->add_setting( 'propstack_connector_max_cleanup_percent' );
		$setting->set_type( 'integer' );
		$setting->set_default( 50 );
		$setting->set_section( $section );
		$field = new Number( $settings_obj );
		$field->set_title( __( 'Max. percentage of objects to delete', 'connector-for-propstack' ) );
		$field->set_description( __( 'Objects which are no longer delivered by Propstack are deleted after an import. If more than this share of the existing objects would be deleted at once, no object is deleted as a precaution against incomplete data from the API. This applies only if more than 5 objects exist. Use 100 to allow the deletion of all objects.', 'connector-for-propstack' ) );
		$field->set_min( 0 );
		$field->set_max( 100 );
		$setting->set_field( $field );

		// add setting.
		$setting = $settings_obj->add_setting( 'propstack_connector_prevent_import_without_title' );
		$setting->set_type( 'integer' );
		$setting->set_default( 1 );
		$setting->set_section( $section );
		$setting->set_save_callback( array( $this, 'check_for_changed_restriction_value' ) );
		$field = new Checkbox( $settings_obj );
		$field->set_title( __( 'Prevent import of objects without title', 'connector-for-propstack' ) );
		$field->set_description( __( 'If enabled, objects without a title in Propstack are not imported, as they could not be shown properly on your website. Each of these objects is noted in the log. If disabled, such objects are imported and their name is used as title.', 'connector-for-propstack' ) );
		$setting->set_field( $field );

		// add setting.
		$setting = $settings_obj->add_setting( 'propstack_connector_preserve_files' );
		$setting->set_default( 0 );
		$setting->set_section( $section );
		$field = new Checkbox( $settings_obj );
		$field->set_title( __( 'Preserve files', 'connector-for-propstack' ) );
		$field->set_description( __( 'If objects are deleted, do not delete their files. They will stay in your media library, and you have to clean them manually.', 'connector-for-propstack' ) );
		$setting->set_field( $field );

		// get the hidden section to add some hidden settings we could clean up during uninstallation.
		$hidden_section = Settings::get_instance()->get_hidden_section();

		// bail if the hidden section could not be loaded.
		if ( ! $hidden_section instanceof Section ) {
			return;
		}

		// add setting.
		$setting = $settings_obj->add_setting( CFPROP_DELETE_RUNNING );
		$setting->set_section( $hidden_section );
		$setting->set_type( 'integer' );
		$setting->set_default( 0 );
		$setting->prevent_export( true );

		// add setting.
		$setting = $settings_obj->add_setting( 'cfprop_has_objects' );
		$setting->set_section( $hidden_section );
		$setting->set_type( 'integer' );
		$setting->set_default( 0 );
		$setting->prevent_export( true );

		// add setting.
		$setting = $settings_obj->add_setting( 'cfprop_last_api_response' );
		$setting->set_section( $hidden_section );
		$setting->set_type( 'array' );
		$setting->set_default( array() );
		$setting->prevent_export( true );
		$setting->set_autoload( false );
		$setting->set_show_in_rest( array( 'schema' => array( 'items' => array( 'type' => 'object' ) ) ) );

		// add setting.
		$setting = $settings_obj->add_setting( 'cfprop_prevented_objects' );
		$setting->set_section( $hidden_section );
		$setting->set_type( 'array' );
		$setting->set_default( array() );
		$setting->prevent_export( true );
		$setting->set_show_in_rest( array( 'schema' => array( 'items' => array( 'type' => 'object' ) ) ) );
	}

	/**
	 * Run import of objects by request.
	 *
	 * @return void
	 */
	public function import_by_request(): void {
		// check nonce.
		check_admin_referer( 'import-propstack-objects', 'nonce' );

		// bail if capability is missing.
		if ( ! current_user_can( Settings::get_instance()->get_settings_obj()->get_capability() ) ) {
			return;
		}

		// get the process ID from the request.
		$process_id = filter_input( INPUT_POST, 'process_id', FILTER_SANITIZE_FULL_SPECIAL_CHARS );
		if ( is_null( $process_id ) ) {
			$process_id = '';
		}

		// count the runs to prevent an endless loop on a broken state.
		$runs = 0;

		// no time budget here, there is nothing which could continue an interrupted run.
		add_filter( 'cfprop_object_import_time_budget', '__return_zero' );

		// run the import until it is completed, every run processes one chunk.
		do {
			$import_obj = $this->import( $process_id );

			++$runs;

			// bail if the import does not finish.
			if ( $runs > 10000 ) {
				Log::get_instance()->add( __( 'The import did not finish and has been stopped.', 'connector-for-propstack' ), 'error', 'import' );

				break;
			}
		} while ( $import_obj->has_load_more() );

		// show hint.
		$transient_obj = Transients::get_instance()->add();
		$transient_obj->set_name( 'propstack_object_import_run' );
		$transient_obj->set_message( '<strong>' . __( 'The import of objects from your Propstack account has been run.', 'connector-for-propstack' ) . '</strong>' );
		$transient_obj->set_type( 'success' );
		$transient_obj->save();

		// redirect the user.
		wp_safe_redirect( (string) wp_get_referer() );
	}

	/**
	 * Run import of objects by AJAX.
	 *
	 * @return void
	 */
	public function import_by_ajax(): void {
		// check nonce.
		check_ajax_referer( 'import-propstack-objects', 'nonce' );

		// bail if capability is missing.
		if ( ! current_user_can( Settings::get_instance()->get_settings_obj()->get_capability() ) ) {
			return;
		}

		// get the process ID from the request.
		$process_id = filter_input( INPUT_POST, 'process_id', FILTER_SANITIZE_FULL_SPECIAL_CHARS );
		if ( is_null( $process_id ) ) {
			$process_id = '';
		}

		// run the import.
		$import_obj = $this->import( $process_id );

		// request another run if the import is not completed yet.
		if ( $import_obj->has_load_more() ) {
			wp_send_json( array( 'load_more' => 1 ) );
		}

		// send ok.
		wp_send_json_success();
	}

	/**
	 * Run deletion of objects by request.
	 *
	 * @return void
	 */
	public function delete_by_request(): void {
		// check nonce.
		check_admin_referer( 'delete-propstack-objects', 'nonce' );

		// bail if capability is missing.
		if ( ! current_user_can( Settings::get_instance()->get_settings_obj()->get_capability() ) ) {
			return;
		}

		// get the process ID from the request.
		$process_id = filter_input( INPUT_POST, 'process_id', FILTER_SANITIZE_FULL_SPECIAL_CHARS );
		if ( is_null( $process_id ) ) {
			$process_id = '';
		}

		// run the deletion.
		$this->delete_all( $process_id );

		// show hint.
		$transient_obj = Transients::get_instance()->add();
		$transient_obj->set_name( 'propstack_object_deletion_run' );
		$transient_obj->set_message( '<strong>' . __( 'The deletion of objects has been run.', 'connector-for-propstack' ) . '</strong> ' . __( 'They are unchanged in your Propstack account. You can import them at any time again.', 'connector-for-propstack' ) );
		$transient_obj->set_type( 'success' );
		$transient_obj->save();

		// redirect the user.
		wp_safe_redirect( (string) wp_get_referer() );
	}

	/**
	 * Run import of objects by AJAX.
	 *
	 * @return void
	 */
	public function delete_by_ajax(): void {
		// check nonce.
		check_ajax_referer( 'delete-propstack-objects', 'nonce' );

		// bail if capability is missing.
		if ( ! current_user_can( Settings::get_instance()->get_settings_obj()->get_capability() ) ) {
			return;
		}

		// get the process ID from the request.
		$process_id = filter_input( INPUT_POST, 'process_id', FILTER_SANITIZE_FULL_SPECIAL_CHARS );
		if ( is_null( $process_id ) ) {
			$process_id = '';
		}

		// run the deletion.
		$this->delete_all( $process_id );

		// send ok.
		wp_send_json_success();
	}

	/**
	 * Add the import scripts.
	 *
	 * @return void
	 */
	public function add_js(): void {
		wp_enqueue_script(
			'cfprop-imports',
			Helper::get_plugin_url() . 'admin/objects.js',
			array(),
			Helper::get_file_version( trailingslashit( Helper::get_plugin_path() ) . 'admin/objects.js' ),
			true
		);

		// add php-vars to our js-script.
		wp_localize_script(
			'cfprop-imports',
			'propstackConnectorImportJsVars',
			array(
				'ajax_url'                     => admin_url( 'admin-ajax.php' ),
				'start_nonce'                  => wp_create_nonce( 'import-propstack-objects' ),
				'info_nonce'                   => wp_create_nonce( 'import-propstack-objects-info' ),
				'start_files_nonce'            => wp_create_nonce( 'import-propstack-object-files' ),
				'delete_start_nonce'           => wp_create_nonce( 'delete-propstack-objects' ),
				'delete_files_start_nonce'     => wp_create_nonce( 'delete-propstack-object-files' ),
				'process_info_nonce'           => wp_create_nonce( 'get-propstack-process-info' ),
				'start_queue_processing_nonce' => wp_create_nonce( 'propstack-queue-processing' ),
				'reset_nonce'                  => wp_create_nonce( 'cfprop-reset' ),
				'title'                        => __( 'Your objects are being imported', 'connector-for-propstack' ),
				'delete_title'                 => __( 'Deletion of objects is running', 'connector-for-propstack' ),
				'delete_files_title'           => __( 'Deletion of files is running', 'connector-for-propstack' ),
				'files_title'                  => __( 'Import of files is running', 'connector-for-propstack' ),
				'queue_title'                  => __( 'Processing the queue to import images', 'connector-for-propstack' ),
				'reset_title'                  => __( 'Reset of the plugin is running', 'connector-for-propstack' ),
				'starting_text'                => __( 'Starting, please wait…', 'connector-for-propstack' ),
			)
		);

		// add php-vars to our js-script for possible import-errors.
		wp_localize_script(
			'cfprop-imports',
			'propstackConnectorJsErrors',
			array(
				'Request Timeout'  => __( '<u>Request Timeout</u> - The import apparently took too long to be completed.', 'connector-for-propstack' ) . ' ' . \ConnectorForPropstack\Propstack\KnowledgeCenter::get_instance()->get_link( 'import_timeout' ),
				'Gateway Time-out' => __( '<u>Gateway Timeout</u> - The import apparently took too long to be completed.', 'connector-for-propstack' ) . ' ' . \ConnectorForPropstack\Propstack\KnowledgeCenter::get_instance()->get_link( 'import_timeout' ),
			)
		);
	}

	/**
	 * Return a success dialog configuration.
	 *
	 * @return array<string,mixed>
	 */
	private function get_success_dialog_config(): array {
		return array(
			'detail' => array(
				'className' => 'cfprop-dialog',
				'title'     => __( 'Deletion has been run', 'connector-for-propstack' ),
				'texts'     => array(
					'<p><strong>' . __( 'The objects have been deleted.', 'connector-for-propstack' ) . '</strong></p>',
					'<p>' . __( 'They are still in your Propstack account. You can import them any time.', 'connector-for-propstack' ) . '</p>',
				),
				'buttons'   => array(
					array(
						'action'  => 'location.reload();',
						'variant' => 'primary',
						'text'    => __( 'OK', 'connector-for-propstack' ),
					),
				),
			),
		);
	}

	/**
	 * Extend the columns in the table with all field data of immo objects.
	 *
	 * @param array<string,string> $columns The list of columns.
	 *
	 * @return array<string|int,string>
	 */
	public function add_columns( array $columns ): array {
		// add a column for the thumbnail after the cb-column.
		$cb_position = array_search( 'cb', array_keys( $columns ), true );
		if ( false !== $cb_position ) {
			$columns = Helper::add_array_in_array_on_position( $columns, ( $cb_position + 1 ), array( 'cfprop-thumbnail' => __( 'Thumbnail', 'connector-for-propstack' ) ) );
		}

		// add a column for the object state after the broker column.
		$broker_position = array_search( 'taxonomy-propstack_object_broker', array_keys( $columns ), true );
		if ( false !== $broker_position ) {
			$columns = Helper::add_array_in_array_on_position( $columns, ( $broker_position + 1 ), array( 'propstack_object_status' => __( 'Object state', 'connector-for-propstack' ) ) );
		}

		// add all fields.
		foreach ( $this->get_fields_by_name() as $field_name => $field ) {
			$columns[ $field_name ] = $field->get_label();
		}

		// return the resulting list of columns.
		return $columns;
	}

	/**
	 * Show content for the requested field column.
	 *
	 * @param string $column_name The column name.
	 * @param int    $post_id The requested post-ID.
	 *
	 * @return void
	 */
	public function add_custom_column_contents( string $column_name, int $post_id ): void {
		// show the object thumbnail.
		if ( 'cfprop-thumbnail' === $column_name ) {
			$attachment_id = absint( get_post_thumbnail_id( $post_id ) );
			if ( $attachment_id > 0 ) {
				echo wp_get_attachment_image( $attachment_id, array( 80, 80 ) );
			} else {
				// get the API response for this object.
				$api_response = Fields::get_instance()->get_field_value( $post_id, new ApiResponse(), true, true );

				// if no images are in the response, show a hint.
				if ( empty( $api_response['images'] ) ) {
					// show hint to import images with a link to start it.
					echo '<span class="button">' . esc_html__( 'Got no images', 'connector-for-propstack' ) . '</span>';
				} else {
					// show hint to import images with a link to start it.
					echo '<a href="#" class="easy-dialog-for-wordpress button" data-dialog="' . esc_attr( Helper::get_json( \ConnectorForPropstack\Propstack\PostTypes\ImmoObject::get_instance()->get_import_images_dialog( $post_id ) ) ) . '">' . esc_html__( 'Import images', 'connector-for-propstack' ) . '</a>';
				}
			}
			return;
		}

		// show the object status.
		if ( 'propstack_object_status' === $column_name ) {
			echo esc_html__( 'Vermarktung', 'connector-for-propstack' );
			return;
		}

		// bail if this column is not one of our fields.
		$fields = $this->get_fields_by_name();
		if ( ! isset( $fields[ $column_name ] ) ) {
			return;
		}

		// show custom fields formatted depending on their type (e.g. checkboxes as icon, lists, dates).
		if ( $fields[ $column_name ] instanceof Fields\Custom\Propstack_Custom_Field ) {
			$value = Fields::get_instance()->get_field_value( $post_id, $fields[ $column_name ], false );
			echo wp_kses_post( is_scalar( $value ) ? (string) $value : '' );
			return;
		}

		// get the value.
		$value = get_post_meta( $post_id, $column_name, true );

		// bail if the value is not a string.
		if ( ! is_string( $value ) ) {
			return;
		}

		// get the content.
		echo wp_kses_post( $value );
	}

	/**
	 * Return the list of field objects indexed by their names.
	 *
	 * Fields without a name are not part of this list.
	 *
	 * @return array<string,Field_Base>
	 */
	private function get_fields_by_name(): array {
		// return the list if it has already been built during this request.
		if ( is_array( $this->fields_by_name ) ) {
			return $this->fields_by_name;
		}

		// build the list.
		$this->fields_by_name = array();
		foreach ( Fields::get_instance()->get_fields_as_objects() as $field ) {
			// bail if the field has no name.
			if ( empty( $field->get_name() ) ) {
				continue;
			}

			// add it to the list.
			$this->fields_by_name[ $field->get_name() ] = $field;
		}

		// return the resulting list.
		return $this->fields_by_name;
	}

	/**
	 * Hide fields in our own cpt-table.
	 *
	 * @param array<int,string> $hidden List of columns to hide.
	 * @param WP_Screen         $screen Actual screen-object.
	 * @param bool              $use_defaults If defaults should be used.
	 *
	 * @return array<int,string>
	 */
	public function hide_columns( array $hidden, WP_Screen $screen, bool $use_defaults ): array {
		// bail if this is not out own cpt.
		if ( \ConnectorForPropstack\Propstack\PostTypes\ImmoObject::get_instance()->get_name() !== $screen->post_type ) {
			return $hidden;
		}

		// hide new custom fields, if the user has already saved the visible columns.
		if ( ! $use_defaults ) {
			return $this->hide_new_custom_field_columns( $hidden, $screen );
		}

		// mark the actual custom fields as known for this user.
		$this->get_new_custom_field_columns();

		// add the configured taxonomies to the list to hide.
		foreach ( Fields::get_instance()->get_fields_as_objects() as $field ) {
			// bail if this field should be visible.
			if ( $field->show_in_table() ) {
				continue;
			}

			// hide this field in the table.
			$hidden[] = $field->get_name();
		}

		// return the resulting list.
		return $hidden;
	}

	/**
	 * Hide the columns of custom fields, which are new for the actual user.
	 *
	 * Custom fields are loaded from Propstack during each import. Their columns should only be visible
	 * if the user enables them in the screen options. WordPress uses the saved list of hidden columns
	 * if the user has ever changed the screen options, so new columns would be visible without this.
	 *
	 * @param array<int,string> $hidden List of columns to hide.
	 * @param WP_Screen         $screen Actual screen-object.
	 *
	 * @return array<int,string>
	 */
	private function hide_new_custom_field_columns( array $hidden, WP_Screen $screen ): array {
		// get the new custom field columns.
		$new_columns = $this->get_new_custom_field_columns();

		// bail if there are no new columns.
		if ( empty( $new_columns ) ) {
			return $hidden;
		}

		// hide them.
		$hidden = array_values( array_unique( array_merge( $hidden, $new_columns ) ) );

		// save the list for the user, so they will be visible after the user enables them.
		$user_id = get_current_user_id();
		if ( $user_id > 0 ) {
			update_user_option( $user_id, 'manage' . $screen->id . 'columnshidden', $hidden, true );
		}

		// return the resulting list.
		return $hidden;
	}

	/**
	 * Return the columns of custom fields the actual user has not seen yet and mark all as known.
	 *
	 * @return array<int,string>
	 */
	private function get_new_custom_field_columns(): array {
		// bail if no user is logged in.
		$user_id = get_current_user_id();
		if ( 0 === $user_id ) {
			return array();
		}

		// get the names of all custom field columns.
		$columns = array();
		foreach ( Custom_Fields::get_instance()->get_fields_for_output() as $field ) {
			$columns[] = $field->get_name();
		}

		// get the columns the user already knows.
		$known_columns = get_user_option( 'cfprop_known_custom_field_columns', $user_id );
		if ( ! is_array( $known_columns ) ) {
			$known_columns = array();
		}

		// get the new columns.
		$new_columns = array_values( array_diff( $columns, $known_columns ) );

		// save the actual list as known, if it has been changed.
		if ( ! empty( $new_columns ) || count( $columns ) !== count( $known_columns ) ) {
			update_user_option( $user_id, 'cfprop_known_custom_field_columns', $columns, true );
		}

		// return the new columns.
		return $new_columns;
	}

	/**
	 * Extend the search in the backend for post-meta fields of our immo objects.
	 *
	 * @param WP_Query $query The "WP_Query" object.
	 *
	 * @return void
	 */
	public function extend_search( WP_Query $query ): void {
		// bail if we are not in the backend.
		if ( ! is_admin() ) {
			return;
		}

		// bail if this is not the main query.
		if ( ! $query->is_main_query() ) {
			return;
		}

		// bail if this is not a search.
		if ( ! $query->is_search() ) {
			return;
		}

		// bail if this is not our post type.
		if ( ! isset( $query->query['post_type'] ) || \ConnectorForPropstack\Propstack\PostTypes\ImmoObject::get_instance()->get_name() !== $query->query['post_type'] ) {
			return;
		}

		// extend the search SQL of this query (the default search for title and content is kept).
		add_filter( 'posts_search', array( $this, 'extend_search_sql' ), 10, 2 );
	}

	/**
	 * Extend the search SQL for objects in the backend with some of their meta-fields.
	 *
	 * @param string   $search The search SQL.
	 * @param WP_Query $query  The "WP_Query" object.
	 *
	 * @return string
	 */
	public function extend_search_sql( string $search, WP_Query $query ): string {
		// bail if this is not the main query or the search SQL is empty.
		if ( ! $query->is_main_query() || empty( $search ) ) {
			return $search;
		}

		// bail if this is not our post type.
		if ( ! isset( $query->query['post_type'] ) || \ConnectorForPropstack\Propstack\PostTypes\ImmoObject::get_instance()->get_name() !== $query->query['post_type'] ) {
			return $search;
		}

		// get the search term.
		$search_term = $query->get( 's' );

		// bail if the search term is not usable.
		if ( ! is_string( $search_term ) || '' === trim( $search_term ) ) {
			return $search;
		}

		// get the meta keys to search in.
		$meta_keys = $this->get_search_meta_keys();

		// bail if no keys are given.
		if ( empty( $meta_keys ) ) {
			return $search;
		}

		global $wpdb;

		// create the SQL for the search in the meta-fields.
		$placeholders = implode( ', ', array_fill( 0, count( $meta_keys ), '%s' ) );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Placeholders are generated above, values are passed as arguments.
		$meta_sql = $wpdb->prepare(
			"{$wpdb->posts}.ID IN ( SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key IN ( {$placeholders} ) AND meta_value LIKE %s )",
			array_merge( $meta_keys, array( '%' . $wpdb->esc_like( trim( $search_term ) ) . '%' ) )
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare

		// bail if the SQL could not be prepared.
		if ( ! is_string( $meta_sql ) || '' === $meta_sql ) {
			return $search;
		}

		// add it to the first condition of the search (which contains the search in title and content).
		$new_search = preg_replace( '/^\s*AND\s*\(/', ' AND ( ' . str_replace( array( '\\', '$' ), array( '\\\\', '\\$' ), $meta_sql ) . ' OR ', $search, 1 );

		// return the resulting search SQL.
		return is_string( $new_search ) ? $new_search : $search;
	}

	/**
	 * Return the meta keys of objects which are used for the search in the backend.
	 *
	 * @return array<int,string>
	 */
	private function get_search_meta_keys(): array {
		$meta_keys = array(
			'object_id',
			'unit_id',
			'expose_id',
			'project_id',
			'street',
			'house_number',
			'zip_code',
			'city',
			'district',
			'region',
			'location_name',
			'address',
			'short_address',
		);

		/**
		 * Filter the meta keys of objects which are used for the search in the backend.
		 *
		 * @since 3.0.0 Available since 3.0.0.
		 * @param array<int,string> $meta_keys List of meta keys.
		 */
		$meta_keys = apply_filters( 'cfprop_object_search_meta_keys', $meta_keys );

		// bail if the result is not an array.
		if ( ! is_array( $meta_keys ) ) { // @phpstan-ignore function.alreadyNarrowedType
			return array();
		}

		// return only usable keys.
		return array_values( array_filter( $meta_keys, static fn( $meta_key ) => is_string( $meta_key ) && '' !== $meta_key ) ); // @phpstan-ignore function.alreadyNarrowedType
	}

	/**
	 * Prevent import of incomplete object data if main fields are missing.
	 *
	 * @param bool                $prevent_import The marker to prevent import.
	 * @param array<string,mixed> $immo_object The object data.
	 *
	 * @return bool
	 */
	public function prevent_import_by_missing_fields( bool $prevent_import, array $immo_object ): bool {
		// bail if ID or name are missing.
		if ( empty( $immo_object['id'] ) || empty( $immo_object['name'] ) ) {
			return true;
		}

		// return the value.
		return $prevent_import;
	}

	/**
	 * Prevent import of objects without a title.
	 *
	 * Such objects could not be shown properly on the website. This check could be disabled
	 * in the advanced settings for objects.
	 *
	 * @param bool                $prevent_import The marker to prevent import.
	 * @param array<string,mixed> $immo_object The object data.
	 *
	 * @return bool
	 */
	public function prevent_import_by_missing_title( bool $prevent_import, array $immo_object ): bool {
		// bail if this check is disabled.
		if ( 1 !== absint( get_option( 'propstack_connector_prevent_import_without_title', 1 ) ) ) {
			return $prevent_import;
		}

		// prevent the import if the title is missing.
		if ( ! $this->has_title( $immo_object ) ) {
			return true;
		}

		// return the value.
		return $prevent_import;
	}

	/**
	 * Return whether the given object has a title.
	 *
	 * API v1 delivers the title as field with label and value, API v2 as string.
	 *
	 * @param array<string,mixed> $immo_object The object data.
	 *
	 * @return bool
	 */
	private function has_title( array $immo_object ): bool {
		// get the title.
		$title = $immo_object['title'] ?? '';
		if ( is_array( $title ) ) {
			$title = $title['value'] ?? '';
		}

		// return whether the title contains any text.
		return is_scalar( $title ) && '' !== trim( wp_strip_all_tags( (string) $title ) );
	}

	/**
	 * Prevent import of incomplete object data by its given state.
	 *
	 * @param bool                $prevent_import The marker to prevent import.
	 * @param array<string,mixed> $immo_object The object data.
	 *
	 * @return bool
	 */
	public function prevent_import_by_state( bool $prevent_import, array $immo_object ): bool {
		if ( 'v2' === get_option( 'propstack_connector_api_version' ) ) {
			return $prevent_import;
		}

		// check if "property_status" (API v1) is set.
		if ( ! empty( $immo_object['property_status']['id'] ) ) {
			return 'Vermarktung' !== $immo_object['property_status']['name'];
		}

		// prevent the import if no state is set.
		return true;
	}

	/**
	 * Prevent import of incomplete object data by its given property state.
	 *
	 * @param bool                $prevent_import The marker to prevent import.
	 * @param array<string,mixed> $immo_object The object data.
	 *
	 * @return bool
	 */
	public function prevent_import_by_broker( bool $prevent_import, array $immo_object ): bool {
		// check if "broker" (API v1) is set.
		if ( ! empty( $immo_object['broker']['id'] ) ) {
			return $this->prevent_import_by_taxonomy( 'propstack_connector_import_broker', (string) $immo_object['broker']['id'], $prevent_import );
		}

		// check if "broker_id" (API v2) is set.
		if ( ! empty( $immo_object['broker_id'] ) ) {
			return $this->prevent_import_by_taxonomy( 'propstack_connector_import_broker', (string) $immo_object['broker_id'], $prevent_import );
		}

		// return the value.
		return $prevent_import;
	}

	/**
	 * Prevent import of incomplete object data by its given marketing type.
	 *
	 * @param bool                $prevent_import The marker to prevent import.
	 * @param array<string,mixed> $immo_object The object data.
	 *
	 * @return bool
	 */
	public function prevent_import_by_marketing_type( bool $prevent_import, array $immo_object ): bool {
		// check if "marketing_type" (API v1) is set.
		if ( ! empty( $immo_object['marketing_type']['id'] ) ) {
			return $this->prevent_import_by_taxonomy( 'propstack_connector_import_marketing_type', (string) $immo_object['marketing_type']['id'], $prevent_import );
		}

		// check if "marketing_type" (API v2) is set.
		if ( ! empty( $immo_object['marketing_type'] ) ) {
			return $this->prevent_import_by_taxonomy( 'propstack_connector_import_marketing_type', (string) $immo_object['marketing_type'], $prevent_import );
		}

		// return the value.
		return $prevent_import;
	}

	/**
	 * Prevent import of incomplete object data by its given object type.
	 *
	 * @param bool                $prevent_import The marker to prevent import.
	 * @param array<string,mixed> $immo_object The object data.
	 *
	 * @return bool
	 */
	public function prevent_import_by_object_type( bool $prevent_import, array $immo_object ): bool {
		// prepare the object type name variable.
		$object_type_name = '';

		// check if "rs_type" (API v1) is set.
		if ( ! empty( $immo_object['rs_type']['id'] ) ) {
			$object_type_name = $immo_object['rs_type']['id'];
		} elseif ( ! empty( $immo_object['rs_type'] ) ) {
			// check if "rs_type" (API v2) is set.
			$object_type_name = $immo_object['rs_type'];
		}

		// bail if no object type name could be found.
		if ( empty( $object_type_name ) ) {
			return true;
		}

		// check if the given object type name does exist in the language of the import (not of the backend).
		$term = ObjectType::get_instance()->get_term_id_by_api_value( $object_type_name, Languages::get_instance()->get_import_language() );

		// prevent import if the term does not exist.
		if ( ! $term ) {
			return true;
		}

		// check for configured prevention.
		return $this->prevent_import_by_taxonomy( 'propstack_connector_import_object_type', $this->get_api_value_as_string( $object_type_name ), $prevent_import );
	}

	/**
	 * Prevent import of incomplete object data by its given object type.
	 *
	 * @param bool                $prevent_import The marker to prevent import.
	 * @param array<string,mixed> $immo_object The object data.
	 *
	 * @return bool
	 */
	public function prevent_import_by_property_type( bool $prevent_import, array $immo_object ): bool {
		// check if "rs_type" (API v1) is set.
		if ( ! empty( $immo_object['rs_category']['id'] ) ) {
			return $this->prevent_import_by_taxonomy( 'propstack_connector_import_property_type', (string) $immo_object['rs_category']['id'], $prevent_import );
		}

		// check if "rs_type" (API v2) is set.
		if ( ! empty( $immo_object['rs_category'] ) ) {
			return $this->prevent_import_by_taxonomy( 'propstack_connector_import_property_type', (string) $immo_object['rs_category'], $prevent_import );
		}

		// return the value.
		return $prevent_import;
	}

	/**
	 * Prevent import of incomplete object data by its given property state.
	 *
	 * @param string $setting_name   The settings name we want to use.
	 * @param string $value          The value from API to check.
	 * @param bool   $prevent_import The marker to prevent import.
	 *
	 * @return bool
	 */
	public function prevent_import_by_taxonomy( string $setting_name, string $value, bool $prevent_import ): bool {
		// get the list of allowed states.
		$allowed_states = get_option( $setting_name );

		// bail if the list is empty, we allow all in this case.
		if ( empty( $allowed_states ) ) {
			return $prevent_import;
		}

		// bail if the first entry is empty.
		if ( isset( $allowed_states[0] ) && empty( $allowed_states[0] ) ) {
			return $prevent_import;
		}

		// prevent the import if the given value is not in the list of allowed terms for import.
		if ( ! in_array( $value, $allowed_states, true ) ) {
			return true;
		}

		// return the value.
		return $prevent_import;
	}

	/**
	 * Return the reasons why the import of the given object is prevented.
	 *
	 * Only the checks which are in use are asked. A check which has been removed
	 * (e.g. the state check of API v1 if API v2 is used) does not deliver a reason.
	 *
	 * @param array<string,mixed> $immo_object The object data.
	 *
	 * @return array<int,string>
	 */
	public function get_prevent_import_reasons( array $immo_object ): array {
		// prepare the list of reasons.
		$reasons = array();

		// check for missing main fields.
		if ( $this->is_prevent_import_check_used( array( $this, 'prevent_import_by_missing_fields' ) ) && $this->prevent_import_by_missing_fields( false, $immo_object ) ) {
			$reasons[] = __( 'The ID or the name of the object is missing.', 'connector-for-propstack' );
		}

		// check for a missing title.
		if ( $this->is_prevent_import_check_used( array( $this, 'prevent_import_by_missing_title' ) ) && $this->prevent_import_by_missing_title( false, $immo_object ) ) {
			$reasons[] = __( 'The object has no title. You can allow the import of objects without title in the advanced settings for objects.', 'connector-for-propstack' );
		}

		// check the state (API v1).
		if ( $this->is_prevent_import_check_used( array( $this, 'prevent_import_by_state' ) ) && $this->prevent_import_by_state( false, $immo_object ) ) {
			// get the state.
			$state = isset( $immo_object['property_status'] ) && is_array( $immo_object['property_status'] ) ? $immo_object['property_status'] : array();

			if ( empty( $state['id'] ) ) {
				$reasons[] = __( 'The object has no state.', 'connector-for-propstack' );
			} else {
				/* translators: %1$s will be replaced by the name of the state. */
				$reasons[] = sprintf( __( 'The state "%1$s" of the object is not "Vermarktung".', 'connector-for-propstack' ), $this->get_api_value_as_string( $state['name'] ?? '' ) );
			}
		}

		// check the state (API v2).
		$states = States::get_instance();
		if ( $this->is_prevent_import_check_used( array( $states, 'prevent_import_by_state' ) ) && $states->prevent_import_by_state( false, $immo_object ) ) {
			$reasons[] = $states->get_prevent_import_reason( $immo_object );
		}

		// check the broker.
		if ( $this->is_prevent_import_check_used( array( $this, 'prevent_import_by_broker' ) ) && $this->prevent_import_by_broker( false, $immo_object ) ) {
			// use the name of the broker (API v1) or its ID (API v2).
			$broker = '';
			if ( isset( $immo_object['broker'] ) && is_array( $immo_object['broker'] ) ) {
				$broker = $this->get_api_value_as_string( $immo_object['broker']['name'] ?? '' );
				if ( '' === $broker ) {
					$broker = $this->get_api_value_as_string( $immo_object['broker']['id'] ?? '' );
				}
			}
			if ( '' === $broker ) {
				$broker = $this->get_api_value_as_string( $immo_object['broker_id'] ?? '' );
			}

			/* translators: %1$s will be replaced by the name or the ID of the broker. */
			$reasons[] = sprintf( __( 'The broker "%1$s" of the object is not one of the brokers to import.', 'connector-for-propstack' ), $broker );
		}

		// check the marketing type.
		if ( $this->is_prevent_import_check_used( array( $this, 'prevent_import_by_marketing_type' ) ) && $this->prevent_import_by_marketing_type( false, $immo_object ) ) {
			/* translators: %1$s will be replaced by the marketing type. */
			$reasons[] = sprintf( __( 'The marketing type "%1$s" of the object is not one of the marketing types to import.', 'connector-for-propstack' ), $this->get_api_value_as_string( $immo_object['marketing_type'] ?? '' ) );
		}

		// check the object type.
		if ( $this->is_prevent_import_check_used( array( $this, 'prevent_import_by_object_type' ) ) && $this->prevent_import_by_object_type( false, $immo_object ) ) {
			// get the object type.
			$object_type = $this->get_api_value_as_string( $immo_object['rs_type'] ?? '' );

			if ( '' === $object_type ) {
				$reasons[] = __( 'The object has no object type.', 'connector-for-propstack' );
			} elseif ( ! ObjectType::get_instance()->get_term_id_by_api_value( $object_type, Languages::get_instance()->get_import_language() ) ) {
				/* translators: %1$s will be replaced by the object type. */
				$reasons[] = sprintf( __( 'The object type "%1$s" of the object is not supported.', 'connector-for-propstack' ), $object_type );
			} else {
				/* translators: %1$s will be replaced by the object type. */
				$reasons[] = sprintf( __( 'The object type "%1$s" of the object is not one of the object types to import.', 'connector-for-propstack' ), $object_type );
			}
		}

		// check the property type.
		if ( $this->is_prevent_import_check_used( array( $this, 'prevent_import_by_property_type' ) ) && $this->prevent_import_by_property_type( false, $immo_object ) ) {
			/* translators: %1$s will be replaced by the property type. */
			$reasons[] = sprintf( __( 'The property type "%1$s" of the object is not one of the property types to import.', 'connector-for-propstack' ), $this->get_api_value_as_string( $immo_object['rs_category'] ?? '' ) );
		}

		/**
		 * Filter the reasons why the import of an object is prevented.
		 *
		 * Use this to add the reason for an own check on the filter "cfprop_prevent_import_of_object".
		 *
		 * @since 2.0.1 Available since 2.0.1.
		 *
		 * @param array<int,string>   $reasons     The reasons, each as a complete sentence.
		 * @param array<string,mixed> $immo_object The object data from API.
		 */
		$reasons = apply_filters( 'cfprop_prevent_import_of_object_reasons', $reasons, $immo_object );

		// bail if the filter did not return a list.
		if ( ! is_array( $reasons ) ) { // @phpstan-ignore function.alreadyNarrowedType
			return array();
		}

		// return only usable reasons, each of them once.
		return array_values( array_unique( array_filter( $reasons, static fn( $reason ) => is_string( $reason ) && '' !== $reason ) ) ); // @phpstan-ignore function.alreadyNarrowedType
	}

	/**
	 * Return the objects which have not been imported during the last import because of a restriction.
	 *
	 * Format:
	 * - run_id => the time the import has been started.
	 * - objects => the list of objects, each with "id" (the Propstack-ID), "title", "reasons" (translated texts),
	 *   "codes" (fixed codes of the reasons) and "state" (the name of the state).
	 *
	 * @return array{run_id:int,objects:array<int,array{id:int,title:string,reasons:array<int,string>,codes:array<int,string>,state:string}>}
	 */
	public function get_prevented_objects(): array {
		// get the saved list.
		$saved = get_option( 'cfprop_prevented_objects', array() );

		// prepare the result.
		$result = array(
			'run_id'  => 0,
			'objects' => array(),
		);

		// bail if no list is saved.
		if ( ! is_array( $saved ) || ! isset( $saved['objects'] ) || ! is_array( $saved['objects'] ) ) {
			return $result;
		}

		// get the time of the import.
		$result['run_id'] = absint( $saved['run_id'] ?? 0 );

		// add only complete entries.
		foreach ( $saved['objects'] as $entry ) {
			// bail if this is not an entry.
			if ( ! is_array( $entry ) ) {
				continue;
			}

			// get the reasons.
			$reasons = isset( $entry['reasons'] ) && is_array( $entry['reasons'] ) ? $entry['reasons'] : array();

			$result['objects'][] = array(
				'id'      => absint( $entry['id'] ?? 0 ),
				'title'   => isset( $entry['title'] ) && is_scalar( $entry['title'] ) ? (string) $entry['title'] : '',
				'reasons' => array_values( array_filter( $reasons, 'is_string' ) ),
				'codes'   => isset( $entry['codes'] ) && is_array( $entry['codes'] ) ? array_values( array_filter( $entry['codes'], 'is_string' ) ) : array(),
				'state'   => isset( $entry['state'] ) && is_string( $entry['state'] ) ? $entry['state'] : '',
			);
		}

		// return the resulting list.
		return $result;
	}

	/**
	 * Return the fixed codes of the reasons why the import of the given object is prevented.
	 *
	 * The reasons are translated sentences for the user. Use the codes for any logic, e.g. to count the reasons.
	 *
	 * @param array<string,mixed> $immo_object The object data.
	 *
	 * @return array<int,string>
	 */
	public function get_prevent_import_codes( array $immo_object ): array {
		// define the checks without the state.
		$checks = array(
			'missing_fields' => array( $this, 'prevent_import_by_missing_fields' ),
			'missing_title'  => array( $this, 'prevent_import_by_missing_title' ),
			'broker'         => array( $this, 'prevent_import_by_broker' ),
			'marketing_type' => array( $this, 'prevent_import_by_marketing_type' ),
			'object_type'    => array( $this, 'prevent_import_by_object_type' ),
			'property_type'  => array( $this, 'prevent_import_by_property_type' ),
		);

		// collect the codes of the checks which prevent the import.
		$codes = array();
		foreach ( $checks as $code => $check ) {
			if ( $this->is_prevent_import_check_used( $check ) && $check( false, $immo_object ) ) {
				$codes[] = $code;
			}
		}

		// check the state (API v1 and API v2).
		foreach ( array( $this, States::get_instance() ) as $states ) {
			if ( $this->is_prevent_import_check_used( array( $states, 'prevent_import_by_state' ) ) && $states->prevent_import_by_state( false, $immo_object ) ) {
				$codes[] = $this->get_state_code( $immo_object );
			}
		}

		/**
		 * Filter the codes of the reasons why the import of an object is prevented.
		 *
		 * Use this together with "cfprop_prevent_import_of_object_reasons" to add the code for an own check.
		 *
		 * @since 4.1.0 Available since 4.1.0.
		 *
		 * @param array<int,string>   $codes       The codes.
		 * @param array<string,mixed> $immo_object The object data from API.
		 */
		$codes = (array) apply_filters( 'cfprop_prevent_import_of_object_codes', $codes, $immo_object );

		// return each code only once.
		return array_values( array_unique( array_filter( $codes, static fn( mixed $code ): bool => is_string( $code ) && '' !== $code ) ) ); // @phpstan-ignore function.alreadyNarrowedType
	}

	/**
	 * Return the code for an object, whose import is prevented by its state.
	 *
	 * @param array<string,mixed> $immo_object The object data.
	 *
	 * @return string "missing_state" if the object has no state, otherwise "state".
	 */
	public function get_state_code( array $immo_object ): string {
		return empty( $immo_object['property_status']['id'] ) && empty( $immo_object['property_status_id'] ) ? 'missing_state' : 'state';
	}

	/**
	 * Return the summary why objects have not been imported during the last import, as HTML-list.
	 *
	 * @return string Empty, if there is nothing to name.
	 */
	public function get_prevented_summary(): string {
		// count the reasons, an object which is prevented in multiple languages counts once.
		$counts = array();
		$states = array();
		$ids    = array();
		foreach ( $this->get_prevented_objects()['objects'] as $entry ) {
			// bail if this object has already been counted.
			if ( $entry['id'] > 0 && isset( $ids[ $entry['id'] ] ) ) {
				continue;
			}
			$ids[ $entry['id'] ] = true;

			// count its reasons.
			foreach ( $entry['codes'] as $code ) {
				$counts[ $code ] = ( $counts[ $code ] ?? 0 ) + 1;
			}

			// count its state.
			if ( '' !== $entry['state'] && in_array( 'state', $entry['codes'], true ) ) {
				$states[ $entry['state'] ] = ( $states[ $entry['state'] ] ?? 0 ) + 1;
			}
		}

		// bail if no reason is known.
		if ( empty( $counts ) ) {
			return '';
		}

		$labels = array(
			'state'          => __( 'State which is not imported', 'connector-for-propstack' ),
			'missing_state'  => __( 'No state', 'connector-for-propstack' ),
			'missing_title'  => __( 'No title', 'connector-for-propstack' ),
			'missing_fields' => __( 'No ID or name', 'connector-for-propstack' ),
			'object_type'    => __( 'Object type which is not imported', 'connector-for-propstack' ),
			'property_type'  => __( 'Property type which is not imported', 'connector-for-propstack' ),
			'marketing_type' => __( 'Marketing type which is not imported', 'connector-for-propstack' ),
			'broker'         => __( 'Broker which is not imported', 'connector-for-propstack' ),
		);

		/**
		 * Filter the labels for the codes of the reasons why the import of objects is prevented.
		 *
		 * @since 4.1.0 Available since 4.1.0.
		 *
		 * @param array<string,string> $labels The labels, the code is the index.
		 */
		$labels = (array) apply_filters( 'cfprop_prevent_import_code_labels', $labels );

		// create the list, the most common reason first.
		arsort( $counts );
		arsort( $states );
		$items = '';
		foreach ( $counts as $code => $count ) {
			$label = $labels[ $code ] ?? __( 'Custom restriction', 'connector-for-propstack' );

			// name the states.
			if ( 'state' === $code && ! empty( $states ) ) {
				$label .= ' (' . implode( ', ', array_map( static fn( string|int $state, int $amount ): string => $state . ': ' . $amount, array_keys( $states ), $states ) ) . ')';
			}

			/* translators: %1$s will be replaced by the reason, %2$d by the amount of objects. */
			$items .= '<li>' . esc_html( sprintf( _n( '%1$s: %2$d object', '%1$s: %2$d objects', $count, 'connector-for-propstack' ), $label, $count ) ) . '</li>';
		}
		$text = '<p>' . __( 'These are the reasons, an object can have several of them:', 'connector-for-propstack' ) . '</p><ul class="cfprop-prevented-summary">' . $items . '</ul>';

		// explain which state is necessary, if the user could not choose them.
		if ( ( isset( $counts['state'] ) || isset( $counts['missing_state'] ) ) && empty( array_filter( (array) get_option( 'propstack_connector_import_states' ) ) ) ) {
			$text .= '<p>' . __( 'Only objects in the state <em>Vermarktung</em> are imported.', 'connector-for-propstack' );
			if ( Helper::show_pro_hints() ) {
				/* translators: %1$s will be replaced by a URL. */
				$text .= ' <span class="cfprop-pro-hint">' . sprintf( __( 'Use more states with <a href="%1$s" target="_blank">Connector for Propstack Pro</a>.', 'connector-for-propstack' ), esc_url( Helper::get_pro_url() ) ) . '</span>';
			}
			$text .= '</p>';
		}

		// return the resulting text.
		return $text;
	}

	/**
	 * Return whether the given check is used to prevent the import of objects.
	 *
	 * @param callable $callback The check.
	 *
	 * @return bool
	 */
	public function is_prevent_import_check_used( callable $callback ): bool {
		return false !== has_filter( 'cfprop_prevent_import_of_object', $callback );
	}

	/**
	 * Return a value of the API as string.
	 *
	 * The API delivers some values as plain value, some as list with the value in "id".
	 *
	 * @param mixed $value The value from the API.
	 *
	 * @return string
	 */
	private function get_api_value_as_string( mixed $value ): string {
		// use the ID if a list is given.
		if ( is_array( $value ) ) {
			$value = $value['id'] ?? '';
		}

		// bail if the value is not usable.
		if ( ! is_scalar( $value ) ) {
			return '';
		}

		// return the value.
		return (string) $value;
	}

	/**
	 * Assign the feature image to the objects if the queue has been run.
	 *
	 * @return void
	 */
	public function assign_feature_image_via_queue(): void {
		$this->assign_feature_image( 0 );
	}

	/**
	 * Assign the feature image during the import.
	 *
	 * @param array<string,mixed> $object_data  The object data from API.
	 * @param int                 $post_id The post-ID of the object.
	 *
	 * @return void
	 */
	public function assign_feature_image_during_import( array $object_data, int $post_id ): void {
		// update the position for each image from what we got from the Propstack API.
		if ( isset( $object_data['images'] ) ) {
			foreach ( $object_data['images'] as $file_data ) {
				// get the file by its ID in the media library.
				$attachment_id = Files::get_instance()->is_file_in_media_library( $file_data['id'] );

				// bail if attachment ID is not known.
				if ( 0 === $attachment_id ) {
					continue;
				}

				// update the position from Propstack to the file, if given.
				if ( ! empty( $file_data['position'] ) ) {
					update_post_meta( $attachment_id, 'propstack_file_position', $file_data['position'] );
				}
			}
		}

		// re-calc the feature image for this object.
		$this->assign_feature_image( $post_id );
	}

	/**
	 * Assign the feature image to the immo object.
	 *
	 * @param int $post_id The ID of the immo object.
	 *
	 * @return void
	 */
	public function assign_feature_image( int $post_id ): void {
		// if no post-ID is set, get all objects and assign the thumbnail for each one.
		$list = array();
		if ( 0 === $post_id ) {
			foreach ( $this->get_objects( array( 'posts_per_page' => -1 ) ) as $object ) {
				$list[] = $object->get_id();
			}
		} else {
			$list = array( $post_id );
		}

		// loop through the list of objects and assign the thumbnail for each one.
		foreach ( $list as $object_post_id ) {
			// get the images of the given object.
			$query   = array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_parent'    => $object_post_id,
				'posts_per_page' => -1,
				'fields'         => 'ids',
			);
			$results = new WP_Query( $query );

			// bail on no results.
			if ( 0 === $results->found_posts ) {
				continue;
			}

			// get the image with the lowest position value on this immo object.
			$position                    = 100000;
			$attachment_id_for_thumbnail = false;
			foreach ( $results->get_posts() as $attachment_id ) {
				if ( ! is_int( $attachment_id ) ) {
					continue;
				}

				// get the position value.
				$attachment_position = absint( get_post_meta( $attachment_id, 'propstack_file_position', true ) );

				// bail if no position is set.
				if ( 0 === $attachment_position ) {
					continue;
				}

				// find the lowest value.
				if ( $position > $attachment_position ) {
					$position                    = $attachment_position;
					$attachment_id_for_thumbnail = $attachment_id;
				}
			}

			// bail if no image was found.
			if ( ! $attachment_id_for_thumbnail ) {
				continue;
			}

			// add a log entry.
			/* translators: %1$s will be replaced by the attachment ID. */
			Log::get_instance()->add( sprintf( __( 'Assign image %1$s as thumbnail to object %2$s.', 'connector-for-propstack' ), '<em>' . $attachment_id_for_thumbnail . '</em>', '<em>' . $object_post_id . '</em>' ), 'info', 'import' );

			// assign this image as the featured image to the position.
			set_post_thumbnail( $object_post_id, $attachment_id_for_thumbnail );
		}
	}

	/**
	 * Return whether we have objects imported from Propstack.
	 *
	 * @return bool
	 */
	public function has_objects(): bool {
		return 1 === absint( get_option( 'cfprop_has_objects' ) );
	}

	/**
	 * Check for the main object type used by the objects of this Propstack account.
	 *
	 * We check how often the objects use an object type.
	 * The object type with the most assignments is treated as the primary object type.
	 *
	 * @return void
	 */
	public function set_main_object_type(): void {
		// get all objects.
		$objects = $this->get_objects( array( 'posts_per_page' => -1 ) );

		// get their IDs.
		$object_ids = array();
		foreach ( $objects as $object ) {
			$object_ids[] = $object->get_id();
		}

		// query for their object types.
		$terms = wp_get_object_terms( $object_ids, ObjectType::get_instance()->get_name() );

		// bail if no terms could be found.
		if ( ! is_array( $terms ) ) {
			return;
		}

		// get the term with the highest count.
		$max_count             = 0;
		$main_object_type_term = false;
		foreach ( $terms as $term ) {
			if ( $term->count > $max_count ) {
				$max_count             = $term->count;
				$main_object_type_term = $term;
			}
		}

		// if a main object term could be found, save its slug in settings.
		if ( ! $main_object_type_term instanceof WP_Term ) {
			return;
		}
		update_option( 'cfprop_main_object_type', $main_object_type_term->slug );
	}

	/**
	 * Hide fields in the frontend, if configured.
	 *
	 * @param array<int,Field_Base> $fields List of fields.
	 *
	 * @return array<int,Field_Base>
	 */
	public function hide_object_type_fields( array $fields ): array {
		// bail if we are in the backend.
		if ( is_admin() ) {
			return $fields;
		}

		// bail if the fields are requested for an import (also via cron or WP CLI), as hidden fields must be imported, too.
		if ( Fields::get_instance()->is_importing_fields() || wp_doing_cron() || Helper::is_cli() ) {
			return $fields;
		}

		// check the fields.
		foreach ( $fields as $index => $field ) {
			if ( $field->hide() ) {
				unset( $fields[ $index ] );
			}
		}

		// return the resulting list of fields.
		return $fields;
	}

	/**
	 * Save whether we have objects imported (1) oder not (0).
	 *
	 * @return void
	 */
	public function set_has_objects(): void {
		update_option( 'cfprop_has_objects', count( $this->get_objects() ) > 0 ? 1 : 0 );
	}

	/**
	 * Run tasks after deletion of a single object.
	 *
	 * @return void
	 */
	public function after_deletion_of_object(): void {
		$this->set_has_objects();

		// clear the cache only once per request, as many objects could be deleted in one request (e.g. during import).
		if ( $this->cache_cleared_after_deletion ) {
			return;
		}
		$this->cache_cleared_after_deletion = true;
		Cache::get_instance()->clear_cache();
	}

	/**
	 * Update the title of an existing object during its import, if it has been changed in Propstack.
	 *
	 * New objects get their title when they are created. The slug (URL) of the object is not changed.
	 *
	 * @param array<string,mixed> $immo_object   The object data from API.
	 * @param int                 $post_id       The post-ID of the object.
	 * @param string              $language_code The used language.
	 * @param bool                $is_new_object True if the object has just been created.
	 *
	 * @return void
	 */
	public function update_title_during_import( array $immo_object, int $post_id, string $language_code, bool $is_new_object ): void {
		// bail on new objects, they got their title during their creation.
		if ( $is_new_object ) {
			return;
		}

		// get the title from Propstack (API v1 delivers it as a field with label and value).
		$title = $immo_object['title'] ?? '';
		if ( is_array( $title ) ) {
			$title = $title['value'] ?? '';
		}
		if ( ! is_scalar( $title ) || '' === (string) $title ) {
			$title = $immo_object['name'] ?? '';
		}
		$title = wp_strip_all_tags( is_scalar( $title ) ? (string) $title : '' );

		// bail if no title is given.
		if ( '' === trim( $title ) ) {
			return;
		}

		// bail if the title has not been changed.
		if ( get_post_field( 'post_title', $post_id, 'raw' ) === $title ) {
			return;
		}

		$update = true;
		/**
		 * Filter whether the title of an existing object should be updated during its import.
		 *
		 * Return false to keep titles, which have been changed in WordPress.
		 *
		 * @since 3.0.0 Available since 3.0.0.
		 * @param bool                $update        True to update the title.
		 * @param int                 $post_id       The post-ID of the object.
		 * @param string              $title         The new title from Propstack.
		 * @param array<string,mixed> $immo_object   The object data from API.
		 * @param string              $language_code The used language.
		 *
		 * @noinspection PhpConditionAlreadyCheckedInspection
		 */
		if ( ! apply_filters( 'cfprop_update_object_title', $update, $post_id, $title, $immo_object, $language_code ) ) {
			return;
		}

		// update the title (the slug stays unchanged, as it is already set).
		$result = wp_update_post(
			array(
				'ID'         => $post_id,
				'post_title' => $title,
			),
			true
		);

		// log errors.
		if ( $result instanceof \WP_Error ) {
			/* translators: %1$d will be replaced by the post-ID. */
			Log::get_instance()->add( sprintf( __( 'The title of the object with the post-ID %1$d could not be updated:', 'connector-for-propstack' ), $post_id ) . ' <code>' . esc_html( $result->get_error_message() ) . '</code>', 'error', 'import' );
		}
	}

	/**
	 * Return a new import object depending on the API version setting.
	 *
	 * @return Import_Base
	 */
	public function get_import_object(): Import_Base {
		if ( 'v2' === get_option( 'propstack_connector_api_version' ) ) {
			return new Imports\v2\Objects();
		}

		return new Imports\v1\Objects();
	}

	/**
	 * Check whether the Propstack API delivers a specific object for the import.
	 *
	 * This uses the same request as the import, including every restriction which is sent to the API.
	 * Nothing is imported or changed. If the object is delivered, the result also tells whether a
	 * restriction would prevent its import and whether it already exists in WordPress. If it is not
	 * delivered, Propstack is asked directly for the object to see whether it exists at all.
	 *
	 * Format of the result:
	 * - delivered => true if the API delivers the object in at least one language.
	 * - has_errors => true if a request failed, the result is not reliable then.
	 * - languages => the result for each language the import requests:
	 *   - url => the first requested URL.
	 *   - full_scan => true if all pages have been checked, false if the API has been asked for this object only.
	 *   - checked => the amount of objects the API delivered during the check.
	 *   - errors => the errors of the requests as plain texts.
	 *   - found => true if the API delivers the object.
	 *   - object => the main values of the delivered object, see get_object_check_values().
	 *   - prevented => true if a restriction would prevent the import of the object.
	 *   - reasons => the reasons why the import is prevented, each as a complete sentence.
	 *   - post_id => the post-ID of the object in WordPress, 0 if it is not imported.
	 * - direct => the result of the direct request for the object, which is only run if it is not delivered:
	 *   - http_status => the HTTP status of the answer, 0 if the request has not been run.
	 *   - object => the main values of the object, see get_object_check_values().
	 *
	 * @since 2.0.1
	 *
	 * @param string $object_id The ID to search for.
	 * @param string $field     The field of the API the ID belongs to ("id", "unit_id" or "exposee_id").
	 * @param bool   $full_scan True to request all pages like the import does it, instead of asking the API for this single object.
	 *
	 * @return array{delivered:bool,has_errors:bool,languages:array<string,array{url:string,full_scan:bool,checked:int,errors:array<int,string>,found:bool,object:array<string,string>,prevented:bool,reasons:array<int,string>,post_id:int}>,direct:array{http_status:int,object:array<string,string>}}
	 */
	public function get_object_check( string $object_id, string $field = 'id', bool $full_scan = false ): array {
		// prepare the result.
		$check = array(
			'delivered'  => false,
			'has_errors' => false,
			'languages'  => array(),
			'direct'     => array(
				'http_status' => 0,
				'object'      => $this->get_object_check_values( array() ),
			),
		);

		// check each language the import would request.
		foreach ( array_keys( $this->get_import_object()->get_import_languages() ) as $language_code ) {
			$language_code = (string) $language_code;

			// search for the object with a new import object, so the errors belong to this language.
			$import_obj = $this->get_import_object();
			$result     = $import_obj->find_object( $object_id, $language_code, $field, $full_scan );

			// prepare the result for this language.
			$entry = array(
				'url'       => $result['url'],
				'full_scan' => $result['full_scan'],
				'checked'   => $result['checked'],
				'errors'    => array(),
				'found'     => $result['found'],
				'object'    => $this->get_object_check_values( $result['object'] ),
				'prevented' => false,
				'reasons'   => array(),
				'post_id'   => 0,
			);

			// add the errors as plain texts.
			foreach ( $import_obj->get_errors() as $error ) {
				$check['has_errors'] = true;
				$entry['errors'][]   = html_entity_decode( wp_strip_all_tags( $error->get_error_message() ), ENT_QUOTES | ENT_HTML5 );
			}

			// bail if the object is not delivered in this language.
			if ( ! $result['found'] ) {
				$check['languages'][ $language_code ] = $entry;
				continue;
			}

			$check['delivered'] = true;

			/** This filter is documented in app/Propstack/Imports/v1/Objects.php */
			if ( apply_filters( 'cfprop_prevent_import_of_object', false, $result['object'] ) ) {
				$entry['prevented'] = true;
				$entry['reasons']   = $this->get_prevent_import_reasons( $result['object'] );

				// use a general hint if the import is prevented by an unknown check.
				if ( empty( $entry['reasons'] ) ) {
					$entry['reasons'] = array( __( 'A custom restriction prevents the import.', 'connector-for-propstack' ) );
				}
			}

			// check whether the object exists in WordPress.
			if ( '' !== $entry['object']['id'] ) {
				$existing_object = $this->get_object_by_object_id( $entry['object']['id'], $language_code );
				if ( $existing_object instanceof ImmoObject ) {
					$entry['post_id'] = $existing_object->get_id();
				}
			}

			$check['languages'][ $language_code ] = $entry;
		}

		// bail if the object is delivered, if the check is not reliable or if Propstack cannot be asked for this ID.
		if ( $check['delivered'] || $check['has_errors'] || 'id' !== $field || ! ctype_digit( $object_id ) ) {
			return $check;
		}

		// ask Propstack directly for the object to see whether it exists at all.
		$single                         = $this->get_import_object()->request_single_object( $object_id );
		$check['direct']['http_status'] = $single['http_status'];
		$check['direct']['object']      = $this->get_object_check_values( $single['object'] );

		// return the result.
		return $check;
	}

	/**
	 * Return the main values of an object from the API as texts, used to show the result of a check.
	 *
	 * The API delivers some values as plain value, some as list with the text in "value" or "name".
	 *
	 * @param array<string,mixed> $immo_object The object data from API.
	 *
	 * @return array{title:string,id:string,unit_id:string,state:string,marketing_type:string,object_type:string,archived:string}
	 */
	private function get_object_check_values( array $immo_object ): array {
		// get the values, the state is delivered as "property_status" (API v1) or "property_status_id" (API v2).
		$values = array(
			'title'          => $immo_object['title'] ?? '',
			'id'             => $immo_object['id'] ?? '',
			'unit_id'        => $immo_object['unit_id'] ?? '',
			'state'          => $immo_object['property_status'] ?? ( $immo_object['property_status_id'] ?? '' ),
			'marketing_type' => $immo_object['marketing_type'] ?? '',
			'object_type'    => $immo_object['rs_type'] ?? '',
			'archived'       => $immo_object['archived'] ?? '',
		);

		// convert each value to a text.
		foreach ( $values as $name => $value ) {
			// use the text if a list is given.
			if ( is_array( $value ) ) {
				$value = $value['value'] ?? ( $value['name'] ?? ( $value['id'] ?? '' ) );
			}

			// use words for booleans.
			if ( is_bool( $value ) ) {
				$value = $value ? 'yes' : 'no';
			}

			$values[ $name ] = is_scalar( $value ) ? (string) $value : '';
		}

		// return the values.
		return $values;
	}

	/**
	 * Run the import depending on the API version setting.
	 *
	 * @param string $process_id The process ID to use.
	 *
	 * @return Import_Base
	 */
	public function import( string $process_id ): Import_Base {
		// get the import object.
		$import_obj = $this->get_import_object();

		// run the import.
		$import_obj->set_process_id( $process_id );
		$import_obj->run();

		// return the import object.
		return $import_obj;
	}

	/**
	 * Return the import URL.
	 *
	 * @return string
	 */
	public function get_import_url(): string {
		return add_query_arg(
			array(
				'action' => 'cfprop_import_objects',
				'nonce'  => wp_create_nonce( 'import-propstack-objects' ),
			),
			get_admin_url() . 'admin.php'
		);
	}

	/**
	 * Return the import dialog.
	 *
	 * @return array<string,mixed>
	 */
	private function get_import_dialog(): array {
		return array(
			'className' => 'cfprop-dialog',
			'title'     => __( 'Import your objects from Propstack', 'connector-for-propstack' ),
			'texts'     => array(
				'<p><strong>' . __( 'Click on the button below to start the import of your objects from Propstack.', 'connector-for-propstack' ) . '</strong></p>',
				'<p>' . __( 'The import could take some time. Please be patient.', 'connector-for-propstack' ) . '</p>',
			),
			'buttons'   => array(
				array(
					'action'  => 'propstack_connector_object_import("' . esc_attr( ProcessHandler::get_instance()->create_id() ) . '");',
					'variant' => 'primary',
					'text'    => __( 'Import them now', 'connector-for-propstack' ),
				),
				array(
					'action'  => 'closeDialog();',
					'variant' => 'primary',
					'text'    => __( 'Cancel', 'connector-for-propstack' ),
				),
			),
		);
	}

	/**
	 * Return the import dialog via AJAX.
	 *
	 * @return void
	 */
	public function get_import_dialog_by_ajax(): void {
		// check nonce.
		check_ajax_referer( 'cfprop-get-import-dialog', 'nonce' );

		// bail if the capability check fails.
		if ( ! current_user_can( Settings::get_instance()->get_settings_obj()->get_capability() ) ) {
			return;
		}

		// return the dialog.
		wp_send_json( array( 'detail' => $this->get_import_dialog() ) );
	}

	/**
	 * Remove documents from the Propstack API response as we do not use them in the websites.
	 *
	 * @param array<int,mixed> $response_data The API response.
	 *
	 * @return array<int,mixed>
	 */
	public function remove_document_from_response( array $response_data ): array {
		foreach ( $response_data as $key => $value ) {
			if ( isset( $value['documents'] ) ) {
				unset( $response_data[ $key ]['documents'] );
			}
		}
		return $response_data;
	}

	/**
	 * Save the API response, if debug is enabled.
	 *
	 * @param array<int,mixed> $data The API response.
	 *
	 * @return array<int,mixed>
	 */
	public function save_response( array $data ): array {
		// bail if debug is disabled.
		if ( 1 !== absint( get_option( 'propstack_connector_debug', 0 ) ) ) {
			// remove any response saved before, as it contains personal data.
			$this->delete_saved_response();

			return $data;
		}

		// save the response (without autoload, as it is only used for debugging).
		update_option( 'cfprop_last_api_response', $data, false );

		// return the response data.
		return $data;
	}

	/**
	 * Add the marketing type as a parameter to the import-URL if only 1 marketing type is selected.
	 *
	 * @param string $url The URL.
	 *
	 * @return string
	 */
	public function add_marketing_type_to_import_url( string $url ): string {
		// get the configured marketing types.
		$marketing_types = get_option( 'propstack_connector_import_marketing_type' );

		// bail if no marketing types are configured.
		if ( ! is_array( $marketing_types ) || empty( $marketing_types ) ) {
			return $url;
		}

		// bail if 2 marketing types are configured.
		if ( 2 === count( $marketing_types ) ) {
			return $url;
		}

		// add the marketing type to the URL.
		return add_query_arg( array( 'marketing_type' => $marketing_types[0] ), $url );
	}

	/**
	 * Add the object type as a parameter to the import-URL if only 1 object type is selected.
	 *
	 * @param string $url The URL.
	 *
	 * @return string
	 */
	public function add_object_type_to_import_url( string $url ): string {
		// get the configured marketing types.
		$object_types = get_option( 'propstack_connector_import_object_type' );

		// bail if no marketing types are configured.
		if ( ! is_array( $object_types ) || empty( $object_types ) ) {
			return $url;
		}

		// bail if more than 1 object types are configured.
		if ( count( $object_types ) > 1 ) {
			return $url;
		}

		// add the marketing type to the URL.
		return add_query_arg( array( 'rs_type' => $object_types[0] ), $url );
	}

	/**
	 * Add the status as a parameter to the import-URL.
	 *
	 * @param string $url The URL.
	 *
	 * @return string
	 */
	public function add_status_to_import_url( string $url ): string {
		// get the configured states.
		$import_states = get_option( 'propstack_connector_import_states' );

		// bail if no marketing types are configured.
		if ( ! is_array( $import_states ) || empty( $import_states ) ) {
			return $url;
		}

		// add the status to the URL.
		return add_query_arg( array( 'status' => implode( ',', array_values( $import_states ) ) ), $url );
	}

	/**
	 * Remove the saved API response if the debug mode has been disabled.
	 *
	 * @param mixed $old_value The old value of the debug setting.
	 * @param mixed $new_value The new value of the debug setting.
	 *
	 * @return void
	 * @noinspection PhpUnusedParameterInspection
	 */
	public function remove_response_if_debug_disabled( mixed $old_value, mixed $new_value ): void {
		// bail if debug mode is enabled.
		if ( is_scalar( $new_value ) && 1 === absint( $new_value ) ) {
			return;
		}

		// remove the saved response.
		$this->delete_saved_response();
	}

	/**
	 * Delete the saved API response, if one is saved.
	 *
	 * @return void
	 */
	private function delete_saved_response(): void {
		// bail if no response is saved.
		if ( empty( get_option( 'cfprop_last_api_response' ) ) ) {
			return;
		}

		// delete it.
		delete_option( 'cfprop_last_api_response' );
	}

	/**
	 * Mark all objects as updated.
	 *
	 * @return void
	 */
	public function mark_as_updated(): void {
		foreach ( $this->get_objects( array( 'posts_per_page' => -1 ) ) as $object ) {
			// mark the object as changed.
			update_post_meta( $object->get_id(), 'changed', time() );
		}
	}

	/**
	 * Remove the changed marker, used during the import, on each other language.
	 *
	 * @return void
	 */
	public function remove_changed_flag(): void {
		foreach ( Languages::get_instance()->get_languages() as $language_code => $name ) {
			delete_option( 'cfprop_md5_' . $language_code );
		}
	}

	/**
	 * Check if a restriction value has been changed.
	 *
	 * @param mixed $new_value The old value.
	 * @param mixed $old_value The new value.
	 *
	 * @return mixed
	 */
	public function check_for_changed_restriction_value( mixed $new_value, mixed $old_value ): mixed {
		// bail if values did not change.
		if ( $new_value === $old_value ) {
			return $new_value;
		}

		/**
		 * Run tasks if one restriction setting has been changed.
		 *
		 * @since 1.0.0 Availability 1.0.0.
		 */
		do_action( 'cfprop_restriction_value_changed' );

		// return the new value.
		return $new_value;
	}

	/**
	 * Show a hint for Pro plugin on single fields in the backend.
	 *
	 * @param WP_Post    $post The post object of the immo object.
	 * @param Field_Base $field The field object.
	 *
	 * @return void
	 * @noinspection PhpUnusedParameterInspection
	 */
	public function show_pro_hint_on_field( WP_Post $post, Field_Base $field ): void {
		$false = false;
		/**
		 * Hide the additional buttons for reviews or pro-version.
		 *
		 * @since 1.0.0 Available since 1.0.0
		 * @param bool $false Set true to hide the buttons.
		 *
		 * @noinspection PhpConditionAlreadyCheckedInspection
		 */
		if ( apply_filters( 'cfprop_hide_pro_hints', $false ) ) {
			return;
		}

		// bail if this is not a Pro field.
		if ( ! $field->only_pro() ) {
			return;
		}

		// show hint.
		echo '<div class="cfprop-pro-hint">' . esc_html__( 'Use this in Pro', 'connector-for-propstack' ) . '</div>';
	}

	/**
	 * Import the object states before the objects are imported.
	 *
	 * @param ProcessHandler $process_handler The process handler object.
	 * @param Import_Base    $import_object The import object.
	 *
	 * @return void
	 */
	public function import_object_states_before_objects( ProcessHandler $process_handler, Import_Base $import_object ): void {
		// bail if not the v2 API is used.
		if ( 'v2' !== get_option( 'propstack_connector_api_version' ) ) {
			return;
		}

		// update the markers.
		$process_handler->set_status( __( 'Checking for new object states', 'connector-for-propstack' ) );

		// import them.
		$status_import = new Imports\v2\States();
		$status_import->run();
		if ( $status_import->has_errors() ) {
			foreach ( $status_import->get_errors() as $error ) {
				$import_object->add_error( (string) $error->get_error_code(), $error->get_error_message() );
			}
		}
	}
}
