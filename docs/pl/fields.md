[English](../en/fields.md) · [Polski](../pl/fields.md) · [API](api.md)

# Pola ofert i agentów

Klucze są identyczne we wszystkich językach. Typ określa kontrolkę formularza, a pojedyncze metadane odczytasz przez `get_post_meta($id, $key, true)`, zwykle jako napis. Przykłady są fikcyjne. Wartości pól tekstowych zależą od eksportu. W formularzu zaznaczenie zapisuje `tak`, odznaczenie usuwa pole. Gwiazdka oznacza pole wymagane w formularzu. API ma [osobne wymagania](api.md).

## `agent`

Pole `idAgent` przechowuje identyfikator z CRM. Ustawia je wyłącznie `/add-agent`.

### Informacje podstawowe

| Klucz | Etykieta | Typ | Przykład lub dozwolone wartości |
|---|---|---|---|
| `name` | Imię | `text` | `Anna` * |
| `surname` | Nazwisko | `text` | `Testowa` * |

### Identyfikator API

| Klucz | Etykieta | Typ | Przykład lub dozwolone wartości |
|---|---|---|---|
| `idAgent` | ID Agenta (API Rebroker) | `text` | `A-17` |

### Dane kontaktowe

| Klucz | Etykieta | Typ | Przykład lub dozwolone wartości |
|---|---|---|---|
| `phone` | Telefon | `text` | `+48 000 000 000` * |
| `phone2` | Telefon 2 | `text` | `+48 000 000 001` |
| `phone3` | Telefon 3 | `text` | `+48 000 000 002` |
| `email` | Email | `email` | `anna@example.invalid` * |

### Informacje zawodowe

| Klucz | Etykieta | Typ | Przykład lub dozwolone wartości |
|---|---|---|---|
| `position` | Stanowisko | `text` | `Agent` |

## `oferta`

Pole `idAgent` przechowuje ID wpisu agenta w WordPressie. Dodatkowe klucze z API to `id` (ID oferty w CRM, np. `L-42`), `title` (np. `Mieszkanie w Krakowie`) i `district` (np. `Krowodrza`).

### Podstawowe informacje

| Klucz | Etykieta | Typ | Przykład lub dozwolone wartości |
|---|---|---|---|
| `sign` | Sygnatura | `text` | `KRA/42` |
| `idCategory` | Kategoria nieruchomości | `select` | `Mieszkania`, `Domy`, `Działki`, `Lokale użytkowe`, `Budynki użytkowe` |
| `idAdType` | Rodzaj transakcji | `select` | `sprzedaż`, `wynajem` |
| `idMarketType` | Typ rynku | `select` | `pierwotny`, `wtórny` |

### Przypisanie oferty

| Klucz | Etykieta | Typ | Przykład lub dozwolone wartości |
|---|---|---|---|
| `idAgent` | Agent prowadzący | `agent_select` | `123` * |

### Lokalizacja

| Klucz | Etykieta | Typ | Przykład lub dozwolone wartości |
|---|---|---|---|
| `idRegion` | Województwo | `text` | `małopolskie` |
| `districtName` | Powiat | `text` | `krakowski` |
| `communeName` | Gmina | `text` | `Kraków` |
| `cityName` | Miejscowość | `text` | `Kraków` |
| `quarterName` | Dzielnica/Osiedle | `text` | `Krowodrza` |
| `street` | Ulica | `text` | `Przykładowa` |
| `mapLatitude` | Szerokość geograficzna | `number` | `50.061` |
| `mapLongitude` | Długość geograficzna | `number` | `19.937` |

### Informacje cenowe

| Klucz | Etykieta | Typ | Przykład lub dozwolone wartości |
|---|---|---|---|
| `price` | Cena | `number` | `725000` |
| `idCurrency` | Waluta | `select` | `PLN`, `EUR`, `USD` |
| `pricePM` | Cena za m² | `number` | `11600` |
| `idPriceType` | Typ ceny | `text` | `całkowita` |
| `rent` | Czynsz | `number` | `700` |

### Szczegóły nieruchomości

