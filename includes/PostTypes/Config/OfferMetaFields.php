<?php
declare(strict_types=1);

namespace Rebroker\PostTypes\Config;

class OfferMetaFields
{
    public static function getMetaboxes(): array
    {
        return [
            'basic_info' => [
                'title' => __('Podstawowe informacje', 'rebroker'),
                'context' => 'normal',
                'priority' => 'high'
            ],
            'assignment' => [
                'title' => __('Przypisanie oferty', 'rebroker'),
                'context' => 'normal',
                'priority' => 'high'
            ],
            'location' => [
                'title' => __('Lokalizacja', 'rebroker'),
                'context' => 'normal',
                'priority' => 'high'
            ],
            'price_details' => [
                'title' => __('Informacje cenowe', 'rebroker'),
                'context' => 'normal',
                'priority' => 'high'
            ],
            'property_details' => [
                'title' => __('Szczegóły nieruchomości', 'rebroker'),
                'context' => 'normal',
                'priority' => 'default'
            ],
            'building_info' => [
                'title' => __('Informacje o budynku', 'rebroker'),
                'context' => 'normal',
                'priority' => 'default'
            ],
            'facilities' => [
                'title' => __('Udogodnienia i media', 'rebroker'),
                'context' => 'normal',
                'priority' => 'default'
            ],
            'parking_details' => [
                'title' => __('Szczegóły parkingu', 'rebroker'),
                'context' => 'normal',
                'priority' => 'default'
            ],
            'ownership_details' => [
                'title' => __('Własność i dostępność', 'rebroker'),
                'context' => 'normal',
                'priority' => 'default'
            ],
            'building_technical' => [
                'title' => __('Informacje techniczne budynku', 'rebroker'),
                'context' => 'normal',
                'priority' => 'default'
            ],
            'rental_details' => [
                'title' => __('Szczegóły wynajmu', 'rebroker'),
                'context' => 'normal',
                'priority' => 'default'
            ],
            'plot_details' => [
                'title' => __('Informacje o działce', 'rebroker'),
                'context' => 'normal',
                'priority' => 'default'
            ],
            'additional_info' => [
                'title' => __('Informacje dodatkowe', 'rebroker'),
                'context' => 'normal',
                'priority' => 'default'
            ],
            'other_info' => [
                'title' => __('Inne informacje', 'rebroker'),
                'context' => 'normal',
                'priority' => 'default'
            ]
        ];
    }

