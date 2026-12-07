<?php
/**
 * Portal: one case — head, stages, request banner, money tiles, tabs.
 *
 * Tabs are plain links (?tab=…) rendered on the server, so the page works
 * fully without JavaScript; the script only adds table filters and copying.
 *
 * @package Diromax\Portal
 *
 * @var array<string, mixed> $view
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

$case       = $view['case'];
$manager    = $view['manager'];
$request    = $view['request'];
$current    = (string) $view['tab'];
$tab_labels = array(
	'finance'   => __( 'כספים', 'diromax-portal' ),
	'schedule'  => __( 'לוח זמנים', 'diromax-portal' ),
	'visits'    => __( 'ביקורים וממצאים', 'diromax-portal' ),
	'quotes'    => __( 'הצעות מחיר', 'diromax-portal' ),
	'decisions' => __( 'החלטות', 'diromax-portal' ),
	'documents' => __( 'הסכם ומסמכים', 'diromax-portal' ),
	'updates'   => __( 'עדכונים', 'diromax-portal' ),
	'photos'    => __( 'יומן צילומים', 'diromax-portal' ),
	'messages'  => __( 'הודעות', 'diromax-portal' ),
);
$waiting    = count( array_filter( $view['decisions'], static fn( array $d ): bool => $d['pending'] ) );
$notice     = $view['notice'] ?? null;

if ( array() === $view['decisions'] ) {
	unset( $tab_labels['decisions'] );
}

if ( array() === $view['photos'] ) {
	unset( $tab_labels['photos'] );
}

if ( null === $view['schedule'] ) {
	unset( $tab_labels['schedule'] );
}

if ( null === $view['visits'] ) {
	unset( $tab_labels['visits'] );
}

if ( null === $view['quotes'] ) {
	unset( $tab_labels['quotes'] );
}

$choosing = count( array_filter( (array) $view['quotes'], static fn( array $comparison ): bool => 'open' === $comparison['status'] ) );
?>
<section class="dxp-head" aria-labelledby="dxp-case-title">
	<div class="dxp-wrap">
		<?php if ( $view['is_manager'] ) : ?>
			<p class="dxp-preview" role="note"><?php esc_html_e( 'תצוגה כפי שהלקוח רואה את התיק. פריטים שסומנו "לא גלוי" והערות פנימיות לא מוצגים כאן.', 'diromax-portal' ); ?></p>
		<?php endif; ?>
		<div class="dxp-head__grid">
			<div class="dxp-head__main">
				<p class="dxp-hello"><?php echo esc_html( (string) ( $view['hello'] ?? '' ) ); ?></p>
				<p class="dxp-eyebrow"><span class="dxp-dot" aria-hidden="true"></span><?php esc_html_e( 'אזור אישי · תיק', 'diromax-portal' ); ?> <span class="dxp-num"><?php echo esc_html( (string) $case['number'] ); ?></span></p>
				<h1 id="dxp-case-title"><?php echo esc_html( (string) $case['title'] ); ?></h1>
				<p class="dxp-lead">
					<?php if ( '' !== $case['scope'] ) : ?>
						<strong><?php echo esc_html( (string) $case['scope'] ); ?></strong>
					<?php endif; ?>
					<?php if ( '' !== $case['track'] ) : ?>
						<?php
						/* translators: %s: track. */
						echo esc_html( sprintf( __( 'מסלול: %s', 'diromax-portal' ), $case['track'] ) );
						?>
					<?php endif; ?>
				</p>
				<?php if ( $case['closed'] ) : ?>
					<p class="dxp-ok"><?php esc_html_e( 'התיק סגור. הנתונים נשמרים כאן לעיון.', 'diromax-portal' ); ?></p>
				<?php endif; ?>
				<?php require __DIR__ . '/parts/account.php'; ?>
			</div>
			<div class="dxp-pm">
				<p class="dxp-pm__k"><?php esc_html_e( 'מנהל הפרויקט שלך', 'diromax-portal' ); ?></p>
				<p class="dxp-pm__n"><?php echo esc_html( (string) $manager['name'] ); ?></p>
				<?php if ( '' !== $manager['tel'] ) : ?>
					<p class="dxp-pm__tel">
						<span class="dxp-pm__tel-k"><?php echo esc_html( $manager['office'] ? __( 'טלפון המשרד:', 'diromax-portal' ) : __( 'טלפון:', 'diromax-portal' ) ); ?></span>
						<a href="<?php echo esc_url( 'tel:' . $manager['tel'] ); ?>" dir="ltr"><?php echo esc_html( (string) $manager['phone'] ); ?></a>
					</p>
				<?php endif; ?>
				<p class="dxp-pm__btns">
					<?php if ( '' !== $manager['tel'] ) : ?>
						<a class="dxp-btn" href="<?php echo esc_url( 'tel:' . $manager['tel'] ); ?>"><?php esc_html_e( 'שיחה', 'diromax-portal' ); ?><span class="dxp-sr"> <?php echo esc_html( (string) $manager['name'] ); ?></span></a>
					<?php endif; ?>
					<?php if ( '' !== $manager['whatsapp'] ) : ?>
						<a class="dxp-btn" href="<?php echo esc_url( (string) $manager['whatsapp'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'וואטסאפ', 'diromax-portal' ); ?><span class="dxp-sr"> <?php esc_html_e( '(נפתח בחלון חדש)', 'diromax-portal' ); ?></span></a>
					<?php endif; ?>
					<?php if ( '' !== $manager['email'] ) : ?>
						<a class="dxp-btn" href="<?php echo esc_url( 'mailto:' . $manager['email'] ); ?>"><?php esc_html_e( 'דוא״ל', 'diromax-portal' ); ?></a>
					<?php endif; ?>
				</p>
			</div>
		</div>

		<ol class="dxp-stages" aria-label="<?php esc_attr_e( 'שלבי התהליך', 'diromax-portal' ); ?>">
			<?php foreach ( $view['stages'] as $stage ) : ?>
				<li class="dxp-stage dxp-stage--<?php echo esc_attr( (string) $stage['status'] ); ?>"<?php echo ! empty( $stage['current'] ) ? ' aria-current="step"' : ''; ?>>
					<span class="dxp-stage__n"><?php echo esc_html( (string) $stage['number'] ); ?><?php echo 'done' === $stage['status'] ? ' <span aria-hidden="true">✓</span>' : ''; ?></span>
					<span class="dxp-stage__t"><?php echo esc_html( (string) $stage['name'] ); ?></span>
					<span class="dxp-stage__s"><?php echo esc_html( (string) $stage['label'] ); ?></span>
					<?php if ( '' !== (string) ( $stage['when'] ?? '' ) ) : ?>
						<span class="dxp-stage__d"><?php echo esc_html( (string) $stage['when'] ); ?></span>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
	</div>
