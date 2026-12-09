<?php
/**
 * Asset loading.
 *
 * Rules this file exists to enforce (Multi Digital standard):
 * - Nothing loads on a page that does not need it.
 * - No third-party host: fonts are self-hosted, so there is no external request.
 * - Minified files are served in production, sources when SCRIPT_DEBUG is on.
 * - Scripts are deferred; the stylesheets are the only render-blocking resources.
 *
 * @package Diromax
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolve a minified asset, falling back to the source file.
 *
 * @param string $min_relative Path to the minified file, relative to the theme root.
 * @param string $src_relative Path to the source file, relative to the theme root.
 * @return string Absolute URL.
 */
function dx_asset_url( $min_relative, $src_relative ) {
	$debug = ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG );

	if ( ! $debug && file_exists( DX_DIR . '/' . $min_relative ) ) {
		return DX_URI . '/' . $min_relative;
	}

	return DX_URI . '/' . $src_relative;
}

/**
 * Version for an asset's URL: the theme version and a short hash of the
 * file's content, so a changed file gets a new URL and no browser, page
 * cache or CDN keeps serving the old one after an update.
 *
 * @param string $min_relative Minified file, relative to the theme.
 * @param string $src_relative Source file, relative to the theme.
 * @return string
 */
function dx_asset_version( $min_relative, $src_relative ) {
	static $versions = array();

	$debug    = ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG );
	$relative = ! $debug && file_exists( DX_DIR . '/' . $min_relative ) ? $min_relative : $src_relative;

	if ( ! isset( $versions[ $relative ] ) ) {
		$hash                  = is_readable( DX_DIR . '/' . $relative ) ? md5_file( DX_DIR . '/' . $relative ) : false;
		$versions[ $relative ] = DX_VERSION . ( false === $hash ? '' : '-' . substr( $hash, 0, 8 ) );
	}

	return $versions[ $relative ];
}

/**
 * Does the current request render editor content that needs the block stylesheet?
 *
 * @return bool
 */
function dx_needs_block_styles() {
	// The designed pages never print editor content, and the block CSS would restyle a, button and img there.
	if ( ! is_singular() || is_front_page() || ( 'other' !== dx_current_view() && ! is_singular( 'post' ) ) ) {
		return false;
	}

	$post = get_queried_object();

	return ( $post instanceof WP_Post ) && has_blocks( $post );
}

/**
 * Does the current request render a lead form? The home page (and a page on
 * its template), the contact page and the landing page do.
 *
 * @return bool
 */
function dx_needs_lead_script() {
	return (
		is_front_page()
		|| dx_is_template( 'template-improvement.php' )
		|| dx_is_template( 'template-contact.php' )
		|| dx_is_landing()
	);
}

/**
 * Front-end styles and scripts.
 *
 * The design's own diromax.css and diromax.js are served exactly as
 * delivered (docs/design-v4/build-notes.md §9): the stylesheet in <head>,
 * the script deferred. style.css holds only what the design did not cover
 * (skip link, form error line, privacy notice, legal line, admin bar, text
 * pages).
 *
 * @return void
 */
