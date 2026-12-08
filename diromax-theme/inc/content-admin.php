<?php
/**
 * "תוכן האתר": the admin screen that edits every text on the site.
 *
 * One tab per group of inc/content-schema.php, one form per tab. Saving
 * stores only the fields that differ from the design's text, and a field
 * left empty returns to it. Each save and reset is written to a change log
 * (who, when, which fields) shown under the form.
 *
 * Loaded only in the admin (functions.php).
 *
 * @package Diromax
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Option holding the change log, newest first. Not autoloaded. */
const DX_CONTENT_LOG_OPTION = 'dx_content_log';

/** Entries kept in the change log. */
const DX_CONTENT_LOG_MAX = 50;

/** Longest text a field accepts, in characters. */
const DX_CONTENT_MAX_TEXT = 1000;

/** Most items in a list and most rows in a repeating field. */
const DX_CONTENT_MAX_ITEMS = 40;

/**
 * Register the screen.
 *
 * @return void
 */
function dx_content_menu() {
	add_menu_page(
		__( 'תוכן האתר', 'diromax' ),
		__( 'תוכן האתר', 'diromax' ),
		'edit_theme_options',
		'dx-content',
		'dx_content_screen',
		'dashicons-edit-page',
		59
	);
}
add_action( 'admin_menu', 'dx_content_menu' );

/**
 * Every field of a group, flattened to key => definition.
 *
 * @param string $group Group key.
 * @return array<string, array<int, mixed>>
 */
function dx_content_fields( $group ) {
	$schema = dx_content_schema();
	$fields = array();

	foreach ( $schema[ $group ]['sections'] ?? array() as $section ) {
		$fields += $section['fields'];
	}

	return $fields;
}

/**
 * Clean one single-line or paragraph value.
 *
 * @param mixed $value     Raw value, already unslashed.
 * @param bool  $paragraph Whether line breaks are kept.
 * @return string
 */
function dx_content_clean_text( $value, $paragraph = false ) {
	$value = is_scalar( $value ) ? (string) $value : '';
	$value = $paragraph ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );

	return trim( mb_substr( $value, 0, DX_CONTENT_MAX_TEXT ) );
}

/**
 * Clean one submitted value according to its field type.
 *
 * Returns null when nothing usable was sent, which means "use the default":
 * an empty text, an empty list and a list of empty rows never reach the site.
 *
 * @param mixed            $value Raw value, already unslashed.
 * @param array<int,mixed> $field Field definition from the schema.
 * @return string|array<int, mixed>|null
 */
function dx_content_clean( $value, array $field ) {
	$type = (string) ( $field[1] ?? 'text' );

	if ( 'list' === $type ) {
		$lines = preg_split( '/\R/u', is_scalar( $value ) ? (string) $value : '' );
		$items = array();

		foreach ( false === $lines ? array() : $lines as $line ) {
			$line = dx_content_clean_text( $line );

			if ( '' !== $line ) {
				$items[] = $line;
			}
		}

		return $items ? array_slice( $items, 0, DX_CONTENT_MAX_ITEMS ) : null;
	}

	if ( 'rows' === $type ) {
		$cols = is_array( $field[3] ?? null ) ? array_keys( $field[3] ) : array();
		$rows = array();

		foreach ( is_array( $value ) ? $value : array() as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$clean = array();
			foreach ( $cols as $col ) {
				$clean[ $col ] = dx_content_clean_text( $row[ $col ] ?? '', true );
			}

			if ( '' !== implode( '', $clean ) ) {
				$rows[] = $clean;
			}
		}

		return $rows ? array_slice( $rows, 0, DX_CONTENT_MAX_ITEMS ) : null;
	}

	$text = dx_content_clean_text( $value, 'textarea' === $type );

	return '' === $text ? null : $text;
}

/**
 * Save handler for one tab: capability, nonce, then only what differs from
 * the defaults is stored.
 *
 * @return void
 */