</section>

<?php if ( null !== $request ) : ?>
<section class="dxp-req<?php echo $request['overdue'] ? ' dxp-req--late' : ''; ?>" aria-labelledby="dxp-req-title">
	<div class="dxp-wrap dxp-req__in">
		<div>
			<p class="dxp-req__k" id="dxp-req-title"><?php echo $request['overdue'] ? esc_html__( 'דרישת תשלום באיחור', 'diromax-portal' ) : esc_html__( 'דרישת תשלום פתוחה', 'diromax-portal' ); ?></p>
			<p class="dxp-req__v"><span class="dxp-num"><?php echo esc_html( (string) $request['amount'] ); ?></span> <?php esc_html_e( 'עד', 'diromax-portal' ); ?> <span class="dxp-num"><?php echo esc_html( (string) $request['due'] ); ?></span> · <?php echo esc_html( (string) $request['description'] ); ?></p>
			<p class="dxp-req__to">
				<?php
				/* translators: %s: who to pay. */
				echo esc_html( sprintf( __( 'למי משלמים: %s', 'diromax-portal' ), $request['pay_to'] ) );
				?>
			</p>
			<?php if ( '' !== $request['details'] ) : ?>
				<p class="dxp-req__bank" id="dxp-pay-details"><?php echo nl2br( esc_html( (string) $request['details'] ) ); ?></p>
			<?php endif; ?>
			<?php if ( $request['more'] > 0 ) : ?>
				<p class="dxp-req__to">
					<?php
					echo esc_html(
						1 === (int) $request['more']
							? __( 'ועוד דרישה פתוחה אחת בלשונית הכספים.', 'diromax-portal' )
							/* translators: %d: number of other open requests. */
							: sprintf( __( 'ועוד %d דרישות פתוחות בלשונית הכספים.', 'diromax-portal' ), (int) $request['more'] )
					);
					?>
				</p>
			<?php endif; ?>
		</div>
		<?php if ( '' !== $request['details'] ) : ?>
			<button class="dxp-btn dxp-btn--ink" type="button" data-dxp-copy="dxp-pay-details" data-dxp-copied="<?php esc_attr_e( 'הועתק', 'diromax-portal' ); ?>" hidden><?php esc_html_e( 'העתקת פרטי התשלום', 'diromax-portal' ); ?></button>
		<?php endif; ?>
	</div>
