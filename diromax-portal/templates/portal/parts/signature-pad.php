<?php
/**
 * Portal part: the signature fields — full name and a drawing pad. A
 * signature is drawn: a typed name no longer signs (release 1.17.1). The
 * pad needs JavaScript; without it, or for someone who cannot draw, the
 * part says to contact the office, which arranges another way to sign.
 * A freehand signature is path-dependent input, the exception of WCAG
 * 2.1.1 and 2.5.7.
 *
 * @package Diromax\Portal
 *
 * @var array{id:string, name_field:string, image_field:string, name:string, errors:array<string, string>, required?:bool} $pad
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

$dxp_pad_errors = $pad['errors'];
$dxp_pad_error  = static function ( string $field, string $id, string $text ) use ( $dxp_pad_errors ): void {
	if ( isset( $dxp_pad_errors[ $field ] ) ) {
		printf( '<p class="dxp-field__err" id="%1$s">%2$s</p>', esc_attr( $id ), esc_html( $text ) );
	}
};
?>
<p class="dxp-field">
	<label for="<?php echo esc_attr( $pad['id'] . '-name' ); ?>"><?php esc_html_e( 'שם מלא', 'diromax-portal' ); ?></label>
	<input type="text" id="<?php echo esc_attr( $pad['id'] . '-name' ); ?>" name="<?php echo esc_attr( $pad['name_field'] ); ?>" value="<?php echo esc_attr( $pad['name'] ); ?>" maxlength="100"<?php echo false === ( $pad['required'] ?? true ) ? '' : ' required'; ?> autocomplete="name"<?php echo isset( $dxp_pad_errors['name'] ) ? ' aria-invalid="true" aria-describedby="' . esc_attr( $pad['id'] . '-name-err' ) . '"' : ''; ?>>
	<?php $dxp_pad_error( 'name', $pad['id'] . '-name-err', __( 'צריך שם מלא, לפחות שני תווים.', 'diromax-portal' ) ); ?>
</p>
<div class="dxp-pad" data-dxp-pad hidden>
	<p class="dxp-pad__label" id="<?php echo esc_attr( $pad['id'] . '-pad' ); ?>"><?php esc_html_e( 'החתימה: מציירים באצבע או בעכבר בתוך המסגרת', 'diromax-portal' ); ?></p>
	<canvas class="dxp-pad__canvas" width="600" height="200" aria-labelledby="<?php echo esc_attr( $pad['id'] . '-pad' ); ?>" aria-describedby="<?php echo esc_attr( $pad['id'] . '-pad-help' . ( isset( $dxp_pad_errors['image'] ) ? ' ' . $pad['id'] . '-image-err' : '' ) ); ?>"></canvas>
	<input type="hidden" name="<?php echo esc_attr( $pad['image_field'] ); ?>" value="" data-dxp-pad-value>
	<p class="dxp-pad__tools"><button type="button" class="dxp-btn dxp-btn--line" data-dxp-pad-clear><?php esc_html_e( 'ניקוי החתימה', 'diromax-portal' ); ?></button></p>
</div>
<?php $dxp_pad_error( 'image', $pad['id'] . '-image-err', __( 'צריך לצייר חתימה בתוך המסגרת.', 'diromax-portal' ) ); ?>
<noscript><p class="dxp-field__err"><?php esc_html_e( 'כדי לחתום צריך דפדפן שמפעיל JavaScript.', 'diromax-portal' ); ?></p></noscript>
<p class="dxp-pad__help" id="<?php echo esc_attr( $pad['id'] . '-pad-help' ); ?>"><?php esc_html_e( 'אין אפשרות לצייר? פנו למנהל הפרויקט, ונסדר את החתימה בדרך אחרת.', 'diromax-portal' ); ?></p>
