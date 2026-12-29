[English](../en/api.md) · [Polski](../pl/api.md) · [Projekt](../../README.pl.md)

# REST API Rebroker

[Konfiguracja i hosting](README.md) · [Pola i wartości](fields.md) · [Poradnik dla twórców stron](developers.md)

W WordPressie adres bazowy API zwraca funkcja PHP `rest_url('rebroker/v1/')`. Użyj HTTPS i osobnego konta WordPress z hasłem aplikacji w mechanizmie HTTP Basic. Nie umieszczaj danych dostępowych w kodzie, adresach ani logach. Wszystkie operacje, także odczyt, wymagają uprawnień. Publiczne strony opublikowanych wpisów pozostają dostępne.

Poniższe ścieżki są względne wobec `rebroker/v1`. Przykładowy adres to `/wp-json/rebroker/v1/add-agent` przy przyjaznych odnośnikach lub `/?rest_route=/rebroker/v1/add-agent` przy prostych. Wysyłaj JSON z nagłówkiem `Content-Type: application/json`.

| Metoda | Ścieżka | Zastosowanie |
| --- | --- | --- |
| GET | `/connection` | Test połączenia kodem. Wymaga konkretnego konta i hasła aplikacji utworzonych podczas aktywacji. Zwraca adres witryny, login i UUID hasła. |
| POST | `/add-agent`, `/add-offer` | Import lub aktualizacja według identyfikatora CRM |
| POST | `/media-from-url` | Import jednego zdjęcia według ID wpisu WordPressa |
| POST | `/update-offer-meta` | Zmiana jednego dozwolonego pola oferty |
| GET, POST | `/agents`, `/offers` | Lista do 10 wpisów na stronę (`?page=2`) lub publikacja z `title`, `content` i `meta` |
| GET, POST, PUT, PATCH, DELETE | `/agents/{id}`, `/offers/{id}` | Odczyt, aktualizacja lub trwałe usunięcie według ID wpisu WordPressa |
| GET | `/offers/count` | Liczba opublikowanych ofert |
| DELETE | `/delete-all-offers` | Przeniesienie do kosza opublikowanych ofert z importu danego konta |

## Przykład importu

Użyj witryny testowej. Pierwsze dwa żądania publikują wpisy. Po utworzeniu lub aktualizacji otrzymasz `post_id` z WordPressa. Przechowuj go osobno od identyfikatora zewnętrznego.

1. Wyślij `POST /add-agent` ze stałym `idAgent`.

```json
{"idAgent":"A-17","name":"Anna","surname":"Testowa","phone":"+48 000 000 000","email":"anna@example.invalid"}
```

2. Wyślij `POST /add-offer`. Podaj identyfikator oferty w CRM, dokładną polską nazwę kategorii i zewnętrzne ID agenta. Wtyczka wyszukuje agenta i w polu `idAgent` oferty zapisuje ID jego profilu w WordPressie.

```json
{
  "details": {
    "id": "L-42",
    "idCategory": "Mieszkania",
    "idAgent": "A-17",
    "title": "Mieszkanie w Krakowie",
    "description": "Trzy pokoje z balkonem.",
    "cityName": "Kraków",
    "price": "725000",
    "idCurrency": "PLN",
    "area": "62.5",
    "rooms": "3"
  }
}
```

3. Wyślij `POST /media-from-url` oddzielnie dla każdego zdjęcia. Zamień `456` na zwrócony `post_id` oferty i podaj bezpośredni adres własnego publicznego zdjęcia. Dla zdjęcia głównego ustaw `featured: true`. Dla portretu agenta użyj `post_id` profilu.

```json
{"post_id":456,"url":"https://images.example.invalid/photo.jpg","alt_text":"Salon z balkonem","featured":true}
```

4. Do zmiany samej ceny użyj `POST /update-offer-meta`. Zachowasz w ten sposób dotychczasowe zdjęcia. Pełny import przez `/add-offer` usuwa oznaczone zdjęcia z poprzedniego importu zgodnie z regułami poniżej, więc po nim prześlij pełną galerię. Wyślij też pełny tytuł i opis, aby nie zastąpić ich wartościami domyślnymi.

```json
{"post_id":456,"meta_key":"price","meta_value":"710000"}
```

**Wycofanie wymaga polecenia.** Sam brak oferty w żądaniu nie usuwa wpisu. Wysłanie `details.action` o wartości `delete` razem z `details.id` do `/add-offer` trwale usuwa dopasowaną ofertę. Przed włączeniem produkcyjnego eksportu sprawdź, jak CRM sygnalizuje wycofanie.

