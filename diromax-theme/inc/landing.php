<?php
/**
 * Landing page "לא מוכרים לפני שבודקים" (handoff-landing/).
 *
 * One page with its own template, header, footer, stylesheet and script. The
 * approved page's diromax-landing.css and diromax-landing.js are served
 * exactly as delivered, instead of the site's diromax.css and diromax.js, never
 * with them: the landing file carries the site's base layers with the landing
 * page's own values under the same class names.
 *
 * Defaults the owner accepted (09.12.2026): the page is not indexed and not in the
 * sitemap; the logo is not a link; the parts the standard requires on every
 * page (credit and legal links, privacy notice, accessibility toolbar) are the
 * site's own.
 *
 * @package Diromax
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The landing page template, relative to the theme. */
const DX_LANDING_TEMPLATE = 'page-templates/template-landing.php';

/**
 * Is the current request the landing page?
 *
 * @return bool
 */
function dx_is_landing() {
	return is_page_template( DX_LANDING_TEMPLATE );
}

/**
 * The landing page's styles and scripts, and nothing of the site's design.
 *
 * Called from dx_enqueue_assets() in place of the site's own files. The
 * toolbar, privacy and Turnstile scripts still come from their own hooks.
 *
 * @return void
 */
function dx_landing_enqueue() {
	wp_enqueue_style( 'dx-landing', DX_URI . '/assets/css/diromax-landing.css', array(), dx_asset_version( 'assets/css/diromax-landing.css', 'assets/css/diromax-landing.css' ) );
	wp_enqueue_style( 'dx-landing-extra', dx_asset_url( 'assets/css/landing.min.css', 'assets/css/landing.css' ), array( 'dx-landing' ), dx_asset_version( 'assets/css/landing.min.css', 'assets/css/landing.css' ) );

	wp_enqueue_script(
		'dx-landing',
		DX_URI . '/assets/js/diromax-landing.js',
		array(),
		dx_asset_version( 'assets/js/diromax-landing.js', 'assets/js/diromax-landing.js' ),
		array(
			'in_footer' => false,
			'strategy'  => 'defer',
		)
	);

	wp_enqueue_script(
		'dx-landing-form',
		dx_asset_url( 'assets/js/landing-form.min.js', 'assets/js/landing-form.js' ),
		array( 'dx-landing' ),
		dx_asset_version( 'assets/js/landing-form.min.js', 'assets/js/landing-form.js' ),
		array(
			'in_footer' => false,
			'strategy'  => 'defer',
		)
	);

	// Endpoints and texts only; the nonce is fetched fresh at submit time (full-page cache).
	wp_add_inline_script(
		'dx-landing-form',
		'window.dxLanding=' . wp_json_encode(
			array(
				'submit' => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
				'nonce'  => esc_url_raw( rest_url( 'diromax/v1/nonce' ) ),
				'error'  => dx_landing_error_message( 'dx_failed' ),
				'phone'  => dx_phone(),
				'tel'    => 'tel:' . dx_phone_tel(),
			)
		) . ';',
		'before'
	);
}

/**
 * The approved page's document title: "דירומקס · לא מוכרים לפני שבודקים".
 *
 * @param array<string,string> $parts Title parts.
 * @return array<string,string>
 */
function dx_landing_title_parts( $parts ) {
	if ( ! dx_is_landing() || dx_seo_plugin_active() ) {
		return $parts;
	}

	return array(
		'site'  => get_bloginfo( 'name' ),
		'title' => 'לא מוכרים לפני שבודקים',
	);
}
add_filter( 'document_title_parts', 'dx_landing_title_parts', 20 );

/**
 * The approved page's meta description: three sentences that are on the page.
 *
 * @return string
 */
function dx_landing_description() {
	return 'מוכרים דירה עם אופציה להרחבה? לא מוכרים לפני שבודקים. ייתכן שאתם מפסידים מאות אלפי שקלים!';
}

/**
 * A campaign page stays out of search results (see the file header); links on it
 * are still followed.
 *
 * @param array<string,bool|string> $robots Robots directives.
 * @return array<string,bool|string>
 */
function dx_landing_robots( $robots ) {
	if ( dx_is_landing() ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
		unset( $robots['max-image-preview'] );
	}

	return $robots;
}
add_filter( 'wp_robots', 'dx_landing_robots' );

/**
 * IDs of the pages on the landing template, cached until a page changes.
 *
 * @return int[]
 */
function dx_landing_page_ids() {
	$ids = get_transient( 'dx_landing_ids' );

	if ( ! is_array( $ids ) ) {
		$ids = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => 'any',
				'fields'         => 'ids',
				'posts_per_page' => 20,
				'no_found_rows'  => true,
				'meta_key'       => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Runs only when the sitemap is built, and the result is cached.
				'meta_value'     => DX_LANDING_TEMPLATE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- As above.
			)
		);
		set_transient( 'dx_landing_ids', $ids, DAY_IN_SECONDS );
	}

	return array_map( 'intval', $ids );
}

/**
 * Forget the cached landing page IDs when a page is saved or deleted.
 *
 * @return void
 */
function dx_landing_flush_ids() {
	delete_transient( 'dx_landing_ids' );
}
add_action( 'save_post_page', 'dx_landing_flush_ids' );
add_action( 'deleted_post', 'dx_landing_flush_ids' );

