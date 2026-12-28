<?php
declare(strict_types=1);

namespace Rebroker\PostTypes\Config;

class OfferMetaFields
{
    public static function getMetaboxes(): array
    {
        return [
            'basic_info' => [
                'title' => __('Basic information', 'rebroker'),
                'context' => 'normal',
                'priority' => 'high'
            ],
            'assignment' => [
                'title' => __('Listing assignment', 'rebroker'),
                'context' => 'normal',
                'priority' => 'high'
            ],
            'location' => [
                'title' => __('Location', 'rebroker'),
                'context' => 'normal',
                'priority' => 'high'
            ],
            'price_details' => [
                'title' => __('Pricing', 'rebroker'),
                'context' => 'normal',
                'priority' => 'high'
            ],
            'property_details' => [
                'title' => __('Property details', 'rebroker'),
                'context' => 'normal',
                'priority' => 'default'
            ],
            'building_info' => [
                'title' => __('Building information', 'rebroker'),
                'context' => 'normal',
                'priority' => 'default'
            ],
            'facilities' => [
                'title' => __('Amenities and utilities', 'rebroker'),
                'context' => 'normal',
                'priority' => 'default'
            ],
            'parking_details' => [
                'title' => __('Parking details', 'rebroker'),
                'context' => 'normal',
                'priority' => 'default'
            ],
            'ownership_details' => [
                'title' => __('Ownership and availability', 'rebroker'),
                'context' => 'normal',
                'priority' => 'default'
            ],
            'building_technical' => [
                'title' => __('Building specifications', 'rebroker'),
                'context' => 'normal',
                'priority' => 'default'
            ],
            'rental_details' => [
                'title' => __('Rental details', 'rebroker'),
                'context' => 'normal',
                'priority' => 'default'
            ],
            'plot_details' => [
                'title' => __('Land details', 'rebroker'),
                'context' => 'normal',
                'priority' => 'default'
            ],
            'additional_info' => [
                'title' => __('Additional information', 'rebroker'),
                'context' => 'normal',
                'priority' => 'default'
            ],
            'other_info' => [
                'title' => __('Other information', 'rebroker'),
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
                    'label' => __('Reference number', 'rebroker'),
                    'type' => 'text'
                ],
                'idCategory' => [
                    'label' => __('Property category', 'rebroker'),
                    'type' => 'select',
                    'options' => [
                        'Mieszkania' => __('Apartment', 'rebroker'),
                        'Domy' => __('House', 'rebroker'),
                        'Działki' => __('Plot', 'rebroker'),
                        'Lokale użytkowe' => __('Commercial unit', 'rebroker'),
                        'Budynki użytkowe' => __('Commercial building', 'rebroker'),
                    ]
                ],
                'idAdType' => [
                    'label' => __('Transaction type', 'rebroker'),
                    'type' => 'select',
                    'options' => [
                        'sprzedaż' => __('For sale', 'rebroker'),
                        'wynajem' => __('For rent', 'rebroker')
                    ]
                ],
                'idMarketType' => [
                    'label' => __('Market type', 'rebroker'),
                    'type' => 'select',
                    'options' => [
                        'pierwotny' => __('New construction', 'rebroker'),
                        'wtórny' => __('Resale', 'rebroker')
                    ]
                ]
            ],
            'assignment' => [
                'idAgent' => [
                    'label' => __('Assigned agent', 'rebroker'),
                    'type' => 'agent_select',
                    'required' => true
                ]
            ],
            'location' => [
                'idRegion' => ['label' => __('Province', 'rebroker'), 'type' => 'text'],
                'districtName' => ['label' => __('County', 'rebroker'), 'type' => 'text'],
                'communeName' => ['label' => __('Municipality', 'rebroker'), 'type' => 'text'],
                'cityName' => ['label' => __('City or town', 'rebroker'), 'type' => 'text'],
                'quarterName' => ['label' => __('District or neighborhood', 'rebroker'), 'type' => 'text'],
                'street' => ['label' => __('Street', 'rebroker'), 'type' => 'text'],
                'mapLatitude' => [
                    'label' => __('Latitude', 'rebroker'),
                    'type' => 'number',
                    'attributes' => [
                        'min' => '-90',
                        'max' => '90',
                        'placeholder' => '52.229676'
                    ]
                ],
                'mapLongitude' => [
                    'label' => __('Longitude', 'rebroker'),
                    'type' => 'number',
                    'attributes' => [
                        'min' => '-180',
                        'max' => '180',
                        'placeholder' => '21.012229'
                    ]
                ]
            ],
            'price_details' => [
                'price' => ['label' => __('Price', 'rebroker'), 'type' => 'number'],
                'idCurrency' => [
                    'label' => __('Currency', 'rebroker'),
                    'type' => 'select',
                    'options' => ['PLN' => 'PLN', 'EUR' => 'EUR', 'USD' => 'USD']
                ],
                'pricePM' => ['label' => __('Price per m²', 'rebroker'), 'type' => 'number'],
                'idPriceType' => [
                    'label' => __('Price type', 'rebroker'),
                    'type' => 'text',
                ],
                'rent' => ['label' => __('Rent', 'rebroker'), 'type' => 'number']
            ],
            'property_details' => [
                'area' => ['label' => __('Total area (m²)', 'rebroker'), 'type' => 'number'],
                'areaUse' => ['label' => __('Usable area (m²)', 'rebroker'), 'type' => 'number'],
                'rooms' => ['label' => __('Number of rooms', 'rebroker'), 'type' => 'number'],
                'bedRooms' => ['label' => __('Bedrooms', 'rebroker'), 'type' => 'number'],
                'bathRooms' => ['label' => __('Bathrooms', 'rebroker'), 'type' => 'number'],
                'floor' => ['label' => __('Floor', 'rebroker'), 'type' => 'number'],
                'levels' => ['label' => __('Number of levels', 'rebroker'), 'type' => 'number'],
                'possibleChangeText' => ['label' => __('Possible alterations', 'rebroker'), 'type' => 'text', 'full_width' => true],
                'jFlatPlan' => ['label' => __('Floor plan', 'rebroker'), 'type' => 'text'],
                'jKitchen' => ['label' => __('Kitchen', 'rebroker'), 'type' => 'text'],
                'jEquipment' => ['label' => __('Equipment', 'rebroker'), 'type' => 'text'],
                'jBathroom' => ['label' => __('Bathroom', 'rebroker'), 'type' => 'text'],

                'isPossibleChange' => ['label' => __('Alterations possible', 'rebroker'), 'type' => 'checkbox'],
                'isPossibleOffice' => ['label' => __('Suitable for office use', 'rebroker'), 'type' => 'checkbox'],
                'isFurnished' => ['label' => __('Furnished', 'rebroker'), 'type' => 'checkbox'],
                'isGarret' => ['label' => __('Attic', 'rebroker'), 'type' => 'checkbox'],
                'isAttic' => ['label' => __('Loft', 'rebroker'), 'type' => 'checkbox']
            ],
            'building_info' => [
                'idBuildingType' => [
                    'label' => __('Building type', 'rebroker'),
                    'type' => 'text',
                ],
                'idBPDestType' => [
                    'label' => __('Building use', 'rebroker'),
                    'type' => 'text',
                ],
                'idEntryType' => [
                    'label' => __('Entrance type', 'rebroker'),
                    'type' => 'text',
                ],
                'yearBuilt' => ['label' => __('Year built', 'rebroker'), 'type' => 'number'],
                'totalFloors' => ['label' => __('Number of floors', 'rebroker'), 'type' => 'number'],
                'idConditionType' => [
                    'label' => __('Condition', 'rebroker'),
                    'type' => 'text',
                ],

                'isShopWindow' => ['label' => __('Shop window', 'rebroker'), 'type' => 'checkbox']
            ],
            'facilities' => [
                'idBalconyType' => ['label' => __('Balcony type', 'rebroker'), 'type' => 'text'],
                'areaBalcony' => ['label' => __('Balcony area (m²)', 'rebroker'), 'type' => 'number'],
                'areaBasement' => ['label' => __('Basement area (m²)', 'rebroker'), 'type' => 'number'],
                'areaGarden' => ['label' => __('Garden area (m²)', 'rebroker'), 'type' => 'number'],
                'idWaterType' => ['label' => __('Water supply type', 'rebroker'), 'type' => 'text'],
                'idSewageType' => ['label' => __('Sewage system type', 'rebroker'), 'type' => 'text'],
                'jSafety' => ['label' => __('Security', 'rebroker'), 'type' => 'text'],

                'isElevator' => ['label' => __('Elevator', 'rebroker'), 'type' => 'checkbox'],
                'isBalcony' => ['label' => __('Balcony', 'rebroker'), 'type' => 'checkbox'],
                'isBalconyBuiltUp' => ['label' => __('Enclosed balcony', 'rebroker'), 'type' => 'checkbox'],
                'isBasement' => ['label' => __('Basement', 'rebroker'), 'type' => 'checkbox'],
                'isGarden' => ['label' => __('Garden', 'rebroker'), 'type' => 'checkbox'],
                'isGarageParking' => ['label' => __('Parking space', 'rebroker'), 'type' => 'checkbox'],
                'isMWater' => ['label' => __('Water', 'rebroker'), 'type' => 'checkbox'],
                'isMSewage' => ['label' => __('Sewage', 'rebroker'), 'type' => 'checkbox'],
                'isMGas' => ['label' => __('Gas', 'rebroker'), 'type' => 'checkbox'],
                'isMElectricity' => ['label' => __('Electricity', 'rebroker'), 'type' => 'checkbox'],
                'isMElectricity380' => ['label' => __('Three-phase power', 'rebroker'), 'type' => 'checkbox'],
                'isMHeatMetering' => ['label' => __('Heat meter', 'rebroker'), 'type' => 'checkbox'],
                'isMWaterMetering' => ['label' => __('Water meter', 'rebroker'), 'type' => 'checkbox'],
                'isAirConditioning' => ['label' => __('Air conditioning', 'rebroker'), 'type' => 'checkbox'],
                'isMInternet' => ['label' => __('Internet', 'rebroker'), 'type' => 'checkbox'],
                'isMTv' => ['label' => __('Cable TV', 'rebroker'), 'type' => 'checkbox'],
                'isMTelephone' => ['label' => __('Phone', 'rebroker'), 'type' => 'checkbox'],
                'isDisPeopleAdapt' => ['label' => __('Accessible for people with disabilities', 'rebroker'), 'type' => 'checkbox']
            ],
            'parking_details' => [
                'idGarageType' => ['label' => __('Garage type', 'rebroker'), 'type' => 'text'],
                'nrGarageStands' => ['label' => __('Number of garage spaces', 'rebroker'), 'type' => 'number'],

                'isParkingPossibleBuy' => ['label' => __('Parking space available for purchase', 'rebroker'), 'type' => 'checkbox'],
                'isGuardedParkingNear' => ['label' => __('Guarded parking nearby', 'rebroker'), 'type' => 'checkbox'],
                'isParkingStreet' => ['label' => __('Street parking', 'rebroker'), 'type' => 'checkbox'],
                'isOwnBgGarageParking' => ['label' => __('Private garage space', 'rebroker'), 'type' => 'checkbox']
            ],
            'ownership_details' => [
                'idAvailableFromType' => ['label' => __('Available from', 'rebroker'), 'type' => 'text'],
                'availableFromYear' => ['label' => __('Year available', 'rebroker'), 'type' => 'number'],
                'availableFromMonth' => ['label' => __('Month available', 'rebroker'), 'type' => 'number'],
                'idOwnershipType' => ['label' => __('Ownership type', 'rebroker'), 'type' => 'text'],
                'customOwnershipType' => ['label' => __('Custom ownership type', 'rebroker'), 'type' => 'text'],

                'isKw' => ['label' => __('Land and mortgage register', 'rebroker'), 'type' => 'checkbox']
            ],
            'building_technical' => [
                'idBuildingTechnique' => ['label' => __('Construction method', 'rebroker'), 'type' => 'text'],
                'customBuildingTechnique' => ['label' => __('Custom construction method', 'rebroker'), 'type' => 'text'],
                'idConstructMaterial' => ['label' => __('Building material', 'rebroker'), 'type' => 'text'],
                'customConstructMaterial' => ['label' => __('Custom building material', 'rebroker'), 'type' => 'text'],
                'idRoofType' => ['label' => __('Roof type', 'rebroker'), 'type' => 'text'],
                'customRoofType' => ['label' => __('Custom roof type', 'rebroker'), 'type' => 'text'],
                'idInstalCondition' => ['label' => __('Condition of installations', 'rebroker'), 'type' => 'text'],
                'jWindows' => ['label' => __('Windows', 'rebroker'), 'type' => 'text'],
                'jHeatingType' => ['label' => __('Heating type', 'rebroker'), 'type' => 'text'],
                'customHeatingType' => ['label' => __('Custom heating type', 'rebroker'), 'type' => 'text'],
                'isEnergeticAudit' => ['label' => __('Energy audit completed', 'rebroker'), 'type' => 'checkbox']
            ],
            'rental_details' => [
                'pledge' => ['label' => __('Security deposit', 'rebroker'), 'type' => 'number'],
                'idPledgeType' => [
                    'label' => __('Deposit type', 'rebroker'),
                    'type' => 'text',
                ],
                'additionalCharges' => [
                    'label' => __('Additional fees', 'rebroker'),
                    'type' => 'number',
                ],
                'jIdPreferedProfession' => ['label' => __('Preferred tenant occupation', 'rebroker'), 'type' => 'text'],
                'jIdPreferedGender' => ['label' => __('Preferred tenant gender', 'rebroker'), 'type' => 'text'],
                'idRoomCapacity' => ['label' => __('Room capacity', 'rebroker'), 'type' => 'text'],
                'idAdCreator' => ['label' => __('Listing author', 'rebroker'), 'type' => 'text'],

                'isPlaceInRoom' => ['label' => __('Bed in a shared room', 'rebroker'), 'type' => 'checkbox'],
                'isOvnerInHouse' => ['label' => __('Owner lives on site', 'rebroker'), 'type' => 'checkbox']
            ],
            'plot_details' => [
                'areaPlot' => ['label' => __('Plot area (m²)', 'rebroker'), 'type' => 'number'],
                'plotLength' => ['label' => __('Plot length', 'rebroker'), 'type' => 'number'],
                'plotWidth' => ['label' => __('Plot width', 'rebroker'), 'type' => 'number'],
                'idEnclosureType' => ['label' => __('Fence type', 'rebroker'), 'type' => 'text'],
                'jPlotSituationLookType' => ['label' => __('Plot location', 'rebroker'), 'type' => 'text'],
                'idPlotType' => ['label' => __('Plot type', 'rebroker'), 'type' => 'text'],
                'customPlotType' => ['label' => __('Custom plot type', 'rebroker'), 'type' => 'text'],
                'idPlotAccessType' => ['label' => __('Road access type', 'rebroker'), 'type' => 'text'],
                'idPlotShapeType' => ['label' => __('Plot shape', 'rebroker'), 'type' => 'text'],

                'isPlotAccess' => ['label' => __('Access to plot', 'rebroker'), 'type' => 'checkbox']
            ],
            'additional_info' => [
                'virtualTour' => [
                    'label' => __('Virtual tour URL', 'rebroker'),
                    'type' => 'url',
                    'full_width' => true
                ],
                'videoAdLink' => [
                    'label' => __('Video tour URL', 'rebroker'),
                    'type' => 'url',
                    'full_width' => true
                ]
            ],
            'other_info' => [
                'jNbBuildingType' => ['label' => __('Surrounding development type', 'rebroker'), 'type' => 'text'],
                'idLoudnessType' => ['label' => __('Noise level', 'rebroker'), 'type' => 'text'],
                'jNbNatureType' => ['label' => __('Surroundings', 'rebroker'), 'type' => 'text'],

                'noAgentProvision' => ['label' => __('No commission', 'rebroker'), 'type' => 'checkbox'],
                'inaccurateLocation' => ['label' => __('Approximate location', 'rebroker'), 'type' => 'checkbox'],
                'isWCSeparated' => ['label' => __('Separate toilet', 'rebroker'), 'type' => 'checkbox'],
                'isForSmokers' => ['label' => __('Smoking allowed', 'rebroker'), 'type' => 'checkbox'],
                'isOneAgencyOnly' => ['label' => __('Exclusive listing', 'rebroker'), 'type' => 'checkbox'],
                'isOnlinePresentationAvailable' => ['label' => __('Online viewing available', 'rebroker'), 'type' => 'checkbox'],
                'isDevelopTerm' => ['label' => __('Zoning decision issued', 'rebroker'), 'type' => 'checkbox'],
                'isEnclosure' => ['label' => __('Fenced', 'rebroker'), 'type' => 'checkbox']
            ]
        ];
    }
}
