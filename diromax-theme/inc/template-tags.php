<?php
/**
 * Template tags: the small pieces of markup the templates print in more than
 * one place (menu links, images, form plumbing, the WhatsApp glyph).
 *
 * @package Diromax
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * URL of an image that ships with the theme.
 *
 * @param string $file Path inside assets/img.
 * @return string
 */
function dx_img( $file ) {
	return DX_URI . '/assets/img/' . ltrim( $file, '/' );
}

/*
 * Navigation. The menu is fixed in code, five links in the design's order
 * (docs/design-v4/build-notes.md §6). "מאמרים" joins once an article is published.
 */

/**
 * Header labels of the five views, in menu order.
 *
 * @return array<string,string>
 */
function dx_nav_items() {
	return array(
		'improve'  => dx_content( 'general.nav_improve' ),
		'broker'   => dx_content( 'general.nav_broker' ),
		'faq'      => dx_content( 'general.nav_faq' ),
		'articles' => dx_content( 'general.nav_articles' ),
		'contact'  => dx_content( 'general.nav_contact' ),
	);
}

/**
 * Links of a menu.
 *
 * 'primary' is the header and the mobile menu; 'site' is the footer's "האתר"
 * list, where the first link reads "ניהול השבחת נכסים" as in the design.
 *
 * @param string $location 'primary' or 'site'.
 * @return array<int, array{url:string, label:string, current:bool, view:string}>
 */
function dx_nav_links( $location = 'primary' ) {
	$links   = array();
	$current = dx_current_view();
	$items   = dx_nav_items();

	if ( 'site' === $location ) {
		$items['improve'] = dx_content( 'general.nav_site_improve' );
	}

	foreach ( $items as $view => $label ) {
		if ( 'articles' === $view && ! dx_has_articles() ) {
			continue;
		}

		$links[] = array(
			'url'     => dx_view_url( $view ),
			'label'   => $label,
			'current' => 'primary' === $location && $view === $current,
			'view'    => $view,
		);
	}

	/**
	 * Filters the header links. The client-portal plugin adds its "אזור אישי"
	 * link here; a link without a 'view' key prints like any other. Whatever
	 * a filter returns is normalised below, so each entry is a plain array.
	 *
	 * @param array<int, array<string, mixed>> $links    Links: url, label, current, view.
	 * @param string                           $location Menu location.
	 */
	$links = (array) apply_filters( 'dx_nav_links', $links, $location );

	return array_values(
		array_map(
			static function ( $link ) {
				return array(
					'url'     => (string) ( $link['url'] ?? '' ),
					'label'   => (string) ( $link['label'] ?? '' ),
					'current' => ! empty( $link['current'] ),
					'view'    => (string) ( $link['view'] ?? '' ),
				);
			},
			array_filter( $links, 'is_array' )
		)
	);
}

/**
 * The desktop header links, as in the design: the first link ("השבחת נכסים")
 * is always bold, and the current one carries aria-current and its underline.
 *
 * @return void
 */
function dx_header_nav_links() {
	foreach ( dx_nav_links( 'primary' ) as $link ) {
		printf(
			"\t\t\t\t<a href=\"%1\$s\" class=\"nav-b\"%2\$s%3\$s>\n\t\t\t\t\t%4\$s\n\t\t\t\t\t%5\$s\n\t\t\t\t</a>\n",
			esc_url( $link['url'] ),
			'improve' === $link['view'] ? ' style="font-weight:700;color:var(--hi)"' : '',
			$link['current'] ? ' aria-current="page"' : '',
			esc_html( $link['label'] ),
			$link['current'] ? '<span class="nav-on"></span>' : ''
		);
	}
}

/**
 * The mobile menu links.
 *
 * @return void
 */
function dx_mobile_nav_links() {
	foreach ( dx_nav_links( 'primary' ) as $link ) {
		printf(
			"\t\t\t\t\t<a href=\"%1\$s\" class=\"mn-l\"%2\$s>%3\$s<span>%4\$s</span></a>\n",
			esc_url( $link['url'] ),
			$link['current'] ? ' aria-current="page"' : '',
			$link['current'] ? '<i class="mn-on"></i>' : '',
			esc_html( $link['label'] )
		);
	}
}

