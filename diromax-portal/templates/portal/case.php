<?php
/**
 * Portal: one case. The overview on top (greeting, stages, what waits for
 * the client, the money in one card, the project manager), then the tabs.
 *
 * Tabs are plain links (?tab=…) rendered on the server, so the page works
 * fully without JavaScript; the script only adds table filters, copying
 * and the chat window.
 *
 * @package Diromax\Portal
 *
 * @var array<string, mixed> $view
 */

declare( strict_types = 1 );

use Diromax\Portal\Admin\Admin;
use Diromax\Portal\Portal\Icon;
use Diromax\Portal\Service\Stages;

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
	'story'     => __( 'הדרך שלנו', 'diromax-portal' ),
	'messages'  => __( 'הודעות', 'diromax-portal' ),
);
$tab_icons  = array(
	'finance'   => 'pay',
	'schedule'  => 'calendar',
	'visits'    => 'visit',
	'quotes'    => 'compare',
	'decisions' => 'decide',
	'documents' => 'doc',
	'updates'   => 'bell',
	'photos'    => 'camera',
	'story'     => 'flag',
	'messages'  => 'chat',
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
$panel    = array(
	'finance'   => 'finance',
	'schedule'  => null === $view['schedule'] ? 'finance' : 'schedule',
	'visits'    => null === $view['visits'] ? 'finance' : 'visits',
	'quotes'    => null === $view['quotes'] ? 'finance' : 'quotes',
	'decisions' => 'decisions',
	'documents' => 'documents',
	'updates'   => 'updates',
	'photos'    => 'photos',
	'story'     => 'story',
	'messages'  => 'messages',
)[ $current ] ?? 'finance';

// The chat window opens over every tab but the chat itself, for clients and for staff previewing the portal.
$dx_drawer = 'messages' !== $panel;
$dx_href   = $view['is_manager'] ? Admin::case_url( (int) $view['case_id'], 'messages' ) . '#dxc' : (string) $view['chat_url'] . '#dxc';

// What waits for the client, besides a payment: one line each, to the tab that does it.
$dx_tasks = array();

if ( $waiting > 0 && $view['can_answer'] ) {
	$dx_tasks[] = array(
		'icon' => 'decide',
		'url'  => add_query_arg( 'tab', 'decisions' ),
		'text' => 1 === $waiting
			? __( 'החלטה אחת שמחכה לאישורך', 'diromax-portal' )
			/* translators: %d: number of decisions. */
			: sprintf( __( '%d החלטות שמחכות לאישורך', 'diromax-portal' ), $waiting ),
	);
}

foreach ( $view['to_sign'] as $document ) {
	$dx_tasks[] = array(
		'icon' => 'sign',
		'url'  => add_query_arg( 'tab', 'documents' ) . '#sign-' . (int) $document['id'],
		/* translators: %s: document title. */
		'text' => sprintf( __( 'לחתימה: %s', 'diromax-portal' ), $document['title'] ),
	);
}

foreach ( $view['requests'] as $document_request ) {
	$dx_tasks[] = array(
		'icon' => 'upload',
		'url'  => add_query_arg( 'tab', 'documents' ) . '#requests',
		/* translators: %s: requested document. */
		'text' => sprintf( __( 'להעלות: %s', 'diromax-portal' ), $document_request['title'] ),
	);
}

if ( $choosing > 0 && $view['can_answer'] && ! $case['closed'] ) {
	$dx_tasks[] = array(
		'icon' => 'compare',
		'url'  => add_query_arg( 'tab', 'quotes' ),
		'text' => 1 === $choosing
			? __( 'הצעת מחיר אחת לבחירה', 'diromax-portal' )
			/* translators: %d: number of quote comparisons. */
			: sprintf( __( '%d הצעות מחיר לבחירה', 'diromax-portal' ), $choosing ),
	);
}

$dx_money   = array_column( $view['kpis'], null, 'key' );
$dx_journey = $view['journey'];
$dx_more    = array_filter( $view['kpis'], static fn( array $tile ): bool => ! in_array( $tile['key'], array( 'budget', 'cost' ), true ) );
$dx_cheer   = $view['cheer'];
?>
<section class="dxp-head dxp-head--case" aria-labelledby="dxp-case-title">
	<div class="dxp-wrap">
		<?php if ( $view['is_manager'] ) : ?>
			<p class="dxp-preview" role="note"><?php esc_html_e( 'תצוגה כפי שהלקוח רואה את התיק. פריטים שסומנו "לא גלוי" והערות פנימיות לא מוצגים כאן.', 'diromax-portal' ); ?></p>
		<?php endif; ?>
		<div class="dxp-hero dxp-hero--case dxp-hero--<?php echo esc_attr( (string) $dx_journey['kind'] ); ?>">
			<div class="dxp-hero__top">
				<p class="dxp-hello"><?php echo esc_html( (string) ( $view['hello'] ?? '' ) ); ?></p>
				<?php require __DIR__ . '/parts/account.php'; ?>
			</div>
			<div class="dxp-hero__grid">
				<div class="dxp-hero__id">
					<?php if ( '' !== $case['scope'] ) : ?>
						<p class="dxp-scope"><i aria-hidden="true"></i><?php echo esc_html( (string) $case['scope'] ); ?></p>
					<?php endif; ?>
					<h1 id="dxp-case-title">
						<?php echo esc_html( (string) $view['title_line']['lead'] ); ?>
						<?php if ( '' !== $view['title_line']['tail'] ) : ?>
							<span class="dxp-go"><?php echo esc_html( (string) $view['title_line']['tail'] ); ?></span>
						<?php endif; ?>
					</h1>
					<ul class="dxp-tags">
						<li class="dxp-tag dxp-tag--num"><?php esc_html_e( 'תיק', 'diromax-portal' ); ?> <span class="dxp-num"><?php echo esc_html( (string) $case['number'] ); ?></span></li>
						<?php if ( '' !== $case['track'] ) : ?>
							<li class="dxp-tag">
								<?php
								/* translators: %s: track. */
								echo esc_html( sprintf( __( 'מסלול: %s', 'diromax-portal' ), $case['track'] ) );
								?>
							</li>
						<?php endif; ?>
					</ul>
					<?php if ( $case['closed'] ) : ?>
						<p class="dxp-ok"><?php esc_html_e( 'התיק סגור. הנתונים נשמרים כאן לעיון.', 'diromax-portal' ); ?></p>
					<?php endif; ?>

					<div class="dxp-now dxp-now--<?php echo esc_attr( (string) $dx_journey['kind'] ); ?>">
						<p class="dxp-now__k">
							<?php
							if ( 'finished' === $dx_journey['kind'] ) {
								esc_html_e( 'הדרך הושלמה', 'diromax-portal' );
							} elseif ( 'next' === $dx_journey['kind'] ) {
								esc_html_e( 'השלב הבא', 'diromax-portal' );
							} elseif ( count( $dx_journey['stages'] ) > 1 ) {
								esc_html_e( 'אנחנו עכשיו בשלבים', 'diromax-portal' );
							} else {
								esc_html_e( 'אנחנו עכשיו בשלב', 'diromax-portal' );
							}
							?>
						</p>
						<?php if ( 'finished' === $dx_journey['kind'] ) : ?>
							<h2 class="dxp-now__t"><?php esc_html_e( 'כל השלבים הושלמו', 'diromax-portal' ); ?></h2>
						<?php endif; ?>
						<?php foreach ( $dx_journey['stages'] as $dx_now ) : ?>
							<div class="dxp-now__stage">
								<p class="dxp-now__n">
									<?php
									echo wp_kses(
										sprintf(
											/* translators: 1: stage number, 2: number of stages. */
											__( 'שלב %1$s מתוך %2$s', 'diromax-portal' ),
											'<span class="dxp-num">' . esc_html( (string) $dx_now['number'] ) . '</span>',
											'<span class="dxp-num">' . esc_html( Stages::number( Stages::COUNT ) ) . '</span>'
										),
										array( 'span' => array( 'class' => true ) )
									);
									?>
								</p>
								<h2 class="dxp-now__t"><?php echo esc_html( (string) $dx_now['name'] ); ?></h2>
								<?php if ( 1 === count( $dx_journey['stages'] ) ) : ?>
									<p class="dxp-now__d"><?php echo esc_html( (string) $dx_now['about'] ); ?></p>
								<?php endif; ?>
							</div>
						<?php endforeach; ?>
					</div>
				</div>

				<div class="dxp-hero__bld">
					<ol class="dxp-stages" aria-label="<?php esc_attr_e( 'שלבי התהליך', 'diromax-portal' ); ?>">
						<?php foreach ( $view['stages'] as $stage ) : ?>
							<?php
							$dx_status = (string) $stage['status'];
							$dx_when   = (string) ( $stage['when'] ?? '' );
							?>
							<li class="dxp-stage dxp-stage--<?php echo esc_attr( $dx_status ); ?><?php echo null !== $dx_cheer && $dx_cheer['number'] === $stage['number'] ? ' dxp-stage--cheer' : ''; ?>"<?php echo ! empty( $stage['current'] ) ? ' aria-current="step"' : ''; ?>>
								<span class="dxp-stage__n" aria-hidden="true"><?php echo 'done' === $dx_status ? '✓' : esc_html( (string) $stage['number'] ); ?></span>
								<span class="dxp-stage__body">
									<span class="dxp-stage__t"><?php echo esc_html( (string) $stage['name'] ); ?></span>
									<?php if ( 'pending' === $dx_status ) : ?>
										<span class="dxp-sr"><?php echo esc_html( (string) $stage['label'] ); ?></span>
									<?php elseif ( 'done' === $dx_status && '' !== $dx_when ) : ?>
										<span class="dxp-stage__d"><?php echo esc_html( $dx_when ); ?></span>
									<?php else : ?>
										<span class="dxp-stage__s"><?php echo esc_html( (string) $stage['label'] ); ?></span>
										<?php if ( '' !== $dx_when ) : ?>
											<span class="dxp-stage__d"><?php echo esc_html( $dx_when ); ?></span>
										<?php endif; ?>
									<?php endif; ?>
								</span>
							</li>
						<?php endforeach; ?>
					</ol>

					<div class="dxp-progress">
						<p class="dxp-progress__t">
							<span class="dxp-progress__k"><?php esc_html_e( 'התקדמות', 'diromax-portal' ); ?></span>
							<span class="dxp-progress__v">
								<?php
								echo wp_kses(
									sprintf(
										/* translators: 1: stages done, 2: stages that count. */
										__( '%1$s מתוך %2$s שלבים הושלמו', 'diromax-portal' ),
										'<span class="dxp-num">' . (int) $dx_journey['done'] . '</span>',
										'<span class="dxp-num">' . (int) $dx_journey['total'] . '</span>'
									),
									array( 'span' => array( 'class' => true ) )
								);
								?>
							</span>
						</p>
						<span class="dxp-progress__bar" aria-hidden="true"><i style="width:<?php echo esc_attr( (string) $dx_journey['percent'] ); ?>%"></i></span>
					</div>

					<details class="dxp-about">
						<summary><?php esc_html_e( 'מה קורה בכל שלב?', 'diromax-portal' ); ?></summary>
						<ol class="dxp-about__list">
							<?php foreach ( $view['stages'] as $stage ) : ?>
								<li class="dxp-about__item dxp-about__item--<?php echo esc_attr( (string) $stage['status'] ); ?>">
									<span class="dxp-about__n dxp-num" aria-hidden="true"><?php echo esc_html( (string) $stage['number'] ); ?></span>
									<span class="dxp-about__body">
										<span class="dxp-about__h">
											<b><?php echo esc_html( (string) $stage['name'] ); ?></b>
											<span class="dxp-about__s"><?php echo esc_html( (string) $stage['label'] ); ?></span>
										</span>
										<span class="dxp-about__d"><?php echo esc_html( (string) $stage['about'] ); ?></span>
									</span>
								</li>
							<?php endforeach; ?>
						</ol>
					</details>
				</div>
			</div>
		</div>
	</div>
</section>

<div class="dxp-wrap dxp-dash">
	<?php if ( null !== $notice ) : ?>
		<p class="dxp-notice dxp-notice--<?php echo esc_attr( (string) $notice['type'] ); ?>" role="<?php echo 'error' === $notice['type'] ? 'alert' : 'status'; ?>"><?php echo esc_html( (string) $notice['text'] ); ?></p>
	<?php endif; ?>

	<?php if ( null !== $dx_cheer ) : ?>
		<section class="dxp-cheer" aria-labelledby="dxp-cheer-title" data-dxp-cheer>
			<span class="dxp-cheer__ico"><?php echo Icon::svg( 'spark', 28 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?></span>
			<div class="dxp-cheer__body">
				<h2 class="dxp-cheer__t" id="dxp-cheer-title">
					<?php
					echo wp_kses(
						sprintf(
							/* translators: %s: stage number. */
							__( 'שלב %s הושלם!', 'diromax-portal' ),
							'<span class="dxp-num">' . esc_html( (string) $dx_cheer['number'] ) . '</span>'
						),
						array( 'span' => array( 'class' => true ) )
					);
					?>
				</h2>
				<p class="dxp-cheer__s">
					<?php
					/* translators: %s: stage name. */
					echo esc_html( sprintf( __( '%s. עוד קומה בבניין, ועוד צעד גדול אל החלום.', 'diromax-portal' ), $dx_cheer['name'] ) );
					?>
				</p>
				<p class="dxp-cheer__btns">
					<a class="dxp-btn dxp-btn--sm dxp-btn--orange" href="<?php echo esc_url( add_query_arg( 'tab', 'story' ) . '#dxp-tabs' ); ?>"><?php esc_html_e( 'לכל הרגעים שלנו', 'diromax-portal' ); ?></a>
					<button class="dxp-btn dxp-btn--sm" type="button" data-dxp-cheer-close hidden><?php esc_html_e( 'תודה!', 'diromax-portal' ); ?></button>
				</p>
			</div>
		</section>
	<?php endif; ?>

	<div class="dxp-overview">
		<div class="dxp-overview__main">
			<?php if ( null !== $request || array() !== $dx_tasks ) : ?>
				<section class="dxp-todo" aria-labelledby="dxp-todo-title">
					<h2 class="dxp-sec" id="dxp-todo-title"><?php esc_html_e( 'מחכה לך', 'diromax-portal' ); ?></h2>
					<div class="dxp-todo__grid">
						<?php if ( null !== $request ) : ?>
							<div class="dxp-req<?php echo $request['overdue'] ? ' dxp-req--late' : ''; ?>">
								<span class="dxp-req__ico"><?php echo Icon::svg( 'pay' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?></span>
								<div class="dxp-req__body">
									<p class="dxp-req__k"><?php echo $request['overdue'] ? esc_html__( 'דרישת תשלום באיחור', 'diromax-portal' ) : esc_html__( 'דרישת תשלום פתוחה', 'diromax-portal' ); ?></p>
									<p class="dxp-req__v"><span class="dxp-num"><?php echo esc_html( (string) $request['amount'] ); ?></span></p>
									<p class="dxp-req__when"><?php esc_html_e( 'עד', 'diromax-portal' ); ?> <span class="dxp-num"><?php echo esc_html( (string) $request['due'] ); ?></span> · <?php echo esc_html( (string) $request['description'] ); ?></p>
									<p class="dxp-req__to">
										<?php
										/* translators: %s: who to pay. */
										echo esc_html( sprintf( __( 'למי משלמים: %s', 'diromax-portal' ), $request['pay_to'] ) );
										?>
									</p>
									<?php if ( '' !== $request['details'] ) : ?>
										<div class="dxp-req__pay">
											<p class="dxp-req__bank" id="dxp-pay-details"><?php echo nl2br( esc_html( (string) $request['details'] ) ); ?></p>
											<button class="dxp-btn dxp-btn--sm" type="button" data-dxp-copy="dxp-pay-details" data-dxp-copied="<?php esc_attr_e( 'הועתק', 'diromax-portal' ); ?>" hidden><?php esc_html_e( 'העתקת פרטי התשלום', 'diromax-portal' ); ?></button>
										</div>
									<?php endif; ?>
									<?php if ( $request['more'] > 0 ) : ?>
										<p class="dxp-req__more">
											<a href="<?php echo esc_url( add_query_arg( 'tab', 'finance' ) . '#dxp-next-title' ); ?>">
												<?php
												echo esc_html(
													1 === (int) $request['more']
														? __( 'ועוד דרישה פתוחה אחת בלשונית הכספים.', 'diromax-portal' )
														/* translators: %d: number of other open requests. */
														: sprintf( __( 'ועוד %d דרישות פתוחות בלשונית הכספים.', 'diromax-portal' ), (int) $request['more'] )
												);
												?>
											</a>
										</p>
									<?php endif; ?>
								</div>
							</div>
						<?php endif; ?>
						<?php if ( array() !== $dx_tasks ) : ?>
							<ul class="dxp-acts">
								<?php foreach ( $dx_tasks as $dx_task ) : ?>
									<li>
										<a class="dxp-act" href="<?php echo esc_url( $dx_task['url'] ); ?>">
											<span class="dxp-act__ico"><?php echo Icon::svg( $dx_task['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?></span>
											<span class="dxp-act__t"><?php echo esc_html( $dx_task['text'] ); ?></span>
											<span class="dxp-act__go"><?php echo Icon::svg( 'go', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?></span>
										</a>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</div>
				</section>
			<?php endif; ?>

			<?php if ( null === $request && array() === $dx_tasks ) : ?>
				<section class="dxp-clear" aria-labelledby="dxp-clear-title">
					<span class="dxp-clear__ico"><?php echo Icon::svg( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?></span>
					<h2 class="dxp-clear__t" id="dxp-clear-title"><?php esc_html_e( 'אין כרגע משהו שמחכה לך', 'diromax-portal' ); ?></h2>
				</section>
			<?php endif; ?>

			<section class="dxp-sum" aria-labelledby="dxp-sum-title">
				<h2 class="dxp-sec" id="dxp-sum-title"><?php esc_html_e( 'המצב הכספי', 'diromax-portal' ); ?></h2>
				<div class="dxp-sum__top">
					<p class="dxp-sum__fig">
						<span class="dxp-sum__k"><?php echo esc_html( (string) $dx_money['cost']['label'] ); ?></span>
						<span class="dxp-sum__v dxp-num"><?php echo esc_html( (string) $dx_money['cost']['value'] ); ?></span>
					</p>
					<p class="dxp-sum__fig dxp-sum__fig--end">
						<span class="dxp-sum__k"><?php echo esc_html( (string) $dx_money['budget']['label'] ); ?></span>
						<span class="dxp-sum__v2 dxp-num"><?php echo esc_html( (string) $dx_money['budget']['value'] ); ?></span>
					</p>
				</div>
				<?php if ( null !== $dx_money['cost']['bar'] ) : ?>
					<div class="dxp-bar dxp-bar--sum" aria-hidden="true"><i class="dxp-bar__comm" style="width:<?php echo esc_attr( (string) ( $dx_money['cost']['bar']['forecast'] / 100 ) ); ?>%"></i><i class="dxp-bar__paid" style="width:<?php echo esc_attr( (string) ( $dx_money['cost']['bar']['paid'] / 100 ) ); ?>%"></i></div>
				<?php endif; ?>
				<?php if ( '' !== $dx_money['cost']['note'] ) : ?>
					<p class="dxp-sum__s"><?php echo esc_html( (string) $dx_money['cost']['note'] ); ?></p>
				<?php endif; ?>
				<?php if ( array() !== $dx_more ) : ?>
					<dl class="dxp-sum__more">
						<?php foreach ( $dx_more as $tile ) : ?>
							<div class="dxp-sum__item<?php echo $tile['highlight'] ? ' dxp-sum__item--hl' : ''; ?>">
								<dt><?php echo esc_html( (string) $tile['label'] ); ?></dt>
								<dd>
									<span class="dxp-num"><?php echo esc_html( (string) $tile['value'] ); ?></span>
									<?php if ( '' !== $tile['note'] ) : ?>
										<small><?php echo esc_html( (string) $tile['note'] ); ?></small>
									<?php endif; ?>
								</dd>
							</div>
						<?php endforeach; ?>
					</dl>
				<?php endif; ?>
			</section>
			<?php if ( null !== $view['value'] ) : ?>
				<?php require __DIR__ . '/parts/value.php'; ?>
			<?php endif; ?>
		</div>
		<div class="dxp-overview__side">
			<aside class="dxp-pm" aria-labelledby="dxp-pm-title">
				<div class="dxp-pm__who">
					<span class="dxp-pm__av" aria-hidden="true"><?php echo esc_html( (string) $manager['initials'] ); ?></span>
					<div>
						<p class="dxp-pm__k" id="dxp-pm-title"><?php esc_html_e( 'מנהל הפרויקט שלך', 'diromax-portal' ); ?></p>
						<p class="dxp-pm__n"><?php echo esc_html( (string) $manager['name'] ); ?></p>
					</div>
				</div>
				<?php if ( '' !== $manager['tel'] ) : ?>
					<p class="dxp-pm__tel">
						<span class="dxp-pm__tel-k"><?php echo esc_html( $manager['office'] ? __( 'טלפון המשרד:', 'diromax-portal' ) : __( 'טלפון:', 'diromax-portal' ) ); ?></span>
						<a href="<?php echo esc_url( 'tel:' . $manager['tel'] ); ?>" dir="ltr"><?php echo esc_html( (string) $manager['phone'] ); ?></a>
					</p>
				<?php endif; ?>
				<p class="dxp-pm__btns">
					<a class="dxp-btn dxp-btn--orange" href="<?php echo esc_url( $dx_drawer ? $dx_href : '#dxc' ); ?>"<?php echo $dx_drawer ? ' data-dxc-also="dxc-drawer"' : ''; ?>><?php echo Icon::svg( 'chat', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?><?php esc_html_e( 'צ׳אט', 'diromax-portal' ); ?><span class="dxp-sr"> <?php echo esc_html( (string) $manager['name'] ); ?></span></a>
					<?php if ( '' !== $manager['tel'] ) : ?>
						<a class="dxp-btn" href="<?php echo esc_url( 'tel:' . $manager['tel'] ); ?>"><?php echo Icon::svg( 'phone', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?><?php esc_html_e( 'שיחה', 'diromax-portal' ); ?><span class="dxp-sr"> <?php echo esc_html( (string) $manager['name'] ); ?></span></a>
					<?php endif; ?>
					<?php if ( '' !== $manager['whatsapp'] ) : ?>
						<a class="dxp-btn" href="<?php echo esc_url( (string) $manager['whatsapp'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo Icon::svg( 'whatsapp', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?><?php esc_html_e( 'וואטסאפ', 'diromax-portal' ); ?><span class="dxp-sr"> <?php esc_html_e( '(נפתח בחלון חדש)', 'diromax-portal' ); ?></span></a>
					<?php endif; ?>
					<?php if ( '' !== $manager['email'] ) : ?>
						<a class="dxp-btn" href="<?php echo esc_url( 'mailto:' . $manager['email'] ); ?>"><?php echo Icon::svg( 'mail', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?><?php esc_html_e( 'דוא״ל', 'diromax-portal' ); ?></a>
					<?php endif; ?>
				</p>
			</aside>

			<?php if ( array() !== $view['meetings'] ) : ?>
				<section class="dxp-meets" aria-labelledby="dxp-meets-title">
					<h2 class="dxp-sec" id="dxp-meets-title"><?php echo esc_html( 1 === count( $view['meetings'] ) ? __( 'פגישה קרובה', 'diromax-portal' ) : __( 'פגישות קרובות', 'diromax-portal' ) ); ?></h2>
					<ul class="dxp-meets__list">
						<?php foreach ( $view['meetings'] as $meeting ) : ?>
							<li class="dxp-meet">
								<span class="dxp-meet__ico"><?php echo Icon::svg( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?></span>
								<div class="dxp-meet__body">
									<p class="dxp-meet__when"><?php echo esc_html( (string) $meeting['when'] ); ?></p>
									<p class="dxp-meet__t"><?php echo esc_html( (string) $meeting['title'] ); ?> <span class="dxp-meet__kind">· <?php echo esc_html( (string) $meeting['kind_name'] ); ?></span></p>
									<?php if ( '' !== $meeting['location'] ) : ?>
										<p class="dxp-meet__where"><?php echo esc_html( (string) $meeting['location'] ); ?></p>
									<?php endif; ?>
									<?php if ( '' !== $meeting['note'] ) : ?>
										<p class="dxp-meet__note"><?php echo nl2br( esc_html( (string) $meeting['note'] ) ); ?></p>
									<?php endif; ?>
									<p class="dxp-meet__btns"><a class="dxp-btn dxp-btn--sm" href="<?php echo esc_url( (string) $meeting['ics'] ); ?>" download><?php esc_html_e( 'הוספה ליומן', 'diromax-portal' ); ?><span class="dxp-sr"> <?php echo esc_html( ': ' . $meeting['title'] ); ?></span></a></p>
								</div>
							</li>
						<?php endforeach; ?>
					</ul>
				</section>
			<?php endif; ?>
		</div>
	</div>

	<nav class="dxp-tabs" id="dxp-tabs" aria-label="<?php esc_attr_e( 'תוכן התיק', 'diromax-portal' ); ?>">
		<?php foreach ( $tab_labels as $key => $label ) : ?>
			<a class="dxp-tab" href="<?php echo esc_url( add_query_arg( 'tab', $key ) . '#dxp-tabs' ); ?>"<?php echo $key === $current ? ' aria-current="page"' : ''; ?>>
				<span class="dxp-tab__ico"><?php echo Icon::svg( $tab_icons[ $key ], 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?></span>
				<span class="dxp-tab__t"><?php echo esc_html( $label ); ?></span>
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
	require __DIR__ . '/parts/' . $panel . '.php';
	?>
</div>

<?php require __DIR__ . '/parts/spirit.php'; ?>

<?php
// The chat button, on every tab but the chat itself. Staff previewing the portal chat as staff, as on their own screen.
if ( $dx_drawer ) {
	$dx_manager = (string) $manager['name'];
	$dx_api     = (string) $view['chat_api'];
	$dx_away    = (string) $view['chat_away'];
	$dx_last    = (int) $view['chat_last'];
	$dx_unread  = (int) $view['unread'];
	$dx_empty   = __( 'עדיין אין כאן הודעות.', 'diromax-portal' );

	if ( $view['is_manager'] ) {
		$dx_title  = __( 'שיחה עם הלקוחות', 'diromax-portal' );
		$dx_action = admin_url( 'admin-post.php' );
		$dx_hidden = '<input type="hidden" name="action" value="dx_portal_reply_message"><input type="hidden" name="case_id" value="' . esc_attr( (string) $view['case_id'] ) . '">' . wp_nonce_field( 'dx_portal_reply_message_' . (int) $view['case_id'], '_wpnonce', true, false );
		$dx_label  = __( 'הודעה ללקוחות התיק', 'diromax-portal' );
	} else {
		$dx_title = '' !== $dx_manager
			/* translators: %s: project manager name. */
			? sprintf( __( 'שיחה עם %s', 'diromax-portal' ), $dx_manager )
			: __( 'שיחה עם מנהל הפרויקט', 'diromax-portal' );
		$dx_action = $view['can_write'] ? (string) $view['chat_url'] : '';
		$dx_hidden = '<input type="hidden" name="dx_step" value="message">' . wp_nonce_field( 'dx_portal_message_' . (int) $view['case_id'], '_dx_nonce', false, false );
		$dx_label  = '' !== $dx_manager
			/* translators: %s: project manager name. */
			? sprintf( __( 'הודעה ל%s', 'diromax-portal' ), $dx_manager )
			: __( 'הודעה למנהל הפרויקט', 'diromax-portal' );
	}

	require DX_PORTAL_DIR . 'templates/chat/drawer.php';
}
