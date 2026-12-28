<?php
/**
 * Obsługa zapisu metadanych w panelu WordPressa.
 *
 * @package Rebroker
 */

declare(strict_types=1);

namespace Rebroker\PostTypes;

/** Wspólne reguły dla ofert i agentów. */
trait SavesMetaFields {

	/**
	 * Zapisuje pola zdefiniowane w konfiguracji danego formularza.
	 *
	 * @param int $post_id Identyfikator edytowanego wpisu.
	 */
	public function save_meta_fields( int $post_id ): void {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! isset( $_POST[ self::NONCE_NAME ] ) || ! is_string( $_POST[ self::NONCE_NAME ] ) ) {
			return;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) );
		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		foreach ( $this->config::getFields() as $fields ) {
			foreach ( $fields as $key => $field ) {
				// Pole zarządzane przez CRM pozostaje tylko do odczytu również podczas zapisu.
				if ( isset( $field['attributes']['readonly'] ) || ! current_user_can( 'edit_post_meta', $post_id, $key ) ) {
					continue;
				}
				$type = $field['type'] ?? 'text';
				if ( ! isset( $_POST[ $key ] ) ) {
					if ( 'checkbox' === $type ) {
						delete_post_meta( $post_id, $key );
					}
					continue;
				}
				if ( ! is_string( $_POST[ $key ] ) ) {
					continue;
				}

				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- MetaFieldSanitizer oczyszcza tekst zgodnie z typem pola z konfiguracji.
				$value = $this->sanitizer->sanitizeField( wp_unslash( $_POST[ $key ] ), $type );
				if ( '' !== $value && 'select' === $type && ! isset( $field['options'][ $value ] ) ) {
					continue;
				}
				if ( '' !== $value && 'number' === $type ) {
					$limits = $field['attributes'] ?? array();
					if ( ! is_numeric( $value ) || ! is_finite( (float) $value )
						|| $value < ( $limits['min'] ?? -INF ) || $value > ( $limits['max'] ?? INF ) ) {
						continue;
					}
				}
				update_post_meta( $post_id, $key, wp_slash( $value ) );
			}
		}
	}
}
