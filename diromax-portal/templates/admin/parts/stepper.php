<?php
/**
 * Admin part: the case's stages, as the client sees them. Up to seven sit
 * in one row; more are split into even rows.
 *
 * @package Diromax\Portal
 *
 * @var array<int, array{number:string, name:string, status:string, label:string, when:string, current:bool, due:string, late:bool}> $stages
 * @var string                                                                                                                  $stages_url
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

$dxa_count = max( 1, count( $stages ) );
$dxa_cols  = (int) ceil( $dxa_count / (int) ceil( $dxa_count / 7 ) );
?>
<div class="dxa-steps-wrap">
	<ol class="dxa-steps" style="--dxa-cols:<?php echo esc_attr( (string) $dxa_cols ); ?>" aria-label="<?php esc_attr_e( 'שלבי התיק', 'diromax-portal' ); ?>">
		<?php foreach ( $stages as $dxa_stage ) : ?>
			<li class="dxa-step dxa-step--<?php echo esc_attr( $dxa_stage['status'] ); ?><?php echo $dxa_stage['late'] ? ' is-late' : ''; ?>"<?php echo $dxa_stage['current'] ? ' aria-current="step"' : ''; ?>>
				<span class="dxa-step__n"><?php echo esc_html( $dxa_stage['number'] ); ?><?php echo 'done' === $dxa_stage['status'] ? ' <span aria-hidden="true">✓</span>' : ''; ?></span>
				<span class="dxa-step__t"><?php echo esc_html( $dxa_stage['name'] ); ?></span>
				<span class="dxa-step__s"><?php echo esc_html( $dxa_stage['label'] ); ?></span>
				<?php if ( '' !== $dxa_stage['when'] ) : ?>
					<span class="dxa-step__d"><?php echo esc_html( $dxa_stage['when'] ); ?></span>
				<?php endif; ?>
				<?php if ( $dxa_stage['late'] ) : ?>
					<span class="dxa-late">
						<?php
						/* translators: %s: due date. */
						echo esc_html( sprintf( __( 'עבר את היעד (%s)', 'diromax-portal' ), $dxa_stage['due'] ) );
						?>
					</span>
				<?php elseif ( '' !== $dxa_stage['due'] ) : ?>
					<span class="dxa-step__d">
						<?php
						/* translators: %s: due date. */
						echo esc_html( sprintf( __( 'יעד %s', 'diromax-portal' ), $dxa_stage['due'] ) );
						?>
					</span>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ol>
	<a class="dxa-steps__edit" href="<?php echo esc_url( $stages_url ); ?>"><?php esc_html_e( 'עדכון שלבים', 'diromax-portal' ); ?></a>
</div>
