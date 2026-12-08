<?php
/**
 * Template Name: דירומקס — הצהרת נגישות
 *
 * The statement text lives in inc/accessibility.php; contact details are
 * read from the Customizer at render time, so the page never quotes a number
 * the office no longer uses.
 *
 * @package Diromax
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$dx_a11y_name  = dx_opt( 'a11y_name', '' );
$dx_a11y_phone = dx_opt( 'a11y_phone', '' );
$dx_a11y_mail  = dx_opt( 'a11y_email', '' );
$dx_updated_at = strtotime( dx_opt( 'a11y_updated', '' ) );
$dx_updated    = false === $dx_updated_at ? false : wp_date( get_option( 'date_format' ), $dx_updated_at );

if ( '' === $dx_a11y_phone ) {
	$dx_a11y_phone = dx_phone();
}
if ( ! is_email( $dx_a11y_mail ) ) {
	$dx_a11y_mail = dx_email();
}

get_header();

while ( have_posts() ) :
	the_post();
	get_template_part( 'template-parts/page-head', null, array( 'title' => get_the_title() ) );
	?>
		<section class="sec" style="padding-top:0">
			<div class="wrap">
				<div class="dx-text">
					<?php foreach ( dx_a11y_statement() as $dx_block ) : ?>
						<h2><?php echo esc_html( $dx_block['h'] ); ?></h2>

						<?php foreach ( $dx_block['p'] ?? array() as $dx_paragraph ) : ?>
							<p><?php echo esc_html( $dx_paragraph ); ?></p>
						<?php endforeach; ?>

						<?php if ( ! empty( $dx_block['l'] ) ) : ?>
							<ul>
								<?php foreach ( $dx_block['l'] as $dx_line ) : ?>
									<li><?php echo esc_html( $dx_line ); ?></li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					<?php endforeach; ?>

					<h2><?php esc_html_e( 'פניות בנושא נגישות', 'diromax' ); ?></h2>
					<p><?php esc_html_e( 'נתקלת בבעיית נגישות באתר? נשמח לשמוע, ונטפל בה. אפשר לפנות אלינו בכל אחת מהדרכים הבאות:', 'diromax' ); ?></p>

					<dl>
						<?php if ( '' !== $dx_a11y_name ) : ?>
							<dt><?php esc_html_e( 'רכז/ת נגישות', 'diromax' ); ?></dt>
							<dd><?php echo esc_html( $dx_a11y_name ); ?></dd>
						<?php endif; ?>
						<dt><?php esc_html_e( 'טלפון', 'diromax' ); ?></dt>
						<dd><a href="<?php echo esc_url( 'tel:' . dx_phone_digits( $dx_a11y_phone ) ); ?>"><?php echo esc_html( $dx_a11y_phone ); ?></a></dd>
						<dt><?php esc_html_e( 'דוא״ל', 'diromax' ); ?></dt>
						<dd><a href="<?php echo esc_url( 'mailto:' . $dx_a11y_mail ); ?>"><?php echo esc_html( $dx_a11y_mail ); ?></a></dd>
					</dl>

					<p><?php esc_html_e( 'נשתדל להשיב לכל פנייה בהקדם ולתקן את הליקוי במהירות האפשרית.', 'diromax' ); ?></p>

					<?php if ( is_string( $dx_updated ) ) : ?>
						<p class="dx-meta">
							<?php
							printf(
								/* translators: %s: statement update date. */
								esc_html__( 'תאריך עדכון ההצהרה: %s', 'diromax' ),
								esc_html( $dx_updated )
							);
							?>
						</p>
					<?php endif; ?>

					<?php
					// Anything the client writes into the page itself is appended here.
					the_content();
					?>
				</div>
			</div>
		</section>
	<?php
endwhile;

get_footer();
