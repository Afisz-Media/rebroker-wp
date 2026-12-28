[English](../en/fields.md) · [Polski](../pl/fields.md) · [API](api.md)

# Listing and agent fields

Keys stay the same in all languages. The type identifies the editor control. Read a single value with `get_post_meta($id, $key, true)`, usually as a string. Examples are illustrative. Text fields depend on the export. A checked box saves `tak` in the editor. Clearing it removes the field. An asterisk marks a required editor field. The [API requirements](api.md) differ.

## `agent`

The `idAgent` field holds the external CRM ID. Only `/add-agent` assigns it.

### Basic details

| Key | Label | Type | Example or allowed values |
|---|---|---|---|
| `name` | First name | `text` | `Anna` * |
| `surname` | Last name | `text` | `Testowa` * |

### API identifier

| Key | Label | Type | Example or allowed values |
|---|---|---|---|
| `idAgent` | Agent ID (Rebroker API) | `text` | `A-17` |

### Contact details

| Key | Label | Type | Example or allowed values |
|---|---|---|---|
| `phone` | Phone | `text` | `+48 000 000 000` * |
| `phone2` | Phone 2 | `text` | `+48 000 000 001` |
| `phone3` | Phone 3 | `text` | `+48 000 000 002` |
| `email` | Email | `email` | `anna@example.invalid` * |

### Professional details

| Key | Label | Type | Example or allowed values |
|---|---|---|---|
| `position` | Job title | `text` | `Agent` |

## `oferta`

Here `idAgent` stores the WordPress agent post ID. Additional API keys are `id` (external listing ID, e.g. `L-42`), `title` (e.g. `Apartment in Kraków`) and `district` (e.g. `Krowodrza`).

### Basic information

| Key | Label | Type | Example or allowed values |
|---|---|---|---|
| `sign` | Reference number | `text` | `KRA/42` |
| `idCategory` | Property category | `select` | `Mieszkania`, `Domy`, `Działki`, `Lokale użytkowe`, `Budynki użytkowe` |
| `idAdType` | Transaction type | `select` | `sprzedaż`, `wynajem` |
| `idMarketType` | Market type | `select` | `pierwotny`, `wtórny` |

### Listing assignment

| Key | Label | Type | Example or allowed values |
|---|---|---|---|
| `idAgent` | Assigned agent | `agent_select` | `123` * |

### Location

| Key | Label | Type | Example or allowed values |
|---|---|---|---|
| `idRegion` | Province | `text` | `małopolskie` |
| `districtName` | County | `text` | `krakowski` |
| `communeName` | Municipality | `text` | `Kraków` |
| `cityName` | City or town | `text` | `Kraków` |
| `quarterName` | District or neighborhood | `text` | `Krowodrza` |
| `street` | Street | `text` | `Przykładowa` |
| `mapLatitude` | Latitude | `number` | `50.061` |
| `mapLongitude` | Longitude | `number` | `19.937` |

### Pricing

| Key | Label | Type | Example or allowed values |
|---|---|---|---|
| `price` | Price | `number` | `725000` |
| `idCurrency` | Currency | `select` | `PLN`, `EUR`, `USD` |
| `pricePM` | Price per m² | `number` | `11600` |
| `idPriceType` | Price type | `text` | `całkowita` |
| `rent` | Rent | `number` | `700` |

### Property details

