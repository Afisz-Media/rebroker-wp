=== Rebroker ===
Tags: nieruchomości, oferty, agenci, CRM, import
Requires at least: 6.0
Requires PHP: 8.4
Stable tag: 2.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Publikuj oferty nieruchomości i profile agentów w WordPressie. Dodawaj dane ręcznie lub przesyłaj je z zewnętrznego systemu przez REST API.

== Description ==

Rebroker dodaje typy wpisów „Oferty” i „Agenci”. Możesz opisać nieruchomość, podać cenę i lokalizację, dodać zdjęcia oraz przypisać agenta. Wygląd publicznych stron zależy od aktywnego motywu.

Do ręcznego dodawania wpisów wystarcza wtyczka. Automatyczna synchronizacja wymaga skonfigurowania systemu, który wyśle dane do WordPressa. Wtyczka przyjmuje dane przez REST API i sama nie pobiera ofert z CRM według harmonogramu.

== Installation ==

1. Pobierz [paczkę instalacyjną Rebroker](https://github.com/Afisz-Media/rebroker-wp/releases/latest/download/rebroker-plugin.zip) lub użyj ZIP-a otrzymanego od dostawcy. Archiwa „Code → Download ZIP” i „Source code” z GitHuba nie zawierają wymaganych bibliotek.
2. W panelu WordPress wybierz „Wtyczki → Dodaj wtyczkę → Wyślij wtyczkę na serwer”. Wskaż pobrany ZIP bez rozpakowywania, zainstaluj i włącz wtyczkę.
3. W menu „Rebroker → Agenci” dodaj profil, a następnie w menu „Rebroker → Oferty” utwórz ofertę i wybierz agenta.
4. Administrator może skopiować adres API dla integratora w „Rebroker → Kokpit”. Dostęp do ofert i agentów zależy od uprawnień użytkownika do edycji wpisów.

== Frequently Asked Questions ==

= Jak uruchomić automatyczny import? =

Skontaktuj się z [Rebroker](https://rebroker.pl/kontakt/) w sprawie integracji z EstiCRM, ASARI lub innym programem dla biur nieruchomości. Usługa obsługuje dwa formaty importu oparte na specyfikacjach Domy.pl i Nieruchomosci-online.pl. Po zamówieniu usługi otrzymasz adres hosta i indywidualne dane dostępowe. Wprowadź je w ustawieniach eksportu swojego CRM zgodnie z otrzymaną instrukcją. Wtyczka przyjmuje dane po konwersji przez integratora. Nie przechowuje hasła do eksportu z CRM.

= Jak podłączyć własny system? =

Użyj HTTPS i osobnego konta WordPress z hasłem aplikacji. API Rebroker ma przestrzeń nazw `rebroker/v1`. Najpierw wyślij agentów do `POST /add-agent`, następnie oferty do `POST /add-offer`, a na końcu zdjęcia do `POST /media-from-url`. Wtyczka automatycznie publikuje importowane oferty i nowe profile agentów.

= Jakie uprawnienia nadać integratorowi? =

W panelu „Użytkownicy” przypisz osobnemu kontu do synchronizacji wyłącznie rolę „Integrator Rebroker”. Jeśli korzystasz z istniejącego konta, najpierw sprawdź, czy służy wyłącznie do importu. Wtyczka nie zmienia automatycznie ról użytkowników.

Integrator może czytać, tworzyć, edytować, publikować i usuwać oferty oraz profile agentów, także dodane ręcznie i przez inne osoby. Może korzystać z list w panelu oraz przesyłać i wymieniać zdjęcia przez API Rebroker. Nie otrzymuje ogólnego dostępu do biblioteki mediów, edycji stron i artykułów ani zarządzania witryną. Kokpit, ustawienia Rebroker i polecenie API `/delete-all-offers` wymagają `manage_options`.

Administrator i redaktor zachowują dostęp do ofert i agentów. Dla własnych ról użyj uprawnień z grup `rebroker_offers` i `rebroker_agents`. Przykładowo lista ofert w API wymaga `edit_rebroker_offers` oraz `edit_others_rebroker_offers`, a ich import wymaga dodatkowo `publish_rebroker_offers` i `edit_published_rebroker_offers`. Wtyczka sprawdza też prawo do edycji lub usunięcia konkretnego wpisu. Do przesłania zdjęcia potrzebne jest prawo edycji wpisu oraz `manage_rebroker_images` lub `upload_files`.

= Jakie pola zwraca API Rebroker? =

W odpowiedziach dla agentów i ofert pole `meta` zawiera wyłącznie zapisane pola formularza Rebroker właściwe dla danego typu wpisu. Dla ofert dostępne są również `id` (identyfikator z CRM), `title` i `district`. Każde pole zachowuje dotychczasowy format listy wartości. Pola chronione przez WordPress są pomijane.

Listę agentów możesz filtrować po udostępnionych polach, np. `GET /agents?meta_key=idAgent&meta_value=123`. Filtr po polu spoza listy zwraca HTTP 403. Ograniczenie odczytu nie usuwa danych z WordPressa. Dla własnych pól używaj odrębnych nazw, ponieważ WordPress przechowuje wartości o tym samym kluczu razem.

= Jakie pola można zapisywać przez API? =

Import przez `/add-agent` i `/add-offer` oraz zapis obiektu `meta` przez `/agents` i `/offers` pomijają nieznane pola, pola innego typu wpisu oraz pola chronione. Pozostałe dane są zapisywane zgodnie z uprawnieniami konta. Wartości pominiętych pól pozostają bez zmian. Sukces importu nie gwarantuje zapisania dodatkowych pól z CRM.

Identyfikator agenta z CRM (`idAgent` w profilu) ustawia tylko `/add-agent`, a identyfikator oferty (`details.id`) ustawia tylko `/add-offer`. Jeśli nie można przypisać wymaganego identyfikatora, import zwraca HTTP 403. W ofercie `idAgent` oznacza powiązanie z agentem. Przy imporcie wtyczka przelicza ID agenta z CRM na ID jego profilu w WordPressie.

Przy aktualizacji pojedynczego pola przez `POST /update-offer-meta` podaj dokładną nazwę pola z zachowaniem wielkości liter. Niedozwolona nazwa zwraca HTTP 400, a brak uprawnienia do edycji dozwolonego pola zwraca HTTP 403.

= Jak import rozpoznaje agenta? =

Przesyłaj stały, niepusty identyfikator `idAgent`. Wtyczka najpierw szuka profilu o tym ID. Jeśli go nie znajdzie, może powiązać jeden profil bez ID, którego tytuł odpowiada imieniu i nazwisku agenta. Profile z innymi identyfikatorami pozostają bez zmian. Gdy nie ma dopasowania, wtyczka tworzy nowy profil.

Przy pierwszym powiązaniu istniejącego profilu i kolejnych synchronizacjach wtyczka zachowuje opis i status publikacji ustawione w WordPressie. Szkic pozostaje szkicem, a zaplanowana publikacja zachowuje swój termin. Imię, nazwisko, dane kontaktowe i stanowisko aktualizuj w CRM.

Jeśli kilka profili ma to samo ID lub kilka profili bez ID pasuje do imienia i nazwiska, API zwraca HTTP 409 (`agent_import_conflict`). Wtyczka nie zapisuje wtedy danych tego agenta. Sprawdź powtarzające się profile w sekcji Rebroker → Agenci i po wyjaśnieniu konfliktu ponów import.

= Jakie zdjęcia przyjmuje API? =

Przekazuj publiczne adresy HTTP lub HTTPS zakończone rozszerzeniem pliku. Zalecamy HTTPS. Adresy z nazwą użytkownika, hasłem, parametrami zapytania lub fragmentem są odrzucane. Unikaj danych poufnych również w ścieżce pliku.

Przez `POST /media-from-url` możesz przesyłać zdjęcia JPEG (.jpg lub .jpeg), PNG, GIF i WebP. Format obrazu musi odpowiadać rozszerzeniu pliku. Limit jednego zdjęcia wynosi 10 MiB (10 485 760 bajtów) i 40 megapikseli (40 000 000 pikseli). Wtyczka ogranicza pobieranie i sprawdza wymiary oryginału przed kadrowaniem. Limity hostingu mogą być niższe.

Przykładowo zdjęcie 8000 × 5000 pikseli mieści się w limicie rozdzielczości, a 8000 × 6000 już go przekracza. Jeśli API zwróci HTTP 400 z kodem `file_too_large`, zmniejsz rozmiar pliku. Przy `image_too_many_pixels` zmniejsz rozdzielczość. Przy `invalid_image_type` sprawdź, czy adres prowadzi do obrazu we właściwym formacie. Ponów przesłanie po poprawieniu pliku.

= Co dzieje się ze zdjęciami i usuwanymi wpisami? =

Przed pierwszym importem wykonaj kopię zapasową. Przy ponownym imporcie oferty lub imporcie agenta ze zdjęciem Rebroker usuwa tylko zdjęcia, które sam oznaczył jako pobrane dla tego wpisu. Pliki dodane ręcznie, dokumenty i zdjęcia używane jako miniatury innych wpisów pozostają w bibliotece. Nowe zdjęcie główne przesłane przez integratora może zmienić miniaturę wpisu.

Starsze wersje wtyczki nie oznaczały pochodzenia zdjęć. Po aktualizacji Rebroker zachowa takie pliki, nawet jeśli integrator ponownie prześle ten sam adres. Po pierwszej synchronizacji sprawdź galerię pod kątem duplikatów. Przed usunięciem starszego zdjęcia sprawdź, gdzie jest używane.

= Jak włączyć kosz dla ofert lub agentów? =

W sekcji Rebroker → Ustawienia administrator może osobno ustawić pomijanie kosza dla ofert i agentów. Domyślnie oferty są usuwane trwale, a profile agentów trafiają do kosza. Aby móc przywracać oferty, odznacz „Usuwaj oferty trwale” i zapisz zmiany. Kosz musi być dostępny w konfiguracji WordPressa.

Przy pomijaniu kosza sprawdź tytuły i identyfikatory wpisów przed potwierdzeniem trwałego usunięcia. Wpisy w koszu zachowują zdjęcia do czasu opróżnienia kosza. Zmiana ustawień nie usuwa wpisów już umieszczonych w koszu. Przy trwałym usuwaniu wpisu obowiązują te same zasady ochrony załączników co przy imporcie.

Ustawienia dotyczą panelu WordPressa. Polecenia usunięcia przez API Rebroker są zawsze trwałe. Wyłączenie wtyczki pozostawia dane w WordPressie.

= Co się stanie, gdy CRM ponownie wyśle wpis z kosza? =

Jeżeli identyfikator z CRM pasuje do jednego wpisu w koszu, Rebroker przywróci go pod tym samym identyfikatorem WordPressa i zaktualizuje dane. Oferta zostanie opublikowana. Profil agenta zachowa opis i status sprzed usunięcia. Samo imię i nazwisko nie wystarczy do przywrócenia profilu. Aby wpis nie wracał po synchronizacji, wyłącz jego eksport w CRM.

Jeśli kilka wpisów tego samego typu ma ten sam identyfikator z CRM, także w koszu, import zwróci HTTP 409. Przed ponowieniem importu sprawdź powiązania i rozwiąż konflikt. Przywracanie wymaga uprawnienia do edycji i usunięcia wpisu, a do publikacji potrzebne jest prawo publikacji danego typu wpisu.

== Prywatność i połączenia zewnętrzne ==

WordPress przechowuje treść ofert, dane agentów, w tym telefony i adresy e-mail, oraz zdjęcia. Przed publikacją sprawdź, które dane i dokładne lokalizacje udostępnia motyw. Nie przesyłaj w polach wpisów poufnych notatek ani danych do logowania.

Na żądanie integratora serwer WordPress pobiera zdjęcie z podanego adresu URL i zapisuje adres źródłowy w metadanych załącznika. Używaj publicznych adresów bez haseł i tokenów. Serwer źródłowy otrzymuje żądanie pobrania obrazu.

Grafiki Rebroker i Sads.pl w kokpicie są częścią wtyczki. Ich wyświetlenie nie wymaga połączenia z tymi serwisami. Odnośniki do usług nie uruchamiają synchronizacji.

== Aktualizacje ==

Paczki lokalne i wydania z prywatnego repozytorium aktualizuje się ręcznie. Paczki z publicznych GitHub Releases sprawdzają dostępność nowych wydań przez serwer WordPress. GitHub otrzymuje żądanie pobrania informacji o wersji i, podczas aktualizacji, paczki ZIP. Obejmuje to adres IP serwera. Wtyczka nie przesyła w tych żądaniach ofert, danych agentów ani adresu strony. [Prywatność w GitHub](https://docs.github.com/en/site-policy/privacy-policies/github-general-privacy-statement).

Pierwszą paczkę z publicznych GitHub Releases zainstaluj ręcznie ze sprawdzonego źródła. Zawiera ona klucz publiczny do sprawdzania kolejnych aktualizacji. Aktywna wtyczka sprawdza podpis Ed25519 metadanych wydania i sumę SHA-256 pobranego pliku. Przy braku rozszerzenia PHP Sodium lub nieprawidłowym podpisie aktualizator Rebrokera nie zainstaluje paczki.

Automatyczną instalację możesz włączyć na liście wtyczek. Zrób kopię zapasową przed aktualizacją i sprawdź uprawnienia konta integratora.

== Wsparcie i licencja ==

Wtyczkę rozwija Afisz Media. Pytania o wdrożenie można wysłać przez [formularz kontaktowy](https://rebroker.pl/kontakt/).

Kod i grafiki wtyczki są dostępne na licencji GNU GPL w wersji 2 lub nowszej. Tekst licencji znajduje się w pliku LICENSE. Biblioteki w katalogu vendor zawierają własne pliki licencyjne.

== Changelog ==

= 2.1.0 =
* Pierwsze wydanie publiczne. Wymaga PHP 8.4. Użytkownicy wcześniejszych wersji instalują ten ZIP ręcznie po wykonaniu kopii zapasowej.
* Dodano weryfikację podpisanych aktualizacji z GitHuba. Do automatycznych aktualizacji potrzebne jest rozszerzenie PHP Sodium.
* Dodano rolę Integrator Rebroker i osobne uprawnienia do ofert i agentów. Sprawdź konto integracji oraz listę obsługiwanych pól przed wznowieniem importu.
* Import rozpoznaje agentów po ID z CRM, zachowuje opis i status profilu oraz chroni ręcznie dodane zdjęcia. Wprowadzono limity rozmiaru i rozdzielczości zdjęć.
* W panelu można wybrać kosz lub trwałe usuwanie. Domyślnie oferty są usuwane trwale. Usunięcie przez API pozostaje trwałe.
* Poprawiono sprawdzanie pól formularzy. W kokpicie pojawił się podgląd szablonu Modern.

= 2.0.2 =
* Menu Rebroker grupuje kokpit, oferty i agentów. Dotychczasowy adres w ustawieniach prowadzi do nowego kokpitu.
* Administrator może sprawdzić liczbę publikacji i szkiców, dodać ofertę lub agenta oraz skopiować adres API.
* Dodano graficzne karty motywu Rebroker i wyszukiwarki Sads.pl.

= 2.0.1 =
* Dodano bezpośredni link do paczki instalacyjnej i powrót do listy wtyczek, gdy brakuje wymaganych plików.
* Paczka rebroker-plugin.zip ma stały adres pobierania. Przed wydaniem sprawdzamy instalację i aktywację w WordPressie.

= 2.0.0 =
* Dodano powiadomienia o nowych wydaniach z GitHuba i opcjonalne automatyczne aktualizacje w WordPressie.
* Dodano sprawdzanie wymagań WordPressa i PHP oraz sumy SHA-256 pobranej paczki.
* Wersje mają teraz format główna.poboczna.poprawka.

= 1.12.2026.1 =
* Dodano stronę Rebroker z adresem API i informacjami o usługach.
* Ograniczono dostęp do danych przez API Rebroker i wyłączono domyślne logowanie diagnostyczne.
* Zmieniono sposób przygotowania paczki instalacyjnej.
