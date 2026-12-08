<?php
/**
 * Template Name: דירומקס — מאמרים
 *
 * The articles page of the design, for a page chosen as the articles page
 * instead of the posts page in Settings → Reading.
 *
 * @package Diromax
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$dx_articles = new WP_Query(
	array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => 12,
		'paged'               => max( 1, (int) get_query_var( 'paged' ) ),
		'ignore_sticky_posts' => true,
	)
);

get_header();
get_template_part( 'template-parts/articles', null, array( 'query' => $dx_articles ) );
get_footer();
