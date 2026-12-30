<?php
/**
 * File for handling uninstallation of this plugin.
 *
 * @package connector-for-propstack
 */

namespace ConnectorForPropstack\Plugin;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

use ConnectorForPropstack\Dependencies\easyTransientsForWordPress\Transient;
use ConnectorForPropstack\Dependencies\easyTransientsForWordPress\Transients;
use ConnectorForPropstack\Propstack\Abilities_Settings;
use ConnectorForPropstack\Propstack\Fields;
use ConnectorForPropstack\Propstack\Files;
use ConnectorForPropstack\Propstack\Filters;
use ConnectorForPropstack\Propstack\ImmoObjects;
use ConnectorForPropstack\Propstack\Maps;
use ConnectorForPropstack\Propstack\Propstack;
use ConnectorForPropstack\Propstack\Queue;
use ConnectorForPropstack\Propstack\Sortings;
use ConnectorForPropstack\Propstack\Taxonomies;

/**
 * Helper-function for plugin-activation and -deactivation.
 */
class Uninstaller {
	/**
	 * The name of the option for the entries, which could not be deleted.
	 */
	public const SKIPPED_OPTION = 'cfprop_uninstall_skipped';

	/**
	 * Instance of this object.
	 *
	 * @var ?Uninstaller
	 */
	private static ?Uninstaller $instance = null;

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
	public static function get_instance(): Uninstaller {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Remove all plugin-data without a time limit.
	 *
	 * Used via WP-CLI and as fallback. The uninstallation via WordPress uses "uninstall()".
	 *
	 * @param bool $network_wide True to clean all sites of a multisite network, false for the current site only.
	 *
	 * @return void
	 */
	public function run( bool $network_wide = true ): void {
		// show the progress in WP-CLI.
		$progress = Helper::is_cli() ? \WP_CLI\Utils\make_progress_bar( 'Deleting objects, images and further entries', $this->count_bulk_data( $network_wide ) ) : null;

		// delete the entries without time limit.
		$this->delete_bulk_data(
			PHP_FLOAT_MAX,
			$network_wide,
			static function () use ( $progress ) {
				$progress ? $progress->tick() : null;
			}
		);

		// finish the progress.
		$progress ? $progress->finish() : null;

		// remove all other data.
		$this->finish( $network_wide );
	}

	/**
	 * Run the uninstallation via WordPress (uninstall.php) with a time limit.
	 *
	 * The entries (objects, images and further entries) are deleted until the time limit is
	 * reached. If entries remain, the uninstallation is aborted with a hint before WordPress
	 * deletes the files of the plugin. Deleting the plugin again goes on where it stopped.
	 * All other data are only removed, if no entries remain.
	 *
	 * @return void
	 */
	public function uninstall(): void {
		// delete the entries until the time limit is reached.
		$remaining = $this->delete_bulk_data( $this->get_deadline(), true );

		// abort, if entries remain.
		if ( $remaining > 0 ) {
			$this->abort( $remaining, defined( 'WP_UNINSTALL_PLUGIN' ) && is_string( WP_UNINSTALL_PLUGIN ) ? WP_UNINSTALL_PLUGIN : 'connector-for-propstack/connector-for-propstack.php' );
			return;
		}

		// remove all other data.
		$this->finish( true );
	}

	/**
	 * Return the time until which entries could be deleted in this request.
	 *
	 * Like the import, we use only a part of the max. execution time of the hosting, so the
	 * request could finish its tasks and answer in time. The time of the request so far is
	 * included. WP-CLI has no time limit.
	 *
	 * @return float
	 */
	public function get_deadline(): float {
		// no limit via WP-CLI.
		if ( Helper::is_cli() ) {
			return PHP_FLOAT_MAX;
		}

		/**
		 * Filter the max. seconds a request may use to delete the entries of this plugin during
		 * its uninstallation or its reset.
		 *
		 * @since 4.0.0 Available since 4.0.0.
		 *
		 * @param int $seconds The max. seconds (default 20).
		 */
		$seconds = absint( apply_filters( 'cfprop_uninstall_time_limit', 20 ) );

		// use only 60% of the max execution time of the hosting.
		$max_execution_time = absint( ini_get( 'max_execution_time' ) );
		if ( $max_execution_time > 0 ) {
			$seconds = min( $seconds, (int) floor( $max_execution_time * 0.6 ) );
		}

		// get the start of this request.
		$start = isset( $_SERVER['REQUEST_TIME_FLOAT'] ) ? (float) $_SERVER['REQUEST_TIME_FLOAT'] : microtime( true );

		// return the deadline, but use at least some seconds, if the request is already long running.
		return max( $start + $seconds, microtime( true ) + min( $seconds, 3 ) );
	}

	/**
	 * Return the steps to delete the entries of this plugin, sorted by their priority.
	 *
	 * Each step deletes the posts of one post type (optional only with a given meta key) one
	 * by one via its callback.
	 *
	 * @param array<int,string> $names Only return the steps with these names (all, if empty).
	 *
	 * @return array<string,array{label: string, post_type: string, meta_key: string, priority: int, callback: callable}>
	 */
	public function get_steps( array $names = array() ): array {
		$steps = array(
			'objects' => array(
				'label'     => __( 'Deleting objects', 'connector-for-propstack' ),
				'post_type' => \ConnectorForPropstack\Propstack\PostTypes\ImmoObject::get_instance()->get_name(),
				'meta_key'  => '', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'priority'  => 10,
				'callback'  => array( ImmoObjects::get_instance(), 'delete_object_for_uninstall' ),
			),
			'files'   => array(
				'label'     => __( 'Deleting images', 'connector-for-propstack' ),
				'post_type' => 'attachment',
				'meta_key'  => 'propstack_file_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'priority'  => 30,
				'callback'  => static function ( int $post_id ): void {
					wp_delete_attachment( $post_id, true );
				},
			),
			'queue'   => array(
				'label'     => __( 'Cleaning up the queue', 'connector-for-propstack' ),
				'post_type' => \ConnectorForPropstack\Propstack\PostTypes\Queue::get_instance()->get_name(),
				'meta_key'  => '', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'priority'  => 40,
				'callback'  => static function ( int $post_id ): void {
					wp_delete_post( $post_id, true );
				},
			),
		);

		/**
		 * Filter the steps to delete the entries of this plugin during its uninstallation or its reset.
		 *
		 * Each step deletes the posts of one post type (optional only with a given meta key) one by
		 * one via its callback, until the time limit of the request is reached. The steps run in the
		 * order of their priority.
		 *
		 * @since 4.0.0 Available since 4.0.0.
		 *
		 * @param array<string,array{label: string, post_type: string, meta_key: string, priority: int, callback: callable}> $steps The steps.
		 */
		$steps = apply_filters( 'cfprop_uninstall_steps', $steps );

		// use only the requested steps.
		if ( ! empty( $names ) ) {
			$steps = array_intersect_key( $steps, array_flip( $names ) );
		}

		// sort them by their priority.
		uasort(
			$steps,
			static function ( array $a, array $b ): int {
				return absint( $a['priority'] ) <=> absint( $b['priority'] );
			}
		);

		// return the steps.
		return $steps;
	}

	/**
	 * Delete the entries of this plugin until the given time, optional on all sites of a multisite network.
	 *
	 * @param float         $deadline     The time until which entries could be deleted.
	 * @param bool          $network_wide True to delete them on all sites of a multisite network.
	 * @param callable|null $on_progress  Optional callback after each deleted entry, gets the label of the step.
	 *
	 * @return int The number of remaining entries.
	 */
	public function delete_bulk_data( float $deadline, bool $network_wide = false, ?callable $on_progress = null ): int {
		// mark the uninstallation as running.
		$this->mark_as_running();

		// delete the entries on each site.
		$remaining = 0;
		foreach ( $this->get_site_ids( $network_wide ) as $blog_id ) {
			$this->switch_to_site( $blog_id );
			try {
				// prepare this site.
				$this->prepare_site();

				// stop all processes, which could add new entries.
				$this->stop_processes();

				// delete its entries.
				$remaining += $this->delete_steps_until( $deadline, $this->get_steps(), $on_progress );
			} finally {
				$this->restore_site( $blog_id );
			}
		}

		// return the number of remaining entries.
		return $remaining;
	}

	/**
	 * Return the number of entries of this plugin, which would be deleted, optional on all sites of a multisite network.
	 *
	 * @param bool $network_wide True to count them on all sites of a multisite network.
	 *
	 * @return int
	 */
	public function count_bulk_data( bool $network_wide = false ): int {
		$count = 0;
		foreach ( $this->get_site_ids( $network_wide ) as $blog_id ) {
			$this->switch_to_site( $blog_id );
			try {
				$this->prepare_site();
				$count += $this->count_steps( $this->get_steps() );
			} finally {
				$this->restore_site( $blog_id );
			}
		}
		return $count;
	}

	/**
	 * Delete the entries of the given steps on the current site until the given time.
	 *
	 * Entries, which could not be deleted (e.g. as another plugin prevents it), are skipped and
	 * not counted as remaining, so the uninstallation is not blocked by them.
	 *
	 * @param float                                                                                                      $deadline    The time until which entries could be deleted.
	 * @param array<string,array{label: string, post_type: string, meta_key: string, priority: int, callback: callable}> $steps       The steps.
	 * @param callable|null                                                                                              $on_progress Optional callback after each deleted entry, gets the label of the step.
	 *
	 * @return int The number of remaining entries.
	 */
	public function delete_steps_until( float $deadline, array $steps, ?callable $on_progress = null ): int {
		// defer the term counting, it would run for every single entry otherwise.
		wp_defer_term_counting( true );

		foreach ( $steps as $step ) {
			// delete the entries of this step in blocks.
			$after_id = 0;
			while ( microtime( true ) < $deadline ) {
				// get the next entries.
				$post_ids = $this->get_post_ids( $step, $after_id, 50 );

				// bail if no entries are left.
				if ( empty( $post_ids ) ) {
					break;
				}

				foreach ( $post_ids as $post_id ) {
					// bail if the time is over.
					if ( microtime( true ) >= $deadline ) {
						break 2;
					}

					// remember the position.
					$after_id = $post_id;

					// delete the entry, errors of the callback must not stop the uninstallation.
					try {
						call_user_func( $step['callback'], $post_id );
					} catch ( \Throwable $e ) {
						unset( $e );
					}

					// skip the entry, if it still exists.
					if ( $this->post_exists( $post_id ) ) {
						$this->add_skipped( $post_id );
					}

					// inform about the progress.
					if ( ! is_null( $on_progress ) ) {
						call_user_func( $on_progress, $step['label'] );
					}
				}
			}
		}

		// run the deferred term counting once.
		wp_defer_term_counting( false );

		// return the number of remaining entries.
		return $this->count_steps( $steps );
	}

	/**
	 * Return the number of entries of the given steps on the current site.
	 *
	 * @param array<string,array{label: string, post_type: string, meta_key: string, priority: int, callback: callable}> $steps The steps.
	 *
	 * @return int
	 */
	public function count_steps( array $steps ): int {
		$count = 0;
		foreach ( $steps as $step ) {
			$count += count( $this->get_post_ids( $step, 0, 0 ) );
		}
		return $count;
	}

	/**
	 * Return the number of entries, which could not be deleted on the current site.
	 *
	 * @return int
	 */
	public function count_skipped(): int {
		return count( $this->get_skipped() );
	}

	/**
	 * Return the post-IDs of the given step after the given ID, without the skipped entries.
	 *
	 * The IDs are read directly from the database, so no filter of other plugins (e.g. via
	 * "pre_get_posts") hides some of them.
	 *
	 * @param array{label: string, post_type: string, meta_key: string, priority: int, callback: callable} $step     The step.
	 * @param int                                                                                          $after_id Return only IDs after this ID.
	 * @param int                                                                                          $limit    The max. number of IDs (0 for all).
	 *
	 * @return array<int,int>
	 */
	private function get_post_ids( array $step, int $after_id, int $limit ): array {
		global $wpdb;

		// collect the conditions.
		$sql    = 'SELECT p.ID FROM ' . $wpdb->posts . ' AS p WHERE p.post_type = %s AND p.ID > %d';
		$values = array( $step['post_type'], $after_id );

		// add the meta key.
		if ( '' !== $step['meta_key'] ) {
			$sql     .= ' AND EXISTS ( SELECT 1 FROM ' . $wpdb->postmeta . ' AS m WHERE m.post_id = p.ID AND m.meta_key = %s )';
			$values[] = $step['meta_key'];
		}

		// exclude the skipped entries.
		$skipped = $this->get_skipped();
		if ( ! empty( $skipped ) ) {
			$sql   .= ' AND p.ID NOT IN (' . implode( ',', array_fill( 0, count( $skipped ), '%d' ) ) . ')';
			$values = array_merge( $values, $skipped );
		}

		// add the order and the limit.
		$sql .= ' ORDER BY p.ID ASC';
		if ( $limit > 0 ) {
			$sql     .= ' LIMIT %d';
			$values[] = $limit;
		}

		// get the IDs.
		$post_ids = $wpdb->get_col( $wpdb->prepare( $sql, $values ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared

		// return them as integers.
		return array_map( 'absint', $post_ids );
	}

	/**
	 * Return whether a post with the given ID still exists (read from the database, not from the cache).
	 *
	 * @param int $post_id The post-ID.
	 *
	 * @return bool
	 */
	private function post_exists( int $post_id ): bool {
		global $wpdb;
		return null !== $wpdb->get_var( $wpdb->prepare( 'SELECT ID FROM ' . $wpdb->posts . ' WHERE ID = %d', $post_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Return the IDs of the entries, which could not be deleted on the current site.
	 *
	 * @return array<int,int>
	 */
	private function get_skipped(): array {
		$skipped = get_option( self::SKIPPED_OPTION, array() );
		return is_array( $skipped ) ? array_values( array_map( 'absint', $skipped ) ) : array();
	}

	/**
	 * Add an entry, which could not be deleted, to the list of skipped entries on the current site.
	 *
	 * @param int $post_id The post-ID.
	 *
	 * @return void
	 */
	private function add_skipped( int $post_id ): void {
		$skipped   = $this->get_skipped();
		$skipped[] = $post_id;
		update_option( self::SKIPPED_OPTION, array_values( array_unique( $skipped ) ), false );
	}

	/**
	 * Abort the uninstallation, as entries remain, and show a hint where the user started it.
	 *
	 * The files of the plugin are not deleted by WordPress then. Deleting the plugin again goes
	 * on where it stopped. Also used by Connector for Propstack Pro.
	 *
	 * @param int    $remaining The number of remaining entries.
	 * @param string $plugin    The plugin file, e.g. "connector-for-propstack/connector-for-propstack.php".
	 *
	 * @return void
	 */
	public function abort( int $remaining, string $plugin ): void {
		// create the message.
		/* translators: %1$d will be replaced by a number. */
		$message  = sprintf( _n( 'The plugin has not been deleted yet: %1$d entry (e.g. an object, a project or an image) could not be deleted in the available time.', 'The plugin has not been deleted yet: %1$d entries (e.g. objects, projects or images) could not be deleted in the available time.', $remaining, 'connector-for-propstack' ), $remaining );
		$message .= ' ' . __( 'Delete the plugin again: the deletion goes on where it stopped.', 'connector-for-propstack' );
		/* translators: %1$s will be replaced by a WP-CLI command. */
		$message .= ' ' . sprintf( __( 'Alternatively, use WP-CLI without a time limit: %1$s', 'connector-for-propstack' ), '<code>wp plugin uninstall ' . esc_html( dirname( $plugin ) ) . '</code>' );

		// return the error to the list of plugins, which deletes the plugin via AJAX: WordPress shows it at the plugin.
		if ( wp_doing_ajax() ) {
			$plugin_file = WP_PLUGIN_DIR . '/' . $plugin;
			wp_send_json_error(
				array(
					'delete'       => 'plugin',
					'slug'         => dirname( $plugin ),
					'plugin'       => $plugin,
					'pluginName'   => file_exists( $plugin_file ) && function_exists( 'get_plugin_data' ) ? get_plugin_data( $plugin_file, false, false )['Name'] : $plugin,
					'errorMessage' => wp_kses_post( $message ),
				)
			);
		}

		// otherwise show it on its own page.
		wp_die( wp_kses_post( $message ), esc_html__( 'The plugin has not been deleted yet', 'connector-for-propstack' ), array( 'back_link' => true ) );
	}

	/**
	 * Remove all other data of this plugin, after its entries have been deleted.
	 *
	 * @param bool $network_wide True to clean all sites of a multisite network, false for the current site only.
	 *
	 * @return void
	 */
	public function finish( bool $network_wide ): void {
		// mark the uninstallation as running.
		$this->mark_as_running();

		foreach ( $this->get_site_ids( $network_wide ) as $blog_id ) {
			$this->switch_to_site( $blog_id );
			try {
				$this->prepare_site();
				$this->deinstallation_tasks();
			} finally {
				$this->restore_site( $blog_id );
			}
		}
	}

	/**
	 * Mark the uninstallation as running.
	 *
	 * @return void
	 */
	private function mark_as_running(): void {
		if ( ! defined( 'CFPROP_DEACTIVATION_RUNNING' ) ) {
			define( 'CFPROP_DEACTIVATION_RUNNING', 1 );
		}
	}

	/**
	 * Return the IDs of the sites to clean.
	 *
	 * @param bool $network_wide True to return all sites of a multisite network, false for the current site only.
	 *
	 * @return array<int,int>
	 */
	private function get_site_ids( bool $network_wide ): array {
		// return the current site, if this is not network-wide.
		if ( ! $network_wide || ! is_multisite() ) {
			return array( 0 );
		}

		// collect the IDs of all blogs (the rows are returned as associative arrays).
		$blog_ids = array();
		foreach ( Helper::get_blogs( true ) as $blog ) {
			$blog_id = absint( is_array( $blog ) ? ( $blog['blog_id'] ?? 0 ) : ( $blog->blog_id ?? 0 ) );
			if ( $blog_id > 0 ) {
				$blog_ids[] = $blog_id;
			}
		}

		// return the list.
		return $blog_ids;
	}

	/**
	 * Switch to the given site (0 for the current site).
	 *
	 * @param int $blog_id The blog ID.
	 *
	 * @return void
	 */
	private function switch_to_site( int $blog_id ): void {
		if ( $blog_id > 0 ) {
			switch_to_blog( $blog_id );
		}
	}

	/**
	 * Switch back to the previous site after "switch_to_site()".
	 *
	 * @param int $blog_id The blog ID used in "switch_to_site()".
	 *
	 * @return void
	 */
	private function restore_site( int $blog_id ): void {
		if ( $blog_id > 0 ) {
			restore_current_blog();
		}
	}

	/**
	 * Prepare the current site for the uninstallation: initialize the plugin and register all settings.
	 *
	 * @return void
	 */
	private function prepare_site(): void {
		// check if the settings are already registered (e.g., if the plugin is reset while it is active).
		$settings_registered = false !== Settings::get_instance()->get_settings_obj()->get_setting( 'propstack_connector_api_key' );

		// init the plugin, just to get all settings.
		Init::get_instance()->init();

		// register all settings, as their "init" hooks are not run during uninstallation.
		if ( ! $settings_registered ) {
			try {
				$this->register_settings();
			} catch ( \Throwable $e ) {
				// ignore any error here, the uninstallation must continue with the settings registered so far.
				unset( $e );
			}
		}
	}

	/**
	 * Stop all processes, which could add new entries while they are deleted.
	 *
	 * The schedules are created again by the installer after a reset.
	 *
	 * @return void
	 */
	private function stop_processes(): void {
		// remove the running-markers, otherwise the deletion of objects and files would be skipped
		// if an import has been running within the last hour.
		$this->delete_running_markers();

		// remove the schedules.
		Schedules::get_instance()->delete_all();

		// remove single events used to continue running imports.
		wp_clear_scheduled_hook( \ConnectorForPropstack\Propstack\Schedules\Objects::CONTINUATION_HOOK );
		wp_clear_scheduled_hook( 'cfprop_run_import_by_ability' );
	}

	/**
	 * Define the tasks to run during deactivation, after the entries have been deleted.
	 *
	 * @return void
	 */
	private function deinstallation_tasks(): void {
		// remove the running-markers.
		$this->delete_running_markers();

		// delete the remaining objects without time limit (normally there are none, the steps have deleted them).
		ImmoObjects::get_instance()->delete_all( '' );

		// delete the terms of all taxonomies.
		foreach ( Taxonomies::get_instance()->get_taxonomies_as_objects() as $taxonomy ) {
			$taxonomy->delete_all();
		}

		// delete the remaining files (normally there are none, the steps have deleted them).
		Files::get_instance()->delete_all( '' );

		// clean the queue (normally it is empty, the steps have cleaned it).
		Queue::get_instance()->clear();

		// delete the settings.
		Settings::get_instance()->get_settings_obj()->delete_settings();

		// delete our custom database-tables.
		Init::get_instance()->delete_db_tables();

		// remove the roles and caps.
		Roles::get_instance()->uninstall();

		// remove the schedules.
		Schedules::get_instance()->delete_all();

		// remove single events used to continue running imports.
		wp_clear_scheduled_hook( \ConnectorForPropstack\Propstack\Schedules\Objects::CONTINUATION_HOOK );
		wp_clear_scheduled_hook( 'cfprop_run_import_by_ability' );

		// remove transients.
		foreach ( Transients::get_instance()->get_transients( false, true ) as $transient_obj ) {
			// bail if the object is not ours.
			if ( ! $transient_obj instanceof Transient ) { // @phpstan-ignore instanceof.alwaysTrue
				continue;
			}

			// delete it.
			$transient_obj->delete();
			$transient_obj->delete_dismiss();
		}

		// remove the import states and work lists.
		$this->delete_import_data();

		// remove the other options and transients of this plugin.
		$this->delete_options();

		// remove the CSS for the templates of objects (the templates themselves belong to the theme and are kept).
		delete_option( \ConnectorForPropstack\PageBuilder\Gutenberg\Template_Styles::OPTION );

		// reset the setup marker.
		Setup::get_instance()->uninstall();

		// clear the cache.
		Cache::get_instance()->clear_cache();

		// remove the setup hint, which could be set again by the initialization above.
		delete_transient( 'propstack_connector_start_setup_hint' );
	}

	/**
	 * Register all settings of this plugin in the order of their "init" hooks.
	 *
	 * This is necessary to delete them via the settings object.
	 *
	 * @return void
	 */
	private function register_settings(): void {
		// priority 10.
		Settings::get_instance()->add_main_settings();
		Roles::get_instance()->add_permission_settings();

		// priority 16.
		Maps::get_instance()->add_settings();

		// priority 20.
		Settings::get_instance()->add_additional_settings();
		ImmoObjects::get_instance()->add_settings();
		Fields::get_instance()->add_settings();
		Files::get_instance()->add_settings();
		Propstack::get_instance()->add_settings();
		Queue::get_instance()->add_settings();
		Schedules::get_instance()->add_the_settings();
		Intro::get_instance()->add_the_settings();

		// priority 21 and 22: the filters and sortings are sub-tabs of the tab for objects, which is added above.
		Filters::get_instance()->add_settings();
		Sortings::get_instance()->add_settings();

		// priority 30.
		Abilities_Settings::get_instance()->add_settings();
	}

	/**
	 * Delete the options and transients of this plugin which are not registered as setting.
	 *
	 * @return void
	 */
	private function delete_options(): void {
		global $wpdb;

		// list of single options.
		$options = array(
			'cfprop_version',
			'cfprop_admin_id',
			'cfprop_schedules',
			'cfprop_schedules_lock',
			'cfprop_update_lock',
			'cfprop_process_values',
			'cfprop_last_api_response',
			'cfprop_archive_slug',
			'cfprop_single_slug',
			'cfprop_update_slugs',
			'cfprop_has_objects',
			'cfprop_main_object_type',
			'cfprop_files_imported',
			'cfprop_example_image_id',
			'cfprop_intro',
			'cfprop_log_error_count',
			'cfprop_objects_import_offset',
			'cfprop_prevented_objects',
			'propstack_connector_pro_page_builder',
			'propstack_connector_access_roles',
			'propstack_connector_setting_view',
			'propstack_connector_delete_running',
			'propstack_connector_files_delete_running',
			'propstack_connector_states_import_running',
			'propstack_connector_states_delete_running',
			'propstack_connector_broker_import_running',
			'propstack_connector_broker_delete_running',
			'cfprop_term_import_run',
			'cfprop_ability_import_events',
			'cfprop_files_to_import',
			'cfprop_files_to_import_offset',
			'cfprop_files_import_lock',
			'cfprop_import_current_object',
			Api_Key::FINGERPRINT_OPTION,
			Setup::MODE_OPTION,
			self::SKIPPED_OPTION,
			\ConnectorForPropstack\Propstack\Custom_Fields::OPTION,
		);

		// delete them.
		foreach ( $options as $option ) {
			delete_option( $option );
		}

		// get the options with the plugin-specific prefixes: md5 hashes, settings of custom fields, cache and dismissed hints.
		$like_options = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'SELECT option_name FROM ' . $wpdb->options . ' WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s',
				$wpdb->esc_like( 'cfprop_md5_' ) . '%',
				$wpdb->esc_like( \ConnectorForPropstack\Propstack\Custom_Fields::SETTING_PREFIX ) . '%',
				$wpdb->esc_like( 'cfprop_example_' ) . '%',
				$wpdb->esc_like( \ConnectorForPropstack\Propstack\Field_Visibility::DISABLED ) . '%',
				$wpdb->esc_like( \ConnectorForPropstack\Propstack\Field_Visibility::CONTENT ) . '%',
				$wpdb->esc_like( 'propstack_connector_fields_' ) . '%',
				$wpdb->esc_like( 'cfprop_files_to_import_block_' ) . '%',
				$wpdb->esc_like( 'cfprop_cache_' ) . '%',
				$wpdb->esc_like( 'connector-for-propstack-dismissed-' ) . '%'
			)
		);

		// delete them via WordPress, so the object cache is cleaned, too.
		foreach ( $like_options as $option ) {
			delete_option( (string) $option );
		}

		// delete the list of known custom field columns of each user.
		delete_metadata( 'user', 0, 'cfprop_known_custom_field_columns', '', true );

		// get our own transients.
		$transients = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'SELECT option_name FROM ' . $wpdb->options . ' WHERE option_name LIKE %s',
				$wpdb->esc_like( '_transient_cfprop_' ) . '%'
			)
		);

		// delete them via WordPress, so the object cache and the timeouts are cleaned, too.
		foreach ( $transients as $transient ) {
			delete_transient( substr( (string) $transient, strlen( '_transient_' ) ) );
		}
	}

	/**
	 * Delete the options and transients used during imports.
	 *
	 * @return void
	 */
	private function delete_import_data(): void {
		global $wpdb;

		// delete the running-markers and locks (again, they could be set during the uninstallation).
		$this->delete_running_markers();

		// delete the transient with the list of files to import.
		delete_transient( 'propstack_object_files_to_import' );
		delete_transient( 'propstack_object_files_to_import_owner' );

		// delete the work list and all its blocks.
		$work_list_option = 'cfprop_objects_to_import';
		delete_option( $work_list_option );
		$block_options = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'SELECT option_name FROM ' . $wpdb->options . ' WHERE option_name LIKE %s',
				$wpdb->esc_like( $work_list_option . '_block_' ) . '%'
			)
		);

		// delete them via WordPress, so the object cache is cleaned, too.
		foreach ( $block_options as $block_option ) {
			delete_option( (string) $block_option );
		}

		// delete the texts for the values of selection fields we got from the API v2.
		$api_options = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'SELECT option_name FROM ' . $wpdb->options . ' WHERE option_name LIKE %s',
				$wpdb->esc_like( \ConnectorForPropstack\Propstack\Imports\v2\Options::OPTION_PREFIX ) . '%'
			)
		);

		// delete them via WordPress, so the object cache is cleaned, too.
		foreach ( $api_options as $api_option ) {
			delete_option( (string) $api_option );
		}
	}

	/**
	 * Delete the running-markers and locks of imports and deletions.
	 *
	 * @return void
	 */
	private function delete_running_markers(): void {
		foreach ( array( 'CFPROP_IMPORT_RUNNING', 'CFPROP_FILES_IMPORT_RUNNING', 'CFPROP_DELETE_RUNNING', 'CFPROP_FILES_DELETE_RUNNING' ) as $constant ) {
			if ( defined( $constant ) ) {
				delete_option( (string) constant( $constant ) );
			}
		}
		delete_option( 'propstack_connector_import_running' );
		delete_option( 'propstack_connector_files_import_running' );
		delete_option( 'cfprop_import_chunk_lock' );
	}
}
