<?php
declare(strict_types=1);

namespace Rebroker\PostTypes\Renderer;

use Rebroker\PostTypes\Config\AgentMetaFields;
use Rebroker\PostTypes\Config\OfferMetaFields;
use WP_Post;
use WP_Query;

use function esc_attr;
use function esc_html;
use function get_post_meta;
use function sprintf;
use function wp_nonce_field;
use function implode;
use function array_filter;
use function get_the_title;

class MetaBoxRenderer
{
    private const CONTROL_ATTRIBUTES = [
        'id' => true, 'name' => true, 'class' => true, 'required' => true,
    ];
    private const ALLOWED_CONTROLS = [
        'input' => self::CONTROL_ATTRIBUTES + [
            'type' => true, 'value' => true, 'checked' => true, 'readonly' => true,
            'min' => true, 'max' => true, 'placeholder' => true,
        ],
        'select' => self::CONTROL_ATTRIBUTES,
        'option' => ['value' => true, 'selected' => true],
        'textarea' => self::CONTROL_ATTRIBUTES,
    ];

    private $config;
    private string $nonceAction;
    private string $nonceName;

    public function __construct(
        $config,
        string $nonceAction,
        string $nonceName,
    ) {
        $this->config = $config;
        $this->nonceAction = $nonceAction;
        $this->nonceName = $nonceName;
    }

    public function render(WP_Post $post, array $metabox): void
    {
        wp_nonce_field($this->nonceAction, $this->nonceName);
        $fields = $this->config::getFields()[$metabox['args']['id']] ?? [];

        if (false === empty($fields)) {
            foreach ($fields as $key => $field) {
                $field['value'] = get_post_meta($post->ID, $key, true);
                $this->renderField($key, $field);
            }
        }
    }

    private function renderField(string $key, array $field): void
    {
        $fieldClass = $this->getFieldClass($field);
        $this->renderFieldWrapper($key, $field, $fieldClass);
    }

    private function getFieldClass(array $field): string
    {
        $classes = ['rebroker-field'];
        $classes[] = $field['type'] === 'checkbox' ? 'checkbox-field' : '';
        $classes[] = $field['type'] === 'textarea' ? 'textarea-field' : '';
        $classes[] = false === empty($field['full_width']) ? 'full-width' : '';
        $classes[] = false === empty($field['required']) ? 'required-field' : '';
        return implode(' ', array_filter($classes));
    }

    private function renderFieldWrapper(string $key, array $field, string $fieldClass): void
    {
        printf(
            '<div class="%s"><label for="%s">%s',
            esc_attr($fieldClass),
            esc_attr($key),
            esc_html($field['label'])
        );
        if (!empty($field['required'])) {
            echo ' <span class="required">*</span>';
        }
        echo '</label>';
        echo wp_kses($this->getFieldInput($key, $field), self::ALLOWED_CONTROLS);
        if (!empty($field['description'])) {
            printf('<p class="description">%s</p>', esc_html($field['description']));
        }
        echo '</div>';
    }

    private function getFieldInput(string $key, array $field): string
    {
        $type = $field['type'] ?? 'text';

        return match ($type) {
            'textarea' => $this->renderTextarea($key, $field),
            'select' => $this->renderSelect($key, $field),
            'checkbox' => $this->renderCheckbox($key, $field),
            'agent_select' => $this->renderAgentSelect($key, $field),
            default => $this->renderDefaultInput($key, $field, $type)
        };
    }

    private function renderTextarea(string $key, array $field): string
    {
        $required = !empty($field['required']) ? ' required' : '';
        return sprintf(
            '<textarea id="%s" name="%s" class="widefat"%s>%s</textarea>',
            esc_attr($key),
            esc_attr($key),
            $required,
            \esc_textarea($field['value'])
        );
    }

    private function renderSelect(string $key, array $field): string
    {
        $required = !empty($field['required']) ? ' required' : '';
        $options = \array_map(
            fn($value, $label) => sprintf(
                '<option value="%s"%s>%s</option>',
                esc_attr($value),
                \selected($field['value'], $value, false),
                esc_html($label)
            ),
            \array_keys($field['options']),
            $field['options']
        );

        return sprintf(
            '<select id="%s" name="%s" class="widefat"%s>%s</select>',
            esc_attr($key),
            esc_attr($key),
            $required,
            \implode('', $options)
        );
    }

    private function renderCheckbox(string $key, array $field): string
    {
        $required = !empty($field['required']) ? ' required' : '';
        return sprintf(
            '<input type="checkbox" id="%s" name="%s" value="1"%s%s>',
            esc_attr($key),
            esc_attr($key),
            \checked($key === 'inaccurateLocation'
                ? \Rebroker\rebroker_is_approximate_location($field['value'])
                : $field['value'] === 'tak', true, false),
            $required
        );
    }

    private function renderAgentSelect(string $key, array $field): string
    {
        $required = !empty($field['required']) ? ' required' : '';

        // Query for published agents
        $agents = new WP_Query([
            'post_type' => 'agent',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
        ]);

        // Start with an empty option
        $options = [
            sprintf(
                '<option value="">%s</option>',
                esc_html__('Select an agent', 'rebroker')
            )
        ];

        // Add all agents to options - using WordPress post_id
        if ($agents->have_posts()) {
            foreach ($agents->posts as $agent) {
                $options[] = sprintf(
                    '<option value="%s"%s>%s</option>',
                    esc_attr((string)$agent->ID),
                    selected($field['value'], (string)$agent->ID, false),
                    esc_html(get_the_title($agent) ?: __('Agent', 'rebroker') . ' #' . $agent->ID)
                );
            }
        }

        wp_reset_postdata();

        return sprintf(
            '<select id="%s" name="%s" class="widefat"%s>%s</select>',
            esc_attr($key),
            esc_attr($key),
            $required,
            implode('', $options)
        );
    }

    private function renderDefaultInput(string $key, array $field, string $type): string
    {
        $required = !empty($field['required']) ? ' required' : '';
        $attributes = '';

        if (!empty($field['attributes']) && is_array($field['attributes'])) {
            foreach ($field['attributes'] as $attr => $value) {
                $attributes .= sprintf(' %s="%s"', esc_attr($attr), esc_attr($value));
            }
        }

        return sprintf(
            '<input type="%s" id="%s" name="%s" value="%s" class="widefat"%s%s>',
            esc_attr($type),
            esc_attr($key),
            esc_attr($key),
            esc_attr($field['value']),
            $required,
            $attributes
        );
    }
}
