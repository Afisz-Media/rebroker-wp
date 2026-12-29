[English](../en/developers.md) · [Polski](../pl/developers.md) · [Projekt](../../README.pl.md)

# Budowa strony nieruchomości

[Instrukcja](README.md) · [REST API](api.md) · [Słownik pól](fields.md)

Rebroker rejestruje typy wpisów `oferta` i `agent`. W klasycznym motywie zacznij od `archive-oferta.php`, `single-oferta.php` i `single-agent.php`. W motywie blokowym możesz użyć odpowiednich szablonów w `templates/`. Motyw Rebroker jest opcjonalny. Jeśli używasz własnych szablonów, pozostaw widoki wtyczki wyłączone.

## Edycja gotowych widoków

W **Rebroker → Widoki strony** wybierz zakładkę i rozwiń edycję HTML. Pola dostępne dla tego widoku znajdziesz nad kodem. Zachowaj `{{title}}`. Na liście znacznik `{{#items}}` otwiera powtarzaną kartę, a `{{/items}}` ją zamyka. Karta oferty jest też używana na profilu agenta. Poza kartą pozostaw `{{pagination}}`, aby można było przejść na kolejne strony. Zmiany dotyczą bieżącego motywu i są przechowywane w bazie WordPressa.

Dozwolone są `article aside section div span p h1–h6 strong em ul ol li small header footer br hr`. Dla znaczników parzystych można podać atrybut `class="moja-klasa"`. Style dodaj w motywie, ograniczając selektory do `.rbv`. Wstawiaj pola tylko między znacznikami. Edytor nie wykonuje PHP, skryptów ani shortcode’ów. Limit wynosi 20 000 bajtów.

## Wyświetlanie oferty

Umieść ten fragment w pętli WordPressa w szablonie PHP. Wyświetlaj wyłącznie informacje przeznaczone do publikacji. Zabezpiecz wartości na wyjściu i sprawdź status profilu agenta przed pokazaniem odnośnika.

```php
<?php
$listing = get_the_ID();
$price   = get_post_meta( $listing, 'price', true );
$agent   = (int) get_post_meta( $listing, 'idAgent', true );

echo '<h2>' . esc_html( get_the_title() ) . '</h2>';
echo '<p>' . esc_html( get_post_meta( $listing, 'cityName', true ) ) . '</p>';
if ( is_numeric( $price ) ) {
    $currency = get_post_meta( $listing, 'idCurrency', true );
    echo '<p>' . esc_html( number_format_i18n( (float) $price, 2 ) . ' ' . $currency ) . '</p>';
}
if ( $agent && 'agent' === get_post_type( $agent ) && 'publish' === get_post_status( $agent ) ) {
    echo '<a href="' . esc_url( get_permalink( $agent ) ) . '">' . esc_html( get_the_title( $agent ) ) . '</a>';
}
?>
```

Identyfikator agenta w CRM pobierzesz przez `get_post_meta( $agent, 'idAgent', true )`. Profil zawiera też `phone` i `email`. Szczegółowość lokalizacji zależy od eksportu. Przykładowo `cityName` to miejscowość, `quarterName` oznacza dzielnicę lub osiedle, a `districtName` to powiat. Sprawdź zgodę na publikację ulicy (`street`) i współrzędnych (`mapLatitude`, `mapLongitude`).

## Filtrowanie katalogu

Wyszukaj opublikowane trzypokojowe nieruchomości w Krakowie w cenie 700–720 tys. zł. Dla formularza użytkownika sprawdzaj zakresy i walutę, oczyszczaj nazwę miejscowości i ustal listę dozwolonych kluczy w kodzie.

```php
<?php
$listings = new WP_Query( [
    'post_type'   => 'oferta',
    'post_status' => 'publish',
    'meta_query'  => [
        [ 'key' => 'price', 'value' => [ 700000, 720000 ], 'type' => 'NUMERIC', 'compare' => 'BETWEEN' ],
        [ 'key' => 'idCurrency', 'value' => 'PLN' ],
        [ 'key' => 'rooms', 'value' => 3, 'type' => 'NUMERIC' ],
        [ 'key' => 'cityName', 'value' => 'Kraków' ],
    ],
] );
while ( $listings->have_posts() ) {
    $listings->the_post();
    echo '<a href="' . esc_url( get_permalink() ) . '">' . esc_html( get_the_title() ) . '</a>';
}
wp_reset_postdata();
?>
```

