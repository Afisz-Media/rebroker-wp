[English](../en/README.md) · [Polski](../pl/README.md) · [Projekt](../../README.pl.md)

# Instrukcja Rebroker

[Instalacja](../../README.pl.md#instalacja) · [API i prywatność](api.md) · [Słownik pól](fields.md) · [Motywy, ACF, Elementor i filtry](developers.md) · [Polski opis do katalogu](wordpress-org.md)

## Pierwsza oferta

1. W **Rebroker → Agenci** dodaj profil. Sprawdź, które dane kontaktowe możesz opublikować.
2. W **Rebroker → Oferty** utwórz ofertę, wybierz agenta, uzupełnij lokalizację, cenę, walutę i metraż oraz dodaj zdjęcia. W przypadku inwestycji utwórz osobną ofertę dla każdego lokalu.
3. Otwórz podgląd strony w swoim motywie. Sprawdź widok na telefonie, wielkość zdjęć, dokładność lokalizacji i odnośnik do kontaktu. Rebroker dostarcza dane. Motyw odpowiada za wygląd kart ofert, filtrów i stron szczegółów.

Język panelu zależy od języka użytkownika WordPressa. W **Użytkownicy → Profil** wybierz polski lub angielski, jeśli język jest zainstalowany. Zmiana języka nie zmienia wartości zapisanych z CRM.

## Znane ograniczenia wersji 2.2.0

- Jeśli po aktywacji strony ofert lub agentów zwracają błąd 404, otwórz **Ustawienia → Bezpośrednie odnośniki** i zapisz zmiany bez zmiany formatu. Używaj adresów z końcowym ukośnikiem, jeśli wymaga go wybrany format.
- Wtyczka może ograniczać do dziewięciu liczbę wpisów na stronie również w archiwach kategorii, tagów i autorów.
- Przed wysłaniem danych przez REST API sprawdź format adresów e-mail i upewnij się, że ceny są liczbami. Wtyczka może przyjąć nieprawidłowe wartości.

## Eksport z CRM

Ręczne dodawanie ofert i [REST API](api.md) są bezpłatne. Możesz podłączyć własną integrację albo zamówić automatyczny import w Afisz Media. Opłata roczna zależy od liczby aktywnych ofert. Możemy rozliczać się z zamawiającym stronę lub z jej wykonawcą. [Cennik](https://rebroker.pl/cennik/) · [Zamów konfigurację](https://rebroker.pl/kontakt/)

| CRM | NOE v2.0 (Nieruchomosci-online.pl) | Domy.pl |
| --- | :---: | :---: |
| EstiCRM, IMO, Agencja5000, MediaRent, LocumNet | ✓ | ✓ |
| ASARI, Galactica Virgo | — | ✓ |

[Sprawdź format eksportu](https://rebroker.pl/automatyczne-importy-ofert-do-wordpress/) w swojej wersji i konfiguracji programu. Jeśli Twojego CRM nie ma na liście, podaj nam dostępny format eksportu. Zakres pól, zdjęć i informacji o wycofaniu oferty zależy od eksportu.

1. Afisz Media przekazuje adres hosta i dane dostępowe do eksportu. Wprowadź je wyłącznie w konfiguracji eksportu w CRM.
2. Utwórz w WordPressie osobne konto z rolą **Integrator Rebroker** i hasłem aplikacji. Adres REST API znajdziesz w **Rebroker → Kokpit**. Dane dostępowe przekaż bezpiecznym kanałem.
3. CRM wysyła paczki według ustalonego harmonogramu. Serwery Rebroker odbierają je na dedykowanej przestrzeni dyskowej, uruchamiają skrypty rozpakowujące i konwertujące dane, a następnie przesyłają zmiany przez uwierzytelnione połączenie HTTPS do REST API WordPressa. WordPress pobiera zdjęcia do biblioteki mediów.
4. Na stronie testowej sprawdź przykładową ofertę, zmianę ceny, powiązanie z agentem, galerię i wycofanie oferty. Dopiero wtedy włącz pełny eksport.

**Wymagania hostingu.** Na serwerze strony nie trzeba rezerwować miejsca na archiwa eksportowe ani uruchamiać długich skryptów do ich obsługi. To ułatwia import na hostingach z krótkim limitem czasu wykonywania skryptów. WordPress nadal obsługuje żądania API i tworzy miniatury. Potrzebuje dostępu do uwierzytelnionych połączeń HTTPS, możliwości pobierania zdjęć, pamięci, miejsca na pliki tymczasowe, bazę danych, zdjęcia i miniatury. Nadal obowiązują limity i reguły bezpieczeństwa hostingu.

Częstotliwość zmian zależy od harmonogramu eksportu z CRM. Wtyczka nie odpytuje CRM ani nie uruchamia tych importów przez WP-Cron. Afisz Media pomaga rozwiązywać problemy z synchronizacją i dostosowuje integrację do zmian specyfikacji obsługiwanych eksportów. Po zakończeniu usługi automatyczne importy ustają. Oferty i zdjęcia pozostają na stronie i można je edytować ręcznie.

## Usuwanie

![Ustawienia usuwania ofert i agentów](../../.wordpress-org/screenshot-2-pl.png)

W **Rebroker → Ustawienia** administrator osobno wybiera sposób usuwania ofert i agentów. Domyślnie oferty są usuwane trwale po potwierdzeniu, a agenci trafiają do kosza. Aby móc przywracać oferty, wyłącz ich trwałe usuwanie i sprawdź, czy WordPress ma włączony kosz. Usunięcia przez REST API są zawsze trwałe. Przed wycofaniem oferty sprawdź [zasady usuwania zdjęć i ponownego importu](api.md).

## Migracja

1. Sprawdź PHP w **Narzędzia → Stan witryny → Informacje → Serwer**. Przed zmianą PHP sprawdź [zgodność z WordPressem](https://make.wordpress.org/core/handbook/references/php-compatibility-and-wordpress-versions/) oraz działanie motywu i pozostałych wtyczek.
2. Zrób kopię plików i bazy. Przeprowadź próbę na subdomenie z osobną bazą, ograniczonym dostępem i osobnym hasłem aplikacji. Pozostaw działający eksport na obecną witrynę. Przed równoległą synchronizacją potwierdź, że CRM obsługuje dodatkowy cel eksportu. Zapewnij integratorowi dostęp do testowego API.
3. Jeśli przechodzisz z `rebroker_plugin` na `rebroker`, wstrzymaj właściwe importy i wyłącz starą kopię przed aktywacją nowej paczki. Nie uruchamiaj obu kopii jednocześnie. Sprawdź [uprawnienia i zasady zapisu pól API](api.md), zdjęcia, adresy, ustawienia usuwania oraz własne role. Dwukrotnie zaktualizuj ofertę testową. Sprawdź, czy nie ma duplikatów zdjęć ze starszej wersji.
4. Gdy zmieniasz domenę, przenieś bazę i multimedia, zaktualizuj adresy narzędziem obsługującym dane WordPressa i przełącz integrację na produkcyjny adres API oraz właściwe dane dostępowe. Przed usunięciem starej kopii wtyczki sprawdź pierwszą synchronizację. Unieważnij testowe hasło aplikacji.
5. Po publikacji w katalogu aktualizacjami będzie można zarządzać na liście wtyczek WordPressa. Po zmianie katalogu ponownie sprawdź ustawienie automatycznych aktualizacji.