function dx_enqueue_assets() {
	// The landing page loads its own files instead of the site's (inc/landing.php).
	if ( dx_is_landing() ) {
		dx_landing_enqueue();
		return;
	}

	wp_enqueue_style( 'dx-design', DX_URI . '/assets/css/diromax.css', array(), dx_asset_version( 'assets/css/diromax.css', 'assets/css/diromax.css' ) );
	wp_enqueue_style( 'dx-style', dx_asset_url( 'style.min.css', 'style.css' ), array( 'dx-design' ), dx_asset_version( 'style.min.css', 'style.css' ) );

	// A child theme's own style.css still loads, layered on top.
	if ( is_child_theme() ) {
		wp_enqueue_style( 'dx-child-style', get_stylesheet_uri(), array( 'dx-style' ), DX_VERSION );
	}

	wp_enqueue_script(
		'dx-design',
		DX_URI . '/assets/js/diromax.js',
		array(),
		dx_asset_version( 'assets/js/diromax.js', 'assets/js/diromax.js' ),
		array(
			'in_footer' => false,
			'strategy'  => 'defer',
		)
	);

	if ( dx_needs_lead_script() ) {
		wp_enqueue_script(
			'dx-forms',
			dx_asset_url( 'assets/js/forms.min.js', 'assets/js/forms.js' ),
			array( 'dx-design' ),
			dx_asset_version( 'assets/js/forms.min.js', 'assets/js/forms.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		/*
		 * Only endpoints and strings, no nonce here on purpose. Under a full-page
		 * cache (LiteSpeed, WP Rocket, Cloudflare) a printed nonce eventually goes
		 * stale, so the script pulls a fresh one from the REST route on first use.
		 */
		wp_add_inline_script(
			'dx-forms',
			'window.dxForms=' . wp_json_encode(
				array(
					'submit' => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
					'nonce'  => esc_url_raw( rest_url( 'diromax/v1/nonce' ) ),
					'error'  => __( 'משהו לא עבד. אפשר לנסות שוב או להתקשר אלינו.', 'diromax' ),
				)
			) . ';',
			'before'
		);
	}
}
add_action( 'wp_enqueue_scripts', 'dx_enqueue_assets' );

/**
 * Head extras of the design: theme colour and the icons made from the new
 * mark. A site icon set in the Customizer replaces the icons.
 *
 * @return void
 */
function dx_head_meta() {
	echo '<meta name="theme-color" content="#1d3a8f">' . "\n";

	if ( has_site_icon() ) {
		return;
	}

	printf( '<link rel="icon" href="%s" type="image/svg+xml">' . "\n", esc_url( dx_img( 'favicon.svg' ) ) );
	printf( '<link rel="icon" href="%s" sizes="32x32" type="image/png">' . "\n", esc_url( dx_img( 'favicon-32.png' ) ) );
	printf( '<link rel="apple-touch-icon" href="%s">' . "\n", esc_url( dx_img( 'apple-touch-icon-180.png' ) ) );
}
add_action( 'wp_head', 'dx_head_meta', 1 );

/**
 * Preload the two fonts that paint above the fold (docs/design-v4/build-notes.md §9), so the
 * first heading does not wait for the stylesheet to discover them. The landing
 * page paints its first screen in Ploni Round Medium, as its reference preloads.
 *
 * @return void
 */
function dx_preload_fonts() {
	$body  = dx_is_landing() ? 'ploni-round-medium-aaa.woff2' : 'ploni-round-regular-aaa.woff2';
	$fonts = array(
		'anomalia-bold-aaa.woff' => 'font/woff',
		$body                    => 'font/woff2',
	);

	foreach ( $fonts as $file => $type ) {
		// The commercial fonts are not in the public repository; a copy without them preloads nothing.
		if ( ! is_readable( DX_DIR . '/assets/fonts/' . $file ) ) {
			continue;
		}

		printf(
			'<link rel="preload" href="%1$s" as="font" type="%2$s" crossorigin>' . "\n",
			esc_url( DX_URI . '/assets/fonts/' . $file ),
			esc_attr( $type )
		);
	}
}
add_action( 'wp_head', 'dx_preload_fonts', 1 );

/**
 * Strip core output this theme does not use.
 *
 * Each removal is a real request or a real payload the visitor would otherwise
 * download for nothing.
 *
 * @return void
 */
function dx_dequeue_unused() {
	if ( is_admin() ) {
		return;
	}

	// Emoji: a script plus an inline stylesheet, for a feature modern browsers ship.
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
	wp_dequeue_style( 'wp-emoji-styles' );
	add_filter( 'emoji_svg_url', '__return_false' );

	// oEmbed discovery + the embed script: this site is not embedded elsewhere.
	remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
	remove_action( 'wp_head', 'wp_oembed_add_host_js' );
	wp_deregister_script( 'wp-embed' );

	// Header noise with no consumer here.
	remove_action( 'wp_head', 'wp_generator' );
	remove_action( 'wp_head', 'rsd_link' );
	remove_action( 'wp_head', 'wlwmanifest_link' );
	remove_action( 'wp_head', 'wp_shortlink_wp_head' );

	// Block CSS only where editor blocks are actually rendered.
	if ( ! dx_needs_block_styles() ) {
		wp_dequeue_style( 'wp-block-library' );
		wp_dequeue_style( 'wp-block-library-theme' );
		wp_dequeue_style( 'classic-theme-styles' );
	}

	/*
	 * Global styles is ~9KB of inline CSS derived from core defaults. This theme
	 * ships no theme.json and styles every element itself, so nothing on the
	 * page consumes those custom properties.
	 */
	wp_dequeue_style( 'global-styles' );
}
add_action( 'wp_enqueue_scripts', 'dx_dequeue_unused', 100 );

/**
 * Global styles are printed from their own hooks as well; drop those too.
 *
 * @return void
 */
function dx_drop_global_styles() {
	if ( is_admin() ) {
		return;
	}

	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_global_styles' );
	remove_action( 'wp_footer', 'wp_enqueue_global_styles', 1 );
}
add_action( 'wp', 'dx_drop_global_styles' );

/**
 * Load only the styles of the blocks a page actually renders, instead of the
 * whole block library, on the pages that do use editor content.
 */
add_filter( 'should_load_separate_core_block_assets', '__return_true' );

/**
 * The site is Hebrew and right-to-left whatever the site locale is set to
 * (the design's <html lang="he" dir="rtl">), so both are stated when the
 * locale did not supply them.
 *
 * Front end only: wp-admin renders through language_attributes() as well, and
 * flipping it there would put an English admin into RTL without the matching
 * admin stylesheet.
 *
 * @param string $output Attribute string from language_attributes().
 * @return string
 */
function dx_force_rtl_attributes( $output ) {
	if ( is_admin() ) {
		return $output;
	}

	if ( ! str_starts_with( get_locale(), 'he' ) ) {
		$output = (string) preg_replace( '/lang="[^"]*"/', 'lang="he"', $output );
	}

	if ( false === strpos( $output, 'dir=' ) ) {
		$output .= ' dir="rtl"';
	}

	return $output;
}
add_filter( 'language_attributes', 'dx_force_rtl_attributes' );

/**
 * Drop the s.w.org prefetch — nothing on the front end resolves that host.
 *
 * @param string[] $urls          Resource hint URLs.
 * @param string   $relation_type Hint type.
 * @return string[]
 */
function dx_clean_resource_hints( $urls, $relation_type ) {
	if ( 'dns-prefetch' === $relation_type ) {
		$urls = array_filter(
			$urls,
			static function ( $url ) {
				return false === strpos( (string) $url, 's.w.org' );
			}
		);
	}

	return $urls;
}
add_filter( 'wp_resource_hints', 'dx_clean_resource_hints', 10, 2 );

/**
 * Lead pages must never be served from a full-page cache with a stale form.
 *
 * The script refreshes its own nonce, so this only marks the response for cache
 * layers that honour the standard headers; it does not disable caching elsewhere.
 *
 * @return void
 */
function dx_cache_headers() {
	if ( is_singular() && dx_needs_lead_script() ) {
		// LiteSpeed / WP Rocket read this to keep the page cacheable but revalidated.
		header( 'Cache-Control: public, max-age=0, s-maxage=3600, must-revalidate', false );
	}
}
add_action( 'template_redirect', 'dx_cache_headers' );
