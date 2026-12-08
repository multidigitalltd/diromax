<?php
/**
 * The posts page: the articles page of the design.
 *
 * @package Diromax
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
get_template_part( 'template-parts/articles' );
get_footer();
