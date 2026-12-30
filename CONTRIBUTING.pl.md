# Praca nad Rebrokerem

[English](CONTRIBUTING.md) · **Polski**

Przed większą zmianą opisz pomysł w [zgłoszeniu](https://github.com/Afisz-Media/rebroker-wp/issues). Błędy bezpieczeństwa zgłaszaj [prywatnie](SECURITY.pl.md). W publicznych przykładach używaj fikcyjnych danych. Dołączając poprawkę, zgadzasz się na jej udostępnianie na licencji GPL-2.0-or-later.

## Przygotowanie środowiska

Używaj PHP 8.4 lub nowszego, Composera 2 i oddzielnej instalacji testowej WordPressa. Jeśli nie masz prawa zapisu, utwórz fork, sklonuj go i otwórz Pull Request do `Afisz-Media/rebroker-wp:main`. W poniższych poleceniach `origin` oznacza Twoją kopię do zapisu.

W katalogu źródłowym uruchom `composer install --no-dev --no-plugins --no-scripts`. Do testów w WordPressie używaj jednej aktywnej kopii wtyczki.

## Codzienna praca z Git

Utrzymuj `main` w stanie gotowym do wydania. Dla każdej niezależnej zmiany załóż krótkotrwałą gałąź, np. `fix/filtr-ofert`. W lokalnym katalogu `wp-content/plugins` przełączenie gałęzi od razu zmienia pliki używane przez tę instalację WordPressa. Pracuj na witrynie testowej.

1. Sprawdź `git status` i zapisz rozpoczętą pracę na jej gałęzi. Nową poprawkę zacznij od aktualnego `main`.

   ```bash
   git switch main
   git pull --ff-only origin main
   git switch -c fix/filtr-ofert
   composer install --no-scripts
   ```

2. Wprowadź zmianę, sprawdź jej działanie w WordPressie i uruchom `composer lint`. Przejrzyj `git diff` i dodaj do commitu tylko potrzebne pliki. Tytuły i opisy commitów pisz po angielsku. Poniżej znajdziesz przykład dla zmiany w filtrach ofert.

   ```bash
   git add -- includes/PostTypes/OfferPostType.php
   git diff --cached
   git commit -m "Rebroker 2.2.2 – fix listing filters"
   git push -u origin fix/filtr-ofert
   ```

3. Na GitHubie otwórz **Pull Request** z gałęzi poprawki do `main`. Opisz, co zmienia poprawka i jak ją sprawdzić. Przejrzyj **Files changed** oraz wyniki **Checks**. Kolejne commity wysyłaj przez `git push` na tę samą gałąź.
4. Po udanej kontroli scal zmianę, np. przez **Squash and merge** z opisowym tytułem. Wróć lokalnie na `main` i wykonaj `git pull --ff-only origin main`. Zakończoną gałąź możesz usunąć na GitHubie. Kolejną zmianę zacznij z aktualnego `main`.

Dołącz test regresji dla poprawianego błędu i zaktualizuj opis API, jeśli zmienia się zachowanie integracji. Nie umieszczaj w historii danych klientów, plików z hostingu, baz danych, ustawień edytora ani sekretów.

Scalenie uruchamia kontrolę jakości. Możesz połączyć kilka takich poprawek w jednym wydaniu. [Wysłanie tagu wersji](#wydanie) rozpoczyna proces publikacji.

## Kontrola jakości

W kopii roboczej uruchom `composer install --no-scripts`. Composer zainstaluje wersje narzędzi z `composer.lock` i zarejestruje reguły WordPressa. Do sprawdzenia zmian służą poniższe polecenia.

| Polecenie | Zakres |
| --- | --- |
| `composer validate --strict --no-plugins` | Spójność konfiguracji i pliku blokady |
| `composer audit --locked --no-plugins` | Znane problemy z bibliotekami i narzędziami deweloperskimi |
| `composer lint` | Obowiązkowe reguły obsługi danych wejściowych, wyjściowych i zapytań SQL w kodzie wtyczki |
| `composer lint:style` | Informacyjny raport pełnego standardu WordPressa dla wtyczki i testów |

Szczegóły uwag dla wybranego pliku wyświetlisz np. poleceniem `vendor/bin/phpcs --standard=WordPress -s includes/Plugin.php`. Przed wprowadzeniem wyjątku sprawdź zgłoszenie. Ogranicz wyjątek do konkretnej reguły i wiersza, podając przyczynę w komentarzu. Nowe katalogi z kodem wtyczki uwzględnij w `phpcs.xml.dist` i `lint:style`.

GitHub Actions sprawdza historię Git i paczkę wydania narzędziem Gitleaks 8.30.1. Wykrycie sekretu zatrzymuje budowę paczki. Przed wysłaniem zmian uruchom `gitleaks git --redact=100 --max-decode-depth=2 --log-opts="--all --full-history" .` oraz `gitleaks dir --redact=100 --max-decode-depth=2 --max-archive-depth=1 dist/wordpress-org/rebroker.zip`. Przy zmianie wersji narzędzia zaktualizuj sumę kontrolną archiwum dla Linuksa.

GitHub Actions uruchamia [kontrolę jakości](.github/workflows/quality.yml) dla pull requestów, zmian na `main` oraz przed budową wydania. Możesz ją też uruchomić ręcznie. Sprawdza składnię wszystkich plików PHP w Git i wykonuje powyższe kontrole. Uwagi dotyczące stylu nie zatrzymują wydania. Błędy narzędzi, audytu, składni i obowiązkowych reguł zatrzymują proces.

Kod wtyczki musi działać na PHP 8.0. Narzędzia deweloperskie w CI działają na PHP 8.4. Każdy przebieg buduje ZIP dwa razy, porównuje sumy kontrolne i testuje tę samą paczkę na każdej wersji PHP od 8.0 do 8.6 w jednorazowym WordPressie z MySQL. Zadanie dla PHP 8.4 uruchamia też Plugin Check i do pierwszego wydania w katalogu sprawdza migracje z 2.1.0 i 2.2.0. Wymagana kontrola `quality` zależy od powodzenia wszystkich tych zadań.

Błędy Plugin Check zatrzymują proces. Ostrzeżenia są widoczne w logu i w pliku `plugin-check.json` udanego przebiegu. Obejrzyj zwłaszcza nowe ostrzeżenia. Sprawdzaj czas importu dla dużych katalogów. Zapytanie o użycie miniatur przez inne wpisy wymaga świeżych danych przed usunięciem zdjęć. Wbudowany filtr `the_content` zachowuje nazwę WordPressa. Po włączeniu `REBROKER_DEBUG` funkcja podłączona do akcji `rebroker_api_log` otrzymuje komunikat i przefiltrowany kontekst. Wtyczka nie zapisuje ich automatycznie w logu PHP.

Skrypty testowe zapisują i usuwają dane. Uruchamiaj je tylko na jednorazowych instalacjach. Do PHPUnit ustaw `WP_TESTS_DIR` na bibliotekę testową WordPressa z osobną bazą i wykonaj `vendor/bin/phpunit`. Wersje ZIP-ów do testów i ich sumy SHA-256 weryfikuj przed zmianą w `tests/ci-install.sh`. W projekcie używamy WP-CLI z plikiem `plugin-check/cli.php`, co włącza również testy w trakcie działania wtyczki.

## Tłumaczenia

W kodzie używaj angielskich tekstów i domeny `rebroker`. Uzupełnij `languages/rebroker-pl_PL.po`, skompiluj plik MO i w razie potrzeby zaktualizuj oba słowniki pól oraz zrzuty ekranu. Zachowaj wartości zapisywane w bazie, nazwy typów wpisów i adresy. Wersje WordPressa sprzed 6.8 wymagają warunkowego ładowania tłumaczeń z samodzielnych paczek. Test instalacji sprawdza teksty z kodu, skompilowane tłumaczenia i słowniki.

```bash
wp i18n make-pot . /tmp/rebroker.pot --include=includes,assets/js,rebroker.php --domain=rebroker --slug=rebroker --no-location
msgfmt --check --statistics -o languages/rebroker-pl_PL.mo languages/rebroker-pl_PL.po
```

W `readme.txt` zachowaj angielski opis. Po przyjęciu wtyczki wykorzystaj [polską wersję](docs/pl/wordpress-org.md) w [translate.wordpress.org](https://translate.wordpress.org/locale/pl/). Sam plik Markdown nie publikuje tłumaczenia w katalogu.

Do opcjonalnego testu kreatorów stron zainstaluj na jednorazowej witrynie produkcyjny ZIP oraz bezpłatne ACF i Elementor. W ustawieniach Elementora włącz `oferta` i `agent`. Uruchom `wp --path=/sciezka/do/testu --user=1 eval-file tests/check-page-builders.php`. Nie uruchamiaj go na stronie klienta.

## Budowa ZIP

Uruchom `bash build-plugin.sh` w środowisku z PHP 8.4+, Composerem 2, zip i unzip. Plik wynikowy to `dist/wordpress-org/rebroker.zip`. Skrypt instaluje zależności produkcyjne z `composer.lock` i dołącza pliki wymienione w tablicy `files`. Nie dodawaj do Git katalogów `dist` i `vendor`.

Katalog `.wordpress-org/` zawiera wyłącznie grafiki do SVN, w tym ikony i banery wykorzystujące znak Rebroker. Zrzuty przedstawiają testowe dane. Sprawdza je `php tests/check-assets.php`. Grafiki są oddzielone od plików wtyczki. Zmiana listy materiałów wymaga aktualizacji testu oraz sekcji Screenshots w `readme.txt`.

## Pierwsze zgłoszenie

1. Sprawdź raport Plugin Check oraz wersję w paczce. Z konta właściciela z włączonym 2FA prześlij tylko `rebroker.zip` przez [formularz WordPress.org](https://wordpress.org/plugins/developers/add/). Sprawdź proponowany identyfikator `rebroker`.
2. Po przyjęciu wtyczki potwierdź przydzielony adres SVN. Jeśli identyfikator jest inny, wstrzymaj wdrożenie i dopasuj katalog ZIP, domenę tłumaczeń, workflow, dokumentację i testy. Do tej chwili pozostaw zmienną `WP_ORG_PUBLISH` nieustawioną.
3. Na `main` wybierz **Actions → Rebroker – GitHub i WordPress.org → Run workflow**. Ręczne uruchomienie wykonuje tylko próbę bez sekretów. Akcja pobiera publiczne SVN i pokazuje planowane zmiany. Sprawdź, czy `trunk/` i `tags/2.2.2/` zawierają pliki wtyczki z bibliotekami, a `assets/` tylko grafiki.
4. Włącz [potwierdzanie wydań](https://developer.wordpress.org/plugins/wordpress-org/release-confirmation-emails/) w panelu WordPress.org, gdy opcja będzie dostępna. Zadbaj o odbiór wiadomości przez właściciela.
5. W ustawieniach konta WordPress.org wygeneruj [osobne hasło SVN](https://profiles.wordpress.org/me/profile/edit/group/3/?screen=svn-password). W GitHub **Settings → Environments → wordpress-production** dodaj sekrety `SVN_USERNAME` (login z zachowaniem wielkości liter) i `SVN_PASSWORD` (wyłącznie hasło SVN). Nie wklejaj ich do kodu, rozmów ani logów. Środowisko dopuszcza tylko tagi `v*`.
6. Dopiero po sprawdzeniu próby ustaw zmienną repozytorium `WP_ORG_PUBLISH` na `rebroker` w **Settings → Secrets and variables → Actions → Variables**. Ta zmienna włącza wysyłkę do SVN dla kolejnych tagów. Jeśli wersja jest już na GitHubie, przygotuj kolejne wydanie z nowym numerem.
7. Kiedy pierwsza paczka będzie rzeczywiście dostępna do pobrania z WordPress.org, ustaw zmienną repozytorium `WP_ORG_LIVE` na `true`. Przełącza to Plugin Check na tryb aktualizacji i test migracji z wersji 2.1.0 na test aktualizacji z ostatniej stabilnej wersji katalogowej. Zaktualizuj odnośnik instalacyjny w obu wersjach README.

## Wydanie

1. W PR ustaw ten sam numer w nagłówku i stałej `REBROKER_VERSION` w `rebroker.php` oraz w `Stable tag` i nagłówku wpisu Changelog w `readme.txt`. Sprawdź wymagania i pole Tested up to. Scal PR po udanych testach.
2. Na czystym `main` wykonaj `git pull --ff-only origin main` i sprawdź commit oraz wynik **quality**. Zastąp przykładowy numer wersją gotową do publikacji.

   ```bash
   git tag v2.2.2
   git push origin refs/tags/v2.2.2
   ```

3. Obserwuj [przebieg wydania](.github/workflows/release.yml). Zachowaj `main` bez zmian do końca procesu. Po testach i ponownym porównaniu tagu z `main` GitHub Releases publikuje przetestowany plik `rebroker.zip` jako najnowsze wydanie. Sprawdź [przycisk pobierania](https://github.com/Afisz-Media/rebroker-wp/releases/latest/download/rebroker.zip).
4. Tylko przy ustawieniu `WP_ORG_PUBLISH=rebroker` kolejny krok wysyła zawartość tej samej paczki i osobne grafiki do SVN. Sprawdź wersję i zatwierdź wydanie w WordPress.org. Przetestuj instalację, aktualizację, API i import na kopii strony.
5. Po częściowym niepowodzeniu sprawdź stan obu kanałów i ponów tylko nieudane zadania. Nie nadpisuj tagów ani opublikowanych plików. Poprawki wydawaj z kolejnym numerem. Usunięcie `WP_ORG_PUBLISH` wstrzymuje wyłącznie wysyłkę do SVN.

Akcje GitHuba przypinamy do pełnych identyfikatorów commitów. Weryfikuj zmiany źródła i aktualizuj obie instancje akcji 10up razem. Zadania testujące nie potrzebują sekretów SVN.
