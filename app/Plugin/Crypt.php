<?php
/**
 * File with the handler for any crypt tasks in this plugin
 * We use the composer package "Crypt for WordPress" as help for these tasks.
 *
 * @package connector-for-propstack
 */

namespace ConnectorForPropstack\Plugin;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

/**
 * Object to handle any crypt tasks in this plugin.
 */
class Crypt {
	/**
	 * Codes of the crypt library, which are only warnings: the encryption works nevertheless.
	 *
	 * @var array<int,string>
	 */
	private const WARNINGS = array(
		'insecure_place_database',
		'insecure_place_wordpress_salts',
		'key_in_inactive_place',
		'key_saved_in_fallback_place',
		'slug_depends_on_path',
		'slug_not_unique',
	);

	/**
	 * The first bytes of each encrypted value since version 4.3.0 of the crypt library.
	 *
	 * @var string
	 */
	private const FORMAT_MARKER = "\xF3CW";

	/**
	 * The used crypt object.
	 *
	 * @var \CryptForWordPress\Crypt|null
	 */
	private ?\CryptForWordPress\Crypt $crypt_obj = null;

	/**
	 * List of settings with a stored value, which could not be decrypted.
	 *
	 * @var array<string,bool>
	 */
	private array $unreadable = array();

	/**
	 * Instance of this object.
	 *
	 * @var ?Crypt
	 */
	private static ?Crypt $instance = null;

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
	public static function get_instance(): Crypt {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Return the crypt object with its configuration for this plugin.
	 *
	 * @return \CryptForWordPress\Crypt
	 */
	public function get_crypt_obj(): \CryptForWordPress\Crypt {
		if ( null === $this->crypt_obj ) {
			// configure the crypt object.
			$this->crypt_obj = new \CryptForWordPress\Crypt( CFPROP_PLUGIN );
			$this->crypt_obj->set_config(
				array(
					'openssl' => array(
						'hash_type'        => 'hash_pbkdf2',
						'hash_algorithm'   => 'sha256',
						'cipher_algorithm' => 'chacha20-poly1305',
					),
					'sodium'  => array(
						'hash_type' => 'sodium_crypto_secretbox_keygen',
					),
				)
			);
		}

		// return the crypt object.
		return $this->crypt_obj;
	}

	/**
	 * Encrypt a given string.
	 *
	 * @param string $plain_text The plain string.
	 * @param string $context The context.
	 *
	 * @return string
	 */
	public function encrypt( string $plain_text, string $context = '' ): string {
		return $this->get_crypt_obj()->encrypt( $plain_text, $context );
	}

	/**
	 * Decrypt a given string.
	 *
	 * @param string $encrypted_string The encrypted string.
	 * @param string $context The context.
	 *
	 * @return string
	 */
	public function decrypt( string $encrypted_string, string $context = '' ): string {
		return $this->get_crypt_obj()->decrypt( $encrypted_string, $context );
	}

	/**
	 * Return whether the given code of the crypt library is only a warning, which does not prevent the encryption.
	 *
	 * @param string $code The code.
	 *
	 * @return bool
	 */
	public static function is_warning( string $code ): bool {
		return in_array( $code, self::WARNINGS, true );
	}

	/**
	 * Return whether the given encrypted value uses the format of the crypt library since version 4.3.0.
	 *
	 * @param string $encrypted_string The encrypted value.
	 *
	 * @return bool
	 */
	private function has_new_format( string $encrypted_string ): bool {
		return str_starts_with( (string) base64_decode( $encrypted_string, true ), self::FORMAT_MARKER ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- The encrypted values are base64-encoded.
	}

	/**
	 * Return whether a value is stored in the given setting, which could not be decrypted.
	 *
	 * @param string $context The context, which is the name of the setting.
	 *
	 * @return bool
	 */
	public function is_unreadable( string $context ): bool {
		// forget the result of a former read, as the value could have been changed meanwhile.
		unset( $this->unreadable[ $context ] );

		// read the setting: this runs the callback, if a value is stored.
		get_option( $context );

		// return the result.
		return isset( $this->unreadable[ $context ] );
	}

	/**
	 * Return the callback to encrypt the value of a setting, bound to a context.
	 *
	 * @param string $context The context, e.g. the name of the setting.
	 *
	 * @return \Closure
	 */
	public function get_save_callback( string $context ): \Closure {
		return function ( $value, $old_value = '' ) use ( $context ) {
			$value     = (string) $value;
			$encrypted = $this->encrypt( $value, $context );

			// bail if the encryption was successful or if the value is empty.
			if ( '' !== $encrypted || '' === $value ) {
				return $encrypted;
			}

			// show an error, if possible.
			if ( function_exists( 'add_settings_error' ) ) {
				add_settings_error( $context, $context, __( 'The value could not be encrypted and has therefore not been saved. Please check the encryption support of your hosting.', 'connector-for-propstack' ) );
			}

			// return the old value: "update_option()" will not change the stored (encrypted) value as the value is unchanged.
			return $old_value;
		};
	}

	/**
	 * Return the callback to decrypt the value of a setting, bound to a context.
	 *
	 * @param string $context The context, e.g. the name of the setting.
	 *
	 * @return \Closure
	 */
	public function get_read_callback( string $context ): \Closure {
		return function ( $value ) use ( $context ) {
			$value = (string) $value;
			if ( '' === $value ) {
				return '';
			}

			$plain = $this->decrypt( $value, $context );

			// transition: the value could have been encrypted before the context existed.
			// hint: never the case for values in the new format, a second try would only cause a second error.
			if ( '' === $plain && ! $this->has_new_format( $value ) ) {
				$plain = $this->decrypt( $value );
			}

			// remember whether the value could be decrypted.
			unset( $this->unreadable[ $context ] );
			if ( '' === $plain ) {
				$this->unreadable[ $context ] = true;
			}

			// return the plain value.
			return $plain;
		};
	}
}
