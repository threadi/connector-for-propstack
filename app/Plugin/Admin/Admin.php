<?php
/**
 * File with admin tasks for this plugin.
 *
 * @package connector-for-propstack
 */

namespace ConnectorForPropstack\Plugin\Admin;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

use ConnectorForPropstack\Dependencies\easyTransientsForWordPress\Transients;
use ConnectorForPropstack\Plugin\Api_Key;
use ConnectorForPropstack\Plugin\Crypt;
use ConnectorForPropstack\Plugin\Helper;
use ConnectorForPropstack\Plugin\Log;
use ConnectorForPropstack\Plugin\Settings;
use ConnectorForPropstack\Plugin\Setup;
use ConnectorForPropstack\Propstack\ImmoObjects;
use ConnectorForPropstack\Propstack\PostTypes\ImmoObject;
use WP_Error;
use function Sodium\randombytes_random16;

/**
 * Object for admin tasks for this plugin.
 */
class Admin {
	/**
	 * Instance of this object.
	 *
	 * @var ?Admin
	 */
	private static ?Admin $instance = null;

	/**
	 * Marker whether an error of the crypt library is logged right now.
	 *
	 * @var bool
	 */
	private bool $logging_crypt_error = false;

	/**
	 * List of errors of the crypt library, which have been handled in this request.
	 *
	 * @var array<string,bool>
	 */
	private array $handled_crypt_errors = array();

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
	public static function get_instance(): Admin {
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
		// use hooks.
		add_action( 'init', array( $this, 'configure_transients' ), 5 );
		add_action( 'admin_init', array( $this, 'save_slugs' ) );
		add_action( 'admin_init', array( $this, 'get_setting_errors' ), 100 );
		add_action( 'admin_menu', array( $this, 'mark_errors_in_menu' ), 999 );
		add_action( 'admin_init', array( $this, 'check_api_key' ), 100 );
		add_action( 'shutdown', array( $this, 'check_crypt' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'add_js_and_styles' ), 10, 0 );
		add_filter( 'admin_body_class', array( $this, 'add_body_classes' ) );

		// use admin actions.
		add_action( 'admin_action_cfprop_log_export', array( $this, 'export_log' ) );
		add_action( 'admin_action_cfprop_log_empty', array( $this, 'empty_log' ) );
		add_action( 'admin_action_cfprop_log_reset_marker', array( $this, 'reset_error_marker_by_request' ) );

		// use our own hooks.
		add_action( Crypt::get_instance()->get_crypt_obj()->get_slug() . '_crypt_error', array( $this, 'save_crypt_error' ), 10, 3 );
	}

	/**
	 * Set the base configuration for each transient.
	 *
	 * @return void
	 */
	public function configure_transients(): void {
		$transients_obj = Transients::get_instance();
		$transients_obj->set_slug( 'connector-for-propstack' );
		$transients_obj->set_capability( Settings::get_instance()->get_settings_obj()->get_capability() );
		$transients_obj->set_template( 'grouped.php' );
		$transients_obj->set_display_method( 'grouped' );
		$transients_obj->set_url( Helper::get_plugin_url() . '/app/Dependencies/easyTransientsForWordPress/' );
		$transients_obj->set_path( Helper::get_plugin_path() . '/app/Dependencies/easyTransientsForWordPress/' );
		$transients_obj->set_vendor_path( Helper::get_plugin_path() . 'vendor/' );
		$transients_obj->set_translations(
			array(
				/* translators: %1$d will be replaced by the days this message will be hidden. */
				'hide_message' => __( 'Hide this message for %1$d days.', 'connector-for-propstack' ),
				'dismiss'      => __( 'Dismiss', 'connector-for-propstack' ),
			)
		);
		$transients_obj->init();
	}

