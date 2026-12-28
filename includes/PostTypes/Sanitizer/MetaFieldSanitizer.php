<?php
/**
 * Przygotowanie wartości pól do zapisu w WordPressie.
 *
 * @package Rebroker
 */

declare(strict_types=1);

namespace Rebroker\PostTypes\Sanitizer;

use function sanitize_text_field;
use function sanitize_email;
use function sanitize_url;
use function absint;
use function filter_var;

/** Dobiera sposób oczyszczania danych do rodzaju pola. */
class MetaFieldSanitizer {

	/**
	 * Oczyszcza wartość po usunięciu ukośników dodanych przez WordPress.
	 *
	 * @param mixed  $value Wartość pola.
	 * @param string $type  Typ pola z konfiguracji.
	 * @return mixed
	 */
	public function sanitizeField( mixed $value, string $type ): mixed {
		return match ( $type ) {
			'text' => sanitize_text_field( $value ),
			'email' => sanitize_email( $value ),
			'url' => sanitize_url( $value ),
			'number' => sanitize_text_field( $value ),
			'integer', 'int' => absint( $value ),
			'textarea' => sanitize_text_field( $value ),
			'checkbox' => filter_var( $value, FILTER_VALIDATE_BOOLEAN ) ? 'tak' : '',
			'select' => sanitize_text_field( $value ),
			'agent_select' => absint( $value ),
			default => sanitize_text_field( $value ),
		};
	}
}
