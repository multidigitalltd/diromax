<?php
/**
 * Where to go after signing in.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Portal;

defined( 'ABSPATH' ) || exit;

/**
 * The portal page a signed-out visitor asked for, kept through the sign-in
 * (spec 27.2): the link in an email ("לקריאה וחתימה") opens the form to
 * sign once the client has signed in, not the portal's first page.
 *
 * Only a path and query on this site, under the portal, is kept: never a
 * host, a scheme or the sign-in page itself. It lives a quarter of an hour
 * in an HttpOnly cookie scoped to the portal, and is used once.
 */
final class ReturnTo {

	/** Cookie name. */
	public const COOKIE = 'dx_portal_return';

	/** Longest kept address. */
	private const MAX = 300;

	/** Seconds the address is kept. */
	private const TTL = 900;

	/**
	 * A portal path and query to come back to; '' when the address is not one.
	 *
	 * @param string $uri         Request URI: path and query.
	 * @param string $portal_path The portal's path, e.g. /portal/.
	 * @return string
	 */
	public static function clean( string $uri, string $portal_path ): string {
		if ( '' === $uri || '' === $portal_path || strlen( $uri ) > self::MAX || 1 !== preg_match( '#^/[A-Za-z0-9/_.~?=&-]*$#', $uri ) || str_contains( $uri, '//' ) || str_contains( $uri, '..' ) ) {
			return '';
		}

		$path = (string) strtok( $uri, '?' );

		if ( ! str_starts_with( $path, $portal_path ) || str_starts_with( $path, $portal_path . 'login' ) ) {
			return '';
		}

		return $uri;
	}

	/**
	 * Keep the page asked for, before sending the visitor to sign in.
	 *
	 * @param string $uri Request URI.
	 */
	public static function remember( string $uri ): void {
		$kept = self::clean( $uri, self::portal_path() );

		if ( '' !== $kept && ! headers_sent() ) {
			setcookie( self::COOKIE, $kept, self::options( time() + self::TTL ) );
		}
	}

	/**
	 * Where to go now that the visitor has signed in: the page kept, once,
	 * or the portal's first page.
	 *
	 * @return string URL.
	 */
	public static function take(): string {
		$kept = isset( $_COOKIE[ self::COOKIE ] ) ? self::clean( sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE ] ) ), self::portal_path() ) : '';

		if ( isset( $_COOKIE[ self::COOKIE ] ) && ! headers_sent() ) {
			setcookie( self::COOKIE, '', self::options( time() - HOUR_IN_SECONDS ) );
		}

		if ( '' === $kept ) {
			return Router::portal_url();
		}

		$home   = (string) wp_parse_url( home_url(), PHP_URL_SCHEME ) . '://' . (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$port   = wp_parse_url( home_url(), PHP_URL_PORT );
		$origin = null === $port || false === $port ? $home : $home . ':' . $port;

		return wp_validate_redirect( $origin . $kept, Router::portal_url() );
	}

	/**
	 * The portal's path on this site.
	 *
	 * @return string
	 */
	private static function portal_path(): string {
		return (string) wp_parse_url( Router::portal_url(), PHP_URL_PATH );
	}

	/**
	 * Cookie options.
	 *
	 * @param int $expires Expiry, Unix time.
	 * @return array{expires:int, path:string, secure:bool, httponly:bool, samesite:'Lax'}
	 */
	private static function options( int $expires ): array {
		return array(
			'expires'  => $expires,
			'path'     => self::portal_path(),
			'secure'   => is_ssl(),
			'httponly' => true,
			'samesite' => 'Lax',
		);
	}
}
