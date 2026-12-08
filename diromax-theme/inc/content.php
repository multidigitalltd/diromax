<?php
/**
 * Site copy: how the templates read the texts.
 *
 * Every text on the site has a default in inc/content-schema.php (the
 * approved design's text) and can be replaced from the admin under
 * "תוכן האתר" (inc/content-admin.php). Only the texts the client changed are
 * stored, in one option, so an untouched site renders the design exactly and
 * reads nothing extra.
 *
 * @package Diromax
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/content-schema.php';

/** Option holding the client's texts: only those that differ from the defaults. */
const DX_CONTENT_OPTION = 'dx_content';

/** Cache group of the option, read once per request. */
const DX_CONTENT_CACHE = 'dx_content';

/**
 * Default texts of one group, flattened to field => value.
 *
 * @param string $group Group key, such as 'home'.
 * @return array<string, mixed>
 */
function dx_content_defaults( $group ) {
	static $cache = array();

	if ( isset( $cache[ $group ] ) ) {
		return $cache[ $group ];
	}

	$schema = dx_content_schema();
	$data   = array();

	foreach ( $schema[ $group ]['sections'] ?? array() as $section ) {
		foreach ( $section['fields'] as $key => $field ) {
			$data[ $key ] = $field[2] ?? '';
		}
	}

	/**
	 * Filters the default texts of a group, before the client's own.
	 *
	 * @param array<string, mixed> $data  Field => default.
	 * @param string               $group Group key.
	 */
	$cache[ $group ] = (array) apply_filters( 'dx_content_defaults', $data, $group );

	return $cache[ $group ];
}

/**
 * The client's texts, group => field => value.
 *
 * Kept in a non-persistent cache group for the request, so the stored option
 * is unserialized once and not once per text.
 *
 * @return array<string, array<string, mixed>>
 */
function dx_content_overrides() {
	$found  = false;
	$stored = wp_cache_get( 'overrides', DX_CONTENT_CACHE, false, $found );

	if ( ! $found || ! is_array( $stored ) ) {
		$stored = get_option( DX_CONTENT_OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();
		wp_cache_set( 'overrides', $stored, DX_CONTENT_CACHE );
	}

	return $stored;
}

/**
 * Keep the request cache out of a persistent object cache (Redis, Memcached):
 * the option itself is already cached there.
 *
 * @return void
 */
function dx_content_cache_group() {
	wp_cache_add_non_persistent_groups( array( DX_CONTENT_CACHE ) );
}
add_action( 'init', 'dx_content_cache_group', 1 );

/**
 * Drop the request cache whenever the option changes.
 *
 * @return void
 */
function dx_content_flush() {
	wp_cache_delete( 'overrides', DX_CONTENT_CACHE );
}
add_action( 'add_option_' . DX_CONTENT_OPTION, 'dx_content_flush' );
add_action( 'update_option_' . DX_CONTENT_OPTION, 'dx_content_flush' );
add_action( 'delete_option_' . DX_CONTENT_OPTION, 'dx_content_flush' );

/**
 * One text: the client's version when there is one, else the default.
 *
 * @param string $key "group.field".
 * @return mixed A string, a list or rows; '' for an unknown key.
 */
function dx_content( $key ) {
	$parts = explode( '.', $key, 2 );

	if ( 2 !== count( $parts ) ) {
		return '';
	}

	list( $group, $field ) = $parts;

	$overrides = dx_content_overrides();
	$value     = $overrides[ $group ][ $field ] ?? null;

	if ( null === $value ) {
		$defaults = dx_content_defaults( $group );
		$value    = $defaults[ $field ] ?? '';
	}

	/**
	 * Filters one resolved text.
	 *
	 * @param mixed  $value The text.
	 * @param string $key   "group.field".
	 */
	return apply_filters( 'dx_content', $value, $key );
}

/**
 * A text as a string ('' when the value is not one).
 *
 * @param string $key "group.field".
 * @return string
 */
function dx_content_text( $key ) {
	$value = dx_content( $key );

	return is_string( $value ) ? $value : '';
}

/**
 * Echo a text, escaped for HTML content.
 *
 * @param string $key "group.field".
 * @return void
 */
function dx_text( $key ) {
	echo esc_html( dx_content_text( $key ) );
}

/**
 * Echo a text, escaped for an HTML attribute (alt, aria-label, placeholder).
 *
 * @param string $key "group.field".
 * @return void
 */
function dx_attr( $key ) {
	echo esc_attr( dx_content_text( $key ) );
}

/**
 * A list of single-line items, such as the options of a select.
 *
 * @param string $key "group.field".
 * @return array<int, string>
 */
function dx_content_list( $key ) {
	$value = dx_content( $key );

	return is_array( $value ) ? array_values( array_map( 'strval', array_filter( $value, 'is_scalar' ) ) ) : array();
}

/**
 * Repeating rows, such as questions and answers.
 *
 * @param string $key "group.field".
 * @return array<int, array<string, string>>
 */
function dx_rows( $key ) {
	$value = dx_content( $key );
	$rows  = array();

	foreach ( is_array( $value ) ? $value : array() as $row ) {
		if ( is_array( $row ) ) {
			$rows[] = array_map( 'strval', array_filter( $row, 'is_scalar' ) );
		}
	}

	return $rows;
}

/**
 * Questions and answers of the FAQ page, for the page and its structured data.
 *
 * @return array<int, array<string, string>>
 */
function dx_faq_items() {
	return (array) apply_filters( 'dx_faq_items', dx_rows( 'faq.items' ) );
}