| Key | Label | Type | Example or allowed values |
|---|---|---|---|
| `area` | Total area (m²) | `number` | `62.5` |
| `areaUse` | Usable area (m²) | `number` | `60` |
| `rooms` | Number of rooms | `number` | `3` |
| `bedRooms` | Bedrooms | `number` | `2` |
| `bathRooms` | Bathrooms | `number` | `1` |
| `floor` | Floor | `number` | `2` |
| `levels` | Number of levels | `number` | `1` |
| `possibleChangeText` | Possible alterations | `text` | `Aneks kuchenny` |
| `jFlatPlan` | Floor plan | `text` | `rozkładowe` |
| `jKitchen` | Kitchen | `text` | `otwarta` |
| `jEquipment` | Equipment | `text` | `zmywarka` |
| `jBathroom` | Bathroom | `text` | `prysznic` |
| `isPossibleChange` | Alterations possible | `checkbox` | `tak` |
| `isPossibleOffice` | Suitable for office use | `checkbox` | `tak` |
| `isFurnished` | Furnished | `checkbox` | `tak` |
| `isGarret` | Attic | `checkbox` | `tak` |
| `isAttic` | Loft | `checkbox` | `tak` |

### Building information

| Key | Label | Type | Example or allowed values |
|---|---|---|---|
| `idBuildingType` | Building type | `text` | `apartamentowiec` |
| `idBPDestType` | Building use | `text` | `mieszkalny` |
| `idEntryType` | Entrance type | `text` | `od ulicy` |
| `yearBuilt` | Year built | `number` | `2024` |
| `totalFloors` | Number of floors | `number` | `5` |
| `idConditionType` | Condition | `text` | `dobry` |
| `isShopWindow` | Shop window | `checkbox` | `tak` |

### Amenities and utilities

| Key | Label | Type | Example or allowed values |
|---|---|---|---|
| `idBalconyType` | Balcony type | `text` | `loggia` |
| `areaBalcony` | Balcony area (m²) | `number` | `6` |
| `areaBasement` | Basement area (m²) | `number` | `4` |
| `areaGarden` | Garden area (m²) | `number` | `25` |
| `idWaterType` | Water supply type | `text` | `miejska` |
| `idSewageType` | Sewage system type | `text` | `miejska` |
| `jSafety` | Security | `text` | `domofon` |
| `isElevator` | Elevator | `checkbox` | `tak` |
| `isBalcony` | Balcony | `checkbox` | `tak` |
| `isBalconyBuiltUp` | Enclosed balcony | `checkbox` | `tak` |
| `isBasement` | Basement | `checkbox` | `tak` |
| `isGarden` | Garden | `checkbox` | `tak` |
| `isGarageParking` | Parking space | `checkbox` | `tak` |
| `isMWater` | Water | `checkbox` | `tak` |
| `isMSewage` | Sewage | `checkbox` | `tak` |
| `isMGas` | Gas | `checkbox` | `tak` |
| `isMElectricity` | Electricity | `checkbox` | `tak` |
| `isMElectricity380` | Three-phase power | `checkbox` | `tak` |
| `isMHeatMetering` | Heat meter | `checkbox` | `tak` |
| `isMWaterMetering` | Water meter | `checkbox` | `tak` |
| `isAirConditioning` | Air conditioning | `checkbox` | `tak` |
| `isMInternet` | Internet | `checkbox` | `tak` |
| `isMTv` | Cable TV | `checkbox` | `tak` |
| `isMTelephone` | Phone | `checkbox` | `tak` |
| `isDisPeopleAdapt` | Accessible for people with disabilities | `checkbox` | `tak` |

### Parking details

| Key | Label | Type | Example or allowed values |
|---|---|---|---|
| `idGarageType` | Garage type | `text` | `podziemny` |
| `nrGarageStands` | Number of garage spaces | `number` | `1` |
| `isParkingPossibleBuy` | Parking space available for purchase | `checkbox` | `tak` |
| `isGuardedParkingNear` | Guarded parking nearby | `checkbox` | `tak` |
| `isParkingStreet` | Street parking | `checkbox` | `tak` |
| `isOwnBgGarageParking` | Private garage space | `checkbox` | `tak` |

### Ownership and availability

