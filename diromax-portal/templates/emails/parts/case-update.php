<?php
/**
 * Email part: update cards and the money snapshot.
 *
 * @package Diromax\Portal
 *
 * @var array<string, mixed> $view
 * @var string               $font
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

// Badges are soft pills, as in the portal: a tint of the tone behind its text (each pair 4.8:1 or more).
$tones  = array(
	'orange' => array( '#fdeedd', '#a1510c' ),
	'blue'   => array( '#e8edf8', '#1d3a8f' ),
	'teal'   => array( '#e4f3f7', '#17728c' ),
	'ink'    => array( '#e9ebf2', '#0c1330' ),
	'grey'   => array( '#eef0f5', '#5b6688' ),
);
$badge  = 'display:inline-block;font-size:12.5px;font-weight:800;padding:5px 12px;border-radius:999px;letter-spacing:0.2px;';
$stages = is_array( $view['stages'] ?? null ) ? $view['stages'] : array();
$items  = is_array( $view['items'] ?? null ) ? $view['items'] : array();
$photo  = is_array( $view['photo'] ?? null ) ? $view['photo'] : null;

if ( null !== $photo ) :
	// The image travels inside the email (cid:); the staff preview shows it from the portal.
	$photo_src = str_starts_with( (string) $photo['src'], 'cid:' ) ? esc_attr( (string) $photo['src'] ) : esc_url( (string) $photo['src'] );
	$photo_alt = '' !== $photo['caption'] ? (string) $photo['caption'] : sprintf( /* translators: %s: date. */ __( 'צילום מהשטח, %s', 'diromax-portal' ), (string) $photo['date'] );
	?>
<tr><td class="dx-px" style="padding:24px 32px 0;">
	<table role="presentation" class="dx-item" width="100%" cellpadding="0" cellspacing="0" border="0" dir="rtl" bgcolor="#f4f7fd" style="background:#f4f7fd;border:1px solid #e3e7f0;border-radius:18px;border-collapse:separate;">
		<tr><td align="center" bgcolor="#0c1330" style="background:#0c1330;border-radius:17px 17px 0 0;font-size:0;line-height:0;">
			<img src="<?php echo $photo_src; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above, by its kind. ?>" width="<?php echo esc_attr( (string) $photo['width'] ); ?>" height="<?php echo esc_attr( (string) $photo['height'] ); ?>" alt="<?php echo esc_attr( $photo_alt ); ?>" style="display:block;width:100%;max-width:<?php echo esc_attr( (string) $photo['width'] ); ?>px;height:auto;border:0;border-radius:17px 17px 0 0;">
		</td></tr>
		<tr><td style="padding:14px 20px 16px;text-align:right;font-family:<?php echo esc_attr( $font ); ?>;">
			<span style="<?php echo esc_attr( $badge . 'background:' . $tones['teal'][0] . ';color:' . $tones['teal'][1] . ';' ); ?>"><?php esc_html_e( 'צילום השבוע', 'diromax-portal' ); ?></span>
			<?php if ( '' !== $photo['caption'] ) : ?>
			<p class="dx-text" style="margin:10px 0 0;font-size:17px;line-height:1.4;font-weight:800;color:#0c1330;"><?php echo esc_html( (string) $photo['caption'] ); ?></p>
			<?php endif; ?>
			<p class="dx-muted" style="margin:6px 0 0;font-size:14px;line-height:1.5;color:#5b6688;"><?php echo esc_html( implode( ' · ', array_filter( array( (string) $photo['stage'], (string) $photo['date'] ) ) ) ); ?></p>
		</td></tr>
	</table>
</td></tr>
	<?php
endif;

/** Cards. @var \Diromax\Portal\Service\MailCard[] $items */

foreach ( $items as $index => $item ) :
	$tone = $tones[ $item->tone ] ?? $tones['ink'];
	?>