| Klucz | Etykieta | Typ | Przykład lub dozwolone wartości |
|---|---|---|---|
| `area` | Powierzchnia całkowita (m²) | `number` | `62.5` |
| `areaUse` | Powierzchnia użytkowa (m²) | `number` | `60` |
| `rooms` | Liczba pokoi | `number` | `3` |
| `bedRooms` | Liczba sypialni | `number` | `2` |
| `bathRooms` | Liczba łazienek | `number` | `1` |
| `floor` | Piętro | `number` | `2` |
| `levels` | Liczba poziomów | `number` | `1` |
| `possibleChangeText` | Opis możliwych zmian | `text` | `Aneks kuchenny` |
| `jFlatPlan` | Plan mieszkania | `text` | `rozkładowe` |
| `jKitchen` | Kuchnia | `text` | `otwarta` |
| `jEquipment` | Wyposażenie | `text` | `zmywarka` |
| `jBathroom` | Łazienka | `text` | `prysznic` |
| `isPossibleChange` | Możliwość zmiany | `checkbox` | `tak` |
| `isPossibleOffice` | Możliwość prowadzenia biura | `checkbox` | `tak` |
| `isFurnished` | Umeblowane | `checkbox` | `tak` |
| `isGarret` | Poddasze | `checkbox` | `tak` |
| `isAttic` | Strych | `checkbox` | `tak` |

### Informacje o budynku

| Klucz | Etykieta | Typ | Przykład lub dozwolone wartości |
|---|---|---|---|
| `idBuildingType` | Rodzaj budynku | `text` | `apartamentowiec` |
| `idBPDestType` | Przeznaczenie budynku | `text` | `mieszkalny` |
| `idEntryType` | Typ wejścia | `text` | `od ulicy` |
| `yearBuilt` | Rok budowy | `number` | `2024` |
| `totalFloors` | Liczba pięter | `number` | `5` |
| `idConditionType` | Stan | `text` | `dobry` |
| `isShopWindow` | Witryna | `checkbox` | `tak` |

### Udogodnienia i media

| Klucz | Etykieta | Typ | Przykład lub dozwolone wartości |
|---|---|---|---|
| `idBalconyType` | Typ balkonu | `text` | `loggia` |
| `areaBalcony` | Powierzchnia balkonu (m²) | `number` | `6` |
| `areaBasement` | Powierzchnia piwnicy (m²) | `number` | `4` |
| `areaGarden` | Powierzchnia ogródka (m²) | `number` | `25` |
| `idWaterType` | Typ wody | `text` | `miejska` |
| `idSewageType` | Typ kanalizacji | `text` | `miejska` |
| `jSafety` | Bezpieczeństwo | `text` | `domofon` |
| `isElevator` | Winda | `checkbox` | `tak` |
| `isBalcony` | Balkon | `checkbox` | `tak` |
| `isBalconyBuiltUp` | Balkon zabudowany | `checkbox` | `tak` |
| `isBasement` | Piwnica | `checkbox` | `tak` |
| `isGarden` | Ogródek | `checkbox` | `tak` |
| `isGarageParking` | Miejsce parkingowe | `checkbox` | `tak` |
| `isMWater` | Woda | `checkbox` | `tak` |
| `isMSewage` | Kanalizacja | `checkbox` | `tak` |
| `isMGas` | Gaz | `checkbox` | `tak` |
| `isMElectricity` | Prąd | `checkbox` | `tak` |
| `isMElectricity380` | Prąd trójfazowy | `checkbox` | `tak` |
| `isMHeatMetering` | Licznik ciepła | `checkbox` | `tak` |
| `isMWaterMetering` | Licznik wody | `checkbox` | `tak` |
| `isAirConditioning` | Klimatyzacja | `checkbox` | `tak` |
| `isMInternet` | Internet | `checkbox` | `tak` |
| `isMTv` | TV kablowa | `checkbox` | `tak` |
| `isMTelephone` | Telefon | `checkbox` | `tak` |
| `isDisPeopleAdapt` | Przystosowane dla niepełnosprawnych | `checkbox` | `tak` |

### Szczegóły parkingu

| Klucz | Etykieta | Typ | Przykład lub dozwolone wartości |
|---|---|---|---|
| `idGarageType` | Typ garażu | `text` | `podziemny` |
| `nrGarageStands` | Liczba miejsc garażowych | `number` | `1` |
| `isParkingPossibleBuy` | Możliwość dokupienia miejsca | `checkbox` | `tak` |
| `isGuardedParkingNear` | Strzeżony parking w pobliżu | `checkbox` | `tak` |
| `isParkingStreet` | Parking na ulicy | `checkbox` | `tak` |
| `isOwnBgGarageParking` | Własne miejsce garażowe | `checkbox` | `tak` |

### Własność i dostępność

