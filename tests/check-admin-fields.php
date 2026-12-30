<?php
/**
 * Testy formularzy w jednorazowej instalacji WordPressa z aktywnym ZIP-em Rebroker.
 *
 * @package Rebroker
 */

defined( 'ABSPATH' ) || exit;

use Rebroker\PostTypes\Config\AgentMetaFields;
use Rebroker\PostTypes\Config\OfferMetaFields;
use Rebroker\PostTypes\Renderer\MetaBoxRenderer;
use Rebroker\PostTypes\Renderer\MetaColumn;

$check = static function ( bool $ok, string $message ): void {
	if ( ! $ok ) {
		throw new RuntimeException( $message );
	}
};

$agent = wp_insert_post(
	array(
		'post_type'   => 'agent',
		'post_status' => 'publish',
		'post_title'  => 'Agent testowy',
	)
);
$offer = wp_insert_post(
	array(
		'post_type'  => 'oferta',
		'post_title' => 'Test formularza',
	)
);
$check( $agent && $offer, 'Nie udało się utworzyć wpisów testowych.' );

$save = static function ( int $id, array $fields ): void {
	$previous = $_POST;
	try {
		$_POST = wp_slash( $fields );
		do_action( 'save_post_' . get_post_type( $id ), $id, get_post( $id ), true );
	} finally {
		$_POST = $previous;
	}
};

update_post_meta( $agent, 'idAgent', 'CRM-1' );
$save(
	$agent,
	array(
		'agent_meta_box_nonce' => wp_create_nonce( 'agent_meta_box' ),
		'idAgent'              => 'CRM-2',
		'name'                 => "<b>O'Neil</b>",
		'email'                => 'agent@example.invalid',
	)
);
$check( get_post_meta( $agent, 'name', true ) === "O'Neil", 'Błędny zapis tekstu w formularzu agenta.' );
$check( get_post_meta( $agent, 'email', true ) === 'agent@example.invalid', 'Błędny zapis adresu e-mail.' );
$check( 'CRM-1' === get_post_meta( $agent, 'idAgent', true ), 'Formularz zmienił identyfikator agenta z CRM.' );

$nonce = wp_create_nonce( 'oferta_meta_box' );
$save(
	$offer,
	array(
		'oferta_meta_box_nonce' => $nonce,
		'sign'                  => 'A\\B',
		'idAgent'               => (string) $agent,
		'price'                 => '<b>123.45</b>',
		'idCurrency'            => 'PLN',
		'mapLatitude'           => '51.0',
		'virtualTour'           => 'https://example.invalid/a%20b',
		'isFurnished'           => '1',
	)
);
$check( get_post_meta( $offer, 'sign', true ) === 'A\\B', 'Utracono ukośnik w sygnaturze.' );
$check( get_post_meta( $offer, 'price', true ) === '123.45', 'Zmieniła się cena oferty.' );
$check( get_post_meta( $offer, 'virtualTour', true ) === 'https://example.invalid/a%20b', 'Zmienił się adres URL.' );
$check( get_post_meta( $offer, 'isFurnished', true ) === 'tak', 'Nie zapisano zaznaczenia.' );
foreach ( array( array(), array( 'oferta_meta_box_nonce' => 'invalid' ), array( 'oferta_meta_box_nonce' => array( $nonce ) ) ) as $invalid ) {
	$save( $offer, $invalid + array( 'sign' => 'zmiana' ) );
}
$check( get_post_meta( $offer, 'sign', true ) === 'A\\B', 'Zapisano formularz bez poprawnego nonce.' );
$check( get_post_meta( $offer, 'isFurnished', true ) === 'tak', 'Usunięto zaznaczenie bez poprawnego nonce.' );

$admin = get_current_user_id();
wp_set_current_user( 0 );
try {
	$save(
		$offer,
		array(
			'oferta_meta_box_nonce' => wp_create_nonce( 'oferta_meta_box' ),
			'sign'                  => 'zmiana',
		)
	);
} finally {
	wp_set_current_user( $admin );
}
$check( get_post_meta( $offer, 'sign', true ) === 'A\\B', 'Zapisano formularz bez uprawnień.' );

$render = static function ( int $id, string $config, string $group ): string {
	$action   = get_post_type( $id ) . '_meta_box';
	$renderer = new MetaBoxRenderer( new $config(), $action, $action . '_nonce' );
	ob_start();
	$renderer->render( get_post( $id ), array( 'args' => array( 'id' => $group ) ) );
	return ob_get_clean();
};
$check( str_contains( $render( $agent, AgentMetaFields::class, 'api_info' ), 'readonly' ), 'Brak atrybutu readonly.' );
$location = $render( $offer, OfferMetaFields::class, 'location' );
$check( str_contains( $location, 'min="-90"' ) && str_contains( $location, 'max="90"' ), 'Brak zakresu współrzędnych.' );
update_post_meta( $offer, 'inaccurateLocation', '1' );
$other = $render( $offer, OfferMetaFields::class, 'other_info' );
$check( preg_match( '/<input\b(?=[^>]*name="inaccurateLocation")[^>]*\bchecked\b/', $other ) === 1, 'Ukrycie ulicy z CRM nie jest zaznaczone.' );
$assignment = $render( $offer, OfferMetaFields::class, 'assignment' );
$check(
	str_contains( $assignment, 'required' ) && str_contains( $assignment, 'selected' )
	&& str_contains( $assignment, 'Agent testowy' ),
	'Brak zaznaczonego agenta.'
);

$save(
	$offer,
	array(
		'oferta_meta_box_nonce' => $nonce,
		'price'                 => array( '123' ),
	)
);
$check( get_post_meta( $offer, 'price', true ) === '123.45', 'Zapisano tablicę w polu ceny.' );
$check( ! metadata_exists( 'post', $offer, 'isFurnished' ), 'Nie usunięto odznaczonego pola.' );

$save(
	$offer,
	array(
		'oferta_meta_box_nonce' => $nonce,
		'price'                 => 'błąd',
		'idCurrency'            => 'XYZ',
		'mapLatitude'           => '91',
	)
);
$check( '123.45' === get_post_meta( $offer, 'price', true ), 'Nieprawidłowa cena zastąpiła poprzednią.' );
$check( 'PLN' === get_post_meta( $offer, 'idCurrency', true ), 'Zapisano walutę spoza listy.' );
$check( '51.0' === get_post_meta( $offer, 'mapLatitude', true ), 'Zapisano niepoprawną szerokość geograficzną.' );

$column = MetaColumn::sortable( 'Numer', 'sign' );
$check( 'sign' === $column['meta_key'], 'Brak klucza sortowania kolumny.' );
delete_post_meta( $offer, 'sign' );
foreach ( array( '0', '<b>test</b>', array( 'stare dane' ) ) as $value ) {
	add_post_meta( $offer, 'sign', $value );
}
ob_start();
$column['function']( get_post( $offer ) );
$check( '0, &lt;b&gt;test&lt;/b&gt;' === ob_get_clean(), 'Niepoprawne wyświetlanie danych w kolumnie.' );

wp_delete_post( $offer, true );
wp_delete_post( $agent, true );
WP_CLI::success( 'Zapis i wyświetlanie pól ofert i agentów działają poprawnie.' );