Dla ułamkowego metrażu w `area` użyj `DECIMAL(12,2)`. Zmierz czas zapytania na reprezentatywnej liczbie ofert. Dla kategorii sprawdź terminy taksonomii `offer_type`, np. `mieszkania`, `domy` i `dzialki`. Wartość `idCategory` zachowuje polską pisownię, np. `Mieszkania`. Zanim oprzesz filtry na taksonomii, sprawdź powiązania po imporcie z konta używanego do synchronizacji.

## ACF i ponowny import

1. Dodaj grupę pól ACF dla typu `oferta`. Utwórz pole tekstowe `office_badge` na własną etykietę. Odczytaj ją przez `get_field( 'office_badge', $listing )`. Zabezpiecz wartość przed wyświetleniem.
2. Używaj nazw innych niż [klucze importu](fields.md). Wartości z importu odczytuj przez `get_post_meta()`. Rebroker nie rejestruje pól ACF ani nie mapuje na nie automatycznie dowolnych pól CRM. Jeśli chcesz kopiować wartość do oddzielnego pola ACF, dodaj mapowanie we własnym kodzie. Dla nowych wpisów z importu skorzystaj z `wp_after_insert_post`, ponieważ `save_post` może wykonać się przed zapisem kompletu pól. Aktualizacja pojedynczego pola przez API zapisuje metadane bezpośrednio.
3. Ponów import z tym samym ID z CRM. Sprawdź ID wpisu WordPressa, cenę, adres strony, etykietę, własne taksonomie i galerię. Aktualizacja dopasowanego wpisu zachowuje jego ID. Pełny import ustawia tytuł, opis, status publikacji i przekazuje kategorię oferty. Na odnośniki i przypisania taksonomii mogą wpływać ustawienia adresów, inne wtyczki oraz własny kod. Po trwałym usunięciu i ponownym utworzeniu oferta może mieć inne ID.
4. `price` przechowuje bieżącą cenę. Rebroker nie prowadzi historii cen ani nie oblicza obniżek. Aby pokazać spadek ceny, przed nadpisaniem zachowaj poprzednią wartość i walutę we własnej historii.

## Elementor i JetSmartFilters

- W ustawieniach typów wpisów Elementora włącz oferty i agentów. Na stronie testowej otwórz do edycji ofertę i agenta. Jeśli Twój plan obsługuje [tagi dynamiczne](https://elementor.com/help/dynamic-tags-pro-2/), sprawdź szablon pojedynczej oferty z tagiem Post Custom Field i kluczem `price`. Po zmianie ceny sprawdź wynik na stronie.
- W JetSmartFilters wybierz obsługiwany widżet wyników z zapytaniem o `oferta`. Dodaj [filtr zakresu](https://crocoblock.com/knowledge-base/jetsmartfilters/jetsmartfilters-how-to-create-range-filter/) ze zmienną zapytania `price` i porównaniem liczbowym. Dopasuj źródło wyników i identyfikator zapytania. Wypróbuj `rooms` i `cityName` jako [filtry po metadanych](https://crocoblock.com/knowledge-base/jetsmartfilters/how-to-use-meta-field-values-as-data-source-for-filters/). Sprawdź paginację, odświeżanie pamięci podręcznej i ewentualnego indeksu po imporcie.

**Zakres testów.** [Opcjonalny test integracyjny](../../tests/check-page-builders.php) sprawdza, czy po ponownym imporcie ze zmianą ceny pozostają bez zmian ID wpisu, adres, przypisanie do własnej taksonomii i wartość pola ACF. Sprawdza też rozpoznanie dokumentów przez Elementora i filtrowanie metadanych przez `WP_Query` na bezpłatnych wtyczkach. Propozycje konfiguracji ACF PRO, Elementor Pro i JetSmartFilters wymagają sprawdzenia na Twojej stronie. Test nie obejmuje funkcji płatnych ani wyglądu gotowej strony.
