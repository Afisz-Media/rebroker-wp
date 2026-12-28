<?php
declare(strict_types=1);

namespace Rebroker\PostTypes\Config;

class AgentMetaFields
{
    public static function getMetaboxes(): array
    {
        return [
            'basic_info' => [
                'title' => __('Basic details', 'rebroker'),
                'context' => 'normal',
                'priority' => 'high'
            ],
            'api_info' => [
                'title' => __('API identifier', 'rebroker'),
                'context' => 'side',
                'priority' => 'high'
            ],
            'contact_info' => [
                'title' => __('Contact details', 'rebroker'),
                'context' => 'normal',
                'priority' => 'high'
            ],
            'professional_info' => [
                'title' => __('Professional details', 'rebroker'),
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
                    'label' => __('First name', 'rebroker'),
                    'type' => 'text',
                    'required' => true
                ],
                'surname' => [
                    'label' => __('Last name', 'rebroker'),
                    'type' => 'text',
                    'required' => true
                ]
            ],
            'api_info' => [
                'idAgent' => [
                    'label' => __('Agent ID (Rebroker API)', 'rebroker'),
                    'type' => 'text',
                    'description' => __('Read-only Rebroker identifier assigned automatically via the API.', 'rebroker'),
                    'required' => false,
                    'attributes' => [
                        'readonly' => 'readonly'
                    ]
                ]
            ],
            'contact_info' => [
                'phone' => [
                    'label' => __('Phone', 'rebroker'),
                    'type' => 'text',
                    'required' => true
                ],
                'phone2' => [
                    'label' => __('Phone 2', 'rebroker'),
                    'type' => 'text'
                ],
                'phone3' => [
                    'label' => __('Phone 3', 'rebroker'),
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
                    'label' => __('Job title', 'rebroker'),
                    'type' => 'text',
                ],
            ]
        ];
    }
}