</section>
<?php endif; ?>

<?php if ( array() !== $view['meetings'] ) : ?>
<section class="dxp-meets" aria-labelledby="dxp-meets-title">
	<div class="dxp-wrap">
		<h2 class="dxp-meets__k" id="dxp-meets-title"><?php echo esc_html( 1 === count( $view['meetings'] ) ? __( 'פגישה קרובה', 'diromax-portal' ) : __( 'פגישות קרובות', 'diromax-portal' ) ); ?></h2>
		<ul class="dxp-meets__list">
			<?php foreach ( $view['meetings'] as $meeting ) : ?>
				<li class="dxp-meet">
					<p class="dxp-meet__when"><?php echo esc_html( (string) $meeting['when'] ); ?></p>
					<p class="dxp-meet__t"><?php echo esc_html( (string) $meeting['title'] ); ?> <span class="dxp-meet__kind">· <?php echo esc_html( (string) $meeting['kind_name'] ); ?></span></p>
					<?php if ( '' !== $meeting['location'] ) : ?>
						<p class="dxp-meet__where"><?php echo esc_html( (string) $meeting['location'] ); ?></p>
					<?php endif; ?>
					<?php if ( '' !== $meeting['note'] ) : ?>
						<p class="dxp-meet__note"><?php echo nl2br( esc_html( (string) $meeting['note'] ) ); ?></p>
					<?php endif; ?>
					<p class="dxp-meet__btns"><a class="dxp-btn" href="<?php echo esc_url( (string) $meeting['ics'] ); ?>" download><?php esc_html_e( 'הוספה ליומן', 'diromax-portal' ); ?><span class="dxp-sr"> <?php echo esc_html( ': ' . $meeting['title'] ); ?></span></a></p>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
<?php endif; ?>

<?php if ( ( $waiting > 0 && $view['can_answer'] ) || array() !== $view['to_sign'] || array() !== $view['requests'] ) : ?>
<section class="dxp-todo" aria-labelledby="dxp-todo-title">
	<div class="dxp-wrap">
		<h2 id="dxp-todo-title" class="dxp-todo__k"><?php esc_html_e( 'מחכה לך', 'diromax-portal' ); ?></h2>
		<ul>
			<?php if ( $waiting > 0 && $view['can_answer'] ) : ?>
				<li>
					<a href="<?php echo esc_url( add_query_arg( 'tab', 'decisions' ) ); ?>">
						<?php
						echo esc_html(
							1 === $waiting
								? __( 'החלטה אחת שמחכה לאישורך', 'diromax-portal' )
								/* translators: %d: number of decisions. */
								: sprintf( __( '%d החלטות שמחכות לאישורך', 'diromax-portal' ), $waiting )
						);
						?>
					</a>
				</li>
			<?php endif; ?>
			<?php foreach ( $view['to_sign'] as $document ) : ?>
				<li>
					<a href="<?php echo esc_url( add_query_arg( 'tab', 'documents' ) . '#sign-' . (int) $document['id'] ); ?>">
						<?php
						/* translators: %s: document title. */
						echo esc_html( sprintf( __( 'לחתימה: %s', 'diromax-portal' ), $document['title'] ) );
						?>
					</a>
				</li>
			<?php endforeach; ?>
			<?php foreach ( $view['requests'] as $request ) : ?>
				<li>
					<a href="<?php echo esc_url( add_query_arg( 'tab', 'documents' ) . '#requests' ); ?>">
						<?php
						/* translators: %s: requested document. */
						echo esc_html( sprintf( __( 'להעלות: %s', 'diromax-portal' ), $request['title'] ) );
						?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
<?php endif; ?>

