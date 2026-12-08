<?php
/**
 * Helpers: which view is showing, the URL of each view, and the contact
 * details the client sets in the Customizer.
 *
 * @package Diromax
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const DX_URL_CACHE_KEY = 'dx_view_urls';

/**
 * Page template file for each of the five views.
 *
 * @return array<string,string>
 */
function dx_view_templates() {
	return array(
		'improve'  => 'template-improvement.php',
		'broker'   => 'template-broker.php',
		'faq'      => 'template-faq.php',
		'contact'  => 'template-contact.php',
		'articles' => 'template-articles.php',
	);
}

/**
 * Which of the five views are we on: drives the active link and the body class.
 *
 * Anything that is not one of the designed pages (a policy page, a 404) is
 * 'other', so no link is marked as current there.
 *
 * @return string
 */
function dx_current_view() {
	static $view = null;

	if ( null !== $view ) {
		return $view;
	}

	if ( is_front_page() || dx_is_template( 'template-improvement.php' ) ) {
		$view = 'improve';
	} elseif ( is_singular( 'post' ) || is_home() || is_archive() || is_search() || dx_is_template( 'template-articles.php' ) ) {
		$view = 'articles';
	} elseif ( dx_is_template( 'template-broker.php' ) ) {
		$view = 'broker';
	} elseif ( dx_is_template( 'template-faq.php' ) ) {
		$view = 'faq';
	} elseif ( dx_is_template( 'template-contact.php' ) ) {
		$view = 'contact';
	} else {
		$view = 'other';
	}

	return $view;
}

/**
 * Is the queried page using the given theme template?
 *
 * @param string $file Template file name inside /page-templates.
 * @return bool
 */
function dx_is_template( $file ) {
	return is_page_template( 'page-templates/' . $file );
}

/**
 * All five view URLs, resolved in a single query and cached until a page changes.
 *
 * @return array<string,string>
 */
function dx_view_urls() {
	$urls = get_transient( DX_URL_CACHE_KEY );

	if ( is_array( $urls ) ) {
		return $urls;
	}

	$urls      = array();
	$templates = dx_view_templates();

	/*
	 * One query for every template-assigned page, instead of one query per view
	 * on every request. Only the two columns the loop reads are selected.
	 */
	global $wpdb;
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT p.ID, m.meta_value
			   FROM {$wpdb->postmeta} m
			   INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id
			  WHERE m.meta_key = %s
			    AND p.post_type = 'page'
			    AND p.post_status = 'publish'",
			'_wp_page_template'
		)
	);

	$by_template = array();
	foreach ( (array) $rows as $row ) {
		$by_template[ $row->meta_value ] = (int) $row->ID;
	}

	foreach ( $templates as $view => $file ) {
		$id            = $by_template[ 'page-templates/' . $file ] ?? 0;
		$urls[ $view ] = $id ? (string) get_permalink( $id ) : '';
	}

	// Fallbacks: the front page answers for "improve", the posts page for "articles".
	if ( '' === $urls['improve'] ) {
		$urls['improve'] = home_url( '/' );
	}
	if ( '' === $urls['articles'] ) {
		$blog             = (int) get_option( 'page_for_posts' );
		$urls['articles'] = $blog ? (string) get_permalink( $blog ) : home_url( '/' );
	}
	foreach ( $urls as $view => $url ) {
		if ( '' === $url ) {
			$urls[ $view ] = home_url( '/' );
		}
	}

	set_transient( DX_URL_CACHE_KEY, $urls, DAY_IN_SECONDS );

	return $urls;
}

/**
 * Permalink for one of the five views.
 *
 * @param string $view View key.
 * @return string
 */
function dx_view_url( $view ) {
	$urls = dx_view_urls();

	return $urls[ $view ] ?? home_url( '/' );
}

/**
 * Any page save can move a template assignment, so the map is rebuilt lazily.
 *
 * @param int $post_id Post ID.
 * @return void
 */
