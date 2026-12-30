# Rebroker dla WordPressa

[English](README.md) · **Polski** · [Rebroker.pl](https://rebroker.pl/) · [Kontakt](https://rebroker.pl/kontakt/)

Publikuj oferty nieruchomości, zdjęcia i profile agentów na własnej stronie. Rebroker powstał dla **biur nieruchomości, niezależnych pośredników i deweloperów w Polsce**. Możesz prezentować pojedyncze lokale w inwestycji lub zbudować katalog z wyszukiwarką we własnym motywie.

**Wtyczka działa samodzielnie.** Do zarządzania ofertami, agentami i zdjęciami w WordPressie nie potrzebujesz konta Rebroker, CRM ani dodatkowych wtyczek.

W **Rebroker → Widoki strony** wybierz listę ofert z filtrami, szczegóły oferty, listę agentów lub profil agenta i kliknij **Zapisz ustawienia widoków**. Możesz włączyć wszystkie cztery widoki razem. Opcjonalna stopka jest domyślnie wyłączona. Rebroker Modern zachowuje własne szablony.

[![Pobierz wtyczkę (ZIP)](.github/download-pl.svg)](https://github.com/Afisz-Media/rebroker-wp/releases/latest/download/rebroker.zip)

| Bezpłatna wtyczka | Opcjonalny płatny import z CRM przez Rebroker API |
| --- | --- |
| Dodawaj nieruchomości i agentów, przypisuj opiekunów i zarządzaj zdjęciami w WordPressie. | Aktualizuj oferty, dane agentów i zdjęcia zgodnie z harmonogramem eksportu z CRM. |
| Prezentuj oferty i profile agentów w wybranym motywie WordPressa. | Serwery Rebroker odbierają i przetwarzają paczki. Afisz Media zapewnia wsparcie i dostosowuje integrację do zmian specyfikacji obsługiwanych formatów. |

[Pierwsze kroki](docs/pl/README.md) · [REST API](docs/pl/api.md) · [Słownik pól](docs/pl/fields.md) · [Szablony i filtry](docs/pl/developers.md) · [Cennik](https://rebroker.pl/cennik/)

## Instalacja

Rebroker wymaga WordPressa 6.0+ i PHP 8.0+. Zalecamy wspieraną wersję PHP (8.3 lub nowszą) i aktualne wydanie WordPressa [zgodne z wersją PHP na hostingu](https://make.wordpress.org/core/handbook/references/php-compatibility-and-wordpress-versions/).

1. [Pobierz rebroker.zip](https://github.com/Afisz-Media/rebroker-wp/releases/latest/download/rebroker.zip). Paczka zawiera wszystkie wymagane biblioteki. Opcja **Code → Download ZIP** pobiera same źródła.
2. W panelu WordPressa wybierz **Wtyczki → Dodaj wtyczkę → Wyślij wtyczkę na serwer**. Wskaż plik ZIP, zainstaluj wtyczkę i ją włącz.
3. W **Rebroker → Agenci** dodaj profil. W **Rebroker → Oferty** utwórz ofertę i przypisz jej opiekuna. Aby zapytać o automatyczny import ofert, wybierz **Rebroker → Kokpit → Wypróbuj bezpłatnie**.
4. Gdy otrzymasz kod od Rebroker, otwórz **Rebroker → Kokpit → Kod aktywacyjny do importu z CRM**. Kod jest ważny 24 godziny.

![Kokpit z wyborem widoków, polem kodu aktywacyjnego i instrukcją dodawania ofert](.wordpress-org/screenshot-1-pl.png)

[Zobacz, jak dodać zdjęcia i rzuty](docs/pl/README.md#zdjęcia-i-rzuty-oferty) · [Sprawdź podgląd listy ofert](docs/pl/README.md#widoki-ofert-i-agentów)

## Automatyczny import z CRM przez Rebroker API

Obsługujemy EstiCRM, IMO, Agencja5000, MediaRent, LocumNet, ASARI, Galactica Virgo i wiele innych programów przy [odpowiednim formacie eksportu](docs/pl/README.md#eksport-z-crm). Do 50 aktywnych ofert koszt wynosi 16,67 zł netto miesięcznie w przeliczeniu. Wymagana płatność roczna wynosi 200 zł netto. [Pozostałe progi i zgłoszenie bez rejestracji](docs/pl/README.md#eksport-z-crm). WordPress potrzebuje miejsca na publikowane dane, zdjęcia i miniatury. Archiwa eksportowe i skrypty konwertujące dane pozostają na serwerach Rebroker. [Zapytaj o podłączenie CRM](https://rebroker.pl/kontakt/)

## Projekt

[Opis katalogowy i historia zmian](docs/pl/wordpress-org.md) · [Rozwój i wydawanie wersji](CONTRIBUTING.pl.md) · [Zgłaszanie problemów z bezpieczeństwem](SECURITY.pl.md) · [Kontakt z Afisz Media](https://rebroker.pl/kontakt/)

Kod i grafiki są udostępniane na licencji [GPL-2.0-or-later](LICENSE). Paczka zawiera także biblioteki [Extended CPTs](https://github.com/johnbillion/extended-cpts) i [Args](https://github.com/johnbillion/args) z ich plikami licencji.
