<?php
/**
 * Footer duties: the first-visit privacy notice, the mandatory legal links
 * and the Multi Digital credit (Multi Digital standard 15.4–15.6).
 *
 * The notice is the same static HTML for every visitor, hidden until the
 * script decides to show it, so it is safe under a full-page cache and
 * causes no layout shift (fixed position, shown after load).
 *
 * @package Diromax
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Version of the privacy policy: the policy page's last change.
 *
 * A new version shows the notice again to everyone (standard 15.5.2).
 *
 * @return string
 */
function dx_privacy_version() {
	$page_id = (int) get_option( 'wp_page_for_privacy_policy' );
	$page    = $page_id ? get_post( $page_id ) : null;

	return $page instanceof WP_Post && 'publish' === $page->post_status ? (string) mysql2date( 'Y-m-d-His', $page->post_modified_gmt, false ) : '1';
}

/**
 * Terms of use page URL, if one was chosen.
 *
 * @return string
 */
function dx_terms_url() {
	$page_id = (int) get_theme_mod( 'dx_terms_page', 0 );

	return $page_id && 'publish' === get_post_status( $page_id ) ? (string) get_permalink( $page_id ) : '';
}

/**
 * Footer legal links: privacy policy, terms, accessibility statement
 * (standard 15.6.1), then any links of the "footer" menu not already there.
 *
 * @return array<int, array{url:string, label:string}>
 */
function dx_legal_links() {
	$links = array();

	foreach (
		array(
			array( get_privacy_policy_url(), __( 'מדיניות פרטיות', 'diromax' ) ),
			array( dx_terms_url(), __( 'תנאי שימוש', 'diromax' ) ),
			array( (string) dx_a11y_url(), __( 'הצהרת נגישות', 'diromax' ) ),
		) as $link
	) {
		if ( '' !== $link[0] ) {
			$links[] = array(
				'url'   => $link[0],
				'label' => $link[1],
			);
		}
	}

	$known = array_map( static fn( $link ) => untrailingslashit( $link['url'] ), $links );

	$locations = get_nav_menu_locations();
	$menu_id   = empty( $locations['footer'] ) ? 0 : (int) $locations['footer'];
	$items     = $menu_id ? wp_get_nav_menu_items( $menu_id, array( 'update_post_term_cache' => false ) ) : array();

	foreach ( (array) $items as $item ) {
		$url = (string) $item->url;

		if ( '' !== $url && ! in_array( untrailingslashit( $url ), $known, true ) ) {
			$links[] = array(
				'url'   => $url,
				'label' => (string) $item->title,
			);
		}
	}

	return $links;
}

/**
 * Show the Multi Digital credit? On by default; an administrator can turn
 * it off only where agreed with the client (standard 15.4.3).
 *
 * @return bool
 */
function dx_show_credit() {
	return (bool) get_theme_mod( 'dx_credit', true );
}

/**
 * The footer's bottom line, after the design's two notes: the legal links,
 * the button that reopens the privacy notice, and the Multi Digital credit.
 * The design has no place for them (OPEN-ITEMS #13), so they sit on a line of
 * their own in the same small type.
 *
 * @return void
 */
function dx_footer_legal() {
	$links = dx_legal_links();

	echo '<span class="dx-legal">';
	echo '<span class="dx-legal__links">';

	foreach ( $links as $link ) {
		printf( '<a href="%1$s">%2$s</a>', esc_url( $link['url'] ), esc_html( $link['label'] ) );
	}

	printf( '<button type="button" data-dx-privacy-open hidden>%s</button>', esc_html__( 'הגדרות פרטיות', 'diromax' ) );
	echo '</span>';

	if ( dx_show_credit() ) {
		printf(
			'<a class="dx-legal__credit" href="https://m-d.co.il" target="_blank" rel="noopener">%1$s<span class="dx-sr-only"> %2$s</span></a>',
			esc_html__( 'עיצוב ופיתוח: Multi Digital', 'diromax' ),
			esc_html__( '(נפתח בחלון חדש)', 'diromax' )
		);
	}

	echo '</span>';
}

/**
 * The site script (privacy notice, focus in the mobile menu), small and
 * deferred, on every front-end page.
 *
 * @return void
 */
function dx_privacy_script() {
	wp_enqueue_script(
		'dx-site',
		dx_asset_url( 'assets/js/site.min.js', 'assets/js/site.js' ),
		array(),
		dx_asset_version( 'assets/js/site.min.js', 'assets/js/site.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'dx_privacy_script' );

/**
 * Warn the site owner when there is no privacy policy page to link to.
 *
 * @return void
 */
function dx_privacy_admin_notice() {
	if ( ! current_user_can( 'manage_options' ) || '' !== get_privacy_policy_url() ) {
		return;
	}

	printf(
		'<div class="notice notice-warning"><p>%1$s <a href="%2$s">%3$s</a></p></div>',
		esc_html__( 'לאתר אין עמוד מדיניות פרטיות פעיל, והודעת הפרטיות לא יכולה לקשר אליו (תקן Multi Digital 15.5).', 'diromax' ),
		esc_url( admin_url( 'options-privacy.php' ) ),
		esc_html__( 'לבחירת העמוד', 'diromax' )
	);
}
add_action( 'admin_notices', 'dx_privacy_admin_notice' );
