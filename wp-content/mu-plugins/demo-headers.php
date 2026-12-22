<?php
/**
 * Plugin Name: Klosz i Spółka: demo headers
 * Description: Tells browsers to load nothing from other servers. Pages for visitors only: the editor needs more.
 *
 * @package Klosz
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'wp_headers',
	static function ( array $headers ): array {
		$allowed = array(
			"default-src 'self'",
			// WordPress prints its settings, styles and the import map inside the page.
			"script-src 'self' 'unsafe-inline'",
			"style-src 'self' 'unsafe-inline'",
			// WordPress checks in a worker whether the browser draws emoji.
			"worker-src 'self' blob:",
			"img-src 'self' data:",
			"object-src 'none'",
			"base-uri 'self'",
			"form-action 'self'",
			"frame-ancestors 'self'",
		);

		return array( 'Content-Security-Policy' => implode( '; ', $allowed ) ) + $headers;
	}
);