function dx_content_save() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'אין לך הרשאה לערוך את תוכן האתר.', 'diromax' ), '', array( 'response' => 403 ) );
	}

	$group  = isset( $_POST['dx_group'] ) ? sanitize_key( wp_unslash( $_POST['dx_group'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the nonce is per group, checked right below.
	$schema = dx_content_schema();

	if ( ! isset( $schema[ $group ] ) ) {
		wp_die( esc_html__( 'מקטע לא מוכר.', 'diromax' ), '', array( 'response' => 400 ) );
	}

	check_admin_referer( 'dx_content_' . $group );

	$stored = get_option( DX_CONTENT_OPTION, array() );
	$stored = is_array( $stored ) ? $stored : array();
	$before = is_array( $stored[ $group ] ?? null ) ? $stored[ $group ] : array();

	if ( isset( $_POST['dx_reset'] ) ) {
		unset( $stored[ $group ] );
		dx_content_store( $stored );
		dx_content_log( 'reset', $group, array_keys( $before ) );
		dx_content_redirect( $group, 'reset' );
	}

	$defaults = dx_content_defaults( $group );
	$posted   = isset( $_POST['dx'] ) && is_array( $_POST['dx'] ) ? wp_unslash( $_POST['dx'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each field is cleaned by its type in dx_content_clean().
	$clean    = array();

	foreach ( dx_content_fields( $group ) as $key => $field ) {
		$value = dx_content_clean( $posted[ $key ] ?? null, $field );

		if ( null !== $value && ( $defaults[ $key ] ?? null ) !== $value ) {
			$clean[ $key ] = $value;
		}
	}

	if ( $clean ) {
		$stored[ $group ] = $clean;
	} else {
		unset( $stored[ $group ] );
	}

	dx_content_store( $stored );

	$changed = array();
	foreach ( array_unique( array_merge( array_keys( $before ), array_keys( $clean ) ) ) as $key ) {
		if ( ( $before[ $key ] ?? null ) !== ( $clean[ $key ] ?? null ) ) {
			$changed[] = $key;
		}
	}

	if ( $changed ) {
		dx_content_log( 'save', $group, $changed );
	}

	dx_content_redirect( $group, 'saved' );
}
add_action( 'admin_post_dx_save_content', 'dx_content_save' );

/**
 * Store the client's texts and clear page caches, so visitors see them now.
 *
 * Autoloaded: every page reads it, and it holds only what the client changed.
 *
 * @param array<string, mixed> $stored Group => field => value.
 * @return void
 */
function dx_content_store( array $stored ) {
	if ( $stored ) {
		update_option( DX_CONTENT_OPTION, $stored, true );
	} else {
		delete_option( DX_CONTENT_OPTION );
	}

	dx_content_purge_page_cache();
}

/**
 * Clear the full-page caches the standard lists (LiteSpeed Cache, WP Rocket).
 * Cloudflare APO and other plugins purge on their own hooks or by TTL.
 *
 * @return void
 */
function dx_content_purge_page_cache() {
	do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache API.

	if ( function_exists( 'rocket_clean_domain' ) ) {
		rocket_clean_domain();
	}
}

/**
 * Add an entry to the change log.
 *
 * @param string            $action 'save' or 'reset'.
 * @param string            $group  Group key.
 * @param array<int, mixed> $keys   Field keys that changed.
 * @return void
 */
function dx_content_log( $action, $group, array $keys ) {
	$log = get_option( DX_CONTENT_LOG_OPTION, array() );
	$log = is_array( $log ) ? $log : array();

	array_unshift(
		$log,
		array(
			'at'     => time(),
			'user'   => get_current_user_id(),
			'action' => $action,
			'group'  => $group,
			'fields' => array_values( array_map( 'strval', $keys ) ),
		)
	);

	update_option( DX_CONTENT_LOG_OPTION, array_slice( $log, 0, DX_CONTENT_LOG_MAX ), false );
}

/**
 * Back to the tab with a status flag.
 *
 * @param string $group  Group key.
 * @param string $status 'saved' or 'reset'.
 * @return never
 */
function dx_content_redirect( $group, $status ) {
	wp_safe_redirect(
		add_query_arg(
			array(
				'page'      => 'dx-content',
				'tab'       => $group,
				'dx_status' => $status,
			),
			admin_url( 'admin.php' )
		)
	);
	exit;
}

/**
 * One field: its label, its input and, when changed, the design's text.
 *
 * @param string           $group Group key.
 * @param string           $key   Field key.
 * @param array<int,mixed> $field Field definition.
 * @param mixed            $value Current value.
 * @return void
 */
function dx_content_field( $group, $key, array $field, $value ) {
	$label   = (string) ( $field[0] ?? $key );
	$type    = (string) ( $field[1] ?? 'text' );
	$default = $field[2] ?? '';
	$id      = 'dx-' . $group . '-' . $key;
	$name    = 'dx[' . $key . ']';
	$changed = $value !== $default;
	?>
	<tr>
		<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></th>
		<td>
			<?php if ( 'text' === $type ) : ?>
				<input type="text" class="large-text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( is_string( $value ) ? $value : '' ); ?>" maxlength="<?php echo (int) DX_CONTENT_MAX_TEXT; ?>">
			<?php elseif ( 'textarea' === $type ) : ?>
				<textarea class="large-text" rows="3" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" maxlength="<?php echo (int) DX_CONTENT_MAX_TEXT; ?>"><?php echo esc_textarea( is_string( $value ) ? $value : '' ); ?></textarea>
			<?php elseif ( 'list' === $type ) : ?>
				<textarea class="large-text" rows="<?php echo (int) max( 4, count( (array) $value ) + 1 ); ?>" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" aria-describedby="<?php echo esc_attr( $id . '-hint' ); ?>"><?php echo esc_textarea( implode( "\n", array_map( 'strval', (array) $value ) ) ); ?></textarea>
				<p class="description" id="<?php echo esc_attr( $id . '-hint' ); ?>"><?php esc_html_e( 'אפשרות אחת בכל שורה.', 'diromax' ); ?></p>
			<?php elseif ( 'rows' === $type ) : ?>
				<?php dx_content_rows_field( $id, $key, $label, $field, (array) $value ); ?>
			<?php endif; ?>
			<?php if ( $changed && is_string( $default ) ) : ?>
				<p class="description dx-content-was"><?php esc_html_e( 'הטקסט המקורי:', 'diromax' ); ?> <?php echo esc_html( $default ); ?></p>
			<?php elseif ( $changed ) : ?>
				<p class="description dx-content-was"><?php esc_html_e( 'שונה מהמקור. "החזרת הלשונית לטקסט המקורי" מחזירה אותו.', 'diromax' ); ?></p>
			<?php endif; ?>
		</td>
	</tr>
	<?php
}

/**
 * A repeating field: one table row per item, with add and remove buttons.
 *
 * @param string            $id    Base id.
 * @param string            $key   Field key.
 * @param string            $label Field label.
 * @param array<int, mixed> $field Field definition.
 * @param array<int, mixed> $rows  Current rows.
 * @return void
 */
function dx_content_rows_field( $id, $key, $label, array $field, array $rows ) {
	$cols = is_array( $field[3] ?? null ) ? array_map( 'strval', $field[3] ) : array();
	?>
	<table class="widefat striped dx-rep" id="<?php echo esc_attr( $id ); ?>" tabindex="-1" data-dx-rows="<?php echo esc_attr( $key ); ?>">
		<caption class="screen-reader-text"><?php echo esc_html( $label ); ?></caption>
		<thead>
			<tr>
				<?php foreach ( $cols as $col_label ) : ?>
					<th scope="col"><?php echo esc_html( $col_label ); ?></th>
				<?php endforeach; ?>
				<th scope="col" class="dx-rep__act"><?php esc_html_e( 'פעולה', 'diromax' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( array_values( $rows ) as $index => $row ) : ?>
				<tr>
					<?php foreach ( $cols as $col => $col_label ) : ?>
						<?php $cell = $id . '-' . $index . '-' . $col; ?>
						<td>
							<label class="screen-reader-text" for="<?php echo esc_attr( $cell ); ?>"><?php echo esc_html( $col_label . ' ' . ( $index + 1 ) ); ?></label>
							<textarea rows="4" class="large-text" id="<?php echo esc_attr( $cell ); ?>" name="<?php echo esc_attr( 'dx[' . $key . '][' . $index . '][' . $col . ']' ); ?>" maxlength="<?php echo (int) DX_CONTENT_MAX_TEXT; ?>"><?php echo esc_textarea( is_array( $row ) && is_scalar( $row[ $col ] ?? null ) ? (string) $row[ $col ] : '' ); ?></textarea>
						</td>
					<?php endforeach; ?>
					<td class="dx-rep__act"><button type="button" class="button-link dx-rep__del"><?php esc_html_e( 'מחיקה', 'diromax' ); ?></button></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<p><button type="button" class="button dx-rep__add" data-dx-add="<?php echo esc_attr( $key ); ?>" data-dx-cols="<?php echo esc_attr( (string) wp_json_encode( $cols ) ); ?>" data-dx-remove="<?php esc_attr_e( 'מחיקה', 'diromax' ); ?>"><?php esc_html_e( 'הוספת שורה', 'diromax' ); ?></button></p>
	<?php
}

/**
 * The screen.
 *
 * @return void
 */
function dx_content_screen() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'אין לך הרשאה לגשת לעמוד הזה.', 'diromax' ), '', array( 'response' => 403 ) );
	}

	$schema = dx_content_schema();
	$tab    = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only navigation.
	$status = isset( $_GET['dx_status'] ) ? sanitize_key( wp_unslash( $_GET['dx_status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only status flag.

	if ( ! isset( $schema[ $tab ] ) ) {
		$tab = (string) array_key_first( $schema );
	}

	$group     = $schema[ $tab ];
	$overrides = dx_content_overrides();
	$mine      = is_array( $overrides[ $tab ] ?? null ) ? $overrides[ $tab ] : array();
	?>
	<div class="wrap dx-content" dir="rtl" lang="he">
		<h1><?php esc_html_e( 'תוכן האתר', 'diromax' ); ?></h1>

		<?php if ( 'saved' === $status ) : ?>
			<div class="notice notice-success" role="status"><p><?php esc_html_e( 'התוכן נשמר ומופיע באתר.', 'diromax' ); ?></p></div>
		<?php elseif ( 'reset' === $status ) : ?>
			<div class="notice notice-success" role="status"><p><?php esc_html_e( 'הלשונית חזרה לטקסטים המקוריים של העיצוב.', 'diromax' ); ?></p></div>
		<?php endif; ?>

		<div class="dx-content-help">
			<p><?php esc_html_e( 'כל טקסט שמופיע באתר נמצא כאן, לפי העמודים והמקטעים. משנים, לוחצים "שמירת התוכן", והשינוי מופיע באתר מיד.', 'diromax' ); ?></p>
			<p><?php esc_html_e( 'שדה ריק חוזר לטקסט המקורי של העיצוב. מתחת לכל שדה ששונה מוצג הטקסט המקורי. כל שמירה נרשמת ביומן השינויים בתחתית העמוד.', 'diromax' ); ?></p>
		</div>

		<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'עמודי האתר', 'diromax' ); ?>">
			<?php foreach ( $schema as $key => $item ) : ?>
				<a class="nav-tab<?php echo $key === $tab ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=dx-content&tab=' . $key ) ); ?>"<?php echo $key === $tab ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $item['label'] ); ?></a>
			<?php endforeach; ?>
		</nav>

		<?php if ( '' !== $group['note'] ) : ?>
			<p class="description dx-content-note"><?php echo esc_html( $group['note'] ); ?></p>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="dx_save_content">
			<input type="hidden" name="dx_group" value="<?php echo esc_attr( $tab ); ?>">
			<?php wp_nonce_field( 'dx_content_' . $tab ); ?>

			<?php foreach ( $group['sections'] as $section ) : ?>
				<h2 class="dx-content-section"><?php echo esc_html( $section['label'] ); ?></h2>
				<table class="form-table" role="presentation">
					<tbody>
						<?php
						foreach ( $section['fields'] as $key => $field ) {
							dx_content_field( $tab, $key, $field, $mine[ $key ] ?? ( $field[2] ?? '' ) );
						}
						?>
					</tbody>
				</table>
			<?php endforeach; ?>

			<p class="submit dx-content-submit">
				<?php submit_button( __( 'שמירת התוכן', 'diromax' ), 'primary', 'submit', false ); ?>
				<button type="submit" name="dx_reset" value="1" class="button" data-dx-confirm="<?php esc_attr_e( 'להחזיר את כל הטקסטים בלשונית הזו לטקסט המקורי של העיצוב?', 'diromax' ); ?>"><?php esc_html_e( 'החזרת הלשונית לטקסט המקורי', 'diromax' ); ?></button>
			</p>
		</form>

		<?php dx_content_log_table( $schema ); ?>
	</div>
	<?php
}

/**
 * The change log: who changed which texts, and when.
 *
 * @param array<string, array<string, mixed>> $schema Content schema.
 * @return void
 */
function dx_content_log_table( array $schema ) {
	$log = get_option( DX_CONTENT_LOG_OPTION, array() );
	$log = is_array( $log ) ? $log : array();
	?>
	<h2><?php esc_html_e( 'יומן שינויים', 'diromax' ); ?></h2>
	<?php if ( ! $log ) : ?>
		<p><?php esc_html_e( 'עוד לא נשמרו שינויים.', 'diromax' ); ?></p>
		<?php
		return;
	endif;
	?>
	<table class="widefat striped dx-content-log">
		<thead>
			<tr>
				<th scope="col"><?php esc_html_e( 'מתי', 'diromax' ); ?></th>
				<th scope="col"><?php esc_html_e( 'מי', 'diromax' ); ?></th>
				<th scope="col"><?php esc_html_e( 'לשונית', 'diromax' ); ?></th>
				<th scope="col"><?php esc_html_e( 'מה', 'diromax' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $log as $entry ) : ?>
				<?php
				if ( ! is_array( $entry ) ) {
					continue;
				}
				$group  = (string) ( $entry['group'] ?? '' );
				$fields = dx_content_fields( $group );
				$user   = get_userdata( (int) ( $entry['user'] ?? 0 ) );
				$names  = array();
				foreach ( (array) ( $entry['fields'] ?? array() ) as $key ) {
					$names[] = (string) ( $fields[ $key ][0] ?? $key );
				}
				?>
				<tr>
					<td><?php echo esc_html( (string) wp_date( 'j.n.Y H:i', (int) ( $entry['at'] ?? 0 ) ) ); ?></td>
					<td><?php echo esc_html( $user ? $user->display_name : '—' ); ?></td>
					<td><?php echo esc_html( (string) ( $schema[ $group ]['label'] ?? $group ) ); ?></td>
					<td>
						<?php
						if ( 'reset' === ( $entry['action'] ?? '' ) ) {
							esc_html_e( 'החזרה לטקסט המקורי', 'diromax' );
						} else {
							echo esc_html( implode( ' · ', array_slice( $names, 0, 8 ) ) . ( count( $names ) > 8 ? ' …' : '' ) );
						}
						?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}

/**
 * Screen styles and the add and remove buttons of repeating fields.
 * Loaded only on this screen.
 *
 * @param string $hook Current admin page.
 * @return void
 */
function dx_content_admin_assets( $hook ) {
	if ( 'toplevel_page_dx-content' !== $hook ) {
		return;
	}

	$css = '.dx-content-help{max-width:760px}'
		. 'body:not(.rtl) .dx-content .nav-tab{float:right;margin:0 0 0 .5em}'
		. '.dx-content .form-table th{width:260px}'
		. '.dx-content-section{margin:32px 0 0;padding-top:16px;border-top:1px solid #c3c4c7}'
		. '.dx-content-was{color:#50575e}'
		. '.dx-rep td{vertical-align:top}'
		. '.dx-rep th:first-child{width:34%}'
		. '.dx-rep__act{width:90px;text-align:center}'
		. '.dx-rep__del{color:#b32d2e}'
		. '.dx-content-submit{position:sticky;bottom:0;z-index:2;background:#f0f0f1;padding:12px 0;margin:0}'
		. '.dx-content-submit .button{margin-inline-end:8px}'
		. '.dx-content-log{max-width:1100px}';
	wp_register_style( 'dx-content-admin', false, array(), DX_VERSION );
	wp_enqueue_style( 'dx-content-admin' );
	wp_add_inline_style( 'dx-content-admin', $css );

	$js = <<<'JS'
(function () {
	'use strict';
	document.addEventListener('click', function (event) {
		var target = event.target instanceof Element ? event.target : null;
		if (!target) { return; }

		var confirmButton = target.closest('[data-dx-confirm]');
		if (confirmButton && !window.confirm(confirmButton.getAttribute('data-dx-confirm') || '')) {
			event.preventDefault();
			return;
		}

		var remove = target.closest('.dx-rep__del');
		if (remove) {
			event.preventDefault();
			var row = remove.closest('tr');
			var table = remove.closest('table');
			if (row) { row.remove(); }
			if (table instanceof HTMLElement) { table.focus(); }
			return;
		}

		var add = target.closest('.dx-rep__add');
		if (!add) { return; }
		event.preventDefault();

		var key = add.getAttribute('data-dx-add') || '';
		var cols = JSON.parse(add.getAttribute('data-dx-cols') || '{}');
		var body = document.querySelector('[data-dx-rows="' + key + '"] tbody');
		if (!body) { return; }

		var index = Date.now();
		var tr = document.createElement('tr');
		Object.keys(cols).forEach(function (col) {
			var td = document.createElement('td');
			var area = document.createElement('textarea');
			area.rows = 4;
			area.className = 'large-text';
			area.name = 'dx[' + key + '][' + index + '][' + col + ']';
			area.setAttribute('aria-label', cols[col]);
			td.appendChild(area);
			tr.appendChild(td);
		});

		var act = document.createElement('td');
		act.className = 'dx-rep__act';
		var del = document.createElement('button');
		del.type = 'button';
		del.className = 'button-link dx-rep__del';
		del.textContent = add.getAttribute('data-dx-remove') || 'מחיקה';
		act.appendChild(del);
		tr.appendChild(act);
		body.appendChild(tr);

		var first = tr.querySelector('textarea');
		if (first) { first.focus(); }
	});
})();
JS;
	wp_register_script( 'dx-content-admin', false, array(), DX_VERSION, true );
	wp_enqueue_script( 'dx-content-admin' );
	wp_add_inline_script( 'dx-content-admin', $js );
}
add_action( 'admin_enqueue_scripts', 'dx_content_admin_assets' );