function dx_flush_view_urls( $post_id = 0 ) {
	if ( $post_id && 'page' !== get_post_type( $post_id ) ) {
		return;
	}

	delete_transient( DX_URL_CACHE_KEY );
}
add_action( 'save_post', 'dx_flush_view_urls' );
add_action( 'deleted_post', 'dx_flush_view_urls' );
add_action( 'permalink_structure_changed', 'dx_flush_view_urls' );
add_action( 'switch_theme', 'dx_flush_view_urls' );

/**
 * Are there published articles? Until there are, the "מאמרים" link stays out
 * of the menus: the design shows suggested topics only, and no topic is
 * published as if it were an article.
 *
 * @return bool
 */
function dx_has_articles() {
	$counts = wp_count_posts( 'post' );

	return isset( $counts->publish ) && (int) $counts->publish > 0;
}

/*
 * Customizer accessors. The defaults are the details in the approved design.
 */

/**
 * Read a theme mod, treating an empty string as "not set".
 *
 * @param string $key      Setting key without the dx_ prefix.
 * @param string $fallback Value to use when unset.
 * @return string
 */
function dx_opt( $key, $fallback = '' ) {
	$value = get_theme_mod( 'dx_' . $key, $fallback );

	return ( '' === $value || null === $value || ! is_scalar( $value ) ) ? $fallback : (string) $value;
}

/**
 * Display phone number.
 *
 * @return string
 */
function dx_phone() {
	return dx_opt( 'phone', '03-5008802' );
}

/**
 * A phone number reduced to what a link may hold.
 *
 * @param string $phone Phone number as written.
 * @param bool   $plus  Keep a plus sign (tel: links) or digits only.
 * @return string The digits, or an empty string when nothing is left.
 */
function dx_phone_digits( $phone, $plus = true ) {
	$digits = preg_replace( $plus ? '/[^0-9+]/' : '/[^0-9]/', '', (string) $phone );

	return is_string( $digits ) ? $digits : '';
}

/**
 * Phone number reduced to digits, for a tel: link.
 *
 * @return string
 */
function dx_phone_tel() {
	return dx_phone_digits( dx_phone() );
}

/**
 * WhatsApp number in international format.
 *
 * @return string
 */
function dx_whatsapp() {
	return dx_opt( 'whatsapp', '97235008802' );
}

/**
 * WhatsApp link.
 *
 * @return string
 */
function dx_wa_url() {
	return 'https://wa.me/' . dx_phone_digits( dx_whatsapp(), false );
}

/**
 * Contact e-mail address.
 *
 * @return string
 */
function dx_email() {
	return dx_opt( 'email', 'ddiromax@gmail.com' );
}

/**
 * Service area. Empty until the client sets it; the contact page then hides
 * its card rather than print a placeholder.
 *
 * @return string
 */
function dx_area() {
	return trim( dx_opt( 'area', '' ) );
}

/**
 * A post's date, or an empty string when the post has none.
 *
 * @param string           $format PHP date format; empty for the site's setting.
 * @param int|WP_Post|null $post   Post; the current one when null.
 * @return string
 */
function dx_post_date( $format = '', $post = null ) {
	$date = get_the_date( $format, $post );

	return is_string( $date ) ? $date : '';
}

/**
 * The previous and next articles, for the links under a post.
 *
 * @return array<int, array{url:string, title:string, label:string}>
 */
function dx_adjacent_posts() {
	$links = array();

	foreach (
		array(
			__( 'המאמר הקודם', 'diromax' ) => get_previous_post(),
			__( 'המאמר הבא', 'diromax' )   => get_next_post(),
		) as $label => $post
	) {
		if ( $post instanceof WP_Post ) {
			$links[] = array(
				'url'   => (string) get_permalink( $post ),
				'title' => get_the_title( $post ),
				'label' => (string) $label,
			);
		}
	}

	return $links;
}
