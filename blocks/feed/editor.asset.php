<?php
/**
 * The editor script's dependencies (it's plain JavaScript, with no build step).
 *
 * @package PulseQuestionCompanion
 */

return array(
	'dependencies' => array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-server-side-render' ),
	'version'      => (string) filemtime( __DIR__ . '/editor.js' ),
);
