# Praca nad Rebrokerem

Przed większą zmianą opisz pomysł w [zgłoszeniu](https://github.com/Afisz-Media/rebroker-wp/issues). Błędy bezpieczeństwa zgłaszaj [prywatnie](SECURITY.md). W publicznych przykładach używaj fikcyjnych danych. Dołączając poprawkę, zgadzasz się na jej udostępnianie na licencji GPL-2.0-or-later.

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

2. Wprowadź zmianę, sprawdź jej działanie w WordPressie i uruchom `composer lint`. Przejrzyj `git diff` i dodaj do commitu tylko potrzebne pliki. Przykład dla zmiany w filtrach ofert wygląda następująco.

   ```bash
   git add -- includes/PostTypes/OfferPostType.php
   git diff --cached
   git commit -m "Rebroker 2.1.1 – popraw filtrowanie ofert"
   git push -u origin fix/filtr-ofert
   ```

3. Na GitHubie otwórz **Pull Request** z gałęzi poprawki do `main`. Opisz, co zmienia poprawka i jak ją sprawdzić. Przejrzyj **Files changed** oraz wyniki **Checks**. Kolejne commity wysyłaj przez `git push` na tę samą gałąź.
4. Po udanej kontroli scal zmianę, np. przez **Squash and merge** z opisowym tytułem. Wróć lokalnie na `main` i wykonaj `git pull --ff-only origin main`. Zakończoną gałąź możesz usunąć na GitHubie. Kolejną zmianę zacznij z aktualnego `main`.

Dołącz test regresji dla poprawianego błędu i zaktualizuj opis API, jeśli zmienia się zachowanie integracji. Nie umieszczaj w historii danych klientów, plików z hostingu, baz danych, ustawień edytora ani sekretów.

Scalenie uruchamia kontrolę jakości. Możesz połączyć kilka takich poprawek w jednym wydaniu. [Wysłanie tagu wersji](#github-releases) rozpoczyna proces publikacji.

## Kontrola jakości

W kopii roboczej uruchom `composer install --no-scripts`. Composer zainstaluje wersje narzędzi z `composer.lock` i zarejestruje reguły WordPressa. Do sprawdzenia zmian służą poniższe polecenia.

| Polecenie | Zakres |
| --- | --- |
| `composer validate --strict --no-plugins` | Spójność konfiguracji i pliku blokady |
| `composer audit --locked --no-plugins` | Znane problemy z bibliotekami i narzędziami deweloperskimi |
| `composer lint` | Obowiązkowe reguły obsługi danych wejściowych, wyjściowych i zapytań SQL w kodzie wtyczki |
| `composer lint:style` | Informacyjny raport pełnego standardu WordPressa dla wtyczki i testów |

Szczegóły uwag dla wybranego pliku wyświetlisz np. poleceniem `vendor/bin/phpcs --standard=WordPress -s includes/Plugin.php`. Przed wprowadzeniem wyjątku sprawdź zgłoszenie. Ogranicz wyjątek do konkretnej reguły i wiersza, podając przyczynę w komentarzu. Nowe katalogi z kodem wtyczki uwzględnij w `phpcs.xml.dist` i `lint:style`.

GitHub Actions uruchamia [kontrolę jakości](.github/workflows/quality.yml) dla pull requestów, zmian na `main` oraz przed budową wydania. Możesz ją też uruchomić ręcznie. Sprawdza składnię wszystkich plików PHP w Git i wykonuje powyższe kontrole. Uwagi dotyczące stylu nie zatrzymują wydania. Błędy narzędzi, audytu, składni i obowiązkowych reguł zatrzymują proces.

Kontrola na gałęzi głównej i w PR instaluje też gotowy ZIP w jednorazowym WordPressie z MySQL. Skrypty instalacyjne modyfikują i usuwają dane testowe. Używaj ich wyłącznie w świeżym środowisku testowym. W wydaniu te same testy obejmują docelową paczkę.

Do uruchomienia PHPUnit ustaw `WP_TESTS_DIR` na katalog biblioteki testowej WordPressa ze skonfigurowaną **osobną, jednorazową bazą danych** i uruchom `vendor/bin/phpunit`. Skrypt `tests/test-install.sh` sprawdza gotowy ZIP w jednorazowej instalacji WordPressa za pomocą WP-CLI.

## Budowa ZIP

Grafiki w `assets/images/` pochodzą z [Rebroker.pl](https://rebroker.pl/) i [Sads.pl](https://sads.pl/). Kokpit ładuje je lokalnie z paczki.

Uruchom `bash build-plugin.sh` w środowisku z PHP 8.4+, Composerem 2, GNU sed, zip i unzip. Gotowa paczka trafi do `dist/local/`. Skrypt instaluje zależności produkcyjne z composer.lock w katalogu tymczasowym. Dołącza wyłącznie wymienione pliki projektu i biblioteki. Nowe pliki wymagane do działania wtyczki dodaj do tablicy `files`. Nie dodawaj do Git katalogów `dist` i `vendor`.

## GitHub Releases

1. Przygotuj na gałęzi wydania, np. `release/2.1.1`, ten sam numer wersji w nagłówku i stałej `REBROKER_VERSION` w `rebroker.php` oraz w `Stable tag` w `readme.txt`. Dodaj wpis w sekcji Changelog. Zbuduj i sprawdź lokalny ZIP. Scal Pull Request i poczekaj na zielony wynik kontroli na `main`.
2. Wykonaj `git switch main`, `git pull --ff-only origin main` i `git log -1 --oneline origin/main`. Upewnij się, że widzisz sprawdzony commit wydania. Po scaleniu przez squash ma on inny identyfikator niż commit z gałęzi roboczej.
3. Na zaufanym stanowisku podpisującym wykonaj `bash tools/prepare-public-tag.sh v2.1.1`. Zastąp numer w przykładach przygotowaną, jeszcze niewydaną wersją. Wymagania opisuje [instrukcja podpisywania](#podpisywanie-aktualizacji-publicznych). Zawsze sprawdź adres repozytorium i zawartość zmian przed podpisaniem.
4. **Publikację uruchamia** `git push origin refs/tags/v2.1.1`. Obserwuj **Actions → Rebroker ZIP**. [Proces wydania](.github/workflows/release.yml) sprawdza zgodność tagu, bieżącego `main` i commitu uruchomienia. Po kontroli jakości buduje ZIP. Dla wydania publicznego weryfikuje podpis z tagu względem własnej paczki i tworzy `rebroker-update.json`. Brak podpisu lub różnica choćby jednego bajtu ZIP-a zatrzymuje publikację. Po testach w WordPressie osobne zadanie z prawem zapisu ponownie sprawdza tag i `main`, po czym publikuje przetestowane pliki.

Jeżeli `main` zmieni się w trakcie budowania, publikacja zostanie zatrzymana. Sprawdź nowe zmiany i przygotuj kolejny numer wersji. Zachowaj opublikowane tagi bez zmian. Kontrola w workflow dotyczy uruchomień tego pliku. Zasady tworzenia i przesuwania tagów konfiguruje się osobno w ustawieniach GitHuba.

Stała nazwa ZIP-a służy do pobierania, a nazwy z numerem wersji wymaga aktualizator. Po wydaniu sprawdź oba ZIP-y oraz podpisane metadane pobrane z GitHuba. Na stronie testowej zweryfikuj instalację, import i aktualizację z poprzedniej wersji. Korekty opublikowanej paczki wydawaj z kolejnym numerem wersji.

Akcje GitHuba są przypięte do pełnych identyfikatorów commitów. Przy ich aktualizacji zweryfikuj źródło wydania i zmień identyfikator wraz z komentarzem wersji w obu plikach workflow, jeśli zawierają tę samą akcję.

## Podpisywanie aktualizacji publicznych

Używaj zaufanej kopii kodu na Linuksie, PHP 8.4 z Sodium, Composera 2.11.4 i Info-ZIP 3.0. Przed podpisaniem przejrzyj zmiany w skryptach budowania, narzędziach podpisujących i zależnościach. Sprawdź, czy `includes/Updates/release.pub` odpowiada zaufanej kopii klucza publicznego. W razie zmiany narzędzi sprawdź powtarzalność paczek lokalnie i w Actions.

Klucz prywatny Ed25519 znajduje się na maszynie podpisującej w `~/.config/rebroker/update-signing.key` (plik binarny Sodium, uprawnienia `0600`, katalog `0700`). Przechowuj zaszyfrowaną kopię zapasową offline. Ogranicz dostęp do konta systemowego podpisującego. Kod działający z uprawnieniami tego konta może odczytać klucz. Trzymaj klucz z dala od katalogu WordPressa, GitHuba, serwera WWW i logów. Do repozytorium trafia tylko klucz publiczny i podpis w tagu.

Publiczny ZIP ma ustaloną kolejność plików, uprawnienia i daty. Skrypt tworzy go bez kompresji, aby uzyskać identyczne bajty na obu maszynach. `bash build-plugin.sh --public-repo Afisz-Media/rebroker-wp` tworzy roboczy `rebroker-manifest.json`. Aktualizator czyta wyłącznie `rebroker-update.json` z podpisem dokładnej treści manifestu obejmującej repozytorium, wersję, wymagania, opis zmian oraz SHA-256 ZIP-a.

Pierwszą paczkę z zaufanym kluczem zainstaluj ręcznie ze sprawdzonego źródła. Aktywna wtyczka weryfikuje podpis przed zaoferowaniem kolejnej aktualizacji oraz przed pobraniem paczki. Dane wydania pozostają w pamięci podręcznej do 12 godzin. Przed instalacją wtyczka sprawdza zgodność wersji, adres i sumę SHA-256 pobranego pliku.

**Zmiana klucza** wymaga zaplanowanej migracji. Obecny aktualizator ufa jednemu kluczowi. Przed planowaną wymianą przygotuj obsługę obu kluczy w wydaniu przejściowym i podpisz je jeszcze starym kluczem. Sama wymiana pliku `release.pub` uniemożliwi dotychczasowym instalacjom przyjęcie nowego podpisu. Przy utracie lub podejrzeniu ujawnienia klucza wstrzymaj publikację i przekaż użytkownikom zweryfikowaną paczkę z nowym kluczem niezależnym kanałem. Instalacje, które pominęły wydanie przejściowe, mogą wymagać ręcznej aktualizacji.
