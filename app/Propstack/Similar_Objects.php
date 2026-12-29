<?php
/**
 * File to find objects, which are similar to another one.
 *
 * @package connector-for-propstack
 */

namespace ConnectorForPropstack\Propstack;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

use ConnectorForPropstack\Propstack\PostTypes\ImmoObject as ImmoObjectPostType;
use ConnectorForPropstack\Propstack\Taxonomies\Broker as BrokerTaxonomy;
use ConnectorForPropstack\Propstack\Taxonomies\MarketingType;
use ConnectorForPropstack\Propstack\Taxonomies\ObjectType;
use WP_Post;

/**
 * Object to find objects, which are similar to another one.
 *
 * The objects are chosen in two steps:
 * 1. Conditions, which must be met: published, same language, same marketing type and optionally same object type and broker.
 * 2. Each remaining object gets a score for each criterion (0 to 1, multiplied by its weight). The best ones are used.
 */
class Similar_Objects {
	/**
	 * The maximum number of similar objects. This is a fixed limit, which could not be changed by settings or hooks.
	 */
	public const MAX_OBJECTS = 3;

	/**
	 * Name of the option with the version of the cached results.
	 *
	 * The prefix "cfprop_cache_" ensures that it is deleted during the uninstallation.
	 */
	private const CACHE_VERSION_OPTION = 'cfprop_cache_similar_objects';

	/**
	 * The distance in km, at which the score for the distance is halved.
	 */
	private const HALF_DISTANCE = 10;

	/**
	 * The mean radius of the earth in km.
	 */
	private const EARTH_RADIUS = 6371;

	/**
	 * Marker if objects have been changed in this request.
	 *
	 * @var bool
	 */
	private bool $changed = false;

	/**
	 * Instance of this object.
	 *
	 * @var ?Similar_Objects
	 */
	private static ?Similar_Objects $instance = null;

	/**
	 * Constructor, not used as this a Singleton object.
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
	public static function get_instance(): Similar_Objects {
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
		// discard the cached results if objects are changed.
		add_action( 'save_post_' . ImmoObjectPostType::get_instance()->get_name(), array( $this, 'clear_cache' ), 10, 0 );
		add_action( 'deleted_post', array( $this, 'clear_cache_for_deleted_post' ), 10, 2 );
		add_action( 'cfprop_import_object', array( $this, 'clear_cache' ), 10, 0 );
		add_action( 'cfprop_import_object_after', array( $this, 'clear_cache' ), 10, 0 );
	}

	/**
	 * Return the default settings.
	 *
	 * Connector for Propstack uses always these settings. They could be changed via the hook "cfprop_similar_objects_settings".
	 *
	 * @return array<string,bool|float>
	 */
	public function get_default_settings(): array {
		return array(
			// conditions, which must be met.
			'same_object_type' => true,
			'same_broker'      => false,
			// criteria for the order.
			'price'            => true,
			'distance'         => true,
			'living_space'     => false,
			'rooms'            => false,
			// limits for the criteria, 0 for no limit.
			'price_tolerance'  => 0.0,
			'radius'           => 0.0,
		);
	}

	/**
	 * Return the IDs of the objects, which are similar to the given one, the best match first.
	 *
	 * @param ImmoObject          $immo_object The object.
	 * @param array<string,mixed> $settings    The settings, missing ones use the default.
	 *
	 * @return array<int,int>
	 */
	public function get_ids( ImmoObject $immo_object, array $settings = array() ): array {
		// use only known settings with valid values.
		$settings = $this->sanitize_settings( $settings );

		// get the cached results.
		$transient_name = 'cfprop_similar_' . $immo_object->get_id() . '_' . md5( (string) wp_json_encode( $settings ) );
		$version        = $this->get_cache_version();
		$cached         = $this->changed ? false : get_transient( $transient_name );
		if ( is_array( $cached ) && isset( $cached['version'], $cached['ids'] ) && $version === $cached['version'] && is_array( $cached['ids'] ) ) {
			return array_slice( array_map( 'absint', $cached['ids'] ), 0, self::MAX_OBJECTS );
		}

		// find the objects.
		$ids = $this->find( $immo_object, $settings );

		// save the results, but not if objects have been changed in this request.
		if ( ! $this->changed ) {
			set_transient(
				$transient_name,
				array(
					'version' => $version,
					'ids'     => $ids,
				),
				DAY_IN_SECONDS
			);
		}

		// return the results.
		return $ids;
	}

