<?php
/**
 * Portal part "כספים" (spec 30.3): the next payments, the payments made with
 * their receipts, and the budget by section, folded.
 *
 * @package Diromax\Portal
 *
 * @var array<string, mixed> $view
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

$done = array_values( array_filter( $view['entries'], static fn( array $row ): bool => 'done' === $row['group'] ) );
?>
<section class="dxp-panel" aria-labelledby="dxp-fin-title">
	<h2 id="dxp-fin-title" class="dxp-sr"><?php esc_html_e( 'כספים', 'diromax-portal' ); ?></h2>

	<?php if ( array() !== $view['next'] ) : ?>
		<h2 id="dxp-next-title" class="dxp-money__h"><?php esc_html_e( 'תשלומים הבאים', 'diromax-portal' ); ?></h2>
		<ul class="dxp-due" aria-labelledby="dxp-next-title">
			<?php foreach ( $view['next'] as $item ) : ?>
				<li class="dxp-due__item">
					<span class="dxp-due__what">
						<b><?php echo esc_html( $item['title'] ); ?></b>
						<?php if ( '' !== $item['sub'] ) : ?>
							<small><?php echo esc_html( $item['sub'] ); ?></small>
						<?php endif; ?>
					</span>
					<span class="dxp-due__when<?php echo $item['overdue'] ? ' dxp-due__when--late' : ''; ?>">
						<?php
						/* translators: %s: due date. */
						echo esc_html( $item['overdue'] ? sprintf( __( 'באיחור · %s', 'diromax-portal' ), $item['when'] ) : $item['when'] );
						?>
					</span>
					<span class="dxp-chip dxp-chip--<?php echo esc_attr( $item['tone'] ); ?>"><?php echo esc_html( $item['chip'] ); ?></span>
					<span class="dxp-num dxp-due__amt"><?php echo esc_html( $item['amount'] ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>

	<div class="dxp-money__bar">
		<h2 id="dxp-done-title" class="dxp-money__h"><?php esc_html_e( 'תשלומים שבוצעו', 'diromax-portal' ); ?></h2>
		<?php if ( array() !== $done ) : ?>
			<p class="dxp-money__links">
				<a href="<?php echo esc_url( (string) $view['report'] ); ?>"><?php esc_html_e( 'דוח מלא להדפסה', 'diromax-portal' ); ?></a>
				<a href="<?php echo esc_url( (string) $view['export'] ); ?>" download><?php esc_html_e( 'הורדה ל-Excel', 'diromax-portal' ); ?></a>
			</p>
		<?php endif; ?>
	</div>
	<?php if ( array() === $done ) : ?>
		<p class="dxp-note"><?php esc_html_e( 'עדיין לא נרשמו תשלומים.', 'diromax-portal' ); ?></p>
	<?php else : ?>
		<ul class="dxp-paid" aria-labelledby="dxp-done-title">
			<?php foreach ( $done as $row ) : ?>
				<li class="dxp-paid__item<?php echo $row['voided'] ? ' dxp-void' : ''; ?><?php echo $row['positive'] ? ' dxp-paid__item--in' : ''; ?>">
					<span class="dxp-num dxp-paid__date"><?php echo esc_html( (string) $row['date'] ); ?></span>
					<span class="dxp-desc">
						<b><?php echo esc_html( (string) $row['description'] ); ?></b>
						<small><?php echo esc_html( implode( ' · ', array_filter( array( (string) $row['sub'], '—' === $row['category'] ? '' : (string) $row['category'] ) ) ) ); ?></small>
						<?php if ( $row['voided'] ) : ?>
							<small class="dxp-void__why">
								<?php
								/* translators: %s: reason. */
								echo esc_html( sprintf( __( 'בוטל: %s', 'diromax-portal' ), $row['void_reason'] ) );
								?>
							</small>
						<?php endif; ?>
					</span>
					<span class="dxp-amt<?php echo $row['positive'] ? ' dxp-pos' : ''; ?>">
						<span class="dxp-num"><?php echo esc_html( (string) $row['amount'] ); ?></span>
					</span>
					<span class="dxp-paid__doc">
						<?php if ( '' !== $row['doc_url'] ) : ?>
							<a class="dxp-doc" href="<?php echo esc_url( (string) $row['doc_url'] ); ?>"><svg viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path d="M4 1h6l3 3v11H4z" fill="none" stroke="currentColor" stroke-width="1.6"/></svg><?php echo esc_html( (string) $row['doc_label'] ); ?><span class="dxp-sr"> — <?php echo esc_html( (string) $row['description'] ); ?></span></a>
						<?php endif; ?>
					</span>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>

	<?php if ( array() !== $view['categories'] || null !== $view['balance'] ) : ?>
	<details class="dxp-fold">
		<summary><?php esc_html_e( 'התקציב לפי סעיפים', 'diromax-portal' ); ?></summary>
	<div class="dxp-split">
		<?php if ( array() !== $view['categories'] ) : ?>
			<?php
			/**
			 * One budget line: name, paid of planned, the bar.
			 *
			 * @param array{label:string, paid:string, planned:string, committed:string, paid_pct:float, committed_pct:float} $line Line.
			 * @param string $tag b for a line on its own, span inside a summary.
			 */
			$dx_bva_line = static function ( array $line, string $tag ): void {
				?>
			<span class="dxp-bva__row">
				<?php echo 'b' === $tag ? '<b>' : '<span class="dxp-bva__name">'; ?><?php echo esc_html( (string) $line['label'] ); ?><?php echo 'b' === $tag ? '</b>' : '</span>'; ?>
				<span>
					<?php
					/* translators: 1: paid, 2: planned. */
					echo esc_html( sprintf( __( '%1$s מתוך %2$s', 'diromax-portal' ), $line['paid'], $line['planned'] ) );
					if ( '' !== $line['committed'] ) {
						/* translators: %s: committed amount. */
						echo esc_html( sprintf( __( ' · התחייבות %s', 'diromax-portal' ), $line['committed'] ) );
					}
					?>
				</span>
			</span>
			<span class="dxp-bar" aria-hidden="true"><i class="dxp-bar__comm" style="width:<?php echo esc_attr( (string) $line['committed_pct'] ); ?>%"></i><i class="dxp-bar__paid" style="width:<?php echo esc_attr( (string) $line['paid_pct'] ); ?>%"></i></span>
				<?php
			};
	?>
		<div>
			<h3><?php esc_html_e( 'תקציב מול ביצוע', 'diromax-portal' ); ?></h3>
			<ul class="dxp-bva">
				<?php foreach ( $view['categories'] as $line ) : ?>
					<li>
						<?php if ( array() === $line['children'] ) : ?>
							<?php $dx_bva_line( $line, 'b' ); ?>
						<?php else : ?>
							<details class="dxp-bva__more">
								<summary><?php $dx_bva_line( $line, 'span' ); ?></summary>
								<ul class="dxp-bva dxp-bva--sub">
									<?php foreach ( $line['children'] as $child ) : ?>
										<li><?php $dx_bva_line( $child, 'span' ); ?></li>
									<?php endforeach; ?>
								</ul>
							</details>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
			<p class="dxp-legend"><span><i class="dxp-legend__paid"></i><?php esc_html_e( 'שולם', 'diromax-portal' ); ?></span><span><i class="dxp-legend__comm"></i><?php esc_html_e( 'התחייבות', 'diromax-portal' ); ?></span></p>
		</div>
		<?php endif; ?>

		<?php if ( null !== $view['balance'] ) : ?>
		<div>
			<h3><?php esc_html_e( 'חשבון הפרויקט', 'diromax-portal' ); ?></h3>
			<ul class="dxp-bva">
				<li><div class="dxp-bva__row"><b><?php esc_html_e( 'תשלומים שהועברו לחשבון הפרויקט', 'diromax-portal' ); ?></b><span class="dxp-num"><?php echo esc_html( (string) $view['balance']['payments'] ); ?></span></div></li>
				<li><div class="dxp-bva__row"><b><?php esc_html_e( 'הוצאות ששולמו מחשבון הפרויקט', 'diromax-portal' ); ?></b><span class="dxp-num"><?php echo esc_html( (string) $view['balance']['spent'] ); ?></span></div></li>
				<li><div class="dxp-bva__row"><b><?php esc_html_e( 'יתרה בחשבון הפרויקט', 'diromax-portal' ); ?></b><span class="dxp-num"><?php echo esc_html( (string) $view['balance']['balance'] ); ?></span></div></li>
			</ul>
		</div>
		<?php endif; ?>
	</div>
	</details>
	<?php endif; ?>
</section>