## Jakie uprawnienia nadać integratorowi?

W panelu „Użytkownicy” przypisz osobnemu kontu do synchronizacji wyłącznie rolę „Integrator Rebroker”. Jeśli korzystasz z istniejącego konta, najpierw sprawdź, czy służy wyłącznie do importu. Wtyczka rejestruje rolę przy aktywacji lub aktualizacji. Nie tworzy użytkowników ani nie zmienia im ról.

Integrator może czytać, tworzyć, edytować, publikować i usuwać oferty oraz profile agentów, także dodane ręcznie i przez inne osoby. Może korzystać z list w panelu oraz przesyłać i wymieniać zdjęcia przez API Rebroker. Nie otrzymuje ogólnego dostępu do biblioteki mediów, edycji stron i artykułów ani zarządzania witryną. Kokpit i ustawienia Rebroker wymagają `manage_options`.

Administrator i redaktor zachowują dostęp do ofert i agentów. Dla własnych ról użyj uprawnień z grup `rebroker_offers` i `rebroker_agents`. Przykładowo lista ofert w API wymaga `edit_rebroker_offers` oraz `edit_others_rebroker_offers`, a ich import wymaga dodatkowo `publish_rebroker_offers` i `edit_published_rebroker_offers`. Wtyczka sprawdza też prawo do edycji lub usunięcia konkretnego wpisu. Do przesłania zdjęcia potrzebne jest prawo edycji wpisu oraz `manage_rebroker_images` lub `upload_files`.

## Synchronizacja V1 od wersji 2.2.3

Obecny klient Rebroker korzysta z adresów `/wp-json/`. Przed włączeniem importu sprawdź ich dostępność. W razie potrzeby ustaw przyjazne odnośniki. Używaj osobnego konta dla każdego źródła danych.

- `PUT /offers/{id}` z polem `meta.id` traktuje `meta.idAgent` jako ID agenta z CRM. Brak dopasowania zachowuje dotychczasowe przypisanie. Pusty tekst je usuwa.
- Integrator może wysłać `POST /wp-json/wp/v2/media` jako `multipart/form-data` z jednym obrazem `file` i numerem `post` edytowalnej oferty lub profilu agenta. Obowiązują te same formaty i limity co dla zdjęć z URL. Rebroker oznacza taki plik jako zaimportowany.
- Po przesłaniu obrazów zapisz ich identyfikatory przez `POST /update-offer-meta`. Użyj klucza `_offer_photos` dla zdjęć lub `_offer_plans` dla planów. Przykładowe dane to `{"post_id":456,"meta_key":"_offer_photos","meta_value":"78|79"}`. Obrazy muszą należeć do tej oferty. Błędna lista pozostawia poprzednią wartość i zwraca HTTP 400.
- `DELETE /delete-all-offers` wymaga uprawnień do zarządzania i usuwania ofert oraz `sync_rebroker_imports` (Integrator Rebroker) lub `manage_options`. Do kosza trafiają tylko opublikowane oferty oznaczone przy pierwszym udanym imporcie przez `/add-offer` od wersji 2.2.3 dla tego konta. Wpisy ręczne, nieoznaczone oraz oznaczone przez inne konta pozostają bez zmian. Przy wyłączonym koszu API zwraca HTTP 409.
- Pełny import najpierw przenosi oferty do kosza. Ponowne przesłanie tego samego ID z CRM przywraca ofertę. Po przerwaniu importu sprawdź kosz przed jego opróżnieniem. Po zmianie konta lub aktualizacji sprawdź też starsze oferty, których nie ma już w eksporcie.

## Jakie pola zwraca API Rebroker?

W odpowiedziach dla agentów i ofert pole `meta` zawiera wyłącznie zapisane pola formularza Rebroker właściwe dla danego typu wpisu. Dla ofert dostępne są również `id` (identyfikator z CRM), `title`, `district` i `areaFlat`. Każde pole zachowuje dotychczasowy format listy wartości. Spośród pól chronionych API zwraca jedynie prawidłowe listy zdjęć i planów oferty.

Listę agentów możesz filtrować po udostępnionych polach, np. `GET /agents?meta_key=idAgent&meta_value=123`. Filtr po polu spoza listy zwraca HTTP 403. Ograniczenie odczytu nie usuwa danych z WordPressa. Dla własnych pól używaj odrębnych nazw, ponieważ WordPress przechowuje wartości o tym samym kluczu razem.