	/**
	 * Return the given settings with valid values.
	 *
	 * @param array<string,mixed> $settings The settings.
	 *
	 * @return array<string,bool|float>
	 */
	public function sanitize_settings( array $settings ): array {
		$list = array();
		foreach ( $this->get_default_settings() as $name => $default_value ) {
			// use the default if the setting is missing.
			if ( ! isset( $settings[ $name ] ) || ! is_scalar( $settings[ $name ] ) ) {
				$list[ $name ] = $default_value;
				continue;
			}

			// get the value as boolean.
			if ( is_bool( $default_value ) ) {
				$list[ $name ] = in_array( strtolower( trim( (string) $settings[ $name ] ) ), array( '1', 'yes', 'on', 'true' ), true );
				continue;
			}

			// get the value as number, also with a decimal comma or a unit (e.g., "20 %" or "2,5 km").
			$list[ $name ] = max( 0.0, (float) str_replace( ',', '.', trim( (string) $settings[ $name ] ) ) );
		}
		return $list;
	}

	/**
	 * Find the similar objects.
	 *
	 * @param ImmoObject               $immo_object The object.
	 * @param array<string,bool|float> $settings    The settings.
	 *
	 * @return array<int,int>
	 */
	private function find( ImmoObject $immo_object, array $settings ): array {
		// get the objects, which meet the conditions.
		$candidate_ids = $this->get_candidate_ids( $immo_object, $settings );

		// bail if no objects are available.
		if ( empty( $candidate_ids ) ) {
			return array();
		}

		// get the values to compare.
		$price_field = $this->get_price_field( $immo_object );
		$values      = $this->get_values( array_merge( array( $immo_object->get_id() ), $candidate_ids ), $price_field );
		$own_values  = $values[ $immo_object->get_id() ];

		// get the score for each object.
		$scores = array();
		foreach ( $candidate_ids as $candidate_id ) {
			$score = $this->get_score( $own_values, $values[ $candidate_id ], $settings );

			// bail if the object exceeds a limit.
			if ( null === $score ) {
				continue;
			}

			/**
			 * Filter the score of an object, which could be shown as similar object. The objects with the highest score are shown.
			 *
			 * The results are cached until the next change of an object or import, for one day at most.
			 *
			 * @since 4.0.0 Available since 4.0.0.
			 * @param float                    $score        The score.
			 * @param int                      $candidate_id The post-ID of the object, which could be shown.
			 * @param ImmoObject               $immo_object  The object, for which similar objects are requested.
			 * @param array<string,bool|float> $settings     The settings.
			 */
			$scores[ $candidate_id ] = (float) apply_filters( 'cfprop_similar_objects_score', $score, $candidate_id, $immo_object, $settings );
		}

		// sort by score, objects with the same score keep their order (newest first).
		arsort( $scores );

		// return the best ones.
		return array_slice( array_keys( $scores ), 0, self::MAX_OBJECTS );
	}

