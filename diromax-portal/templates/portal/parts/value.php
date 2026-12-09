<?php
/**
 * The property's value on the case overview (spec 38): now, the rise since
 * the first estimate, and a chart of every estimate shown to the client.
 *
 * @package Diromax\Portal
 *
 * @var array<string, mixed> $view The case page's view; its value is ValueService::for_client().
 */

declare( strict_types = 1 );

use Diromax\Portal\Portal\Icon;

defined( 'ABSPATH' ) || exit;

$dx_value  = (array) $view['value'];
$dx_points = (array) $dx_value['points'];
$dx_many   = count( $dx_points ) > 1;
$dx_last   = end( $dx_points );
// The line, in a 1000 by 1000 box. Time runs left to right in every language, as in a price chart.
$dx_line = implode(
	' L ',
	array_map(
		static fn( array $point ): string => round( (float) $point['x'] * 1000, 1 ) . ' ' . round( ( 1 - (float) $point['y'] ) * 1000, 1 ),
		$dx_points
	)
);
?>
<section class="dxp-value" aria-labelledby="dxp-value-title">
	<h2 class="dxp-sec" id="dxp-value-title"><?php esc_html_e( 'שווי הנכס', 'diromax-portal' ); ?></h2>
	<div class="dxp-value__card">
		<div class="dxp-value__head">
			<p class="dxp-value__now">
				<span class="dxp-value__k"><?php echo esc_html( $dx_many ? __( 'שווי מוערך היום', 'diromax-portal' ) : __( 'שווי מוערך', 'diromax-portal' ) ); ?></span>
				<strong class="dxp-value__v dxp-num"><?php echo esc_html( (string) $dx_value['now'] ); ?></strong>
			</p>
			<?php if ( $dx_many && $dx_value['grew'] ) : ?>
				<p class="dxp-value__up">
					<?php echo Icon::svg( 'rise', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?>
					<span>
						<?php
						echo wp_kses(
							sprintf(
								/* translators: 1: amount, 2: percent, 3: date of the first estimate. */
								__( 'עלה ב-%1$s (%2$s) מאז %3$s', 'diromax-portal' ),
								'<span class="dxp-num">' . esc_html( (string) $dx_value['change'] ) . '</span>',
								'<span class="dxp-num">' . esc_html( (string) $dx_value['percent'] ) . '%</span>',
								'<span class="dxp-num">' . esc_html( (string) $dx_value['first_date'] ) . '</span>'
							),
							array( 'span' => array( 'class' => true ) )
						);
						?>
					</span>
				</p>
			<?php else : ?>
				<p class="dxp-value__when">
					<?php
					/* translators: %s: date. */
					echo esc_html( sprintf( __( 'לפי הערכה מ-%s', 'diromax-portal' ), (string) $dx_value['now_date'] ) );
					?>
				</p>
			<?php endif; ?>
		</div>

		<?php if ( $dx_many ) : ?>
			<figure class="dxp-vchart">
				<div class="dxp-vchart__plot">
					<?php foreach ( (array) $dx_value['ticks'] as $dx_tick ) : ?>
						<span class="dxp-vchart__grid" style="<?php echo esc_attr( 'inset-block-end:' . round( (float) $dx_tick['y'] * 100, 2 ) . '%' ); ?>" aria-hidden="true"><i class="dxp-num"><?php echo esc_html( (string) $dx_tick['label'] ); ?></i></span>
					<?php endforeach; ?>
					<svg class="dxp-vchart__svg" viewBox="0 0 1000 1000" preserveAspectRatio="none" aria-hidden="true" focusable="false">
						<path class="dxp-vchart__area" d="<?php echo esc_attr( 'M ' . $dx_line . ' L ' . round( (float) $dx_last['x'] * 1000, 1 ) . ' 1000 L ' . round( (float) $dx_points[0]['x'] * 1000, 1 ) . ' 1000 Z' ); ?>"/>
						<path class="dxp-vchart__line" d="<?php echo esc_attr( 'M ' . $dx_line ); ?>" vector-effect="non-scaling-stroke"/>
					</svg>
					<span class="dxp-vchart__end dxp-num" style="<?php echo esc_attr( 'inset-block-end:' . round( (float) $dx_last['y'] * 100, 2 ) . '%' ); ?>" aria-hidden="true"><?php echo esc_html( (string) $dx_last['amount'] ); ?></span>
					<?php foreach ( $dx_points as $dx_index => $dx_point ) : ?>
						<?php
						$dx_where = 0 === $dx_index ? ' dxp-vchart__pt--first' : ( count( $dx_points ) - 1 === $dx_index ? ' dxp-vchart__pt--last' : '' );
						$dx_about = (string) $dx_point['date'] . ': ' . (string) $dx_point['amount'] . ( '' !== $dx_point['source'] ? ', ' . (string) $dx_point['source'] : '' );
						?>
						<span class="<?php echo esc_attr( 'dxp-vchart__pt' . $dx_where ); ?>" style="<?php echo esc_attr( 'inset-inline-start:' . round( (float) $dx_point['x'] * 100, 2 ) . '%;inset-block-end:' . round( (float) $dx_point['y'] * 100, 2 ) . '%' ); ?>" tabindex="0" role="img" aria-label="<?php echo esc_attr( $dx_about ); ?>">
							<i class="dxp-vchart__dot"></i>
							<span class="dxp-vchart__tip" aria-hidden="true">
								<strong class="dxp-num"><?php echo esc_html( (string) $dx_point['amount'] ); ?></strong>
								<span class="dxp-num"><?php echo esc_html( (string) $dx_point['date'] ); ?></span>
								<?php if ( '' !== $dx_point['source'] ) : ?>
									<span><?php echo esc_html( (string) $dx_point['source'] ); ?></span>
								<?php endif; ?>
							</span>
						</span>
					<?php endforeach; ?>
				</div>
				<figcaption class="dxp-vchart__x">
					<span class="dxp-num"><?php echo esc_html( (string) $dx_value['first_date'] ); ?></span>
					<span class="dxp-num"><?php echo esc_html( (string) $dx_value['now_date'] ); ?></span>
				</figcaption>
			</figure>

			<details class="dxp-fold dxp-value__all">
				<summary><?php esc_html_e( 'כל ההערכות', 'diromax-portal' ); ?></summary>
				<table class="dxp-value__table">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'תאריך', 'diromax-portal' ); ?></th>
							<th scope="col"><?php esc_html_e( 'שווי', 'diromax-portal' ); ?></th>
							<th scope="col"><?php esc_html_e( 'לפי', 'diromax-portal' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( array_reverse( $dx_points ) as $dx_point ) : ?>
							<tr>
								<td><time class="dxp-num" datetime="<?php echo esc_attr( (string) $dx_point['iso'] ); ?>"><?php echo esc_html( (string) $dx_point['date'] ); ?></time></td>
								<td><span class="dxp-num"><?php echo esc_html( (string) $dx_point['amount'] ); ?></span></td>
								<td><?php echo esc_html( trim( (string) $dx_point['source'] . ( '' !== $dx_point['note'] ? ' · ' . (string) $dx_point['note'] : '' ), ' ·' ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</details>
		<?php endif; ?>
	</div>
</section>