## Jakie pola można zapisywać przez API?

Import przez `/add-agent` i `/add-offer` oraz zapis obiektu `meta` przez `/agents` i `/offers` pomijają nieznane pola, pola innego typu wpisu oraz pola chronione. Pozostałe dane są zapisywane zgodnie z uprawnieniami konta. Przy imporcie wtyczka łączy elementy tablicy w jeden tekst, rozdzielając je znakiem `|`. Wartości pominiętych pól pozostają bez zmian. Sukces importu nie gwarantuje zapisania dodatkowych pól z CRM.

Od wersji 2.2.1 pola `price`, `pricePM` i `rent` przyjmują skończone liczby lub ich zapis tekstowy. Ułamki zapisuj z kropką. Zero jest prawidłową wartością. W polu `email` agenta podaj poprawny adres e-mail. Aby wyczyścić pole, wyślij pusty ciąg znaków. Błędna wartość powoduje zwrot HTTP 400 przed zmianą wpisu lub jego zdjęć.

Identyfikator agenta z CRM (`idAgent` w profilu) ustawia tylko `/add-agent`, a identyfikator oferty (`details.id`) ustawia tylko `/add-offer`. Jeśli nie można przypisać wymaganego identyfikatora, import zwraca HTTP 403. W ofercie `idAgent` oznacza powiązanie z agentem. Przy imporcie wtyczka przelicza ID agenta z CRM na ID jego profilu w WordPressie. Przy przypisywaniu oferty sprawdza tylko opublikowane profile i rozróżnia wielkość liter w ID. Kilka opublikowanych profili o tym samym ID powoduje zwrot HTTP 409.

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

Ustawienia dotyczą panelu WordPressa. Polecenia usuwania pojedynczych wpisów przez API są trwałe. Wyłączenie wtyczki pozostawia dane w WordPressie.

## Co się stanie, gdy CRM ponownie wyśle wpis z kosza?

Jeżeli identyfikator z CRM pasuje do jednego wpisu w koszu, Rebroker przywróci go pod tym samym identyfikatorem WordPressa i zaktualizuje dane. Oferta zostanie opublikowana. Profil agenta zachowa opis i status sprzed usunięcia. Samo imię i nazwisko nie wystarczy do przywrócenia profilu. Aby wpis nie wracał po synchronizacji, wyłącz jego eksport w CRM.

Jeśli kilka wpisów tego samego typu ma ten sam identyfikator z CRM, także w koszu, import zwróci HTTP 409. Przed ponowieniem importu sprawdź powiązania i rozwiąż konflikt. Przywracanie wymaga uprawnienia do edycji i usunięcia wpisu, a do publikacji potrzebne jest prawo publikacji danego typu wpisu.

## Jak rozumieć odpowiedzi API?

HTTP 400 oznacza np. brak wymaganych danych lub błędną kategorię, 401 brak uwierzytelnienia, 403 brak dostępu, 404 brak wpisu, a 409 konflikt dopasowania. Przed ponowieniem sprawdź kod i treść komunikatu.

## Prywatność i połączenia zewnętrzne

WordPress przechowuje treść ofert, dane agentów, w tym telefony i adresy e-mail, oraz zdjęcia. Przed publikacją sprawdź, które dane i dokładne lokalizacje udostępnia motyw. Nie przesyłaj w polach wpisów poufnych notatek ani danych do logowania.

Na żądanie integratora serwer WordPress pobiera zdjęcie z podanego adresu URL i zapisuje adres źródłowy w metadanych załącznika. Używaj publicznych adresów bez haseł i tokenów. Serwer źródłowy otrzymuje ścieżkę obrazu i adres IP serwera WordPressa.

Po zamówieniu płatnej synchronizacji i skonfigurowaniu eksportu CRM przesyła wybrane oferty, dane kontaktowe agentów i zdjęcia do serwerów Rebroker. Usługa odczytuje paczki i wywołuje uwierzytelnione operacje REST API witryny. Otrzymuje identyfikatory i wyniki operacji. Przed włączeniem eksportu sprawdź zakres przekazywanych danych i warunki umowy z dostawcą. [Cennik](https://rebroker.pl/cennik/) · [Polityka prywatności strony](https://rebroker.pl/polityka-prywatnosci/) · [Kontakt](https://rebroker.pl/kontakt/)