	/**
	 * Return the IDs of all objects, which meet the conditions, newest first.
	 *
	 * @param ImmoObject               $immo_object The object.
	 * @param array<string,bool|float> $settings    The settings.
	 *
	 * @return array<int,int>
	 */
	private function get_candidate_ids( ImmoObject $immo_object, array $settings ): array {
		// collect the taxonomies, whose terms must be the same.
		$taxonomies = array( MarketingType::get_instance()->get_name() );
		if ( $settings['same_object_type'] ) {
			$taxonomies[] = ObjectType::get_instance()->get_name();
		}
		if ( $settings['same_broker'] ) {
			$taxonomies[] = BrokerTaxonomy::get_instance()->get_name();
		}

		// get the terms of the object.
		$tax_query = array( 'relation' => 'AND' );
		foreach ( $taxonomies as $taxonomy ) {
			$term_ids = wp_get_object_terms( $immo_object->get_id(), $taxonomy, array( 'fields' => 'ids' ) );

			// bail if the object has no such term, as nothing could be the same.
			if ( ! is_array( $term_ids ) || empty( $term_ids ) ) {
				return array();
			}

			$tax_query[] = array(
				'taxonomy'         => $taxonomy,
				'field'            => 'term_id',
				'terms'            => $term_ids,
				'include_children' => false,
			);
		}

		// create the query.
		$query_params = array(
			'posts_per_page'         => -1,
			'orderby'                => array(
				'date' => 'DESC',
				'ID'   => 'DESC',
			),
			'tax_query'              => $tax_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- the results are cached.
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		);

		// use only objects in the same language.
		$language_code = get_post_meta( $immo_object->get_id(), 'language_code', true );
		if ( is_string( $language_code ) && '' !== $language_code ) {
			$query_params['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- the results are cached.
				array(
					'key'   => 'language_code',
					'value' => $language_code,
				),
			);
		}

		/**
		 * Filter the query for the objects, which could be shown as similar objects, and for the output of the chosen ones.
		 *
		 * @since 4.0.0 Available since 4.0.0.
		 * @param array<string,mixed> $query_params The parameters for "WP_Query".
		 * @param ImmoObject          $immo_object  The object, for which similar objects are requested.
		 */
		$query_params = apply_filters( 'cfprop_similar_objects_query_params', $query_params, $immo_object );

		// get the IDs without the object itself.
		$ids = array();
		foreach ( (array) ImmoObjects::get_instance()->get_objects_query( $query_params )->posts as $post_id ) {
			$post_id = $post_id instanceof WP_Post ? $post_id->ID : absint( $post_id );
			if ( $post_id > 0 && $immo_object->get_id() !== $post_id ) {
				$ids[] = $post_id;
			}
		}
		return $ids;
	}

