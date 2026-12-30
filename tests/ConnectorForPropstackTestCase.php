<?php
/**
 * File to handle the main object for each test class.
 *
 * @package propstack-connector
 */

namespace ConnectorForPropstack\Tests;

use WP_Error;
use WP_HTTP_Requests_Response;
use WP_UnitTestCase;

/**
 * Object to handle the preparations for each test class.
 */
abstract class ConnectorForPropstackTestCase extends WP_UnitTestCase {
	/**
	 * The API status URL.
	 *
	 * @var string
	 */
	private static string $units_url = 'https://api.propstack.de/v1/units';

	/**
	 * The API status URL.
	 *
	 * @var string
	 */
	private static string $status_url = 'https://api.propstack.de/v2/property_statuses';

	/**
	 * The API URL for brokers (API v2).
	 *
	 * @var string
	 */
	private static string $brokers_url = 'https://api.propstack.de/v2/brokers';

	/**
	 * The API URL for the options of object fields (API v2).
	 *
	 * @var string
	 */
	private static string $options_url = 'https://api.propstack.de/v2/properties/options';

	/**
	 * The test API key.
	 *
	 * @var string
	 */
	protected static string $api_key = 'test_api_key';

	/**
	 * Prepare the test environment for each test class.
	 *
	 * @return void
	 */
	public static function set_up_before_class(): void {
		parent::set_up_before_class();

		// prepare to load just one time.
		if ( ! did_action('propstack_connector_test_preparation_loaded') ) {
			// Plugin initialisieren
			\ConnectorForPropstack\Plugin\Installer::get_instance()->activation();

			// run initialization.
			do_action( 'init' );

			// prevent external requests from Propstack APIs.
			add_filter( 'pre_http_request', array( self::class, 'add_url_filter' ), 10, 3 );

			// mark as loaded.
			do_action('propstack_connector_test_preparation_loaded');
		} else {
			// the test library of WordPress restores the options after each test class to the state before the
			// first one, so the settings, capabilities and schedules of the plugin are missing: install them again.
			\ConnectorForPropstack\Plugin\Installer::get_instance()->activation();
		}

		// save the installation, so the transactions of the tests do not roll it back.
		self::commit_transaction();
	}

	/**
	 * Define the URL filter for external requests to prevent any external requests for selected URLs.
	 *
	 * @param false|array|WP_Error $false The return value of the filter.
	 * @param array $parsed_args The used parameters for the request.
	 * @param string $url The requested URL.
	 *
	 * @return false|array|WP_Error
	 */
	public static function add_url_filter( false|array|WP_Error $false, array $parsed_args, string $url ): false|array|WP_Error {
		// the permissions of an API key are unknown, unless a test answers this request itself.
		if ( false === $false && 'https://api.propstack.de/v2/rights' === $url ) {
			return array(
				'headers'  => array(),
				'body'     => '',
				'response' => array(
					'code'    => 404,
					'message' => 'Not Found',
				),
				'cookies'  => array(),
				'filename' => null,
			);
		}

		// create a local response for the GET request for objects.
		if ( 'GET' === $parsed_args['method'] && str_starts_with( $url, self::$units_url ) ) {
			// if the API key is missing.
			if ( empty( $parsed_args['headers']['X-API-KEY'] ) ) {
				// create the response object.
				$requests_response              = new \WpOrg\Requests\Response();
				$requests_response->status_code = 401;

				// create the header response.
				return array(
					'http_response' => new WP_HTTP_Requests_Response( $requests_response, $parsed_args['filename'] ),
				);
			}
			// if the API key is correct and no faulty response is set.
			if ( ! isset( $parsed_args['headers']['faulty_response'] ) && $parsed_args['headers']['X-API-KEY'] === self::$api_key ) {
				// get our XML file and return its content.
				$xml = \ConnectorForPropstack\Plugin\Helper::get_wp_filesystem()->get_contents( UNIT_TESTS_DATA_PLUGIN_DIR . 'units_full.json' );

				// create the response object.
				$requests_response              = new \WpOrg\Requests\Response();
				$requests_response->status_code = isset( $parsed_args['headers']['response_http_status'] ) ? $parsed_args['headers']['response_http_status'] : 200;

				// create the header response.
				return array(
					'http_response' => new WP_HTTP_Requests_Response( $requests_response, $parsed_args['filename'] ),
					'body'          => $xml
				);
			}

			// if the API key is correct and a faulty response is set.
			if ( isset( $parsed_args['headers']['faulty_response'] ) && $parsed_args['headers']['X-API-KEY'] === self::$api_key ) {
				// get our XML file and return its content.
				$xml = \ConnectorForPropstack\Plugin\Helper::get_wp_filesystem()->get_contents( UNIT_TESTS_DATA_PLUGIN_DIR . 'units_faulty.json' );

				// create the response object.
				$requests_response              = new \WpOrg\Requests\Response();
				$requests_response->status_code = isset( $parsed_args['headers']['response_http_status'] ) ? $parsed_args['headers']['response_http_status'] : 200;

				// create the header response.
				return array(
					'http_response' => new WP_HTTP_Requests_Response( $requests_response, $parsed_args['filename'] ),
					'body'          => $xml
				);
			}
		}

		// create a local response for the GET request for object states.
		if ( 'GET' === $parsed_args['method'] && str_starts_with( $url, self::$status_url ) ) {
			// if the API key is missing.
			if ( empty( $parsed_args['headers']['X-API-KEY'] ) ) {
				// create the response object.
				$requests_response              = new \WpOrg\Requests\Response();
				$requests_response->status_code = 401;

				// create the header response.
				return array(
					'http_response' => new WP_HTTP_Requests_Response( $requests_response, $parsed_args['filename'] ),
				);
			}

			// get our XML file and return its content.
			$xml = \ConnectorForPropstack\Plugin\Helper::get_wp_filesystem()->get_contents( UNIT_TESTS_DATA_PLUGIN_DIR . 'states_full.json' );

			// create the response object.
			$requests_response              = new \WpOrg\Requests\Response();
			$requests_response->status_code = isset( $parsed_args['headers']['response_http_status'] ) ? $parsed_args['headers']['response_http_status'] : 200;

			// create the header response.
			return array(
				'http_response' => new WP_HTTP_Requests_Response( $requests_response, $parsed_args['filename'] ),
				'body'          => $xml
			);
		}

		// create a local response for the GET requests for brokers and for the options of object fields (API v2).
		foreach ( array( self::$brokers_url => 'brokers_full.json', self::$options_url => 'property_options_full.json' ) as $api_url => $file ) {
			// bail if this is not the requested URL.
			if ( 'GET' !== $parsed_args['method'] || ! str_starts_with( $url, $api_url ) ) {
				continue;
			}

			// bail if a test already answered this request with its own response.
			if ( false !== $false ) {
				return $false;
			}

			// create the response object.
			$requests_response = new \WpOrg\Requests\Response();

			// if the API key is missing.
			if ( empty( $parsed_args['headers']['X-API-KEY'] ) ) {
				$requests_response->status_code = 401;

				// create the header response.
				return array(
					'http_response' => new WP_HTTP_Requests_Response( $requests_response, $parsed_args['filename'] ),
				);
			}

			// get our JSON file and return its content.
			$requests_response->status_code = 200;

			// create the header response.
			return array(
				'http_response' => new WP_HTTP_Requests_Response( $requests_response, $parsed_args['filename'] ),
				'body'          => \ConnectorForPropstack\Plugin\Helper::get_wp_filesystem()->get_contents( UNIT_TESTS_DATA_PLUGIN_DIR . $file ),
			);
		}

		// return the given value.
		return $false;
	}
}
