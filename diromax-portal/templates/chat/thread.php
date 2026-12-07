<?php
/**
 * Chat part: messages as bubbles, with a heading for each day (spec 31).
 * The viewer's side sits on the other edge, with a "read" mark once the
 * other side saw it. assets/js/chat.js builds the same markup for new
 * messages, from the template in chat/message.php.
 *
 * @package Diromax\Portal
 *
 * @var array<int, array<string, mixed>> $dx_list Messages, oldest first (MessageService::thread()).
 * @var int                              $dx_seen Last message the other side saw.
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

$dx_day    = '';
$dx_author = '';

foreach ( $dx_list as $dx_message ) {
	$dx_new_day = $dx_message['day'] !== $dx_day;
	$dx_who     = ! $dx_message['mine'] && ( $dx_new_day || $dx_message['author'] !== $dx_author );
	$dx_day     = (string) $dx_message['day'];
	$dx_author  = (string) $dx_message['author'];
	$dx_read    = (int) $dx_message['id'] <= $dx_seen;

	if ( $dx_new_day ) {
		printf( '<li class="dxc-day" data-dxc-day="%1$s"><span>%2$s</span></li>', esc_attr( $dx_day ), esc_html( (string) $dx_message['day_label'] ) );
	}

	require __DIR__ . '/message.php';
}
