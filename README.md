# Rebroker dla WordPressa

Bezpłatna wtyczka Afisz Media do publikacji ofert nieruchomości i profili agentów. Działa z własnym motywem i udostępnia REST API dla integracji z CRM. Płatna usługa synchronizacji Rebroker jest opcjonalna.

**Wymagania** — WordPress 6.0+ oraz PHP 8.4+. Zalecamy aktualne wydanie WordPressa.

[Instrukcja i prywatność](DOKUMENTACJA.md) · [Kontakt z Rebroker](https://rebroker.pl/kontakt/) · [Licencja GPL-2.0-or-later](LICENSE)

## Instalacja

Wersję 2.2.0 przygotowujemy do katalogu WordPress.org. Wydanie GitHub 2.1.0 to starsza wersja testowa. Archiwa **Code → Download ZIP** i **Source code** nie zawierają bibliotek potrzebnych do uruchomienia wtyczki.

1. Do testów [zbuduj paczkę](CONTRIBUTING.md#budowa-zip) lub pobierz artefakt z udanej kontroli jakości na gałęzi `main` i rozpakuj zewnętrzne archiwum. Właściwy plik to **rebroker.zip**.
2. Prześlij `rebroker.zip` przez **Wtyczki → Dodaj wtyczkę → Wyślij wtyczkę na serwer**. Aktywuj wtyczkę. Na hostingu nie musisz instalować Composera.
3. W **Rebroker → Agenci** dodaj agenta, a następnie w **Rebroker → Oferty** utwórz ofertę. W **Rebroker → Kokpit** administrator może sprawdzić liczbę publikacji i szkiców, dodać wpisy i skopiować adres API.

Ręczne wprowadzanie danych nie wymaga zakupu motywu ani integracji. Automatyczny import wymaga zewnętrznej usługi. Po jej zamówieniu otrzymasz host i dane do konfiguracji eksportu w EstiCRM, ASARI lub innym programie. Integrator przesyła przetworzone dane do REST API Twojego WordPressa. Nie umieszczaj danych dostępowych w kodzie ani w repozytorium.

## Przed aktualizacją

Jeśli przechodzisz z katalogu `rebroker_plugin` na `rebroker`, najpierw wstrzymaj import i wykonaj kopię bazy oraz plików. Na kopii testowej wyłącz starą wtyczkę, zainstaluj nową i włącz ją. Nie uruchamiaj obu kopii jednocześnie. Sprawdź oferty, zdjęcia, adresy, role, ustawienia oraz ponowną synchronizację. Usuń nieaktywną kopię dopiero po weryfikacji. Jeśli poprzednia wersja miała włączone automatyczne aktualizacje, sprawdź to ustawienie dla nowego katalogu.

Po przyjęciu wtyczki do katalogu instalacje i aktualizacje będą obsługiwane przez WordPress.org. Automatyczne aktualizacje będzie można włączyć na liście wtyczek.

Sprawdź wersję PHP w **Narzędzia → Stan witryny → Informacje → Serwer**. [WordPress obsługuje PHP 8.4 od wersji 6.7, a PHP 8.5 od wersji 6.9](https://make.wordpress.org/core/handbook/references/php-compatibility-and-wordpress-versions/). Jeśli korzystasz ze starszego PHP, najpierw sprawdź zgodność WordPressa, motywu i pozostałych wtyczek. Po zmianie PHP na hostingu sprawdź działanie witryny, a następnie zaktualizuj Rebroker.

Po aktualizacji na kopii strony przypisz osobnemu kontu do synchronizacji rolę **Integrator Rebroker**. Sprawdź import agenta, oferty ze zdjęciem i ponowną synchronizację. Administrator i redaktor otrzymują uprawnienia do obu typów wpisów. Jeżeli używasz własnych ról, nadaj im [uprawnienia Rebroker](DOKUMENTACJA.md) przed wznowieniem importu. Same prawa do wpisów lub stron już nie wystarczą.

Wtyczka dodaje rolę przy aktywacji lub pierwszym uruchomieniu po aktualizacji. Nie tworzy użytkowników ani nie zmienia ich przypisania do ról. Odczyt przez `rebroker/v1` wymaga uwierzytelnienia. Publiczne strony opublikowanych wpisów są nadal dostępne.

Sprawdź, czy integracja korzysta z dodatkowych pól spoza Rebroker. API pomija je przy odczycie i imporcie. Przy próbie zmiany pojedynczego niedozwolonego pola przez `/update-offer-meta` otrzymasz HTTP 400. Identyfikatory CRM przypisuj przez `/add-agent` i `/add-offer`. [Instrukcja API](DOKUMENTACJA.md) opisuje zakres pól oraz reguły zapisu i filtrowania.

Jeżeli własny kod odczytuje pola po imporcie z CRM, użyj akcji `wp_after_insert_post`. W przypadku nowego wpisu podczas `save_post` dostępny jest już identyfikator z CRM. Pozostałe pola wtyczka zapisuje po sprawdzeniu uprawnień do utworzonego wpisu.

Sprawdź też pliki z CRM. Import zdjęć przez `/media-from-url` dopuszcza do 10 MiB i 40 megapikseli na obraz. Format musi odpowiadać rozszerzeniu. Przykładowo zdjęcie 8000 × 6000 pikseli wymaga zmniejszenia przed importem, nawet gdy zajmuje tylko 8 MiB.

**Zrób kopię zapasową.** Przy synchronizacji Rebroker usuwa tylko zdjęcia oznaczone przez importer dla danego wpisu. Pliki dodane ręcznie i starsze zdjęcia bez oznaczenia pozostają w bibliotece. Po pierwszej synchronizacji sprawdź, czy w galerii nie pojawiły się duplikaty.

W **Rebroker → Ustawienia** administrator osobno wybiera sposób usuwania ofert i agentów w panelu. Domyślnie oferty są usuwane trwale po potwierdzeniu, a agenci trafiają do kosza. Usuwanie przez API Rebroker zawsze jest trwałe.

Jeśli CRM ponownie wyśle dane wpisu z kosza o tym samym identyfikatorze, Rebroker przywróci wpis i zaktualizuje go. Oferta wróci do publikacji. Agent zachowa poprzedni status i opis. Żeby wpis nie wrócił po synchronizacji, wyłącz jego eksport w CRM.

## Dla programistów

Wtyczka rejestruje typy wpisów `oferta` i `agent`. Przykładowo cenę pobierzesz przez `get_post_meta( $post_id, 'price', true )`. Własne pola zapisuj pod innymi nazwami niż pola importu.

- [Pola ofert](includes/PostTypes/Config/OfferMetaFields.php) i [pola agentów](includes/PostTypes/Config/AgentMetaFields.php)
- [Konfiguracja API, uprawnienia i prywatność](DOKUMENTACJA.md)
- [Opis katalogowy i historia zmian](readme.txt)
- [Rozwój, testy i wydawanie wersji](CONTRIBUTING.md)
- [Prywatne zgłaszanie problemów z bezpieczeństwem](SECURITY.md)

Kod i grafiki są udostępniane na licencji [GPL-2.0-or-later](LICENSE). Paczka zawiera także biblioteki [Extended CPTs](https://github.com/johnbillion/extended-cpts) i [Args](https://github.com/johnbillion/args) z ich plikami licencji.
