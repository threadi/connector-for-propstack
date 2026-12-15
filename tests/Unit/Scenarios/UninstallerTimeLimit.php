<?php
/**
 * File for tests against the deletion of entries with a time limit by \ConnectorForPropstack\Plugin\Uninstaller.
 *
 * @package propstack-connector
 */

namespace ConnectorForPropstack\Tests\Unit\Scenarios;

use ConnectorForPropstack\Plugin\Uninstaller;
use ConnectorForPropstack\Propstack\PostTypes\ImmoObject;
use ConnectorForPropstack\Tests\ConnectorForPropstackTestCase;

/**
 * Object for tests against the deletion of entries with a time limit by \ConnectorForPropstack\Plugin\Uninstaller.
 *
 * Hint: only the steps to delete entries are used here, so the settings, tables and capabilities
 * of the plugin are kept and need no restore.
 */
class UninstallerTimeLimit extends ConnectorForPropstackTestCase {
	/**
	 * The post-IDs, whose deletion is prevented.
	 *
	 * @var array<int,int>
	 */
	private array $blocked_ids = array();

	/**
	 * Clean up after each test.
	 *
	 * @return void
	 */
	public function tear_down(): void {
		remove_filter( 'pre_delete_post', array( $this, 'block_deletion' ) );
		remove_all_filters( 'cfprop_uninstall_time_limit' );
		remove_all_filters( 'cfprop_uninstall_steps' );
		delete_option( Uninstaller::SKIPPED_OPTION );
		$this->blocked_ids = array();

		parent::tear_down();
	}

	/**
	 * Prevent the deletion of the blocked posts, like another plugin could do.
	 *
	 * @param mixed    $check Whether to go forward with the deletion.
	 * @param \WP_Post $post  The post.
	 *
	 * @return mixed
	 */
	public function block_deletion( mixed $check, \WP_Post $post ): mixed {
		return in_array( $post->ID, $this->blocked_ids, true ) ? false : $check;
	}

	/**
	 * Create the given number of objects.
	 *
	 * @param int $count The number of objects.
	 *
	 * @return array<int,int>
	 */
	private function create_objects( int $count ): array {
		$post_ids = array();
		for ( $i = 0; $i < $count; $i++ ) {
			$post_ids[] = self::factory()->post->create( array( 'post_type' => ImmoObject::get_instance()->get_name() ) );
		}
		return $post_ids;
	}

	/**
	 * Return the step to delete the objects.
	 *
	 * @return array<string,array{label: string, post_type: string, meta_key: string, priority: int, callback: callable}>
	 */
	private function get_object_step(): array {
		return Uninstaller::get_instance()->get_steps( array( 'objects' ) );
	}

	/**
	 * Test that no entry is deleted after the time limit and the next run goes on with them.
	 *
	 * @return void
	 */
	public function test_deletion_stops_at_the_deadline_and_goes_on(): void {
		$post_ids = $this->create_objects( 3 );

		// run with a deadline in the past: nothing is deleted, all remain.
		$remaining = Uninstaller::get_instance()->delete_steps_until( microtime( true ) - 1, $this->get_object_step() );
		$this->assertSame( 3, $remaining );
		foreach ( $post_ids as $post_id ) {
			$this->assertNotNull( get_post( $post_id ) );
		}

		// run again without limit: all are deleted.
		$remaining = Uninstaller::get_instance()->delete_steps_until( PHP_FLOAT_MAX, $this->get_object_step() );
		$this->assertSame( 0, $remaining );
		foreach ( $post_ids as $post_id ) {
			$this->assertNull( get_post( $post_id ) );
		}
	}

	/**
	 * Test that entries, which could not be deleted, are skipped and not counted as remaining.
	 *
	 * @return void
	 */
	public function test_undeletable_entries_are_skipped(): void {
		$post_ids          = $this->create_objects( 3 );
		$this->blocked_ids = array( $post_ids[1] );
		add_filter( 'pre_delete_post', array( $this, 'block_deletion' ), 10, 2 );

		// run without limit: the blocked object is skipped.
		$remaining = Uninstaller::get_instance()->delete_steps_until( PHP_FLOAT_MAX, $this->get_object_step() );
		$this->assertSame( 0, $remaining );
		$this->assertSame( 1, Uninstaller::get_instance()->count_skipped() );
		$this->assertNotNull( get_post( $post_ids[1] ) );
		$this->assertNull( get_post( $post_ids[0] ) );
		$this->assertNull( get_post( $post_ids[2] ) );
	}

	/**
	 * Test that only imported files are deleted, other files of the media library are kept.
	 *
	 * @return void
	 */
	public function test_only_imported_files_are_deleted(): void {
		$imported = self::factory()->attachment->create( array( 'post_mime_type' => 'image/jpeg' ) );
		update_post_meta( $imported, 'propstack_file_id', 4711 );
		$foreign = self::factory()->attachment->create( array( 'post_mime_type' => 'image/jpeg' ) );

		$remaining = Uninstaller::get_instance()->delete_steps_until( PHP_FLOAT_MAX, Uninstaller::get_instance()->get_steps( array( 'files' ) ) );
		$this->assertSame( 0, $remaining );
		$this->assertNull( get_post( $imported ) );
		$this->assertNotNull( get_post( $foreign ) );
	}

	/**
	 * Test that further steps could be added via filter and run in the order of their priority.
	 *
	 * @return void
	 */
	public function test_steps_are_filterable_and_sorted(): void {
		add_filter(
			'cfprop_uninstall_steps',
			static function ( array $steps ): array {
				$steps['test'] = array(
					'label'     => 'Test',
					'post_type' => 'cfprop_test',
					'meta_key'  => '', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'priority'  => 5,
					'callback'  => static function ( int $post_id ): void {
						wp_delete_post( $post_id, true );
					},
				);
				return $steps;
			}
		);

		$steps = Uninstaller::get_instance()->get_steps();
		$this->assertSame( 'test', array_key_first( $steps ) );
		$this->assertArrayHasKey( 'objects', $steps );
		$this->assertArrayHasKey( 'files', $steps );
		$this->assertArrayHasKey( 'queue', $steps );
	}

	/**
	 * Test that the time limit could be changed via filter.
	 *
	 * @return void
	 */
	public function test_deadline_uses_the_time_limit(): void {
		add_filter(
			'cfprop_uninstall_time_limit',
			static function (): int {
				return 1;
			}
		);

		// the deadline is at most one second ahead (or at least the minimum of the limit from now).
		$this->assertLessThanOrEqual( microtime( true ) + 1.01, Uninstaller::get_instance()->get_deadline() );
	}
}
