<?php
/**
 * Landing page check form: receives the lead (handoff-landing/docs/FORM.md §5).
 *
 * Same security model and storage as the site's forms (inc/leads.php): a
 * nonce fetched fresh over REST, a honeypot, Turnstile when configured, a
 * per-IP rate limit, every field checked against what the form offers, and
 * the lead stored as a private dx_lead post with its CRM record, then mailed
 * with retry. The landing page's leads carry all 14 fields of the form and
 * are marked with their form name in the leads list.
 *
 * @package Diromax
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The form name stored with every landing lead (leads list, e-mail). */
const DX_LANDING_FORM_NAME = 'דף נחיתה · בדיקת פוטנציאל';

/**
 * "סוג הנכס": value => label, exactly as in the form.
 *
 * @return array<string,string>
 */
function dx_landing_property_types() {
	return array(
		'apartment' => 'דירה בבניין',
		'roof'      => 'דירת גג',
		'garden'    => 'דירת גן',
		'house'     => 'בית פרטי',
		'other'     => 'אחר',
	);
}

/**
 * "מה צמוד לדירה?": value => label, exactly as in the form.
 *
 * @return array<string,string>
 */
function dx_landing_attachments() {
	return array(
		'balcony' => 'מרפסת',
		'roof'    => 'גג',
		'yard'    => 'חצר',
		'storage' => 'מחסן',
		'parking' => 'חניה',
	);
}

/**
 * "מה ידוע לכם על אפשרות ההרחבה?": the option texts, which are the values.
 *
 * @return string[]
 */
function dx_landing_option_answers() {
	return array(
		'לא יודעים. בשביל זה הבדיקה',
		'שכנים בבניין כבר הרחיבו',
		'יש היתר או תוכנית מאושרת',
		'אמרו לנו שאפשר, לא בדקנו',
	);
}

/**
 * "מתי אתם מתכננים למכור?": the option texts, which are the values.
 *
 * @return string[]
 */
function dx_landing_when_answers() {
	return array(
		'הדירה כבר מפורסמת למכירה',
		'בחודשים הקרובים',
		'בשנה הקרובה',
		'עוד לא החלטנו',
	);
}

/**
 * The form's fields in form order: key => label as printed in the form.
 *
 * @return array<string,string>
 */
function dx_landing_field_labels() {
	return array(
		'city'   => 'עיר',
		'street' => 'רחוב ומספר בית',
		'ptype'  => 'סוג הנכס',
		'floor'  => 'קומה',
		'floors' => 'מתוך (קומות)',
		'rooms'  => 'חדרים',
		'area'   => 'מ״ר (בערך)',
		'has'    => 'מה צמוד לדירה',
		'option' => 'מה ידוע על אפשרות ההרחבה',
		'name'   => 'שם מלא',
		'phone'  => 'טלפון',
		'email'  => 'מייל',
		'when'   => 'מתי מתכננים למכור',
		'notes'  => 'משהו שחשוב שנדע',
	);
}

/**
 * The consent checkbox's wording (standard 5.2.2). The lead's consent record
 * keeps this exact text, so it lives here and not in the template.
 *
 * @return string
 */
function dx_landing_consent_text() {
	return __( 'מאשרים לדירומקס להשתמש בפרטים לבדיקה וליצירת קשר בנוגע לנכס.', 'diromax' );
}

/**
 * What the visitor reads when a submission fails, by code, in the page's
 * plural address.
 *
 * @param string $code Error code.
 * @return string Message, or an empty string for an unknown code.
 */
function dx_landing_error_message( $code ) {
	$messages = array(
		'dx_nonce'    => __( 'פג תוקף הטופס. רעננו את העמוד ונסו שוב.', 'diromax' ),
		'dx_captcha'  => __( 'לא הצלחנו לאמת שהפנייה נשלחה מדפדפן. אפשר לנסות שוב, או להתקשר אלינו:', 'diromax' ),
		'dx_rate'     => __( 'נשלחו כבר כמה פניות מהמכשיר הזה. אפשר להתקשר אלינו:', 'diromax' ),
		'dx_required' => __( 'חסרים פרטים: עיר, רחוב, שם, טלפון ומייל.', 'diromax' ),
		'dx_phone'    => __( 'מספר הטלפון לא נראה תקין. אפשר לבדוק אותו שוב?', 'diromax' ),
		'dx_email'    => __( 'כתובת המייל לא נראית תקינה. אפשר לבדוק אותה שוב?', 'diromax' ),
		'dx_consent'  => __( 'צריך לסמן את תיבת האישור לפני השליחה.', 'diromax' ),
		'dx_store'    => __( 'לא הצלחנו לשמור את הפנייה. אפשר להתקשר אלינו:', 'diromax' ),
		'dx_failed'   => __( 'השליחה לא הצליחה. אפשר לנסות שוב, או להתקשר אלינו:', 'diromax' ),
	);

	return $messages[ $code ] ?? '';
}

