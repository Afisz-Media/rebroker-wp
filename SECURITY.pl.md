# Bezpieczeństwo Rebroker

[English](SECURITY.md) · **Polski**

## Zgłaszanie problemów

Użyj [prywatnego zgłoszenia na GitHubie](https://github.com/Afisz-Media/rebroker-wp/security/advisories/new) lub [formularza kontaktowego Rebroker](https://rebroker.pl/kontakt/). Unikaj publicznego Issues i komentarzy w PR, dopóki problem nie zostanie rozwiązany.

Podaj wersje wtyczki, WordPressa i PHP, oczekiwane zachowanie, zaobserwowany skutek oraz sposób odtworzenia na danych testowych. Usuń hasła, tokeny, prywatne adresy URL, dane agentów i klientów. Nie załączaj pełnych logów, eksportów z CRM ani kopii witryny.

## Aktualizacje

Zgłoszenia sprawdzamy dla najnowszego stabilnego wydania. Poprawki publikujemy w nowych wersjach. Od wersji 2.2.0 wydania są przygotowywane dla WordPress.org. Do czasu publikacji w katalogu korzystaj ze sprawdzonej paczki testowej zgodnie z [instrukcją](README.pl.md). Historyczne wydanie GitHub 2.1.0 wymaga ręcznego przejścia na nowy katalog.

## Konfiguracja

- Do importu użyj HTTPS, osobnego użytkownika z rolą Integrator Rebroker i osobnego hasła aplikacji. Po zakończeniu współpracy unieważnij to hasło.
- Przed aktualizacją wykonaj kopię bazy i plików. Sprawdź na kopii strony, które dane i zdjęcia są publiczne i jakie skutki ma wycofanie oferty w CRM.
- Diagnostyka API jest domyślnie wyłączona. Jeśli włączysz `REBROKER_DEBUG` na czas testu, zabezpiecz logi przed publicznym odczytem i wyłącz diagnostykę po zakończeniu.