/**
 * The footer's "האתר" links.
 *
 * @return void
 */
function dx_footer_nav_links() {
	foreach ( dx_nav_links( 'site' ) as $link ) {
		printf(
			"\t\t\t\t\t<a href=\"%1\$s\" class=\"flink\">%2\$s</a>\n",
			esc_url( $link['url'] ),
			esc_html( $link['label'] )
		);
	}
}

/**
 * WhatsApp's own glyph (docs/design-v4/build-notes.md §6: the live site uses the official
 * icon, same size and place as the design's chat bubble).
 *
 * @return void
 */
function dx_wa_icon() {
	echo '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413Z"></path></svg>';
}

/*
 * Forms. Both forms post to admin-post.php, so they work without JavaScript;
 * assets/js/forms.js sends them with fetch instead and swaps in the thank-you
 * panel through window.Diromax.formDone().
 */

/**
 * Outcome of a no-JavaScript submission, from the redirect back.
 *
 * @return array{form:string, code:string}
 */
function dx_form_result() {
	// Read-only display flags from a redirect this site issued; nothing is changed here.
	$code = isset( $_GET['dx_lead'] ) ? sanitize_key( wp_unslash( $_GET['dx_lead'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$form = isset( $_GET['dx_form'] ) ? sanitize_key( wp_unslash( $_GET['dx_form'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	return array(
		'form' => in_array( $form, dx_lead_forms(), true ) ? $form : '',
		'code' => $code,
	);
}

/**
 * Print " hidden" on the part that should not show: the form after it was
 * sent, the thank-you panel before.
 *
 * @param string $kind 'lead' or 'contact'.
 * @param string $part 'form' or 'success'.
 * @return void
 */
function dx_form_state_attr( $kind, $part ) {
	$result = dx_form_result();
	$sent   = $kind === $result['form'] && 'sent' === $result['code'];

	if ( ( 'form' === $part ) === $sent ) {
		echo ' hidden';
	}

	if ( 'success' === $part ) {
		echo ' aria-live="polite"';
	}
}

/**
 * Hidden fields: the handler, a nonce, the page and campaign the lead came
 * from, and a honeypot that people never see.
 *
 * @param string $kind 'lead' or 'contact'.
 * @return void
 */
function dx_form_hidden( $kind ) {
	echo '<input type="hidden" name="action" value="dx_lead">';
	echo '<input type="hidden" name="dx_form" value="' . esc_attr( $kind ) . '">';
	echo '<input type="hidden" name="dx_source" value="' . esc_url( dx_current_url() ) . '">';
	echo '<input type="hidden" name="dx_utm" value="" data-dx-utm>';
	wp_nonce_field( 'dx_lead', 'nonce', false );
	echo '<span class="dx-hp" aria-hidden="true"><label>' . esc_html__( 'לא למילוי', 'diromax' ) . ' <input type="text" name="dx_hp" value="" tabindex="-1" autocomplete="off"></label></span>';
}

/**
 * Just above the submit button: the Turnstile check (when configured) and the
 * error line, a small text line with role="alert" (docs/design-v4/build-notes.md §7).
 *
 * @param string $kind 'lead' or 'contact'.
 * @return void
 */
function dx_form_footer( $kind ) {
	if ( dx_turnstile_enabled() ) {
		printf(
			'<div class="cf-turnstile dx-ts" data-sitekey="%1$s" data-action="dx_lead" data-language="he" data-appearance="interaction-only" data-refresh-expired="auto"></div>',
			esc_attr( dx_turnstile_site_key() )
		);
	}

	$result  = dx_form_result();
	$message = $kind === $result['form'] ? dx_lead_error_message( $result['code'] ) : '';

	printf(
		'<p class="dx-form-err" role="alert" data-dx-form-error%1$s>%2$s</p>',
		'' === $message ? ' hidden' : '',
		esc_html( $message )
	);
}