<tr><td class="dx-px" style="padding:<?php echo 0 === $index ? '24' : '16'; ?>px 32px 0;">
	<table role="presentation" class="dx-item" width="100%" cellpadding="0" cellspacing="0" border="0" dir="rtl" bgcolor="#f4f7fd" style="background:#f4f7fd;border:1px solid #e3e7f0;border-radius:18px;border-collapse:separate;">
		<tr><td style="padding:20px 22px 6px;text-align:right;font-family:<?php echo esc_attr( $font ); ?>;">
			<span style="<?php echo esc_attr( $badge . 'background:' . $tone[0] . ';color:' . $tone[1] . ';' ); ?>"><?php echo esc_html( $item->badge ); ?></span>
			<h2 class="dx-text" style="margin:12px 0 0;font-family:<?php echo esc_attr( $font ); ?>;font-size:19px;line-height:1.3;font-weight:800;color:#0c1330;"><?php echo esc_html( $item->title ); ?></h2>
		</td></tr>

		<?php if ( array() !== $item->rows || null !== $item->amount ) : ?>
		<tr><td style="padding:6px 22px 4px;">
			<table width="100%" cellpadding="0" cellspacing="0" border="0" dir="rtl" style="font-family:<?php echo esc_attr( $font ); ?>;font-size:15px;">
				<?php foreach ( $item->rows as $row ) : ?>
				<tr>
					<th scope="row" align="right" class="dx-muted dx-line" style="text-align:right;font-weight:500;color:#5b6688;padding:9px 0;border-bottom:1px solid #e3e7f0;width:38%;"><?php echo esc_html( (string) $row[0] ); ?></th>
					<td align="right" class="dx-text dx-line" style="text-align:right;color:#0c1330;padding:9px 0;border-bottom:1px solid #e3e7f0;"><?php echo esc_html( (string) $row[1] ); ?></td>
				</tr>
				<?php endforeach; ?>
				<?php if ( null !== $item->amount ) : ?>
				<tr>
					<th scope="row" align="right" class="dx-muted" style="text-align:right;font-weight:500;color:#5b6688;padding:11px 0;"><?php esc_html_e( 'סכום, כולל מע״מ', 'diromax-portal' ); ?></th>
					<td align="right" class="dx-text" style="text-align:right;color:#0c1330;padding:11px 0;font-size:20px;font-weight:800;"><span dir="ltr"><?php echo esc_html( (string) $item->amount ); ?></span></td>
				</tr>
				<?php endif; ?>
			</table>
		</td></tr>
		<?php endif; ?>

		<?php if ( '' !== $item->note ) : ?>
		<tr><td class="dx-body" style="padding:6px 22px 4px;text-align:right;font-family:<?php echo esc_attr( $font ); ?>;font-size:15.5px;line-height:1.6;color:#46527a;">
			<?php echo nl2br( esc_html( $item->note ) ); ?>
		</td></tr>
		<?php endif; ?>

		<?php
		if ( null !== $item->stage ) :
			// The case's own stages, in its order (spec 42); the built-in seven for older cards.
			$current  = (int) $item->stage;
			$dx_names = array() !== $item->stage_names ? $item->stage_names : $stages;
			$dx_ids   = array_keys( $dx_names );
			$dx_place = array_search( $current, $dx_ids, true );
			$dx_place = false === $dx_place ? 0 : (int) $dx_place + 1;
			$dx_width = max( 4, intdiv( 92, max( 1, count( $dx_ids ) ) ) );
			$dx_last  = count( $dx_ids ) - 1;
			?>
		<tr><td style="padding:16px 22px 4px;">
			<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" dir="rtl"><tr>
				<?php foreach ( $dx_ids as $dx_index => $n ) : ?>
					<?php
					$step_status = $item->progress[ $n ] ?? ( $dx_index + 1 < $dx_place ? 'done' : ( $n === $current ? 'active' : 'pending' ) );
					$color       = 'done' === $step_status ? '#1d3a8f' : ( 'active' === $step_status ? '#ee7c1a' : '#d9deea' );
					?>
					<td class="dx-step-<?php echo esc_attr( $step_status ); ?>" width="<?php echo esc_attr( (string) $dx_width ); ?>%" height="6" bgcolor="<?php echo esc_attr( $color ); ?>" style="height:6px;background:<?php echo esc_attr( $color ); ?>;border-radius:3px;font-size:0;line-height:0;">&nbsp;</td>
					<?php if ( $dx_index < $dx_last ) : ?>
						<td width="1%" style="font-size:0;line-height:0;">&nbsp;</td>
					<?php endif; ?>
				<?php endforeach; ?>
			</tr></table>
		</td></tr>
		<tr><td style="padding:4px 22px 4px;text-align:right;font-family:<?php echo esc_attr( $font ); ?>;font-size:14.5px;line-height:1.5;">
			<span class="dx-text" style="color:#0c1330;font-weight:800;">
				<?php
				echo esc_html(
					0 === $dx_place
						? (string) ( $dx_names[ $current ] ?? '' )
						/* translators: 1: stage number, 2: number of stages, 3: stage name. */
						: sprintf( __( 'שלב %1$s מתוך %2$s: %3$s', 'diromax-portal' ), str_pad( (string) $dx_place, 2, '0', STR_PAD_LEFT ), str_pad( (string) count( $dx_ids ), 2, '0', STR_PAD_LEFT ), (string) ( $dx_names[ $current ] ?? '' ) )
				);
				?>
			</span>
		</td></tr>
		<?php endif; ?>

		<tr><td style="padding:<?php echo null === $item->link ? '12' : '8'; ?>px 22px <?php echo null === $item->link ? '8' : '20'; ?>px;text-align:right;font-family:<?php echo esc_attr( $font ); ?>;font-size:15px;font-weight:700;">
			<?php if ( null !== $item->link ) : ?>
				<a href="<?php echo esc_url( $item->link['url'] ); ?>" class="dx-link" style="color:#1d3a8f;text-decoration:underline;"><?php echo esc_html( $item->link['label'] ); ?> &larr;</a>
			<?php endif; ?>
		</td></tr>
	</table>