	/**
	 * Return the name of the field with the price to compare: the base rent for objects to rent, otherwise the purchase price.
	 *
	 * @param ImmoObject $immo_object The object.
	 *
	 * @return string
	 */
	private function get_price_field( ImmoObject $immo_object ): string {
		$terms = wp_get_object_terms( $immo_object->get_id(), MarketingType::get_instance()->get_name() );
		if ( is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				if ( 'RENT' === get_term_meta( $term->term_id, 'api', true ) ) {
					return 'base_rent';
				}
			}
		}
		return 'price';
	}

	/**
	 * Return the values to compare for the given objects.
	 *
	 * Only the needed fields are requested, as objects have several hundred of them.
	 *
	 * @param array<int,int> $post_ids    The post-IDs of the objects.
	 * @param string         $price_field The name of the field with the price.
	 *
	 * @return array<int,array<string,string>>
	 */
	private function get_values( array $post_ids, string $price_field ): array {
		global $wpdb;

		// the fields we need.
		$fields = array( $price_field, 'price_on_inquiry', 'latitude', 'longitude', 'hide_address', 'city', 'living_space', 'number_of_rooms' );

		// create the list with empty values.
		$values = array_fill_keys( $post_ids, array_fill_keys( array_merge( array( 'price_to_compare' ), $fields ), '' ) );

		// request the values in blocks.
		foreach ( array_chunk( $post_ids, 500 ) as $block ) {
			$results = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the results are cached.
				$wpdb->prepare(
					'SELECT post_id, meta_key, meta_value FROM ' . $wpdb->postmeta . ' WHERE post_id IN (' . implode( ',', array_fill( 0, count( $block ), '%d' ) ) . ') AND meta_key IN (' . implode( ',', array_fill( 0, count( $fields ), '%s' ) ) . ')', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders -- only placeholders are added.
					array_merge( $block, $fields )
				),
				ARRAY_A
			);
			foreach ( (array) $results as $row ) {
				$values[ absint( $row['post_id'] ) ][ (string) $row['meta_key'] ] = trim( (string) $row['meta_value'] );
			}
		}

		// use the price only if it is shown: a hidden price must not be guessable by the shown objects.
		foreach ( $values as $post_id => $entry ) {
			$values[ $post_id ]['price_to_compare'] = in_array( strtolower( $entry['price_on_inquiry'] ), array( '', '0', 'false', 'no', 'nein' ), true ) ? $entry[ $price_field ] : '';
		}

		// return the resulting list.
		return $values;
	}

	/**
	 * Return the score of an object: the higher, the more similar. Returns null if the object exceeds a limit.
	 *
	 * A criterion is ignored for all objects if the value of the actual object is missing. If only the value of the other
	 * object is missing, it gets no points for this criterion, and it is not used if there is a limit.
	 *
	 * @param array<string,string>     $own      The values of the actual object.
	 * @param array<string,string>     $other    The values of the other object.
	 * @param array<string,bool|float> $settings The settings.
	 *
	 * @return float|null
	 */
	private function get_score( array $own, array $other, array $settings ): ?float {
		$score = 0.0;

		// compare the price.
		$tolerance = (float) $settings['price_tolerance'];
		$deviation = $this->get_deviation( $own['price_to_compare'], $other['price_to_compare'] );
		if ( null !== $deviation ) {
			if ( $tolerance > 0 && $deviation * 100 > $tolerance + 0.0001 ) {
				return null;
			}
			if ( $settings['price'] ) {
				$score += max( 0.0, 1 - $deviation );
			}
		} elseif ( $tolerance > 0 && $this->get_number( $own['price_to_compare'] ) > 0 ) {
			return null;
		}

		// compare the distance.
		$radius   = (float) $settings['radius'];
		$distance = $this->get_distance( $own, $other );
		if ( null !== $distance ) {
			if ( $radius > 0 && $distance > $radius ) {
				return null;
			}
			if ( $settings['distance'] ) {
				$score += 1 / ( 1 + $distance / self::HALF_DISTANCE );
			}
		} else {
			// without geo coordinates, the same city counts as near.
			$same_city = '' !== $own['city'] && 0 === strcasecmp( $own['city'], $other['city'] );
			if ( $radius > 0 && ! $same_city && ( '' !== $own['city'] || null !== $this->get_coordinates( $own ) ) ) {
				return null;
			}
			if ( $settings['distance'] && $same_city ) {
				$score += 0.5;
			}
		}

		// compare the living space and the number of rooms.
		foreach (
			array(
				'living_space' => 'living_space',
				'rooms'        => 'number_of_rooms',
			) as $setting => $field
		) {
			if ( ! $settings[ $setting ] ) {
				continue;
			}
			$deviation = $this->get_deviation( $own[ $field ], $other[ $field ] );
			if ( null !== $deviation ) {
				$score += max( 0.0, 1 - $deviation );
			}
		}

		// return the resulting score.
		return $score;
	}

	/**
	 * Return the deviation of a value from the own one (0.1 for 10 %) or null if one of them is missing.
	 *
	 * @param string $own   The own value.
	 * @param string $other The other value.
	 *
	 * @return float|null
	 */
	private function get_deviation( string $own, string $other ): ?float {
		$own_number   = $this->get_number( $own );
		$other_number = $this->get_number( $other );
		if ( $own_number <= 0 || $other_number <= 0 ) {
			return null;
		}
		return abs( $other_number - $own_number ) / $own_number;
	}

	/**
	 * Return the given value as number, 0 if it is not a number.
	 *
	 * @param string $value The value.
	 *
	 * @return float
	 */
	private function get_number( string $value ): float {
		return is_numeric( $value ) ? (float) $value : 0.0;
	}

	/**
	 * Return the distance between two objects in km or null if one of them has no geo coordinates.
	 *
	 * @param array<string,string> $own   The values of the actual object.
	 * @param array<string,string> $other The values of the other object.
	 *
	 * @return float|null
	 */
	private function get_distance( array $own, array $other ): ?float {
		// get the coordinates.
		$from = $this->get_coordinates( $own );
		$to   = $this->get_coordinates( $other );
		if ( null === $from || null === $to ) {
			return null;
		}

		// calculate the distance (haversine formula).
		$lat_from = deg2rad( $from['lat'] );
		$lat_to   = deg2rad( $to['lat'] );
		$a        = sin( ( $lat_to - $lat_from ) / 2 ) ** 2 + cos( $lat_from ) * cos( $lat_to ) * sin( deg2rad( $to['lng'] - $from['lng'] ) / 2 ) ** 2;
		return 2 * self::EARTH_RADIUS * asin( min( 1.0, sqrt( $a ) ) );
	}

	/**
	 * Return the geo coordinates from the given values or null if they are not valid.
	 *
	 * They are only used to calculate distances and never shown. For objects with hidden address they are rounded to about 1 km.
	 *
	 * @param array<string,string> $values The values of an object.
	 *
	 * @return array{lat:float,lng:float}|null
	 */
	private function get_coordinates( array $values ): ?array {
		// bail if no coordinates are set.
		if ( ! is_numeric( $values['latitude'] ) || ! is_numeric( $values['longitude'] ) ) {
			return null;
		}

		// get them as numbers and bail if they are not valid.
		$lat = (float) $values['latitude'];
		$lng = (float) $values['longitude'];
		if ( abs( $lat ) > 90 || abs( $lng ) > 180 || ( 0.0 === $lat && 0.0 === $lng ) ) {
			return null;
		}

		// round them if the address is hidden.
		if ( filter_var( $values['hide_address'], FILTER_VALIDATE_BOOLEAN ) ) {
			$lat = round( $lat, 2 );
			$lng = round( $lng, 2 );
		}
		return array(
			'lat' => $lat,
			'lng' => $lng,
		);
	}

	/**
	 * Return the version of the cached results.
	 *
	 * @return string
	 */
	private function get_cache_version(): string {
		$version = get_option( self::CACHE_VERSION_OPTION, '' );
		return is_string( $version ) ? $version : '';
	}

	/**
	 * Discard all cached results.
	 *
	 * The version is changed only once at the end of the request, as an import changes many objects.
	 *
	 * @return void
	 */
	public function clear_cache(): void {
		// bail if this is already planned.
		if ( $this->changed ) {
			return;
		}
		$this->changed = true;
		add_action( 'shutdown', array( $this, 'update_cache_version' ) );
	}

	/**
	 * Discard all cached results if an object has been deleted.
	 *
	 * @param int     $post_id The post-ID.
	 * @param WP_Post $post    The post.
	 *
	 * @return void
	 */
	public function clear_cache_for_deleted_post( int $post_id, WP_Post $post ): void {
		if ( $post_id > 0 && ImmoObjectPostType::get_instance()->get_name() === $post->post_type ) {
			$this->clear_cache();
		}
	}

	/**
	 * Change the version of the cached results, so existing ones are no longer used.
	 *
	 * @return void
	 */
	public function update_cache_version(): void {
		// bail during the uninstallation or the reset.
		if ( defined( 'CFPROP_DEACTIVATION_RUNNING' ) || defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			return;
		}
		update_option( self::CACHE_VERSION_OPTION, uniqid( '', true ), true );
	}
}
