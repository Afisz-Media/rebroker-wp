[Dokumentacja](README.md) · [English](../../readme.txt)

Oferty, zdjęcia i profile agentów dla biur nieruchomości i deweloperów w Polsce. Opcjonalny automatyczny import z CRM przez Rebroker API.

# Opis

Rebroker pomaga biurom nieruchomości, niezależnym pośrednikom i deweloperom w Polsce publikować oferty w WordPressie. Możesz prezentować mieszkania, domy, działki i nieruchomości komercyjne, w tym poszczególne lokale w nowej inwestycji.

## Co obejmuje bezpłatna wtyczka?

Dodawaj oferty i profile agentów, przypisuj opiekuna oraz uzupełniaj ceny, metraż, liczbę pokoi, adresy i zdjęcia. W kokpicie sprawdzisz liczbę opublikowanych ofert i profili agentów oraz szkiców. Panel jest dostępny po polsku i angielsku.

Publikuj oferty ręcznie, korzystając z wybranego motywu WordPressa. Nie potrzebujesz abonamentu ani konta Rebroker.

## Opcjonalny płatny import z CRM przez Rebroker API

Zarządzaj ofertami w CRM. Przy każdym zaplanowanym eksporcie Rebroker API przesyła zmiany na stronę. Zależnie od danych w eksporcie usługa może dodawać oferty, aktualizować ceny, opisy, lokalizacje, dane agentów i zdjęcia oraz wycofywać oferty.

Serwery Rebroker i dedykowana przestrzeń dyskowa przyjmują archiwa eksportowe. Skrypty rozpakowujące i przetwarzające pliki działają po stronie Rebroker. Na hostingu strony nie trzeba rezerwować miejsca na archiwa ani uruchamiać długotrwałych skryptów do ich obsługi. WordPress nadal potrzebuje działającego REST API, możliwości pobierania zdjęć i miejsca na bazę, multimedia oraz miniatury.

Afisz Media zapewnia wsparcie przy problemach z synchronizacją i aktualizuje integrację po zmianach specyfikacji eksportu obsługiwanych systemów CRM. Roczna opłata za usługę zależy od liczby aktywnych ofert.

## Obsługiwane formaty eksportu z CRM

