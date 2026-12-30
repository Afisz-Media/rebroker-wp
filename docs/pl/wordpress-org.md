[Dokumentacja](README.md) · [English](../../readme.txt)

Publikuj oferty nieruchomości ze zdjęciami, rzutami i profilami agentów. Gotowe widoki są bezpłatne. Import z CRM jest opcjonalny i płatny.

# Opis

[Rebroker](https://rebroker.pl/) pozwala biurom nieruchomości, pośrednikom i deweloperom publikować oferty w WordPressie. Klienci mogą filtrować listę mieszkań, domów, działek i lokali użytkowych. W każdej ofercie możesz pokazać galerię zdjęć, rzuty oraz profil agenta prowadzącego.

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

Agencje interaktywne i programiści mogą tworzyć własne szablony dla typów wpisów `oferta` i `agent`. Funkcja `get_post_meta()` pozwala odczytać m.in. pola `price`, `area`, `rooms` i `cityName`. Domyślnie za wygląd strony odpowiada motyw. [Dokumentacja po polsku](https://github.com/Afisz-Media/rebroker-wp/tree/main/docs/pl) | [Dokumentacja po angielsku](https://github.com/Afisz-Media/rebroker-wp/tree/main/docs/en)

# Instalacja

Wymagane jest PHP 8.0 lub nowsze. Zalecamy wspieraną wersję PHP (8.3 lub nowszą) zgodną z używaną wersją WordPressa.

1. W panelu WordPressa wybierz Wtyczki → Dodaj wtyczkę → Wyślij wtyczkę na serwer i wskaż plik rebroker.zip.
2. Zainstaluj i włącz wtyczkę.
3. Dodaj agenta w sekcji Rebroker → Agenci, a następnie ofertę w sekcji Rebroker → Oferty.
4. Przed importem lub usuwaniem ofert sprawdź opcje w sekcji Rebroker → Ustawienia.

# Najczęściej zadawane pytania

## Czy potrzebuję konkretnego motywu lub CRM?

Nie. Oferty i agentów możesz dodawać w edytorze WordPressa. Aby użyć wbudowanych szablonów, otwórz **Rebroker → Widoki strony**, wybierz widoki i kliknij **Zapisz ustawienia widoków**. Rebroker Modern zachowa własne widoki.

## Jak uruchomić import ofert przez Rebroker API?

Wybierz Rebroker → Kokpit → Zapytaj o podłączenie CRM. Podaj nazwę programu i liczbę aktywnych ofert. Formularz pokaże wymaganą opłatę roczną i jej równowartość miesięczną. Potwierdzimy format eksportu i cenę. Po akceptacji pomożemy uruchomić import. W sekcji Rebroker → Kokpit → Kod aktywacyjny do importu z CRM wpisz kod od Rebroker w ciągu 24 godzin. Sprawdź adres i potwierdź uprawnienia. Wtyczka przygotuje konto z rolą Integrator Rebroker i hasłem aplikacji. Wymagana jest pojedyncza witryna HTTPS z obsługą haseł aplikacji i REST API pod /wp-json/.

Powierz tę rolę wyłącznie zaufanej integracji. Pozwala publikować, edytować i usuwać oferty oraz profile agentów innych użytkowników. Pierwszy import sprawdź na stronie testowej. Wtyczka nie odpytuje CRM o zmiany.

## Co się stanie po rezygnacji z płatnej usługi?

Automatyczny import ustaje. Dotychczasowe oferty i zdjęcia pozostają w WordPressie. Nadal możesz zarządzać nimi ręcznie.

## Co zrobić po usunięciu konta integratora?

Wybierz **Rebroker → Kokpit → Odłącz Rebroker** i potwierdź. [Poproś o nowy kod aktywacyjny](https://rebroker.pl/kontakt/) i ponownie połącz stronę. WordPress utworzy nowe konto integratora. Przed wznowieniem importu sprawdź wcześniejsze oferty i przypisanych agentów. Ponowne połączenie nie przywróci usuniętych treści.

## Co się dzieje podczas usuwania oferty?

Domyślnie panel usuwa oferty trwale po potwierdzeniu i przenosi agentów do kosza. Oba ustawienia można zmienić. Usunięcie pojedynczego wpisu przez REST API jest trwałe i może usunąć zdjęcia pobrane przez Rebroker. Pełny import przenosi do kosza tylko oferty oznaczone jako zaimportowane przez dane konto. Pliki dodane ręcznie pozostają w bibliotece. Wyłączenie wtyczki zachowuje dane w WordPressie.

## Jak przejść z wersji samodzielnej?

Wstrzymaj import i wykonaj kopię zapasową. Wyłącz poprzednią wersję przed włączeniem Rebroker z katalogu. Zanim wznowisz import, przetestuj adresy wpisów, zdjęcia, uprawnienia i REST API na stronie roboczej. Nie uruchamiaj obu kopii jednocześnie.

# Usługi zewnętrzne

Podczas aktywacji wtyczka nie łączy się z serwerami Rebroker. Oferty, dane kontaktowe agentów i zdjęcia są zapisywane w Twojej witrynie. Sprawdź, jakie dane osobowe i dokładne lokalizacje udostępnia publicznie Twój motyw.

Dopiero po potwierdzeniu i wysłaniu zapytania w kokpicie WordPress przekaże dane z formularza, adres strony i REST API oraz wersję wtyczki do Afisz Media na bok@afiszmedia.pl. Zapytanie służy do sprawdzenia zgodności CRM i kontaktu w sprawie integracji. Nie podawaj haseł ani kodów dostępu. Wysłanie zapytania nie uruchamia usługi.

Po potwierdzeniu połączenia wtyczka wysyła do https://app.rebroker.pl adres strony i kod. Po ich weryfikacji przekazuje login integratora, hasło aplikacji, jego UUID i token połączenia. Usługa sprawdza uwierzytelnienie w WordPressie. Przy sprawdzaniu lub odłączaniu wtyczka wysyła adres i token. Przed wyłączeniem wtyczki wybierz Odłącz Rebroker. Odłączenie unieważnia hasło tej integracji i zachowuje konto, treści oraz umowę.

Jeśli zamówisz opcjonalną płatną usługę Rebroker od Afisz Media i włączysz eksport w CRM, program prześle wybrane paczki na serwery Rebroker według ustawionego harmonogramu. Mogą one zawierać opisy, ceny, adresy, identyfikatory, imiona i nazwiska agentów, telefony, adresy e-mail i zdjęcia. Usługa otrzymuje odpowiedzi API, m.in. identyfikatory i wyniki operacji. Przed włączeniem eksportu sprawdź warunki umowy.

[Cennik](https://rebroker.pl/cennik/) | [Polityka prywatności strony](https://rebroker.pl/polityka-prywatnosci/) | [Kontakt w sprawie warunków usługi](https://rebroker.pl/kontakt/)

Podczas importu zdjęcia na żądanie uprawnionej integracji serwer witryny pobiera obraz ze wskazanego adresu. Serwer źródłowy otrzymuje ścieżkę pliku i adres IP serwera witryny. WordPress zapisuje źródłowy URL w metadanych załącznika. Używaj publicznych adresów HTTPS bez haseł i tokenów.

# Zrzuty ekranu

1. W kokpicie możesz włączyć gotowe widoki, dodać agenta i wpisać kod aktywacyjny importu z CRM.
2. Administrator może oddzielnie ustawić sposób usuwania ofert i agentów.
3. W edytorze oferty zmienisz kolejność zdjęć, wybierzesz zdjęcie główne i dodasz rzuty.
4. Przed włączeniem widoków sprawdzisz wygląd listy ofert na komputerze i telefonie.

# Historia zmian

## 2.6.1

* Gotowe widoki pokazują ulicę na stronie oferty, liście i profilu agenta. Przy lokalizacji przybliżonej ulica pozostaje ukryta. Usunięto powtórzenia nazw miejscowości. Dla działek bez powierzchni całkowitej pojawia się powierzchnia działki.

## 2.6.0

* Wybieraj osobno widoki ofert i agentów lub włącz komplet ze stopką albo bez niej. Wcześniejsza zgoda na stopkę obejmuje tylko strony szczegółów.

## 2.5.6

* Dodano ostrzeżenie przed usunięciem konta integratora i instrukcje przywrócenia importu po utracie konta, zmianie uprawnień lub unieważnieniu hasła aplikacji. Na liście wtyczek znajdziesz linki do serwisu i pomocy Rebroker.

## 2.5.5

* Przełączanie stopki zachowuje niezapisany kod HTML. Gotowe widoki respektują kolejność zdjęć i wyświetlają publiczne zdjęcia ze starszych galerii Modern. Poprawiono zwijanie sekcji ofert i agentów.

## 2.5.4

* Rozszerzono opis motywu Modern. Dodano opcjonalną stopkę z linkami do Rebroker, Afisz Media i Sads.pl na stronach ofert i agentów. Domyślnie jest wyłączona.

## 2.5.3

* Dodano ostrzeżenie o braku agenta, odnośnik do formularza CRM i prezentację motywu Modern. Poprawiono czytelność pól edytora, podglądów i widoków mobilnych.

## 2.5.2

* W kokpicie od razu widać pole na kod aktywacyjny do importu z CRM oraz ostrzeżenie, gdy gotowe widoki ofert i agentów są wyłączone.

## 2.5.1

* W edytorze oferty możesz dodawać zdjęcia i rzuty, zmieniać ich kolejność i wybierać zdjęcie główne. Dotychczasowe galerie Rebroker Modern działają bez zmian w motywie.

## 2.5.0

* Cztery opcjonalne widoki ofert i agentów z podglądem, edycją HTML i przywracaniem ustawień dla danego motywu.

## 2.4.0

* Możesz aktywować połączenie jednorazowym kodem, sprawdzić je i odłączyć w kokpicie.

## 2.3.0

* W kokpicie możesz wysłać zapytanie o połączenie z CRM bez zakładania konta Rebroker i sprawdzić wysokość rocznej opłaty.

## 2.2.3

* Przywrócono obsługę zdjęć, planów i przypisywania agentów w synchronizacji V1.
* Pełny import przenosi do kosza tylko oferty oznaczone jako zaimportowane przez dane konto.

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
