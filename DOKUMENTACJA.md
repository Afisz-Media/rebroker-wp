# Rebroker dla WordPressa

## Jak uruchomić automatyczny import?

Skontaktuj się z [Rebroker](https://rebroker.pl/kontakt/) w sprawie integracji z EstiCRM, ASARI lub innym programem dla biur nieruchomości. Usługa obsługuje dwa formaty importu oparte na specyfikacjach Domy.pl i Nieruchomosci-online.pl. Po zamówieniu usługi otrzymasz adres hosta i indywidualne dane dostępowe. Wprowadź je w ustawieniach eksportu swojego CRM zgodnie z otrzymaną instrukcją. Wtyczka przyjmuje dane po konwersji przez integratora. Nie przechowuje hasła do eksportu z CRM.

## Jak podłączyć własny system?

Użyj HTTPS i osobnego konta WordPress z hasłem aplikacji. API Rebroker ma przestrzeń nazw `rebroker/v1`. Najpierw wyślij agentów do `POST /add-agent`, następnie oferty do `POST /add-offer`, a na końcu zdjęcia do `POST /media-from-url`. Wtyczka automatycznie publikuje importowane oferty i nowe profile agentów.

## Jakie uprawnienia nadać integratorowi?

W panelu „Użytkownicy” przypisz osobnemu kontu do synchronizacji wyłącznie rolę „Integrator Rebroker”. Jeśli korzystasz z istniejącego konta, najpierw sprawdź, czy służy wyłącznie do importu. Wtyczka nie zmienia automatycznie ról użytkowników.

Integrator może czytać, tworzyć, edytować, publikować i usuwać oferty oraz profile agentów, także dodane ręcznie i przez inne osoby. Może korzystać z list w panelu oraz przesyłać i wymieniać zdjęcia przez API Rebroker. Nie otrzymuje ogólnego dostępu do biblioteki mediów, edycji stron i artykułów ani zarządzania witryną. Kokpit, ustawienia Rebroker i polecenie API `/delete-all-offers` wymagają `manage_options`.

Administrator i redaktor zachowują dostęp do ofert i agentów. Dla własnych ról użyj uprawnień z grup `rebroker_offers` i `rebroker_agents`. Przykładowo lista ofert w API wymaga `edit_rebroker_offers` oraz `edit_others_rebroker_offers`, a ich import wymaga dodatkowo `publish_rebroker_offers` i `edit_published_rebroker_offers`. Wtyczka sprawdza też prawo do edycji lub usunięcia konkretnego wpisu. Do przesłania zdjęcia potrzebne jest prawo edycji wpisu oraz `manage_rebroker_images` lub `upload_files`.

## Jakie pola zwraca API Rebroker?

W odpowiedziach dla agentów i ofert pole `meta` zawiera wyłącznie zapisane pola formularza Rebroker właściwe dla danego typu wpisu. Dla ofert dostępne są również `id` (identyfikator z CRM), `title` i `district`. Każde pole zachowuje dotychczasowy format listy wartości. Pola chronione przez WordPress są pomijane.

Listę agentów możesz filtrować po udostępnionych polach, np. `GET /agents?meta_key=idAgent&meta_value=123`. Filtr po polu spoza listy zwraca HTTP 403. Ograniczenie odczytu nie usuwa danych z WordPressa. Dla własnych pól używaj odrębnych nazw, ponieważ WordPress przechowuje wartości o tym samym kluczu razem.

## Jakie pola można zapisywać przez API?

Import przez `/add-agent` i `/add-offer` oraz zapis obiektu `meta` przez `/agents` i `/offers` pomijają nieznane pola, pola innego typu wpisu oraz pola chronione. Pozostałe dane są zapisywane zgodnie z uprawnieniami konta. Wartości pominiętych pól pozostają bez zmian. Sukces importu nie gwarantuje zapisania dodatkowych pól z CRM.

Identyfikator agenta z CRM (`idAgent` w profilu) ustawia tylko `/add-agent`, a identyfikator oferty (`details.id`) ustawia tylko `/add-offer`. Jeśli nie można przypisać wymaganego identyfikatora, import zwraca HTTP 403. W ofercie `idAgent` oznacza powiązanie z agentem. Przy imporcie wtyczka przelicza ID agenta z CRM na ID jego profilu w WordPressie.

Przy aktualizacji pojedynczego pola przez `POST /update-offer-meta` podaj dokładną nazwę pola z zachowaniem wielkości liter. Niedozwolona nazwa zwraca HTTP 400, a brak uprawnienia do edycji dozwolonego pola zwraca HTTP 403.

## Jak import rozpoznaje agenta?

Przesyłaj stały, niepusty identyfikator `idAgent`. Wtyczka najpierw szuka profilu o tym ID. Jeśli go nie znajdzie, może powiązać jeden profil bez ID, którego tytuł odpowiada imieniu i nazwisku agenta. Profile z innymi identyfikatorami pozostają bez zmian. Gdy nie ma dopasowania, wtyczka tworzy nowy profil.

Przy pierwszym powiązaniu istniejącego profilu i kolejnych synchronizacjach wtyczka zachowuje opis i status publikacji ustawione w WordPressie. Szkic pozostaje szkicem, a zaplanowana publikacja zachowuje swój termin. Imię, nazwisko, dane kontaktowe i stanowisko aktualizuj w CRM.

Jeśli kilka profili ma to samo ID lub kilka profili bez ID pasuje do imienia i nazwiska, API zwraca HTTP 409 (`agent_import_conflict`). Wtyczka nie zapisuje wtedy danych tego agenta. Sprawdź powtarzające się profile w sekcji Rebroker → Agenci i po wyjaśnieniu konfliktu ponów import.

## Jakie zdjęcia przyjmuje API?

Przekazuj publiczne adresy HTTP lub HTTPS zakończone rozszerzeniem pliku. Zalecamy HTTPS. Adresy z nazwą użytkownika, hasłem, parametrami zapytania lub fragmentem są odrzucane. Unikaj danych poufnych również w ścieżce pliku.

Przez `POST /media-from-url` możesz przesyłać zdjęcia JPEG (.jpg lub .jpeg), PNG, GIF i WebP. Format obrazu musi odpowiadać rozszerzeniu pliku. Limit jednego zdjęcia wynosi 10 MiB (10 485 760 bajtów) i 40 megapikseli (40 000 000 pikseli). Wtyczka ogranicza pobieranie i sprawdza wymiary oryginału przed kadrowaniem. Limity hostingu mogą być niższe.

Przykładowo zdjęcie 8000 × 5000 pikseli mieści się w limicie rozdzielczości, a 8000 × 6000 już go przekracza. Jeśli API zwróci HTTP 400 z kodem `file_too_large`, zmniejsz rozmiar pliku. Przy `image_too_many_pixels` zmniejsz rozdzielczość. Przy `invalid_image_type` sprawdź, czy adres prowadzi do obrazu we właściwym formacie. Ponów przesłanie po poprawieniu pliku.

## Co dzieje się ze zdjęciami i usuwanymi wpisami?

Przed pierwszym importem wykonaj kopię zapasową. Przy ponownym imporcie oferty lub imporcie agenta ze zdjęciem Rebroker usuwa tylko zdjęcia, które sam oznaczył jako pobrane dla tego wpisu. Pliki dodane ręcznie, dokumenty i zdjęcia używane jako miniatury innych wpisów pozostają w bibliotece. Nowe zdjęcie główne przesłane przez integratora może zmienić miniaturę wpisu.

Starsze wersje wtyczki nie oznaczały pochodzenia zdjęć. Po aktualizacji Rebroker zachowa takie pliki, nawet jeśli integrator ponownie prześle ten sam adres. Po pierwszej synchronizacji sprawdź galerię pod kątem duplikatów. Przed usunięciem starszego zdjęcia sprawdź, gdzie jest używane.

## Jak włączyć kosz dla ofert lub agentów?

W sekcji Rebroker → Ustawienia administrator może osobno ustawić pomijanie kosza dla ofert i agentów. Domyślnie oferty są usuwane trwale, a profile agentów trafiają do kosza. Aby móc przywracać oferty, odznacz „Usuwaj oferty trwale” i zapisz zmiany. Kosz musi być dostępny w konfiguracji WordPressa.

Przy pomijaniu kosza sprawdź tytuły i identyfikatory wpisów przed potwierdzeniem trwałego usunięcia. Wpisy w koszu zachowują zdjęcia do czasu opróżnienia kosza. Zmiana ustawień nie usuwa wpisów już umieszczonych w koszu. Przy trwałym usuwaniu wpisu obowiązują te same zasady ochrony załączników co przy imporcie.

Ustawienia dotyczą panelu WordPressa. Polecenia usunięcia przez API Rebroker są zawsze trwałe. Wyłączenie wtyczki pozostawia dane w WordPressie.

## Co się stanie, gdy CRM ponownie wyśle wpis z kosza?

Jeżeli identyfikator z CRM pasuje do jednego wpisu w koszu, Rebroker przywróci go pod tym samym identyfikatorem WordPressa i zaktualizuje dane. Oferta zostanie opublikowana. Profil agenta zachowa opis i status sprzed usunięcia. Samo imię i nazwisko nie wystarczy do przywrócenia profilu. Aby wpis nie wracał po synchronizacji, wyłącz jego eksport w CRM.

Jeśli kilka wpisów tego samego typu ma ten sam identyfikator z CRM, także w koszu, import zwróci HTTP 409. Przed ponowieniem importu sprawdź powiązania i rozwiąż konflikt. Przywracanie wymaga uprawnienia do edycji i usunięcia wpisu, a do publikacji potrzebne jest prawo publikacji danego typu wpisu.

## Prywatność i połączenia zewnętrzne

WordPress przechowuje treść ofert, dane agentów, w tym telefony i adresy e-mail, oraz zdjęcia. Przed publikacją sprawdź, które dane i dokładne lokalizacje udostępnia motyw. Nie przesyłaj w polach wpisów poufnych notatek ani danych do logowania.

Na żądanie integratora serwer WordPress pobiera zdjęcie z podanego adresu URL i zapisuje adres źródłowy w metadanych załącznika. Używaj publicznych adresów bez haseł i tokenów. Serwer źródłowy otrzymuje żądanie pobrania obrazu.

Po zamówieniu płatnej synchronizacji i skonfigurowaniu eksportu CRM przesyła wybrane oferty, dane kontaktowe agentów i zdjęcia do serwerów Rebroker. Usługa odczytuje paczki i wywołuje uwierzytelnione operacje REST API witryny. Przed włączeniem eksportu sprawdź zakres przekazywanych danych i warunki umowy z dostawcą. [Cennik](https://rebroker.pl/cennik/) · [Polityka prywatności strony](https://rebroker.pl/polityka-prywatnosci/) · [Kontakt](https://rebroker.pl/kontakt/)