| Klucz | Etykieta | Typ | Przykład lub dozwolone wartości |
|---|---|---|---|
| `idAvailableFromType` | Dostępność od | `text` | `od zaraz` |
| `availableFromYear` | Rok dostępności | `number` | `2027` |
| `availableFromMonth` | Miesiąc dostępności | `number` | `4` |
| `idOwnershipType` | Typ własności | `text` | `własność` |
| `customOwnershipType` | Własny typ własności | `text` | `współwłasność` |
| `isKw` | Księga wieczysta | `checkbox` | `tak` |

### Informacje techniczne budynku

| Klucz | Etykieta | Typ | Przykład lub dozwolone wartości |
|---|---|---|---|
| `idBuildingTechnique` | Technika budowy | `text` | `tradycyjna` |
| `customBuildingTechnique` | Własna technika budowy | `text` | `murowana` |
| `idConstructMaterial` | Materiał konstrukcyjny | `text` | `cegła` |
| `customConstructMaterial` | Własny materiał konstrukcyjny | `text` | `silikat` |
| `idRoofType` | Typ dachu | `text` | `płaski` |
| `customRoofType` | Własny typ dachu | `text` | `zielony` |
| `idInstalCondition` | Stan instalacji | `text` | `nowa` |
| `jWindows` | Okna | `text` | `PCV` |
| `jHeatingType` | Typ ogrzewania | `text` | `miejskie` |
| `customHeatingType` | Własny typ ogrzewania | `text` | `pompa ciepła` |
| `isEnergeticAudit` | Sporządzono audyt energetyczny | `checkbox` | `tak` |

### Szczegóły wynajmu

| Klucz | Etykieta | Typ | Przykład lub dozwolone wartości |
|---|---|---|---|
| `pledge` | Kaucja | `number` | `3500` |
| `idPledgeType` | Typ kaucji | `text` | `jednorazowa` |
| `additionalCharges` | Dodatkowe opłaty | `number` | `prąd` |
| `jIdPreferedProfession` | Preferowany zawód najemcy | `text` | `dowolny` |
| `jIdPreferedGender` | Preferowana płeć najemcy | `text` | `dowolna` |
| `idRoomCapacity` | Pojemność pokoju | `text` | `2` |
| `idAdCreator` | Twórca ogłoszenia | `text` | `biuro` |
| `isPlaceInRoom` | Miejsce w pokoju | `checkbox` | `tak` |
| `isOvnerInHouse` | Właściciel w domu | `checkbox` | `tak` |

### Informacje o działce

| Klucz | Etykieta | Typ | Przykład lub dozwolone wartości |
|---|---|---|---|
| `areaPlot` | Powierzchnia działki (m²) | `number` | `1000` |
| `plotLength` | Długość działki | `number` | `40` |
| `plotWidth` | Szerokość działki | `number` | `25` |
| `idEnclosureType` | Typ ogrodzenia | `text` | `siatka` |
| `jPlotSituationLookType` | Położenie działki | `text` | `miasto` |
| `idPlotType` | Typ działki | `text` | `budowlana` |
| `customPlotType` | Własny typ działki | `text` | `siedlisko` |
| `idPlotAccessType` | Typ dostępu do działki | `text` | `asfalt` |
| `idPlotShapeType` | Kształt działki | `text` | `prostokąt` |
| `isPlotAccess` | Dostęp do działki | `checkbox` | `tak` |

### Informacje dodatkowe

| Klucz | Etykieta | Typ | Przykład lub dozwolone wartości |
|---|---|---|---|
| `virtualTour` | Link do wirtualnej wizyty | `url` | `https://example.invalid/tour` |
| `videoAdLink` | Link do prezentacji video | `url` | `https://example.invalid/video` |

### Inne informacje

| Klucz | Etykieta | Typ | Przykład lub dozwolone wartości |
|---|---|---|---|
| `jNbBuildingType` | Typ zabudowy sąsiedniej | `text` | `domy` |
| `idLoudnessType` | Poziom hałasu | `text` | `cicho` |
| `jNbNatureType` | Rodzaj otoczenia | `text` | `park` |
| `noAgentProvision` | 0% prowizji | `checkbox` | `tak` |
| `inaccurateLocation` | Lokalizacja przybliżona | `checkbox` | `tak` |
| `isWCSeparated` | Oddzielne WC | `checkbox` | `tak` |
| `isForSmokers` | Dla palących | `checkbox` | `tak` |
| `isOneAgencyOnly` | Oferta na wyłączność | `checkbox` | `tak` |
| `isOnlinePresentationAvailable` | Dostępna prezentacja online | `checkbox` | `tak` |
| `isDevelopTerm` | Określone warunki zabudowy | `checkbox` | `tak` |
| `isEnclosure` | Ogrodzenie | `checkbox` | `tak` |