	/**
	 * Add our own JS and CSS in the backend.
	 *
	 * @return void
	 */
	public function add_js_and_styles(): void {
		// add the CSS.
		wp_enqueue_style(
			'connector-for-propstack',
			Helper::get_plugin_url() . 'admin/style.css',
			array(),
			Helper::get_file_version( Helper::get_plugin_path() . 'admin/style.css' )
		);

		// bail if the user has neither the capability for the settings nor for the objects.
		if ( ! current_user_can( Settings::get_instance()->get_settings_obj()->get_capability() ) && ! current_user_can( 'manage_' . ImmoObject::get_instance()->get_name() ) ) {
			return;
		}

		// add the JS.
		wp_enqueue_script(
			'connector-for-propstack',
			Helper::get_plugin_url() . 'admin/main.js',
			array( 'wp-hooks' ),
			Helper::get_file_version( trailingslashit( Helper::get_plugin_path() ) . 'admin/main.js' ),
			true
		);

		// add PHP vars to our JS script.
		wp_localize_script(
			'connector-for-propstack',
			'propstackConnectorJsVars',
			array(
				'ajax_url'                => admin_url( 'admin-ajax.php' ),
				'get_import_dialog_nonce' => wp_create_nonce( 'cfprop-get-import-dialog' ),
				'pro_url'                 => Helper::get_pro_url(),
				'import_url'              => ImmoObjects::get_instance()->get_import_url(),
				'review_url'              => Helper::get_review_url(),
				'objects_url'             => ImmoObject::get_instance()->get_link(),
				'title_get_pro'           => __( 'Upgrade to PRO plugin', 'connector-for-propstack' ),
				'title_run_import'        => __( 'Run import', 'connector-for-propstack' ),
				'title_rate_us'           => __( 'Rate us', 'connector-for-propstack' ),
				'title_objects'           => __( 'Your Objects', 'connector-for-propstack' ),
				'generell_error_text'     => __( 'An error occurred.', 'connector-for-propstack' ),
				'txt_error'               => __( 'The following error occurred:', 'connector-for-propstack' ),
				'title_error'             => __( 'Error', 'connector-for-propstack' ),
				'lbl_ok'                  => __( 'OK', 'connector-for-propstack' ),
				'fields_search'           => __( 'Search for fields', 'connector-for-propstack' ),
				'fields_only_examples'    => __( 'Only fields with example', 'connector-for-propstack' ),
				'fields_toggle'           => __( 'Open or close all groups', 'connector-for-propstack' ),
				'fields_found'            => __( 'Fields found:', 'connector-for-propstack' ),
				'help_tab_prefix'         => ImmoObject::get_instance()->get_name() . '-',
			)
		);
	}

