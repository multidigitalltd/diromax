<?php
/**
 * Opening block of the pages the design did not draw (docs/design-v4/build-notes.md §11):
 * the same section as the broker page, with the dots, the h1 and an
 * optional lead line.
 *
 * Expects $args['title'] and, optionally, $args['lead'] and $args['meta'].
 *
 * @package Diromax
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
		<section class="sec" style="padding-top:clamp(48px,6.4vw,104px);padding-bottom:clamp(20px,2.6vw,40px)">
			<div class="dots" aria-hidden="true"></div>
			<div class="wrap">
				<?php if ( ! empty( $args['meta'] ) ) : ?>
					<p class="dx-meta" style="margin-bottom:16px"><?php echo esc_html( (string) $args['meta'] ); ?></p>
				<?php endif; ?>
				<h1 class="h1 rv" style="max-width:18ch<?php echo empty( $args['lead'] ) ? '' : ';margin-bottom:clamp(22px,3vw,36px)'; ?>">
					<?php echo esc_html( (string) ( $args['title'] ?? '' ) ); ?>
				</h1>
				<?php if ( ! empty( $args['lead'] ) ) : ?>
					<p class="lead rv d1" style="max-width:50ch"><?php echo esc_html( (string) $args['lead'] ); ?></p>
				<?php endif; ?>
			</div>
		</section>
