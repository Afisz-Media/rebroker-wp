# Rebroker dla WordPressa

[English](README.md) · **Polski**

Publikuj oferty nieruchomości, zdjęcia i profile agentów na własnej stronie. Rebroker powstał dla **biur nieruchomości, niezależnych pośredników i deweloperów w Polsce**. Możesz prezentować pojedyncze lokale w inwestycji lub zbudować katalog z wyszukiwarką we własnym motywie.

| Bezpłatna wtyczka | Opcjonalny płatny import z CRM |
| --- | --- |
| Dodawaj nieruchomości i agentów, przypisuj opiekunów i zarządzaj zdjęciami w WordPressie. | Aktualizuj oferty, dane agentów i zdjęcia zgodnie z harmonogramem eksportu z CRM. |
| Korzystaj z własnego projektu strony lub podłącz własny system przez REST API. Konto Rebroker nie jest wymagane. | Serwery Rebroker odbierają i przetwarzają paczki. Afisz Media zapewnia wsparcie i dostosowuje integrację do zmian specyfikacji obsługiwanych formatów. |

[Pierwsze kroki](docs/pl/README.md) · [REST API](docs/pl/api.md) · [Słownik pól](docs/pl/fields.md) · [Szablony i filtry](docs/pl/developers.md) · [Cennik](https://rebroker.pl/cennik/)

## Instalacja

Wymagany jest WordPress 6.0+ i PHP 8.4+. Zalecamy aktualne wydanie WordPressa [zgodne z wersją PHP na hostingu](https://make.wordpress.org/core/handbook/references/php-compatibility-and-wordpress-versions/).

Wersję 2.2.0 przygotowujemy do katalogu WordPress.org. Wydanie GitHub 2.1.0 to starsza wersja testowa. Archiwa **Code → Download ZIP** i **Source code** nie zawierają bibliotek potrzebnych do uruchomienia wtyczki.

1. [Zbuduj paczkę](CONTRIBUTING.pl.md#budowa-zip) lub pobierz artefakt z udanej [kontroli jakości](https://github.com/Afisz-Media/rebroker-wp/actions/workflows/quality.yml) na gałęzi `main`. Rozpakuj zewnętrzne archiwum, aby uzyskać plik **rebroker.zip**.
2. Na stronie testowej przejdź do **Wtyczki → Dodaj wtyczkę → Wyślij wtyczkę na serwer**, wybierz `rebroker.zip` i aktywuj wtyczkę. Paczka zawiera biblioteki, więc na hostingu nie musisz instalować Composera.
3. W **Rebroker → Agenci** dodaj profil. W **Rebroker → Oferty** utwórz ofertę i przypisz jej opiekuna. Administrator znajdzie adres REST API w **Rebroker → Kokpit**.

![Kokpit z liczbą ofert i agentów oraz adresem REST API](.wordpress-org/screenshot-1-pl.png)

**Przechodzisz z `rebroker_plugin`?** Wykonaj kopię strony, wstrzymaj import i wyłącz starą wtyczkę przed włączeniem `rebroker`. Skorzystaj z [instrukcji migracji](docs/pl/README.md#migracja). Domyślnie panel usuwa oferty trwale. Usunięcie przez REST API jest zawsze trwałe.

## Integracje z CRM

Obsługujemy EstiCRM, IMO, Agencja5000, MediaRent, LocumNet, ASARI i Galactica Virgo przy [odpowiednim formacie eksportu](docs/pl/README.md#eksport-z-crm). Opłata roczna zależy od liczby aktywnych ofert. WordPress potrzebuje miejsca na publikowane dane, zdjęcia i miniatury. Archiwa eksportowe i skrypty konwertujące dane pozostają na serwerach Rebroker.

## Projekt

[Opis katalogowy i historia zmian](docs/pl/wordpress-org.md) · [Rozwój i wydawanie wersji](CONTRIBUTING.pl.md) · [Zgłaszanie problemów z bezpieczeństwem](SECURITY.pl.md) · [Kontakt z Afisz Media](https://rebroker.pl/kontakt/)

Kod i grafiki są udostępniane na licencji [GPL-2.0-or-later](LICENSE). Paczka zawiera także biblioteki [Extended CPTs](https://github.com/johnbillion/extended-cpts) i [Args](https://github.com/johnbillion/args) z ich plikami licencji.