</td></tr>
<?php endforeach; ?>

<?php
$money = is_array( $view['summary'] ?? null ) ? $view['summary'] : null;

if ( null !== $money ) :
	$paid = max( 1, min( 99, (int) round( $money['share_bps'] / 100 ) ) );
	?>
<tr><td class="dx-px" style="padding:24px 32px 0;">
	<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" dir="rtl" bgcolor="#1d3a8f" style="background:#1d3a8f;border-radius:18px;border-collapse:separate;">
		<tr><td style="padding:22px 22px 4px;text-align:right;font-family:<?php echo esc_attr( $font ); ?>;">
			<p style="margin:0;font-size:13px;font-weight:800;letter-spacing:0.5px;color:#9fd4e6;"><?php esc_html_e( 'המצב הכספי בתיק, אחרי העדכון', 'diromax-portal' ); ?></p>
		</td></tr>
		<?php
		// Two columns of inline blocks: side by side when the card is wide, one under the other on a phone,
		// with or without the <style> block. Outlook on Windows gets a two-cell table instead.
		$dx_col_open  = '<div class="dx-col" style="display:inline-block;width:100%;max-width:240px;vertical-align:top;font-size:16px;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" dir="rtl"><tr><td valign="top" style="padding:8px 0 12px 12px;text-align:right;font-family:' . esc_attr( $font ) . ';">';
		$dx_col_close = '</td></tr></table></div>';
		$dx_mso_split = '<!--[if mso]></td><td width="50%" valign="top"><![endif]-->';
		$dx_mso_open  = '<!--[if mso]><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" dir="rtl"><tr><td width="50%" valign="top"><![endif]-->';
		$dx_mso_close = '<!--[if mso]></td></tr></table><![endif]-->';
		?>
		<tr><td dir="rtl" style="padding:10px 22px 0;font-size:0;text-align:right;">
			<?php echo $dx_mso_open . $dx_col_open; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup built above from constants and an escaped font. ?>
				<p style="margin:0 0 2px;font-size:14px;color:#d8e2f4;"><?php esc_html_e( 'עלות עד היום', 'diromax-portal' ); ?></p>
				<p style="margin:0;font-size:26px;font-weight:800;color:#ffffff;"><span dir="ltr"><?php echo esc_html( (string) $money['cost'] ); ?></span></p>
				<?php if ( '' !== $money['budget'] ) : ?>
				<p style="margin:2px 0 0;font-size:13.5px;color:#d8e2f4;">
					<?php
					/* translators: 1: share of budget, 2: budget. */
					echo esc_html( sprintf( __( '%1$s מתקציב של %2$s', 'diromax-portal' ), (string) $money['share'], (string) $money['budget'] ) );
					?>
				</p>
				<?php endif; ?>
			<?php echo $dx_col_close . $dx_mso_split . $dx_col_open; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup built above. ?>
				<?php if ( null !== $money['balance'] ) : ?>
				<p style="margin:0 0 2px;font-size:14px;color:#d8e2f4;"><?php esc_html_e( 'יתרה בחשבון הפרויקט', 'diromax-portal' ); ?></p>
				<p style="margin:0;font-size:26px;font-weight:800;color:#ffffff;"><span dir="ltr"><?php echo esc_html( (string) $money['balance'] ); ?></span></p>
				<?php elseif ( null !== $money['committed'] ) : ?>
				<p style="margin:0 0 2px;font-size:14px;color:#d8e2f4;"><?php esc_html_e( 'התחייבויות פתוחות', 'diromax-portal' ); ?></p>
				<p style="margin:0;font-size:26px;font-weight:800;color:#ffffff;"><span dir="ltr"><?php echo esc_html( (string) $money['committed'] ); ?></span></p>
				<?php endif; ?>
			<?php echo $dx_col_close . $dx_mso_close; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup built above. ?>
		</td></tr>
		<?php if ( '' !== $money['budget'] ) : ?>
		<tr><td style="padding:4px 22px 4px;font-size:0;line-height:0;">
			<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" dir="rtl"><tr>
				<td width="<?php echo esc_attr( (string) $paid ); ?>%" height="8" bgcolor="#9fd4e6" style="height:8px;background:#9fd4e6;border-radius:0 4px 4px 0;font-size:0;line-height:0;">&nbsp;</td>
				<td width="<?php echo esc_attr( (string) ( 100 - $paid ) ); ?>%" height="8" bgcolor="#3a57a8" style="height:8px;background:#3a57a8;border-radius:4px 0 0 4px;font-size:0;line-height:0;">&nbsp;</td>
			</tr></table>
		</td></tr>
		<?php endif; ?>
		<?php if ( ( null !== $money['balance'] && null !== $money['committed'] ) || null !== $money['due'] ) : ?>
		<tr><td dir="rtl" style="padding:6px 22px 6px;font-size:0;text-align:right;">
			<?php echo $dx_mso_open . $dx_col_open; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup built above. ?>
				<?php if ( null !== $money['balance'] && null !== $money['committed'] ) : ?>
				<p style="margin:0 0 2px;font-size:14px;color:#d8e2f4;"><?php esc_html_e( 'התחייבויות פתוחות', 'diromax-portal' ); ?></p>
				<p style="margin:0;font-size:19px;font-weight:800;color:#ffffff;"><span dir="ltr"><?php echo esc_html( (string) $money['committed'] ); ?></span></p>
				<?php endif; ?>
			<?php echo $dx_col_close . $dx_mso_split . $dx_col_open; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup built above. ?>
				<?php if ( null !== $money['due'] ) : ?>
				<p style="margin:0 0 2px;font-size:14px;color:#d8e2f4;"><?php esc_html_e( 'דרישות תשלום פתוחות', 'diromax-portal' ); ?></p>
				<p style="margin:0;font-size:19px;font-weight:800;color:#f2984b;"><span dir="ltr"><?php echo esc_html( (string) $money['due'] ); ?></span></p>
				<?php endif; ?>
			<?php echo $dx_col_close . $dx_mso_close; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup built above. ?>
		</td></tr>
		<?php endif; ?>
		<tr><td style="padding:0 0 12px;font-size:0;line-height:0;">&nbsp;</td></tr>
	</table>
</td></tr>
<?php endif; ?>
