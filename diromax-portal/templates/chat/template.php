<?php
/**
 * Chat part: the empty bubble assets/js/chat.js copies for each new
 * message (spec 31).
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

$dx_message = null;
$dx_who     = false;
$dx_read    = false;
?>
<template data-dxc-tpl><?php require __DIR__ . '/message.php'; ?></template>