| Key | Label | Type | Example or allowed values |
|---|---|---|---|
| `idAvailableFromType` | Available from | `text` | `od zaraz` |
| `availableFromYear` | Year available | `number` | `2027` |
| `availableFromMonth` | Month available | `number` | `4` |
| `idOwnershipType` | Ownership type | `text` | `własność` |
| `customOwnershipType` | Custom ownership type | `text` | `współwłasność` |
| `isKw` | Land and mortgage register | `checkbox` | `tak` |

### Building specifications

| Key | Label | Type | Example or allowed values |
|---|---|---|---|
| `idBuildingTechnique` | Construction method | `text` | `tradycyjna` |
| `customBuildingTechnique` | Custom construction method | `text` | `murowana` |
| `idConstructMaterial` | Building material | `text` | `cegła` |
| `customConstructMaterial` | Custom building material | `text` | `silikat` |
| `idRoofType` | Roof type | `text` | `płaski` |
| `customRoofType` | Custom roof type | `text` | `zielony` |
| `idInstalCondition` | Condition of installations | `text` | `nowa` |
| `jWindows` | Windows | `text` | `PCV` |
| `jHeatingType` | Heating type | `text` | `miejskie` |
| `customHeatingType` | Custom heating type | `text` | `pompa ciepła` |
| `isEnergeticAudit` | Energy audit completed | `checkbox` | `tak` |

### Rental details

| Key | Label | Type | Example or allowed values |
|---|---|---|---|
| `pledge` | Security deposit | `number` | `3500` |
| `idPledgeType` | Deposit type | `text` | `jednorazowa` |
| `additionalCharges` | Additional fees | `number` | `prąd` |
| `jIdPreferedProfession` | Preferred tenant occupation | `text` | `dowolny` |
| `jIdPreferedGender` | Preferred tenant gender | `text` | `dowolna` |
| `idRoomCapacity` | Room capacity | `text` | `2` |
| `idAdCreator` | Listing author | `text` | `biuro` |
| `isPlaceInRoom` | Bed in a shared room | `checkbox` | `tak` |
| `isOvnerInHouse` | Owner lives on site | `checkbox` | `tak` |

### Land details

| Key | Label | Type | Example or allowed values |
|---|---|---|---|
| `areaPlot` | Plot area (m²) | `number` | `1000` |
| `plotLength` | Plot length | `number` | `40` |
| `plotWidth` | Plot width | `number` | `25` |
| `idEnclosureType` | Fence type | `text` | `siatka` |
| `jPlotSituationLookType` | Plot location | `text` | `miasto` |
| `idPlotType` | Plot type | `text` | `budowlana` |
| `customPlotType` | Custom plot type | `text` | `siedlisko` |
| `idPlotAccessType` | Road access type | `text` | `asfalt` |
| `idPlotShapeType` | Plot shape | `text` | `prostokąt` |
| `isPlotAccess` | Access to plot | `checkbox` | `tak` |

### Additional information

| Key | Label | Type | Example or allowed values |
|---|---|---|---|
| `virtualTour` | Virtual tour URL | `url` | `https://example.invalid/tour` |
| `videoAdLink` | Video tour URL | `url` | `https://example.invalid/video` |

### Other information

| Key | Label | Type | Example or allowed values |
|---|---|---|---|
| `jNbBuildingType` | Surrounding development type | `text` | `domy` |
| `idLoudnessType` | Noise level | `text` | `cicho` |
| `jNbNatureType` | Surroundings | `text` | `park` |
| `noAgentProvision` | No commission | `checkbox` | `tak` |
| `inaccurateLocation` | Approximate location | `checkbox` | `tak` |
| `isWCSeparated` | Separate toilet | `checkbox` | `tak` |
| `isForSmokers` | Smoking allowed | `checkbox` | `tak` |
| `isOneAgencyOnly` | Exclusive listing | `checkbox` | `tak` |
| `isOnlinePresentationAvailable` | Online viewing available | `checkbox` | `tak` |
| `isDevelopTerm` | Zoning decision issued | `checkbox` | `tak` |
| `isEnclosure` | Fenced | `checkbox` | `tak` |