/**
 * Keep the landing page out of the core sitemap.
 *
 * @param array<string,mixed> $args      WP_Query arguments of the sitemap.
 * @param string              $post_type Post type of the sitemap.
 * @return array<string,mixed>
 */
function dx_landing_sitemap_args( $args, $post_type ) {
	if ( 'page' !== $post_type ) {
		return $args;
	}

	$ids = dx_landing_page_ids();
	if ( $ids ) {
		$args['post__not_in'] = array_merge( (array) ( $args['post__not_in'] ?? array() ), $ids ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- A handful of IDs, sitemap only.
	}

	return $args;
}
add_filter( 'wp_sitemaps_posts_query_args', 'dx_landing_sitemap_args', 10, 2 );

/**
 * Outcome of a submission that came back without JavaScript (the form posted
 * to admin-post.php and was sent back here): 'sent', an error code, or ''.
 *
 * @return string
 */
function dx_landing_result() {
	// Read-only display flags from a redirect this site issued; nothing is changed here.
	$form = isset( $_GET['dx_form'] ) ? sanitize_key( wp_unslash( $_GET['dx_form'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$code = isset( $_GET['dx_lead'] ) ? sanitize_key( wp_unslash( $_GET['dx_lead'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	if ( 'landing' !== $form ) {
		return '';
	}

	return ( 'sent' === $code || '' !== dx_landing_error_message( $code ) ) ? $code : '';
}

/**
 * " class="lp-open"" on <html> when a submission came back, so the sheet is
 * already open on its result, as diromax-landing.js would leave it.
 *
 * @return void
 */
function dx_landing_html_class() {
	if ( '' !== dx_landing_result() ) {
		echo ' class="lp-open"';
	}
}

/**
 * The step the form opens on: 3 when a submission came back with an error.
 *
 * @return string
 */
function dx_landing_step() {
	$result = dx_landing_result();

	return ( '' !== $result && 'sent' !== $result ) ? '3' : '1';
}

/**
 * " data-done="1"" on the panel when a submission came back sent.
 *
 * @return void
 */
function dx_landing_done_attr() {
	if ( 'sent' === dx_landing_result() ) {
		echo ' data-done="1"';
	}
}

/**
 * Hidden fields of the check form and, just above its buttons, the Turnstile
 * check (when configured) and the error line, filled when a submission came
 * back without JavaScript (with the phone where calling helps).
 *
 * @param string $part 'hidden' or 'footer'.
 * @return void
 */
function dx_landing_form_part( $part ) {
	if ( 'hidden' === $part ) {
		echo '<input type="hidden" name="action" value="dx_landing_lead">';
		echo '<input type="hidden" name="dx_source" value="' . esc_url( dx_current_url() ) . '">';
		echo '<input type="hidden" name="dx_utm" value="" data-dx-utm>';
		echo '<input type="hidden" name="dx_ref" value="" data-dx-ref>';
		wp_nonce_field( 'dx_lead', 'nonce', false );
		echo '<span class="dx-hp" aria-hidden="true"><label>' . esc_html__( 'לא למילוי', 'diromax' ) . ' <input type="text" name="dx_hp" value="" tabindex="-1" autocomplete="off"></label></span>';
		return;
	}

	if ( dx_turnstile_enabled() ) {
		printf(
			'<div class="cf-turnstile dx-ts" data-sitekey="%1$s" data-action="dx_lead" data-language="he" data-appearance="interaction-only" data-refresh-expired="auto"></div>',
			esc_attr( dx_turnstile_site_key() )
		);
	}

	$result  = dx_landing_result();
	$message = ( '' !== $result && 'sent' !== $result ) ? dx_landing_error_message( $result ) : '';
	$phone   = str_ends_with( $message, ':' )
		? sprintf( ' <a href="%1$s">%2$s</a>', esc_url( 'tel:' . dx_phone_tel() ), esc_html( dx_phone() ) )
		: '';

	printf(
		'<p class="dx-form-err" role="alert" data-dx-form-error%1$s>%2$s%3$s</p>',
		'' === $message ? ' hidden' : '',
		esc_html( $message ),
		$phone // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
	);
}

/**
 * The privacy policy link at the end of the note under the form, when a
 * policy page is set.
 *
 * @return void
 */
function dx_landing_privacy_link() {
	$url = get_privacy_policy_url();

	if ( '' !== $url ) {
		printf( ' <a href="%1$s">%2$s</a>', esc_url( $url ), esc_html__( 'מדיניות הפרטיות', 'diromax' ) );
	}
}

/**
 * Without JavaScript the sheet cannot open: under each address bar, a line
 * with the phone and WhatsApp instead.
 *
 * @return void
 */
function dx_landing_noscript() {
	printf(
		'<noscript><p class="lp-nojs">%1$s <a href="%2$s">%3$s</a> %4$s <a href="%5$s" target="_blank" rel="noopener">%6$s</a>.</p></noscript>',
		esc_html__( 'לבדיקה חינם אפשר להתקשר:', 'diromax' ),
		esc_url( 'tel:' . dx_phone_tel() ),
		esc_html( dx_phone() ),
		esc_html__( 'או לכתוב לנו', 'diromax' ),
		esc_url( dx_wa_url() ),
		esc_html__( 'בוואטסאפ', 'diromax' )
	);
}