    public static function getFields(): array
    {
        return [
            'basic_info' => [
                'sign' => [
                    'label' => __('Sygnatura', 'rebroker'),
                    'type' => 'text'
                ],
                'idCategory' => [
                    'label' => __('Kategoria nieruchomości', 'rebroker'),
                    'type' => 'select',
                    'options' => [
                        'Mieszkania' => 'Mieszkanie',
                        'Domy' => 'Dom',
                        'Działki' => 'Działka',
                        'Lokale użytkowe' => 'Lokal użytkowy',
                        'Budynki użytkowe' => 'Budynek użytkowy',
                    ]
                ],
                'idAdType' => [
                    'label' => __('Rodzaj transakcji', 'rebroker'),
                    'type' => 'select',
                    'options' => [
                        'sprzedaż' => 'Sprzedaż',
                        'wynajem' => 'Wynajem'
                    ]
                ],
                'idMarketType' => [
                    'label' => __('Typ rynku', 'rebroker'),
                    'type' => 'select',
                    'options' => [
                        'pierwotny' => 'Pierwotny',
                        'wtórny' => 'Wtórny'
                    ]
                ]
            ],
            'assignment' => [
                'idAgent' => [
                    'label' => __('Agent prowadzący', 'rebroker'),
                    'type' => 'agent_select',
                    'required' => true
                ]
            ],
            'location' => [
                'idRegion' => ['label' => __('Województwo', 'rebroker'), 'type' => 'text'],
                'districtName' => ['label' => __('Powiat', 'rebroker'), 'type' => 'text'],
                'communeName' => ['label' => __('Gmina', 'rebroker'), 'type' => 'text'],
                'cityName' => ['label' => __('Miejscowość', 'rebroker'), 'type' => 'text'],
                'quarterName' => ['label' => __('Dzielnica/Osiedle', 'rebroker'), 'type' => 'text'],
                'street' => ['label' => __('Ulica', 'rebroker'), 'type' => 'text'],
                'mapLatitude' => [
                    'label' => __('Szerokość geograficzna', 'rebroker'),
                    'type' => 'number',
                    'attributes' => [
                        'min' => '-90',
                        'max' => '90',
                        'placeholder' => '52.229676'
                    ]
                ],
                'mapLongitude' => [
                    'label' => __('Długość geograficzna', 'rebroker'),
                    'type' => 'number',
                    'attributes' => [
                        'min' => '-180',
                        'max' => '180',
                        'placeholder' => '21.012229'
                    ]
                ]
            ],
            'price_details' => [
                'price' => ['label' => __('Cena', 'rebroker'), 'type' => 'number'],
                'idCurrency' => [
                    'label' => __('Waluta', 'rebroker'),
                    'type' => 'select',
                    'options' => ['PLN' => 'PLN', 'EUR' => 'EUR', 'USD' => 'USD']
                ],
                'pricePM' => ['label' => __('Cena za m²', 'rebroker'), 'type' => 'number'],
                'idPriceType' => [
                    'label' => __('Typ ceny', 'rebroker'),
                    'type' => 'text',
                ],
                'rent' => ['label' => __('Czynsz', 'rebroker'), 'type' => 'number']
            ],
            'property_details' => [
                'area' => ['label' => __('Powierzchnia całkowita (m²)', 'rebroker'), 'type' => 'number'],
                'areaUse' => ['label' => __('Powierzchnia użytkowa (m²)', 'rebroker'), 'type' => 'number'],
                'rooms' => ['label' => __('Liczba pokoi', 'rebroker'), 'type' => 'number'],
                'bedRooms' => ['label' => __('Liczba sypialni', 'rebroker'), 'type' => 'number'],
                'bathRooms' => ['label' => __('Liczba łazienek', 'rebroker'), 'type' => 'number'],
                'floor' => ['label' => __('Piętro', 'rebroker'), 'type' => 'number'],
                'levels' => ['label' => __('Liczba poziomów', 'rebroker'), 'type' => 'number'],
                'possibleChangeText' => ['label' => __('Opis możliwych zmian', 'rebroker'), 'type' => 'text', 'full_width' => true],
                'jFlatPlan' => ['label' => __('Plan mieszkania', 'rebroker'), 'type' => 'text'],
                'jKitchen' => ['label' => __('Kuchnia', 'rebroker'), 'type' => 'text'],
                'jEquipment' => ['label' => __('Wyposażenie', 'rebroker'), 'type' => 'text'],
                'jBathroom' => ['label' => __('Łazienka', 'rebroker'), 'type' => 'text'],

                'isPossibleChange' => ['label' => __('Możliwość zmiany', 'rebroker'), 'type' => 'checkbox'],
                'isPossibleOffice' => ['label' => __('Możliwość prowadzenia biura', 'rebroker'), 'type' => 'checkbox'],
                'isFurnished' => ['label' => __('Umeblowane', 'rebroker'), 'type' => 'checkbox'],
                'isGarret' => ['label' => __('Poddasze', 'rebroker'), 'type' => 'checkbox'],
                'isAttic' => ['label' => __('Strych', 'rebroker'), 'type' => 'checkbox']
            ],
            'building_info' => [
                'idBuildingType' => [
                    'label' => __('Rodzaj budynku', 'rebroker'),
                    'type' => 'text',
                ],
                'idBPDestType' => [
                    'label' => __('Przeznaczenie budynku', 'rebroker'),
                    'type' => 'text',
                ],
                'idEntryType' => [
                    'label' => __('Typ wejścia', 'rebroker'),
                    'type' => 'text',
                ],
                'yearBuilt' => ['label' => __('Rok budowy', 'rebroker'), 'type' => 'number'],
                'totalFloors' => ['label' => __('Liczba pięter', 'rebroker'), 'type' => 'number'],
                'idConditionType' => [
                    'label' => __('Stan', 'rebroker'),
                    'type' => 'text',
                ],

                'isShopWindow' => ['label' => __('Witryna', 'rebroker'), 'type' => 'checkbox']
            ],
            'facilities' => [
                'idBalconyType' => ['label' => __('Typ balkonu', 'rebroker'), 'type' => 'text'],
                'areaBalcony' => ['label' => __('Powierzchnia balkonu (m²)', 'rebroker'), 'type' => 'number'],
                'areaBasement' => ['label' => __('Powierzchnia piwnicy (m²)', 'rebroker'), 'type' => 'number'],
                'areaGarden' => ['label' => __('Powierzchnia ogródka (m²)', 'rebroker'), 'type' => 'number'],
                'idWaterType' => ['label' => __('Typ wody', 'rebroker'), 'type' => 'text'],
                'idSewageType' => ['label' => __('Typ kanalizacji', 'rebroker'), 'type' => 'text'],
                'jSafety' => ['label' => __('Bezpieczeństwo', 'rebroker'), 'type' => 'text'],

                'isElevator' => ['label' => __('Winda', 'rebroker'), 'type' => 'checkbox'],
                'isBalcony' => ['label' => __('Balkon', 'rebroker'), 'type' => 'checkbox'],
                'isBalconyBuiltUp' => ['label' => __('Balkon zabudowany', 'rebroker'), 'type' => 'checkbox'],
                'isBasement' => ['label' => __('Piwnica', 'rebroker'), 'type' => 'checkbox'],
                'isGarden' => ['label' => __('Ogródek', 'rebroker'), 'type' => 'checkbox'],
                'isGarageParking' => ['label' => __('Miejsce parkingowe', 'rebroker'), 'type' => 'checkbox'],
                'isMWater' => ['label' => __('Woda', 'rebroker'), 'type' => 'checkbox'],
                'isMSewage' => ['label' => __('Kanalizacja', 'rebroker'), 'type' => 'checkbox'],
                'isMGas' => ['label' => __('Gaz', 'rebroker'), 'type' => 'checkbox'],
                'isMElectricity' => ['label' => __('Prąd', 'rebroker'), 'type' => 'checkbox'],
                'isMElectricity380' => ['label' => __('Prąd trójfazowy', 'rebroker'), 'type' => 'checkbox'],
                'isMHeatMetering' => ['label' => __('Licznik ciepła', 'rebroker'), 'type' => 'checkbox'],
                'isMWaterMetering' => ['label' => __('Licznik wody', 'rebroker'), 'type' => 'checkbox'],
                'isAirConditioning' => ['label' => __('Klimatyzacja', 'rebroker'), 'type' => 'checkbox'],
                'isMInternet' => ['label' => __('Internet', 'rebroker'), 'type' => 'checkbox'],
                'isMTv' => ['label' => __('TV kablowa', 'rebroker'), 'type' => 'checkbox'],
                'isMTelephone' => ['label' => __('Telefon', 'rebroker'), 'type' => 'checkbox'],
                'isDisPeopleAdapt' => ['label' => __('Przystosowane dla niepełnosprawnych', 'rebroker'), 'type' => 'checkbox']
            ],
            'parking_details' => [
                'idGarageType' => ['label' => __('Typ garażu', 'rebroker'), 'type' => 'text'],
                'nrGarageStands' => ['label' => __('Liczba miejsc garażowych', 'rebroker'), 'type' => 'number'],

                'isParkingPossibleBuy' => ['label' => __('Możliwość dokupienia miejsca', 'rebroker'), 'type' => 'checkbox'],
                'isGuardedParkingNear' => ['label' => __('Strzeżony parking w pobliżu', 'rebroker'), 'type' => 'checkbox'],
                'isParkingStreet' => ['label' => __('Parking na ulicy', 'rebroker'), 'type' => 'checkbox'],
                'isOwnBgGarageParking' => ['label' => __('Własne miejsce garażowe', 'rebroker'), 'type' => 'checkbox']
            ],
            'ownership_details' => [
                'idAvailableFromType' => ['label' => __('Dostępność od', 'rebroker'), 'type' => 'text'],
                'availableFromYear' => ['label' => __('Rok dostępności', 'rebroker'), 'type' => 'number'],
                'availableFromMonth' => ['label' => __('Miesiąc dostępności', 'rebroker'), 'type' => 'number'],
                'idOwnershipType' => ['label' => __('Typ własności', 'rebroker'), 'type' => 'text'],
                'customOwnershipType' => ['label' => __('Własny typ własności', 'rebroker'), 'type' => 'text'],

                'isKw' => ['label' => __('Księga wieczysta', 'rebroker'), 'type' => 'checkbox']
            ],
            'building_technical' => [
                'idBuildingTechnique' => ['label' => __('Technika budowy', 'rebroker'), 'type' => 'text'],
                'customBuildingTechnique' => ['label' => __('Własna technika budowy', 'rebroker'), 'type' => 'text'],
                'idConstructMaterial' => ['label' => __('Materiał konstrukcyjny', 'rebroker'), 'type' => 'text'],
                'customConstructMaterial' => ['label' => __('Własny materiał konstrukcyjny', 'rebroker'), 'type' => 'text'],
                'idRoofType' => ['label' => __('Typ dachu', 'rebroker'), 'type' => 'text'],
                'customRoofType' => ['label' => __('Własny typ dachu', 'rebroker'), 'type' => 'text'],
                'idInstalCondition' => ['label' => __('Stan instalacji', 'rebroker'), 'type' => 'text'],
                'jWindows' => ['label' => __('Okna', 'rebroker'), 'type' => 'text'],
                'jHeatingType' => ['label' => __('Typ ogrzewania', 'rebroker'), 'type' => 'text'],
                'customHeatingType' => ['label' => __('Własny typ ogrzewania', 'rebroker'), 'type' => 'text'],
                'isEnergeticAudit' => ['label' => __('Sporządzono audyt energetyczny', 'rebroker'), 'type' => 'checkbox']
            ],
            'rental_details' => [
                'pledge' => ['label' => __('Kaucja', 'rebroker'), 'type' => 'number'],
                'idPledgeType' => [
                    'label' => __('Typ kaucji', 'rebroker'),
                    'type' => 'text',
                ],
                'additionalCharges' => [
                    'label' => __('Dodatkowe opłaty', 'rebroker'),
                    'type' => 'number',
                ],
                'jIdPreferedProfession' => ['label' => __('Preferowany zawód najemcy', 'rebroker'), 'type' => 'text'],
                'jIdPreferedGender' => ['label' => __('Preferowana płeć najemcy', 'rebroker'), 'type' => 'text'],
                'idRoomCapacity' => ['label' => __('Pojemność pokoju', 'rebroker'), 'type' => 'text'],
                'idAdCreator' => ['label' => __('Twórca ogłoszenia', 'rebroker'), 'type' => 'text'],

                'isPlaceInRoom' => ['label' => __('Miejsce w pokoju', 'rebroker'), 'type' => 'checkbox'],
                'isOvnerInHouse' => ['label' => __('Właściciel w domu', 'rebroker'), 'type' => 'checkbox']
            ],
            'plot_details' => [
                'areaPlot' => ['label' => __('Powierzchnia działki (m²)', 'rebroker'), 'type' => 'number'],
                'plotLength' => ['label' => __('Długość działki', 'rebroker'), 'type' => 'number'],
                'plotWidth' => ['label' => __('Szerokość działki', 'rebroker'), 'type' => 'number'],
                'idEnclosureType' => ['label' => __('Typ ogrodzenia', 'rebroker'), 'type' => 'text'],
                'jPlotSituationLookType' => ['label' => __('Położenie działki', 'rebroker'), 'type' => 'text'],
                'idPlotType' => ['label' => __('Typ działki', 'rebroker'), 'type' => 'text'],
                'customPlotType' => ['label' => __('Własny typ działki', 'rebroker'), 'type' => 'text'],
                'idPlotAccessType' => ['label' => __('Typ dostępu do działki', 'rebroker'), 'type' => 'text'],
                'idPlotShapeType' => ['label' => __('Kształt działki', 'rebroker'), 'type' => 'text'],

                'isPlotAccess' => ['label' => __('Dostęp do działki', 'rebroker'), 'type' => 'checkbox']
            ],
            'additional_info' => [
                'virtualTour' => [
                    'label' => __('Link do wirtualnej wizyty', 'rebroker'),
                    'type' => 'url',
                    'full_width' => true
                ],
                'videoAdLink' => [
                    'label' => __('Link do prezentacji video', 'rebroker'),
                    'type' => 'url',
                    'full_width' => true
                ]
            ],
            'other_info' => [
                'jNbBuildingType' => ['label' => __('Typ zabudowy sąsiedniej', 'rebroker'), 'type' => 'text'],
                'idLoudnessType' => ['label' => __('Poziom hałasu', 'rebroker'), 'type' => 'text'],
                'jNbNatureType' => ['label' => __('Rodzaj otoczenia', 'rebroker'), 'type' => 'text'],

                'noAgentProvision' => ['label' => __('0% prowizji', 'rebroker'), 'type' => 'checkbox'],
                'inaccurateLocation' => ['label' => __('Lokalizacja przybliżona', 'rebroker'), 'type' => 'checkbox'],
                'isWCSeparated' => ['label' => __('Oddzielne WC', 'rebroker'), 'type' => 'checkbox'],
                'isForSmokers' => ['label' => __('Dla palących', 'rebroker'), 'type' => 'checkbox'],
                'isOneAgencyOnly' => ['label' => __('Oferta na wyłączność', 'rebroker'), 'type' => 'checkbox'],
                'isOnlinePresentationAvailable' => ['label' => __('Dostępna prezentacja online', 'rebroker'), 'type' => 'checkbox'],
                'isDevelopTerm' => ['label' => __('Określone warunki zabudowy', 'rebroker'), 'type' => 'checkbox'],
                'isEnclosure' => ['label' => __('Ogrodzenie', 'rebroker'), 'type' => 'checkbox']
            ]
        ];
    }
}
