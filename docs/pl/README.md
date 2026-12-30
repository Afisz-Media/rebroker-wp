[English](../en/README.md) · [Polski](../pl/README.md) · [Projekt](../../README.pl.md)

# Instrukcja Rebroker

[Instalacja](../../README.pl.md#instalacja) · [API i prywatność](api.md) · [Słownik pól](fields.md) · [Motywy, ACF, Elementor i filtry](developers.md) · [Polski opis do katalogu](wordpress-org.md)

## Pierwsze uruchomienie

Po aktywacji kliknij **Rozpocznij konfigurację** lub otwórz **Rebroker → Kokpit**. Na nowej witrynie włącz gotowe widoki. Jeśli masz już własne szablony ofert i agentów, pomiń ten krok. Po opublikowaniu agenta i oferty instrukcja zniknie. Do ręcznego dodawania ofert nie potrzebujesz kodu. Kod służy wyłącznie do podłączenia importu z CRM.

Jeśli Modern wymaga starej wtyczki, zaktualizuj motyw przed przejściem na publiczną wersję Rebroker. Nie włączaj równocześnie dwóch kopii wtyczki.

## Pierwsza oferta

1. W **Rebroker → Agenci** dodaj profil, sprawdź dane kontaktowe i opublikuj go. Tylko opublikowany profil pojawi się na liście **Agent prowadzący**. Jeśli dodajesz agenta z edytora oferty, otworzy się nowa karta. Po publikacji wróć do oferty i wybierz agenta.
2. W **Rebroker → Oferty** utwórz ofertę, wybierz agenta, uzupełnij lokalizację, cenę, walutę i metraż oraz dodaj zdjęcia. W przypadku inwestycji utwórz osobną ofertę dla każdego lokalu.
3. Otwórz podgląd strony w swoim motywie. Sprawdź widok na telefonie, wielkość zdjęć, dokładność lokalizacji i odnośnik do kontaktu.

Język panelu zależy od języka użytkownika WordPressa. W **Użytkownicy → Profil** wybierz polski lub angielski, jeśli język jest zainstalowany. Zmiana języka nie zmienia wartości zapisanych z CRM.

Od wersji 2.2.1 Rebroker odświeża bezpośrednie odnośniki po aktywacji i aktualizacji z poprzednich wersji. Limit dziewięciu wpisów na stronę dotyczy tylko głównego archiwum agentów. Pozostałe archiwa zachowują własne ustawienia.

## Zdjęcia i rzuty oferty

1. W **Rebroker → Oferty** otwórz ofertę. Jeśli pola pod edytorem są zwinięte, rozwiń **Metaboksy**.
2. W sekcji **Zdjęcia oferty** kliknij **Dodaj zdjęcia**. Prześlij kilka plików naraz lub wybierz zdjęcia wgrane wcześniej do tej oferty. Rzuty dodaj osobno przez **Dodaj rzuty**.
3. Przeciągnij zdjęcia lub użyj strzałek. Jeśli oferta nie ma zdjęcia głównego, zostanie nim pierwsze zdjęcie. **Ustaw jako główne** przenosi wybrane zdjęcie na początek galerii.
4. Zapisz lub opublikuj ofertę. **Usuń** wycofuje zdjęcie z galerii i pozostawia plik w bibliotece mediów.

Modern korzysta z tych samych pól. Zachowasz dotychczasowe galerie bez migracji. Jeśli zdjęcia synchronizujesz z CRM, kolejny import może zastąpić ręczne zmiany.

![Edytor oferty z kolejnością zdjęć, zdjęciem głównym i rzutami](../../.wordpress-org/screenshot-3-pl.png)

## Widoki ofert i agentów

1. W **Rebroker → Widoki strony** sprawdź cztery podglądy na komputerze i telefonie. Podgląd pokazuje opublikowane wpisy lub przykłady, gdy lista jest pusta. Pomija style motywu oraz funkcje interaktywne.
2. Upewnij się, że możesz opublikować telefony i adresy e-mail agentów. Wybierz poszczególne widoki lub komplet czterech. Kliknij **Zapisz ustawienia widoków**. Niezaznaczone widoki obsługuje motyw. Pod tymi samymi adresami pojawią się listy i strony szczegółów. Wtyczka nie tworzy dodatkowych stron. Linki **Zobacz oferty** i **Zobacz agentów** możesz dodać do menu witryny.
3. Aby cofnąć zmianę, kliknij **Wróć do widoków motywu**. WordPress zachowa treść i własne wersje HTML. Ustawienia są osobne dla każdego motywu. Rebroker Modern oraz jego motywy potomne nadal korzystają z własnych szablonów.

Od wersji 2.6.1 pole `{{location}}` pokazuje miejscowość, dzielnicę lub osiedle i ulicę. Dotyczy to również wcześniej opublikowanych ofert i kart na profilach agentów. Aby ukryć ulicę, zaznacz **Lokalizacja przybliżona** w ofercie lub ustaw tę flagę w CRM. Sprawdź również treść opisu i tytuł, które wtyczka wyświetla osobno.

Opcjonalnie rozwiń **Zaawansowane — edytuj HTML**. Wybierz **Podgląd zmian**, a następnie **Zapisz HTML**. Zapis od razu zmieni aktywny widok. Aby przywrócić wybrany szablon, wybierz **Wczytaj domyślny HTML** i zapisz. [Zasady edycji](developers.md)

Stopka jest dobrowolna i domyślnie wyłączona. Przycisk **Zaznacz wszystkie widoki** wybiera cztery widoki bez stopki. Aby wesprzeć wtyczkę, wybierz wariant ze stopką i linkami do Rebroker, Afisz Media i Sads.pl. Sprawdź podgląd tekstu i zapisz ustawienia. W każdej chwili możesz odznaczyć stopkę i zapisać zmiany. Zgoda udzielona przed wersją 2.6 obejmuje tylko strony szczegółów, dopóki samodzielnie nie włączysz stopki na listach.

![Podgląd listy ofert z filtrami i przykładowymi nieruchomościami](../../.wordpress-org/screenshot-4-pl.png)

## Eksport z CRM

Ręczne dodawanie ofert pozostaje bezpłatne. Jeśli chcesz połączyć CRM, pod polem kodu aktywacyjnego kliknij **Wyślij zapytanie**. Otworzy się formularz.

W **Rebroker → Kokpit → Wypróbuj bezpłatnie** wybierz program i liczbę aktywnych ofert. Jeśli Twojego programu nie ma na liście, wybierz **Inny CRM**. Możesz też wybrać **Nie wiem**. Sprawdź dane kontaktowe, potwierdź zgodę na przekazanie danych i wyślij zapytanie. Zgłoszenie jest bezpłatne i nie wymaga rejestracji w Rebroker.

Na nowej stronie możesz bezpłatnie sprawdzić import do 5 ofert przez 14 dni. Po uzgodnieniu terminu z zespołem Rebroker wyślij pełny eksport z CRM. Oferty zostaną opublikowane na stronie. Kolejne paczki aktualizują te same oferty. Po teście synchronizacja się zatrzyma, a wpisy pozostaną na stronie. Po zakupie abonamentu kliknij **Sprawdź połączenie** i wyślij ponownie pełny eksport. Zachowaj istniejące połączenie.

**Wymagana płatność roczna za jedną stronę.** Kwota miesięczna służy do porównania kosztów. [Cennik](https://rebroker.pl/cennik/)

| Aktywne oferty | Miesięcznie w przeliczeniu | Płatność roczna |
| --- | ---: | ---: |
| Do 50 | 16,67 zł netto | 200 zł netto |
| 51–100 | 33,33 zł netto | 400 zł netto |
| 101–250 | 50 zł netto | 600 zł netto |
| Powyżej 250 | Wycena indywidualna | Wycena indywidualna |

Wtyczka korzysta z poczty WordPressa. Po potwierdzeniu wyśle do Afisz Media na bok@afiszmedia.pl dane z formularza, adres strony, adres REST API i wersję wtyczki. Nie podawaj haseł ani kodów dostępu. Przy problemach z pocztą użyj [formularza kontaktowego](https://rebroker.pl/kontakt/). Samo zapytanie nie tworzy konta, nie przyznaje dostępu ani nie uruchamia importu.

Afisz Media potwierdzi zgodność eksportu i cenę. Po akceptacji pomożemy skonfigurować eksport i przetestować pierwszą ofertę. Możemy rozliczać się z zamawiającym stronę lub z jej wykonawcą.

| CRM | NOE v2.0 (Nieruchomosci-online.pl) | Domy.pl |
| --- | :---: | :---: |
| EstiCRM, IMO, Agencja5000, MediaRent, LocumNet | ✓ | ✓ |
| ASARI, Galactica Virgo | — | ✓ |

[Sprawdź format eksportu](https://rebroker.pl/automatyczne-importy-ofert-do-wordpress/) w swojej wersji i konfiguracji programu. Jeśli Twojego CRM nie ma na liście, podaj nam dostępny format eksportu. Zakres pól, zdjęć i informacji o wycofaniu oferty zależy od eksportu.

1. W **Rebroker → Kokpit → Kod aktywacyjny do importu z CRM** sprawdź adres strony. Wpisz jednorazowy kod od Afisz Media w ciągu 24 godzin od jego wystawienia. Zapoznaj się z uprawnieniami i zatwierdź połączenie. Wtyczka tworzy osobne konto **Integrator Rebroker** i hasło aplikacji. Nie musisz przekazywać hasła administratora.
2. Po teście połączenia Afisz Media przekaże adres hosta i dane do eksportu. Wprowadź je wyłącznie w konfiguracji CRM. Do importu potrzebujesz aktywnego planu i eksportu.
3. CRM wysyła paczki według ustalonego harmonogramu. Serwery Rebroker odbierają je na dedykowanej przestrzeni dyskowej, uruchamiają skrypty rozpakowujące i konwertujące dane, a następnie przesyłają zmiany przez uwierzytelnione połączenie HTTPS do REST API WordPressa. WordPress pobiera zdjęcia do biblioteki mediów.
4. Na stronie testowej sprawdź przykładową ofertę, zmianę ceny, powiązanie z agentem, galerię i wycofanie oferty. Dopiero wtedy włącz pełny eksport.

Aktywacja kodem wymaga pojedynczej witryny HTTPS, publicznego adresu IPv4, haseł aplikacji, obsługi nagłówka Authorization i REST API pod `/wp-json/`. W razie przerwania aktywacji wybierz **Sprawdź połączenie**. Przed zmianą domeny lub wyłączeniem wtyczki wybierz **Odłącz Rebroker** i potwierdź. Odłączenie unieważnia wyłącznie hasło tej integracji. Konto pozostaje autorem ofert. Umowa pozostaje w mocy. Do ponownego połączenia poproś o nowy kod. Dotychczasowe integracje ręczne działają jak wcześniej.

**Wymagania hostingu.** Na serwerze strony nie trzeba rezerwować miejsca na archiwa eksportowe ani uruchamiać długich skryptów do ich obsługi. To ułatwia import na hostingach z krótkim limitem czasu wykonywania skryptów. WordPress nadal obsługuje żądania API i tworzy miniatury. Potrzebuje dostępu do uwierzytelnionych połączeń HTTPS, możliwości pobierania zdjęć, pamięci, miejsca na pliki tymczasowe, bazę danych, zdjęcia i miniatury. Nadal obowiązują limity i reguły bezpieczeństwa hostingu.

Częstotliwość zmian zależy od harmonogramu eksportu z CRM. Wtyczka nie odpytuje CRM ani nie uruchamia tych importów przez WP-Cron. Afisz Media pomaga rozwiązywać problemy z synchronizacją i dostosowuje integrację do zmian specyfikacji obsługiwanych eksportów. Po zakończeniu usługi automatyczne importy ustają. Oferty i zdjęcia pozostają na stronie i można je edytować ręcznie.

## Jak przywrócić import po usunięciu konta integratora?

Wybierz **Rebroker → Kokpit → Odłącz Rebroker** i potwierdź. [Poproś o nowy kod aktywacyjny](https://rebroker.pl/kontakt/) i ponownie połącz stronę. WordPress utworzy nowe konto integratora. Przed wznowieniem importu sprawdź wcześniejsze oferty i przypisanych agentów. Ponowne połączenie nie przywróci usuniętych treści.

Jeśli zmieniła się tylko rola użytkownika, przywróć rolę **Integrator Rebroker** bez dodatkowych uprawnień i wybierz **Sprawdź połączenie**. Po unieważnieniu hasła aplikacji odłącz Rebroker i połącz stronę nowym kodem. Zachowaj istniejące konto.

## Usuwanie

![Ustawienia usuwania ofert i agentów](../../.wordpress-org/screenshot-2-pl.png)

W **Rebroker → Ustawienia** administrator osobno wybiera sposób usuwania ofert i agentów. Domyślnie oferty są usuwane trwale po potwierdzeniu, a agenci trafiają do kosza. Aby móc przywracać oferty, wyłącz ich trwałe usuwanie i sprawdź, czy WordPress ma włączony kosz. Usunięcie pojedynczego wpisu przez REST API jest trwałe. Pełny import przenosi do kosza tylko oferty oznaczone jako zaimportowane przez dane konto. Przed wycofaniem oferty sprawdź [zasady usuwania zdjęć i ponownego importu](api.md).

## Migracja

1. Sprawdź PHP w **Narzędzia → Stan witryny → Informacje → Serwer**. Przed zmianą PHP sprawdź [zgodność z WordPressem](https://make.wordpress.org/core/handbook/references/php-compatibility-and-wordpress-versions/) oraz działanie motywu i pozostałych wtyczek.
2. Zrób kopię plików i bazy. Przeprowadź próbę na subdomenie z osobną bazą, ograniczonym dostępem i osobnym hasłem aplikacji. Pozostaw działający eksport na obecną witrynę. Przed równoległą synchronizacją potwierdź, że CRM obsługuje dodatkowy cel eksportu. Zapewnij integratorowi dostęp do testowego API.
3. Jeśli przechodzisz z `rebroker_plugin` na `rebroker`, wstrzymaj właściwe importy i wyłącz starą kopię przed aktywacją nowej paczki. Nie uruchamiaj obu kopii jednocześnie. Sprawdź [uprawnienia i zasady zapisu pól API](api.md), zdjęcia, adresy, ustawienia usuwania oraz własne role. Dwukrotnie zaktualizuj ofertę testową. Sprawdź, czy nie ma duplikatów zdjęć ze starszej wersji.
4. Gdy zmieniasz domenę, przenieś bazę i multimedia, zaktualizuj adresy narzędziem obsługującym dane WordPressa i przełącz integrację na produkcyjny adres API oraz właściwe dane dostępowe. Przed usunięciem starej kopii wtyczki sprawdź pierwszą synchronizację. Unieważnij testowe hasło aplikacji.
5. Po publikacji w katalogu aktualizacjami będzie można zarządzać na liście wtyczek WordPressa. Po zmianie katalogu ponownie sprawdź ustawienie automatycznych aktualizacji.
