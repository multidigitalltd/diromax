<?php
/**
 * Category, tag, date and search listings: the articles grid, under a
 * heading that names the listing.
 *
 * @package Diromax
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( is_search() ) {
	/* translators: %s: search term. */
	$dx_title = sprintf( __( 'תוצאות חיפוש: %s', 'diromax' ), get_search_query( false ) );
} elseif ( is_archive() ) {
	$dx_title = wp_strip_all_tags( get_the_archive_title() );
} else {
	$dx_title = __( 'איך חושבים על נכס שיש לו עוד מה לתת.', 'diromax' );
}

get_header();
get_template_part( 'template-parts/articles', null, array( 'title' => $dx_title ) );
get_footer();