EstiCRM, IMO, Agencja5000, MediaRent i LocumNet mogą korzystać z NOE v2.0 (Nieruchomosci-online.pl) lub Domy.pl. Dla ASARI i Galactica Virgo wybierz format Domy.pl. Dostępność eksportu zależy od konfiguracji CRM. Możliwość podłączenia innych programów z jednym z tych formatów sprawdzamy indywidualnie. [Zgodność i konfiguracja](https://rebroker.pl/automatyczne-importy-ofert-do-wordpress/)

## Dla programistów WordPress

Agencje interaktywne i programiści mogą tworzyć własne szablony dla typów wpisów `oferta` i `agent`. Funkcja `get_post_meta()` pozwala odczytać m.in. pola `price`, `area`, `rooms` i `cityName`. Za wygląd strony odpowiada motyw. [Dokumentacja po polsku](https://github.com/Afisz-Media/rebroker-wp/tree/main/docs/pl) | [Dokumentacja po angielsku](https://github.com/Afisz-Media/rebroker-wp/tree/main/docs/en)

# Instalacja

Wymagane jest PHP 8.0 lub nowsze. Zalecamy wspieraną wersję PHP (8.3 lub nowszą) zgodną z używaną wersją WordPressa.

1. W panelu WordPressa wybierz Wtyczki → Dodaj wtyczkę → Wyślij wtyczkę na serwer i wskaż plik rebroker.zip.
2. Zainstaluj i włącz wtyczkę.
3. Dodaj agenta w sekcji Rebroker → Agenci, a następnie ofertę w sekcji Rebroker → Oferty.
4. Przed importem lub usuwaniem ofert sprawdź opcje w sekcji Rebroker → Ustawienia.

# Najczęściej zadawane pytania

## Czy potrzebuję konkretnego motywu lub CRM?

Nie. Oferty i agentów możesz dodawać w edytorze WordPressa. Motyw decyduje o wyświetlaniu wpisów i ich parametrów na stronie.

## Jak uruchomić import ofert przez Rebroker API?

[Skontaktuj się z zespołem Rebroker](https://rebroker.pl/kontakt/). Podaj nazwę CRM i liczbę aktywnych ofert. Potwierdzimy format eksportu i pomożemy uruchomić import. Adres API znajdziesz w sekcji Rebroker → Kokpit. Użyj HTTPS i osobnego konta WordPress z rolą Integrator Rebroker oraz hasłem aplikacji.

Powierz tę rolę wyłącznie zaufanej integracji. Pozwala publikować, edytować i usuwać oferty oraz profile agentów innych użytkowników. Pierwszy import sprawdź na stronie testowej. Wtyczka nie odpytuje CRM o zmiany.

## Co się stanie po rezygnacji z płatnej usługi?

Automatyczny import ustaje. Dotychczasowe oferty i zdjęcia pozostają w WordPressie. Nadal możesz zarządzać nimi ręcznie.

## Co się dzieje podczas usuwania oferty?

Domyślnie panel usuwa oferty trwale po potwierdzeniu i przenosi agentów do kosza. Oba ustawienia można zmienić. Usunięcie przez REST API jest zawsze trwałe i może usunąć zdjęcia powiązane z wpisem i pobrane przez Rebroker. Pliki dodane ręcznie pozostają w bibliotece. Wyłączenie wtyczki zachowuje dane w WordPressie.

## Jak przejść z wersji samodzielnej?

Wstrzymaj import i wykonaj kopię zapasową. Wyłącz poprzednią wersję przed włączeniem Rebroker z katalogu. Zanim wznowisz import, przetestuj adresy wpisów, zdjęcia, uprawnienia i REST API na stronie roboczej. Nie uruchamiaj obu kopii jednocześnie.

# Usługi zewnętrzne

Podczas aktywacji wtyczka nie łączy się z serwerami Rebroker. Oferty, dane kontaktowe agentów i zdjęcia są zapisywane w Twojej witrynie. Sprawdź, jakie dane osobowe i dokładne lokalizacje udostępnia publicznie Twój motyw.

Jeśli zamówisz opcjonalną płatną usługę Rebroker od Afisz Media i włączysz eksport w CRM, program prześle wybrane paczki na serwery Rebroker według ustawionego harmonogramu. Mogą one zawierać opisy, ceny, adresy, identyfikatory, imiona i nazwiska agentów, telefony, adresy e-mail i zdjęcia. Usługa otrzymuje odpowiedzi API, m.in. identyfikatory i wyniki operacji. Przed włączeniem eksportu sprawdź warunki umowy.

[Cennik](https://rebroker.pl/cennik/) | [Polityka prywatności strony](https://rebroker.pl/polityka-prywatnosci/) | [Kontakt w sprawie warunków usługi](https://rebroker.pl/kontakt/)

Podczas importu zdjęcia na żądanie uprawnionej integracji serwer witryny pobiera obraz ze wskazanego adresu. Serwer źródłowy otrzymuje ścieżkę pliku i adres IP serwera witryny. WordPress zapisuje źródłowy URL w metadanych załącznika. Używaj publicznych adresów HTTPS bez haseł i tokenów.

# Zrzuty ekranu

1. Kokpit z ofertami, agentami i informacją o uruchomieniu automatycznego importu z CRM.
2. Administrator może oddzielnie ustawić sposób usuwania ofert i agentów.

# Historia zmian

## 2.2.2

* Kokpit wyjaśnia, jak działa automatyczny import ofert przez Rebroker API, i zawiera odnośniki do formularza kontaktowego i cennika.

## 2.2.1

* Obsługa PHP od wersji 8.0. Zalecamy PHP 8.3 lub nowsze.
* Automatyczne odświeżanie odnośników do ofert i agentów po aktywacji. Zachowanie limitów wpisów w pozostałych archiwach.
* Sprawdzanie cen i adresów e-mail przed zapisem przez REST API.
* Usprawnienie importu i ochrona zdjęć używanych przez inne wpisy.
* Opcjonalna diagnostyka API przekazuje zdarzenia przez akcję `rebroker_api_log`.

## 2.2.0

* Pierwsza wersja przygotowana do katalogu WordPress.org.
* Natywne aktualizacje WordPressa i uproszczony kokpit.
* Angielskie i polskie etykiety w panelu oraz dwujęzyczna dokumentacja integracji.
* Poprawiona obsługa plików tymczasowych podczas importu zdjęć.
* Usunięcie powtórnych zapytań o oferty i agentów oraz poprawka wyświetlania lokalizacji w motywie Rebroker.
