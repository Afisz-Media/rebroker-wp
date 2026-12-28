# Rebroker dla WordPressa

[English](README.md) · **Polski**

Publikuj oferty nieruchomości, zdjęcia i profile agentów na własnej stronie. Rebroker powstał dla **biur nieruchomości, niezależnych pośredników i deweloperów w Polsce**. Możesz prezentować pojedyncze lokale w inwestycji lub zbudować katalog z wyszukiwarką we własnym motywie.

**Wtyczka działa samodzielnie.** Do zarządzania ofertami, agentami i zdjęciami w WordPressie nie potrzebujesz konta Rebroker, CRM ani dodatkowych wtyczek.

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
3. W **Rebroker → Agenci** dodaj profil. W **Rebroker → Oferty** utwórz ofertę i przypisz jej opiekuna. Aby zapytać o automatyczny import ofert, wybierz **Rebroker → Kokpit → Zapytaj o podłączenie CRM**.

![Kokpit z liczbą ofert i agentów oraz informacjami o imporcie z CRM](.wordpress-org/screenshot-1-pl.png)

## Automatyczny import z CRM przez Rebroker API

Obsługujemy EstiCRM, IMO, Agencja5000, MediaRent, LocumNet, ASARI i Galactica Virgo przy [odpowiednim formacie eksportu](docs/pl/README.md#eksport-z-crm). Opłata roczna zależy od liczby aktywnych ofert. WordPress potrzebuje miejsca na publikowane dane, zdjęcia i miniatury. Archiwa eksportowe i skrypty konwertujące dane pozostają na serwerach Rebroker. [Zapytaj o podłączenie CRM](https://rebroker.pl/kontakt/)

## Projekt

[Opis katalogowy i historia zmian](docs/pl/wordpress-org.md) · [Rozwój i wydawanie wersji](CONTRIBUTING.pl.md) · [Zgłaszanie problemów z bezpieczeństwem](SECURITY.pl.md) · [Kontakt z Afisz Media](https://rebroker.pl/kontakt/)

Kod i grafiki są udostępniane na licencji [GPL-2.0-or-later](LICENSE). Paczka zawiera także biblioteki [Extended CPTs](https://github.com/johnbillion/extended-cpts) i [Args](https://github.com/johnbillion/args) z ich plikami licencji.