/**
 * A failed landing submission.
 *
 * @param string $code   Error code, a key of dx_landing_error_message().
 * @param int    $status HTTP status for the fetch path.
 * @return WP_Error
 */
function dx_landing_error( $code, $status ) {
	return new WP_Error( $code, dx_landing_error_message( $code ), array( 'status' => $status ) );
}

/**
 * One text field from the submission, sanitised and cut to a length.
 *
 * @param string $key Field name.
 * @param int    $max Longest kept value, in characters.
 * @return string
 */
function dx_landing_text( $key, $max ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- dx_process_landing_lead() checked the nonce first.
	$value = isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? trim( sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) ) : '';

	return mb_substr( $value, 0, $max );
}

/**
 * The checked "has" boxes. The form names them all "has": the script sends
 * them as has[]; a plain POST without the script repeats the key, which PHP
 * collapses, so the raw body is read for them.
 *
 * @return string[] Allowed values only, in form order.
 */
function dx_landing_checked_attachments() {
	// dx_process_landing_lead() checked the nonce first; each value is matched against the allowlist below.
	$raw = isset( $_POST['has'] ) ? wp_unslash( $_POST['has'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

	if ( ! is_array( $raw ) ) {
		$raw  = array();
		$body = (string) file_get_contents( 'php://input' );

		foreach ( explode( '&', $body ) as $pair ) {
			$parts = explode( '=', $pair, 2 );
			if ( 2 === count( $parts ) && 'has' === urldecode( $parts[0] ) ) {
				$raw[] = urldecode( $parts[1] );
			}
		}
	}

	$picked = array_map( 'strval', array_filter( $raw, 'is_string' ) );

	return array_values( array_intersect( array_keys( dx_landing_attachments() ), $picked ) );
}

/**
 * Validate and store one landing submission.
 *
 * @return true|WP_Error True on success, WP_Error with a message for the visitor otherwise.
 */
function dx_process_landing_lead() {
	$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';

	if ( ! wp_verify_nonce( $nonce, 'dx_lead' ) ) {
		return dx_landing_error( 'dx_nonce', 400 );
	}

	// Honeypot: bots fill hidden fields, people do not. Answer as if it worked.
	if ( ! empty( $_POST['dx_hp'] ) ) {
		return true;
	}

	if ( dx_turnstile_enabled() && ! dx_turnstile_verify( isset( $_POST['cf-turnstile-response'] ) ? sanitize_text_field( wp_unslash( $_POST['cf-turnstile-response'] ) ) : '', 'dx_lead' ) ) {
		return dx_landing_error( 'dx_captcha', 400 );
	}

	if ( dx_lead_rate_exceeded() ) {
		return dx_landing_error( 'dx_rate', 429 );
	}

	$types = dx_landing_property_types();
	$has   = dx_landing_attachments();
	$ptype = dx_landing_text( 'ptype', 20 );

	$values = array(
		'city'   => dx_landing_text( 'city', 100 ),
		'street' => dx_landing_text( 'street', 150 ),
		'ptype'  => $types[ $ptype ] ?? '',
		'floor'  => dx_landing_text( 'floor', 10 ),
		'floors' => dx_landing_text( 'floors', 10 ),
		'rooms'  => dx_landing_text( 'rooms', 10 ),
		'area'   => dx_landing_text( 'area', 10 ),
		'has'    => implode( ', ', array_map( static fn( $key ) => $has[ $key ], dx_landing_checked_attachments() ) ),
		'option' => dx_lead_choice( $_POST['option'] ?? '', dx_landing_option_answers() ),
		'name'   => dx_landing_text( 'name', 80 ),
		'phone'  => dx_landing_text( 'phone', 30 ),
		'email'  => sanitize_email( dx_landing_text( 'email', 120 ) ),
		'when'   => dx_lead_choice( $_POST['when'] ?? '', dx_landing_when_answers() ),
		'notes'  => mb_substr( trim( sanitize_textarea_field( wp_unslash( is_string( $_POST['notes'] ?? null ) ? $_POST['notes'] : '' ) ) ), 0, 2000 ),
	);

	foreach ( array( 'city', 'street', 'name', 'phone', 'email' ) as $required ) {
		if ( '' === $values[ $required ] ) {
			return dx_landing_error( 'email' === $required && '' !== dx_landing_text( 'email', 120 ) ? 'dx_email' : 'dx_required', 422 );
		}
	}

	$digits = dx_phone_digits( $values['phone'], false );
	if ( strlen( $digits ) < 9 || strlen( $digits ) > 15 ) {
		return dx_landing_error( 'dx_phone', 422 );
	}

	if ( ! is_email( $values['email'] ) ) {
		return dx_landing_error( 'dx_email', 422 );
	}

	// Active consent: the box is unchecked until the visitor ticks it (standard 5.2.2).
	if ( '1' !== dx_landing_text( 'consent', 1 ) ) {
		return dx_landing_error( 'dx_consent', 422 );
	}

	$post_id = dx_store_landing_lead( $values );

	if ( is_wp_error( $post_id ) ) {
		return $post_id;
	}

	dx_lead_rate_bump();
	dx_lead_notify( $post_id );

	/** This action is documented in inc/leads.php. */
	do_action( 'dx_lead_stored', $post_id, $values );

	return true;
}

/**
 * Store a validated landing lead with its CRM record.
 *
 * Meta keys the site's leads already use keep their meaning (dx_name,
 * dx_phone, dx_address, dx_type, dx_message, dx_subject, dx_form, dx_source),
 * so the leads list, the export and the portal's "case from lead" read them as
 * before. The lead's text holds every field in form order, for the dashboard;
 * the consent record keeps the checkbox's wording.
 *
 * @param array<string,string> $values Field values in form order, already validated.
 * @return int|WP_Error Lead ID.
 */
function dx_store_landing_lead( array $values ) {
	$labels = dx_landing_field_labels();
	$lines  = array( __( 'טופס', 'diromax' ) . ': ' . DX_LANDING_FORM_NAME );

	foreach ( $values as $key => $value ) {
		if ( '' !== $value ) {
			$lines[] = $labels[ $key ] . ': ' . $value;
		}
	}

	$post_id = wp_insert_post(
		array(
			'post_type'    => 'dx_lead',
			'post_status'  => 'publish',
			'post_title'   => $values['name'] . ' — ' . $values['phone'],
			'post_content' => implode( "\n", $lines ),
		),
		true
	);

	if ( is_wp_error( $post_id ) ) {
		return dx_landing_error( 'dx_store', 500 );
	}

	// phpcs:disable WordPress.Security.NonceVerification.Missing -- dx_process_landing_lead() checked the nonce first.
	$meta = array(
		'name'    => $values['name'],
		'phone'   => $values['phone'],
		'email'   => $values['email'],
		'address' => $values['street'] . ', ' . $values['city'],
		'type'    => $values['ptype'],
		'message' => $values['notes'],
		'subject' => DX_LANDING_FORM_NAME,
		'form'    => DX_LANDING_FORM_NAME,
		'source'  => dx_lead_source( $_POST['dx_source'] ?? '' ),
		'ref'     => dx_landing_referrer( $_POST['dx_ref'] ?? '' ),
	);
	// phpcs:enable

	foreach ( $meta as $key => $value ) {
		if ( '' !== $value ) {
			update_post_meta( $post_id, 'dx_' . $key, $value );
		}
	}

	dx_lead_store_crm( $post_id, dx_lead_utm( $_POST['dx_utm'] ?? '' ), dx_landing_consent_text() ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- As above.

	return $post_id;
}

/**
 * The site that sent the visitor (host name only, never the full address),
 * or an empty string for this site, none or anything that is not a host.
 *
 * @param mixed $value Raw submitted value.
 * @return string
 */
function dx_landing_referrer( $value ) {
	$host = is_string( $value ) ? strtolower( trim( wp_unslash( $value ) ) ) : '';
	$home = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );

	if ( '' === $host || $host === $home || ! preg_match( '/^[a-z0-9](?:[a-z0-9.-]{0,251}[a-z0-9])?$/', $host ) ) {
		return '';
	}

	return $host;
}

/**
 * AJAX endpoint: landing-form.js sends the form here.
 *
 * @return void
 */
function dx_handle_landing_ajax() {
	$result = dx_process_landing_lead();

	if ( is_wp_error( $result ) ) {
		$data = $result->get_error_data();

		wp_send_json_error(
			array( 'message' => $result->get_error_message() ),
			isset( $data['status'] ) ? (int) $data['status'] : 400
		);
	}

	wp_send_json_success();
}
add_action( 'wp_ajax_dx_landing_lead', 'dx_handle_landing_ajax' );
add_action( 'wp_ajax_nopriv_dx_landing_lead', 'dx_handle_landing_ajax' );

/**
 * Plain POST (the script did not load): back to the landing page, which opens
 * its sheet on the thank-you panel or on step 3 with the error line.
 *
 * @return void
 */
function dx_handle_landing_post() {
	$result = dx_process_landing_lead();
	$back   = dx_lead_source( $_POST['dx_source'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- dx_process_landing_lead() checked the nonce; this only picks where to return.

	if ( '' === $back ) {
		$back = home_url( '/' );
	}

	$back = add_query_arg(
		array(
			'dx_lead' => is_wp_error( $result ) ? rawurlencode( (string) $result->get_error_code() ) : 'sent',
			'dx_form' => 'landing',
		),
		remove_query_arg( array( 'dx_lead', 'dx_form' ), $back )
	);

	wp_safe_redirect( $back . '#check' );
	exit;
}
add_action( 'admin_post_nopriv_dx_landing_lead', 'dx_handle_landing_post' );
add_action( 'admin_post_dx_landing_lead', 'dx_handle_landing_post' );
