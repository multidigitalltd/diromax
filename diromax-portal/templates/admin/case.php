<?php
/**
 * Admin: one case — head, stages, tabs, active tab.
 *
 * @package Diromax\Portal
 *
 * @var array<string, mixed> $view
 */

declare( strict_types = 1 );

use Diromax\Portal\Admin\Admin;

defined( 'ABSPATH' ) || exit;

/** Case being viewed. @var \Diromax\Portal\Data\CaseRecord $case */
$case    = $view['case'];
$manager = $view['manager'];
$meta    = array();

if ( $manager instanceof WP_User ) {
	/* translators: %s: manager name. */
	$meta[] = sprintf( __( 'מנהל פרויקט: %s', 'diromax-portal' ), $manager->display_name );
}
foreach ( array( $case->property_type, $case->scope ) as $detail ) {
	if ( '' !== $detail ) {
		$meta[] = $detail;
	}
}

$header     = array(
	'current' => 'cases',
	'back'    => array( __( 'כל התיקים', 'diromax-portal' ), Admin::page_url( Admin::PAGE_CASES ) ),
	'eyebrow' => $case->number . ' · ' . ( $view['statuses'][ $case->status->value ] ?? '' ),
	'title'   => $case->title,
	'meta'    => $meta,
	'actions' => array(
		array(
			'label'   => __( '+ תשלום', 'diromax-portal' ),
			'url'     => add_query_arg( 'add', '1', Admin::case_url( $case->id, 'finance' ) ),
			'primary' => true,
		),
		array(
			'label' => __( '+ עדכון', 'diromax-portal' ),
			'url'   => add_query_arg( 'add', '1', Admin::case_url( $case->id, 'updates' ) ),
		),
		array(
			'label' => __( '+ מסמך', 'diromax-portal' ),
			'url'   => add_query_arg( 'add', '1', Admin::case_url( $case->id, 'documents' ) ),
		),
		array(
			'label' => __( '+ צילומים', 'diromax-portal' ),
			'url'   => add_query_arg( 'add', '1', Admin::case_url( $case->id, 'photos' ) ),
		),
		array(
			'label' => __( '+ החלטה', 'diromax-portal' ),
			'url'   => add_query_arg( 'add', '1', Admin::case_url( $case->id, 'decisions' ) ),
		),
		array(
			'label'   => __( 'צפייה כלקוח', 'diromax-portal' ),
			'url'     => (string) $view['portal'],
			'new_tab' => true,
		),
	),
);
$stages     = $view['steps'];
$stages_url = Admin::case_url( $case->id, 'details' ) . '#dxa-stages';
?>
<div class="wrap dxa">
	<?php require __DIR__ . '/parts/header.php'; ?>
	<?php require __DIR__ . '/parts/flash.php'; ?>
	<?php require __DIR__ . '/parts/stepper.php'; ?>

	<nav class="nav-tab-wrapper dxa-tabs" aria-label="<?php esc_attr_e( 'לשוניות התיק', 'diromax-portal' ); ?>">
		<?php foreach ( $view['tabs'] as $key => $label ) : ?>
			<?php $count = (int) ( $view['counts'][ 'group:' . $key ] ?? ( $view['counts'][ $key ] ?? 0 ) ); ?>
			<?php $here = $key === $view['top']; ?>
			<a href="<?php echo esc_url( Admin::case_url( $case->id, $key ) ); ?>" class="nav-tab<?php echo $here ? ' nav-tab-active' : ''; ?>"<?php echo $here ? ( array() === $view['subtabs'] && $key === $view['tab'] ? ' aria-current="page"' : ' aria-current="true"' ) : ''; ?>>
				<?php echo esc_html( $label ); ?>
				<?php if ( $count > 0 ) : ?>
					<span class="dxa-tabs__n"><?php echo esc_html( (string) $count ); ?></span>
				<?php endif; ?>
			</a>
		<?php endforeach; ?>
	</nav>

	<?php if ( array() !== $view['subtabs'] ) : ?>
		<nav class="dxa-subtabs" aria-label="<?php echo esc_attr( (string) ( $view['tabs'][ $view['top'] ] ?? '' ) ); ?>">
			<?php foreach ( $view['subtabs'] as $key => $label ) : ?>
				<?php $count = (int) ( $view['counts'][ $key ] ?? 0 ); ?>
				<a href="<?php echo esc_url( Admin::case_url( $case->id, $key ) ); ?>" class="dxa-subtabs__item"<?php echo $key === $view['tab'] ? ' aria-current="page"' : ''; ?>>
					<?php echo esc_html( $label ); ?>
					<?php if ( $count > 0 ) : ?>
						<span class="dxa-tabs__n"><?php echo esc_html( (string) $count ); ?></span>
					<?php endif; ?>
				</a>
			<?php endforeach; ?>
		</nav>
	<?php endif; ?>

	<div class="dxa-panel">
		<?php if ( array() === $view['subtabs'] && $view['top'] !== $view['tab'] ) : ?>
			<p class="dxa-up"><a href="<?php echo esc_url( Admin::case_url( $case->id, (string) $view['top'] ) ); ?>">
				<span aria-hidden="true">&rarr;</span>
				<?php
				/* translators: %s: tab name. */
				echo esc_html( sprintf( __( 'חזרה ל%s', 'diromax-portal' ), (string) ( $view['tabs'][ $view['top'] ] ?? '' ) ) );
				?>
			</a></p>
		<?php endif; ?>
		<?php require __DIR__ . '/tabs/' . $view['tab'] . '.php'; ?>
	</div>
</div>