	/**
	 * Export log as CSV.
	 *
	 * @return void
	 * @noinspection PhpNoReturnAttributeCanBeAddedInspection
	 */
	public function export_log(): void {
		// check the nonce.
		check_admin_referer( 'cfprop-log-export', 'nonce' );

		// bail if the user has no capability.
		if ( ! current_user_can( Settings::get_instance()->get_settings_obj()->get_capability() ) ) {
			return;
		}

		// get the first entries.
		$log        = Log::get_instance();
		$chunk_size = 500;
		$entries    = $log->get_entries( $chunk_size );

		// bail if no entries could be read.
		if ( empty( $entries ) ) {
			return;
		}

		// create the filename for JSON-download-file.
		$filename = gmdate( 'YmdHi' ) . '_' . get_option( 'blogname' ) . '_Propstack_Connector_Logs.csv';
		/**
		 * Filter the filename for CSV-download.
		 *
		 * @since 1.0.0 Available since 1.0.0.
		 *
		 * @param string $filename The generated filename for CSV-download.
		 */
		$filename = apply_filters( 'cfprop_log_export_filename', $filename );

		// set the header for response as CSV-download.
		header( 'Content-Type: text/csv' );
		header( 'Content-Disposition: attachment; filename=' . sanitize_file_name( $filename ) );

		// generate CSV-output.
		$fp = fopen( 'php://output', 'w' );

		// bail if the file could not be opened.
		if ( ! $fp ) {
			exit;
		}

		// get the header.
		$head_row = $entries[0];

		// add the header.
		fputcsv( $fp, array_map( array( $this, 'escape_csv_value' ), array_keys( $head_row ) ) );

		// add the entries chunk by chunk to prevent high memory usage.
		$offset = 0;
		while ( ! empty( $entries ) ) {
			foreach ( $entries as $data ) {
				fputcsv( $fp, array_map( array( $this, 'escape_csv_value' ), $data ) );
			}

			// bail if this was the last chunk.
			if ( count( $entries ) < $chunk_size ) {
				break;
			}

			// send the output to the browser and get the next chunk.
			fflush( $fp );
			$offset += $chunk_size;
			$entries = $log->get_entries( $chunk_size, $offset );
		}

		// close the output.
		fclose( $fp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

		// do nothing more.
		exit;
	}

	/**
	 * Empty the log per request.
	 *
	 * @return void
	 * @noinspection PhpNoReturnAttributeCanBeAddedInspection
	 */
	public function empty_log(): void {
		global $wpdb;

		// check the nonce.
		check_admin_referer( 'cfprop-log-empty', 'nonce' );

		// bail if the user has no capability.
		if ( ! current_user_can( Settings::get_instance()->get_settings_obj()->get_capability() ) ) {
			// redirect user.
			wp_safe_redirect( (string) wp_get_referer() );
			exit;
		}

		// empty the table.
		$wpdb->query( sprintf( 'TRUNCATE TABLE %s', (string) esc_sql( $wpdb->prefix . 'propstack_logs' ) ) ); // @phpstan-ignore cast.string

		// reset the marker.
		update_option( 'cfprop_log_error_count', 0 );

		// redirect user.
		wp_safe_redirect( (string) wp_get_referer() );
		exit;
	}

	/**
	 * Save our custom slugs from permalinks-page.
	 * Settings-page for permalinks does not trigger this itself.
	 *
	 * @return void
	 */
	public function save_slugs(): void {
		// do nothing if our parameters are not set.
		if ( ! isset( $_POST['cfprop_archive_slug'], $_POST['cfprop_single_slug'] ) ) {
			return;
		}

		// WordPress automatically generates the nonce for the permalink page
		// and checks it explicitly here. See: wp-admin/options-permalink.php.
		check_admin_referer( 'update-permalink' );

		// bail if the user has no capability.
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// get the slugs from the request.
		$archive_slug = sanitize_title( wp_unslash( $_POST['cfprop_archive_slug'] ) );
		$single_slug  = sanitize_title( wp_unslash( $_POST['cfprop_single_slug'] ) );

		// bail if no slugs are set.
		if ( empty( $archive_slug ) || empty( $single_slug ) ) {
			return;
		}

		// save the slugs.
		update_option( 'cfprop_archive_slug', $archive_slug );
		update_option( 'cfprop_single_slug', $single_slug );
	}

	/**
	 * Add custom classes to body-tag.
	 *
	 * @param string $classes List of classes.
	 *
	 * @return string
	 */
	public function add_body_classes( string $classes ): string {
		$false = false;
		/**
		 * Hide the additional buttons for reviews or pro-version.
		 *
		 * @since 1.0.0 Available since 1.0.0
		 *
		 * @param bool $false Set true to hide the buttons.
		 *
		 * @noinspection PhpConditionAlreadyCheckedInspection
		 */
		if ( apply_filters( 'cfprop_hide_pro_hints', $false ) ) {
			$classes .= ' cfprop-hide-buttons';
		}

		// return resulting classes.
		return $classes;
	}

	/**
	 * Escape a single value against CSV/formula injection.
	 *
	 * @param mixed $value The cell value.
	 *
	 * @return string
	 */
	private function escape_csv_value( mixed $value ): string {
		$value = (string) $value;

		// prefix values that a spreadsheet app could interpret as a formula.
		if ( '' !== $value && in_array( $value[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
			$value = "'" . $value;
		}

		return $value;
	}

	/**
	 * Show a hint, if the stored API key could not be decrypted anymore, e.g. as the key for the encryption is lost.
	 *
	 * @return void
	 */
	public function check_api_key(): void {
		// bail on AJAX-requests (e.g., the heartbeat).
		if ( wp_doing_ajax() ) {
			return;
		}

		// get the hint.
		$transient_name = 'propstack_connector_api_key_unreadable';
		$transient_obj  = Transients::get_instance()->get_transient_by_name( $transient_name );

		// remove the hint, if the API key is readable or not set.
		if ( ! Setup::get_instance()->is_completed() || ! Crypt::get_instance()->is_unreadable( Api_Key::OPTION ) ) {
			if ( $transient_obj->is_set() ) {
				$transient_obj->delete();
			}
			return;
		}

		// bail if the hint is already set.
		if ( $transient_obj->is_set() ) {
			return;
		}

		// create the text for the hint.
		$text  = '<p><strong>' . __( 'The stored API key for Propstack can no longer be decrypted.', 'connector-for-propstack' ) . '</strong> ' . __( 'Until this is resolved, your objects will not be updated. Objects already imported will remain visible.', 'connector-for-propstack' ) . '</p>';
		$text .= '<p>' . __( 'This usually happens after moving the website or replacing the <code>wp-config.php</code>, as the key used for the encryption is stored there.', 'connector-for-propstack' ) . '</p>';
		/* translators: %1$s will be replaced by a URL. */
		$text .= '<p>' . sprintf( __( 'Please <a href="%1$s">enter your API key again</a>.', 'connector-for-propstack' ), esc_url( Settings::get_instance()->get_url( 'propstack_connector_basic' ) ) ) . '</p>';

		// show the hint.
		$transient_obj = Transients::get_instance()->add();
		$transient_obj->set_dismissible_days( 2 );
		$transient_obj->set_name( $transient_name );
		$transient_obj->set_message( $text );
		$transient_obj->set_type( 'error' );
		$transient_obj->set_prioritized( true );
		$transient_obj->save();
	}

	/**
	 * Show a hint, if the key for the encryption is stored in the database.
	 *
	 * Hint: the errors itself are logged by save_crypt_error().
	 *
	 * @return void
	 */
	public function check_crypt(): void {
		// bail in frontend.
		if ( ! is_admin() ) {
			return;
		}

		// bail on AJAX- and cron-requests (e.g., the heartbeat).
		if ( wp_doing_ajax() || wp_doing_cron() ) {
			return;
		}

		// get the hint.
		$transient_name = 'propstack_connector_crypt_database_warning';
		$transient_obj  = Transients::get_instance()->get_transient_by_name( $transient_name );

		// get crypt errors.
		$crypt_errors = Crypt::get_instance()->get_crypt_obj()->get_errors();

		// remove the hint, if the key is not stored in the database.
		if ( null === $crypt_errors || ! in_array( 'insecure_place_database', $crypt_errors->get_error_codes(), true ) ) {
			if ( $transient_obj->is_set() ) {
				$transient_obj->delete();
			}
			return;
		}

		// create the text for the hint.
		$text = '<p><strong>' . __( 'Your API key is encrypted, but the key for its encryption is stored in the same database.', 'connector-for-propstack' ) . '</strong> ' . __( 'The plugin works without restrictions, but the API key is less protected.', 'connector-for-propstack' ) . '</p>';
		/* translators: %1$s will be replaced by a line of PHP code. */
		$text .= '<p>' . sprintf( __( 'The reason is that neither the <code>wp-config.php</code> nor the directory for must-use plugins is writable. We recommend adding your API key to the <code>wp-config.php</code> with the following line, so it is no longer read from the database: %1$s', 'connector-for-propstack' ), '<code>define( \'' . Api_Key::CONSTANT . '\', \'…\' );</code>' ) . '</p>';

		// show a hint about this problem.
		$transient_obj = Transients::get_instance()->add();
		$transient_obj->set_dismissible_days( 30 );
		$transient_obj->set_name( $transient_name );
		$transient_obj->set_message( $text );
		$transient_obj->set_type( 'error' );
		$transient_obj->set_prioritized( true );
		$transient_obj->save();
	}

	/**
	 * Return whether a log entry with the given text is new, which means it has not been logged within the last day.
	 *
	 * Used to prevent flooding the log with the same entries on each request.
	 *
	 * @param string $type The type of the entry, e.g., "crypt_error".
	 * @param string $text The text of the entry.
	 *
	 * @return bool
	 */
	public function is_new_log_entry( string $type, string $text ): bool {
		// get the entries of this type, which have been logged within the last day.
		$transient_name = 'cfprop_logged_' . $type;
		$entries        = get_transient( $transient_name );
		$entries        = is_array( $entries ) ? array_filter( $entries, static fn( $time ) => absint( $time ) > time() - DAY_IN_SECONDS ) : array();
		$hash           = md5( $text );

		// bail if this text has already been logged.
		if ( isset( $entries[ $hash ] ) ) {
			return false;
		}

		// remember this text for one day.
		$entries[ $hash ] = time();
		set_transient( $transient_name, $entries, DAY_IN_SECONDS );

		// return true as this is a new entry.
		return true;
	}

	/**
	 * Collect errors from settings library.
	 *
	 * @return void
	 */
	public function get_setting_errors(): void {
		// get the settings object.
		$settings_obj = Settings::get_instance()->get_settings_obj();

		// bail if no errors occurred.
		if ( ! method_exists( $settings_obj, 'has_errors' ) || ! $settings_obj->has_errors() ) { // @phpstan-ignore function.alreadyNarrowedType
			return;
		}

		// get the errors.
		$errors = $settings_obj->get_errors();

		// bail if errors are not set.
		if ( ! $errors instanceof WP_Error ) {
			return;
		}

		// bail if these errors have already been logged within the last day.
		if ( ! $this->is_new_log_entry( 'settings', Helper::get_json( $errors->errors ) ) ) {
			return;
		}

		// log these errors.
		foreach ( $errors->errors as $key => $messages ) {
			// collect the names of the affected settings, if given in the error data.
			$setting_names = array();
			foreach ( $errors->get_all_error_data( $key ) as $data ) {
				if ( is_array( $data ) && ! empty( $data['setting'] ) && is_string( $data['setting'] ) ) {
					$setting_names[] = $data['setting'];
				}
			}
			$details = empty( $setting_names ) ? '' : ' (' . implode( ', ', array_unique( $setting_names ) ) . ')';

			Log::get_instance()->add( __( 'Error in plugin settings:', 'connector-for-propstack' ) . ' <em>' . esc_html( (string) $key ) . '</em>: ' . esc_html( implode( ' ', array_unique( $messages ) ) . $details ), 'error', 'system' );
		}
	}

	/**
	 * Save any error from the crypt library.
	 *
	 * @param string              $code    The error code.
	 * @param string              $message The message.
	 * @param array<string,mixed> $data    The data.
	 *
	 * @return void
	 */
	public function save_crypt_error( string $code, string $message, array $data ): void {
		// bail if an error is logged right now: logging could read an encrypted setting again (e.g. the API key
		// via the check of the setup), which would cause the same error again and an endless loop.
		if ( $this->logging_crypt_error ) {
			return;
		}

		// bail if this error has already been handled in this request, as each read of an encrypted setting causes it again.
		$error_key = md5( $code . '|' . $message . '|' . Helper::get_json( $data ) );
		if ( isset( $this->handled_crypt_errors[ $error_key ] ) ) {
			return;
		}
		$this->handled_crypt_errors[ $error_key ] = true;

		// bail if this error has already been logged within the last day.
		if ( ! $this->is_new_log_entry( 'crypt_error', $code . '|' . $message ) ) {
			return;
		}

		// mark that we are logging an error.
		$this->logging_crypt_error = true;

		try {
			$this->log_crypt_error( $code, $message, $data );
		} finally {
			// logging is done.
			$this->logging_crypt_error = false;
		}
	}

	/**
	 * Log an error of the crypt library.
	 *
	 * @param string              $code    The error code.
	 * @param string              $message The message.
	 * @param array<string,mixed> $data    The data.
	 *
	 * @return void
	 */
	private function log_crypt_error( string $code, string $message, array $data ): void {
		// check whether this is only a warning.
		$is_warning = Crypt::is_warning( $code );

		// collect the data for the log entry.
		$log_entry = array(
			__( 'Error Code', 'connector-for-propstack' ) => '<code>' . $code . '</code>',
			__( 'Message', 'connector-for-propstack' )    => '<code>' . $message . '</code>',
			__( 'Data', 'connector-for-propstack' )       => '<code>' . Helper::get_json( $data ) . '</code>',
		);

		// log the data.
		Log::get_instance()->add(
			'<strong>' . ( $is_warning ? __( 'Hint about the encryption:', 'connector-for-propstack' ) : __( 'Error in encryption:', 'connector-for-propstack' ) ) . '</strong><br>' . wp_kses_post(
				implode(
					'<br>',
					array_map(
						static fn( $key, $value ) => "$key: $value",
						array_keys( $log_entry ),
						$log_entry
					)
				)
			),
			( ! $is_warning && Setup::get_instance()->is_completed() ? 'error' : 'info' ),
			'system'
		);
	}

	/**
	 * Mark errors in log in menu.
	 *
	 * @return void
	 */
	public function mark_errors_in_menu(): void {
		global $menu, $submenu;

		// bail if setup is not completed.
		if ( ! Setup::get_instance()->is_completed() ) {
			return;
		}

		// bail if user has no capability to change settings.
		if ( ! current_user_can( Settings::get_instance()->get_settings_obj()->get_capability() ) ) {
			return;
		}

		// bail if setting is disabled.
		if ( 1 !== absint( get_option( 'cfprop_enable_log_error_count' ) ) ) {
			return;
		}

		// get the count of errors.
		$error_count = absint( get_option( 'cfprop_log_error_count' ) );

		// bail if no errors are given or our submenu is missing.
		if ( $error_count < 1 || ! isset( $submenu['options-general.php'] ) ) {
			return;
		}

		// change the main menu item.
		foreach ( $menu as $key => $item ) {
			if ( isset( $item[2] ) && 'options-general.php' === $item[2] ) {
				$menu[ $key ][0] .= ' <span class="update-plugins"><span class="update-count">!</span></span>';
			}
		}

		// change the settings menu item.
		foreach ( $submenu['options-general.php'] as $key => $item ) {
			if ( 'connector-for-propstack' === $item[2] ) {
				$submenu['options-general.php'][ $key ][0] .= ' <span class="update-plugins"><span class="update-count">!</span></span>';
			}
		}
	}

	/**
	 * Reset the error marker.
	 *
	 * @return void
	 */
	public function reset_error_marker_by_request(): void {
		// check nonce.
		check_admin_referer( 'cfprop-log-reset-marker', 'nonce' );

		// bail if capability is missing.
		if ( ! current_user_can( Settings::get_instance()->get_settings_obj()->get_capability() ) ) {
			return;
		}

		// reset the marker.
		update_option( 'cfprop_log_error_count', 0 );

		// redirect user.
		wp_safe_redirect( (string) wp_get_referer() );
		exit;
	}
}
