<?php
/**
 * Settings supplied by wp-config.php constants or environment variables.
 *
 * @package Eighteen73\Challenge
 */

namespace Eighteen73\Challenge;

use Eighteen73\Challenge\Driver\Cap;

defined( 'ABSPATH' ) || exit;

/**
 * Read setting overrides from constants first, then environment variables (e.g. a Bedrock .env).
 *
 * Valid overrides replace the saved setting and lock its admin control. Invalid ones are ignored,
 * so the saved setting stays in use, and are reported to administrators.
 */
class Config {
	/** Setting keys and the constant or environment variable that overrides each. */
	public const NAMES = [
		'driver'              => 'CHALLENGE_PROVIDER',
		'cap_server'          => 'CHALLENGE_CAP_SERVER',
		'cap_site'            => 'CHALLENGE_CAP_SITE_KEY',
		'cap_secret'          => 'CHALLENGE_CAP_SECRET_KEY',
		'cap_display'         => 'CHALLENGE_CAP_DISPLAY',
		'turnstile_site'      => 'CHALLENGE_TURNSTILE_SITE_KEY',
		'turnstile_secret'    => 'CHALLENGE_TURNSTILE_SECRET_KEY',
		'recaptcha_v2_site'   => 'CHALLENGE_RECAPTCHA_V2_SITE_KEY',
		'recaptcha_v2_secret' => 'CHALLENGE_RECAPTCHA_V2_SECRET_KEY',
		'recaptcha_v3_site'   => 'CHALLENGE_RECAPTCHA_V3_SITE_KEY',
		'recaptcha_v3_secret' => 'CHALLENGE_RECAPTCHA_V3_SECRET_KEY',
		'threshold'           => 'CHALLENGE_RECAPTCHA_V3_THRESHOLD',
		'gf_all'              => 'CHALLENGE_GRAVITY_FORMS_ALL',
		'cf7_all'             => 'CHALLENGE_CONTACT_FORM_7_ALL',
	];

	/**
	 * Return valid overrides keyed by setting.
	 *
	 * @return array<string, string|int> Normalised setting values.
	 */
	public static function overrides(): array {
		$values = [];
		foreach ( self::NAMES as $key => $name ) {
			$raw = self::raw( $name );
			if ( null === $raw ) {
				continue;
			}
			$value = self::normalise( $key, $raw );
			if ( null !== $value ) {
				$values[ $key ] = $value;
			}
		}
		return $values;
	}

	/**
	 * Return overrides that are set but cannot be used, keyed by setting.
	 *
	 * @return array<string, string> Constant or environment variable names.
	 */
	public static function invalid(): array {
		$names = [];
		foreach ( self::NAMES as $key => $name ) {
			$raw = self::raw( $name );
			if ( null !== $raw && null === self::normalise( $key, $raw ) ) {
				$names[ $key ] = $name;
			}
		}
		return $names;
	}

	/**
	 * Read a constant, falling back to an environment variable. Empty values count as unset.
	 *
	 * @param string $name Constant or environment variable name.
	 * @return mixed Raw value, or null when unset.
	 */
	private static function raw( string $name ): mixed {
		if ( defined( $name ) ) {
			$value = constant( $name );
		} elseif ( isset( $_ENV[ $name ] ) ) {
			$value = $_ENV[ $name ];
		} else {
			$value = getenv( $name );
			$value = false === $value ? null : $value;
		}
		if ( is_string( $value ) ) {
			$value = trim( $value );
		}
		return null === $value || '' === $value ? null : $value;
	}

	/**
	 * Validate a raw override with the same rules as the settings form.
	 *
	 * @param string $key Setting key.
	 * @param mixed  $raw Raw constant or environment value.
	 * @return string|int|null Normalised value, or null when invalid.
	 */
	private static function normalise( string $key, mixed $raw ): string|int|null {
		if ( in_array( $key, [ 'gf_all', 'cf7_all' ], true ) ) {
			$flag = is_bool( $raw ) ? $raw : filter_var( $raw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE );
			return null === $flag ? null : (int) $flag;
		}
		if ( ! is_scalar( $raw ) || is_bool( $raw ) ) {
			return null;
		}
		$value = (string) $raw;
		if ( 'threshold' === $key ) {
			$score = filter_var( $value, FILTER_VALIDATE_FLOAT );
			return false !== $score && $score >= 0 && $score <= 1 ? (string) $score : null;
		}
		$valid = match ( $key ) {
			'driver'      => isset( Settings::DRIVERS[ $value ] ),
			'cap_server'  => Cap::valid_server_url( $value ),
			'cap_site'    => ! preg_match( '~^https?://~i', $value ),
			'cap_display' => in_array( $value, [ 'floating', 'visible' ], true ),
			default       => true,
		};
		if ( ! $valid ) {
			return null;
		}
		return 'cap_server' === $key ? rtrim( $value, '/' ) : $value;
	}
}
