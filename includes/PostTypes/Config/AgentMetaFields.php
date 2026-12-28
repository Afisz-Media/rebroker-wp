<?php
declare(strict_types=1);

namespace Rebroker\PostTypes\Config;

class AgentMetaFields
{
    public static function getMetaboxes(): array
    {
        return [
            'basic_info' => [
                'title' => __('Informacje podstawowe', 'rebroker'),
                'context' => 'normal',
                'priority' => 'high'
            ],
            'api_info' => [
                'title' => __('Identyfikator API', 'rebroker'),
                'context' => 'side',
                'priority' => 'high'
            ],
            'contact_info' => [
                'title' => __('Dane kontaktowe', 'rebroker'),
                'context' => 'normal',
                'priority' => 'high'
            ],
            'professional_info' => [
                'title' => __('Informacje zawodowe', 'rebroker'),
                'context' => 'normal',
                'priority' => 'default'
            ]
        ];
    }

    public static function getFields(): array
    {
        return [
            'basic_info' => [
                'name' => [
                    'label' => __('Imię', 'rebroker'),
                    'type' => 'text',
                    'required' => true
                ],
                'surname' => [
                    'label' => __('Nazwisko', 'rebroker'),
                    'type' => 'text',
                    'required' => true
                ]
            ],
            'api_info' => [
                'idAgent' => [
                    'label' => __('ID Agenta (API Rebroker)', 'rebroker'),
                    'type' => 'text',
                    'description' => __('UID Rebroker. Pole tylko do odczytu, ustawiane automatycznie przez API.', 'rebroker'),
                    'required' => false,
                    'attributes' => [
                        'readonly' => 'readonly'
                    ]
                ]
            ],
            'contact_info' => [
                'phone' => [
                    'label' => __('Telefon', 'rebroker'),
                    'type' => 'text',
                    'required' => true
                ],
                'phone2' => [
                    'label' => __('Telefon 2', 'rebroker'),
                    'type' => 'text'
                ],
                'phone3' => [
                    'label' => __('Telefon 3', 'rebroker'),
                    'type' => 'text'
                ],
                'email' => [
                    'label' => __('Email', 'rebroker'),
                    'type' => 'email',
                    'required' => true
                ]
            ],
            'professional_info' => [
                'position' => [
                    'label' => __('Stanowisko', 'rebroker'),
                    'type' => 'text',
                ],
                // 'isProAgentDeclaration' => [
                //     'label' => __('Chęć przystąpienia do programu Profesjonalny Agent', 'rebroker'),
                //     'type' => 'checkbox'
                // ]
            ]
        ];
    }
}