<div class="dxp-wrap">
	<?php if ( null !== $notice ) : ?>
		<p class="dxp-notice dxp-notice--<?php echo esc_attr( (string) $notice['type'] ); ?>" role="<?php echo 'error' === $notice['type'] ? 'alert' : 'status'; ?>"><?php echo esc_html( (string) $notice['text'] ); ?></p>
	<?php endif; ?>
	<ul class="dxp-kpis" aria-label="<?php esc_attr_e( 'המצב הכספי', 'diromax-portal' ); ?>">
		<?php foreach ( $view['kpis'] as $tile ) : ?>
			<li class="dxp-kpi<?php echo $tile['highlight'] ? ' dxp-kpi--hl' : ''; ?>">
				<p class="dxp-kpi__k"><?php echo esc_html( (string) $tile['label'] ); ?></p>
				<p class="dxp-kpi__v"><span class="dxp-num"><?php echo esc_html( (string) $tile['value'] ); ?></span></p>
				<?php if ( null !== $tile['bar'] ) : ?>
					<div class="dxp-bar" aria-hidden="true"><i class="dxp-bar__comm" style="width:<?php echo esc_attr( (string) ( $tile['bar']['forecast'] / 100 ) ); ?>%"></i><i class="dxp-bar__paid" style="width:<?php echo esc_attr( (string) ( $tile['bar']['paid'] / 100 ) ); ?>%"></i></div>
				<?php endif; ?>
				<?php if ( '' !== $tile['note'] ) : ?>
					<p class="dxp-kpi__s"><?php echo esc_html( (string) $tile['note'] ); ?></p>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>

	<nav class="dxp-tabs" aria-label="<?php esc_attr_e( 'תוכן התיק', 'diromax-portal' ); ?>">
		<?php foreach ( $tab_labels as $key => $label ) : ?>
			<a class="dxp-tab" href="<?php echo esc_url( add_query_arg( 'tab', $key ) ); ?>"<?php echo $key === $current ? ' aria-current="page"' : ''; ?>>
				<?php echo esc_html( $label ); ?>
				<?php if ( 'messages' === $key && $view['unread'] > 0 ) : ?>
					<span class="dxp-cnt dxp-cnt--hot">
						<?php echo esc_html( (string) $view['unread'] ); ?>
						<span class="dxp-sr"><?php esc_html_e( 'חדשות', 'diromax-portal' ); ?></span>
					</span>
				<?php endif; ?>
				<?php if ( 'updates' === $key && array() !== $view['updates'] ) : ?>
					<span class="dxp-cnt"><?php echo esc_html( (string) count( $view['updates'] ) ); ?></span>
				<?php endif; ?>
				<?php if ( 'quotes' === $key && $choosing > 0 ) : ?>
					<span class="dxp-cnt dxp-cnt--hot">
						<?php echo esc_html( (string) $choosing ); ?>
						<span class="dxp-sr"><?php esc_html_e( 'ממתינות לבחירה', 'diromax-portal' ); ?></span>
					</span>
				<?php endif; ?>
				<?php if ( 'decisions' === $key && $waiting > 0 ) : ?>
					<span class="dxp-cnt dxp-cnt--hot">
						<?php echo esc_html( (string) $waiting ); ?>
						<span class="dxp-sr"><?php esc_html_e( 'ממתינות', 'diromax-portal' ); ?></span>
					</span>
				<?php endif; ?>
			</a>
		<?php endforeach; ?>
	</nav>

	<?php
	$panel = array(
		'finance'   => 'finance',
		'schedule'  => null === $view['schedule'] ? 'finance' : 'schedule',
		'visits'    => null === $view['visits'] ? 'finance' : 'visits',
		'quotes'    => null === $view['quotes'] ? 'finance' : 'quotes',
		'decisions' => 'decisions',
		'documents' => 'documents',
		'updates'   => 'updates',
		'photos'    => 'photos',
		'messages'  => 'messages',
	)[ $current ] ?? 'finance';
	require __DIR__ . '/parts/' . $panel . '.php';
	?>
</div>

<?php
// The chat button, on every tab but the chat itself; staff previewing the portal have their own.
if ( 'messages' !== $panel && ! $view['is_manager'] ) {
	$dx_manager = (string) $manager['name'];
	$dx_api     = (string) $view['chat_api'];
	$dx_away    = (string) $view['chat_away'];
	$dx_last    = (int) $view['chat_last'];
	$dx_unread  = (int) $view['unread'];
	$dx_href    = (string) $view['chat_url'] . '#dxc';
	$dx_title   = '' !== $dx_manager
		/* translators: %s: project manager name. */
		? sprintf( __( 'שיחה עם %s', 'diromax-portal' ), $dx_manager )
		: __( 'שיחה עם מנהל הפרויקט', 'diromax-portal' );
	$dx_action = $view['can_write'] ? (string) $view['chat_url'] : '';
	$dx_hidden = '<input type="hidden" name="dx_step" value="message">' . wp_nonce_field( 'dx_portal_message_' . (int) $view['case_id'], '_dx_nonce', false, false );
	$dx_label  = '' !== $dx_manager
		/* translators: %s: project manager name. */
		? sprintf( __( 'הודעה ל%s', 'diromax-portal' ), $dx_manager )
		: __( 'הודעה למנהל הפרויקט', 'diromax-portal' );
	$dx_empty = __( 'עדיין אין כאן הודעות.', 'diromax-portal' );
	require DX_PORTAL_DIR . 'templates/chat/drawer.php';
}

