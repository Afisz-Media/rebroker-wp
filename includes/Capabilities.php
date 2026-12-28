<?php
declare(strict_types=1);

namespace Rebroker;

final class Capabilities
{
    public const ROLE = 'rebroker_integrator';
    public const OFFER = 'rebroker_offer';
    public const AGENT = 'rebroker_agent';
    public const IMAGES = 'manage_rebroker_images';

    private const VERSION = '1';
    private const OPTION = 'rebroker_roles_version';

    public static function install(): void
    {
        // Also runs on the first request after an upgrade, per site on multisite.
        if (get_option(self::OPTION) === self::VERSION) {
            return;
        }

        // Grant primitive capabilities only. WordPress maps edit_post and delete_post per object.
        $caps = [];
        foreach ([self::OFFER, self::AGENT] as $type) {
            foreach ([
                'edit', 'edit_others', 'edit_published', 'edit_private', 'publish', 'read_private',
                'delete', 'delete_others', 'delete_published', 'delete_private',
            ] as $action) {
                $caps[$action . '_' . $type . 's'] = true;
            }
        }

        add_role(self::ROLE, __('Integrator Rebroker', 'rebroker'), $caps + [
            'read' => true,
            self::IMAGES => true,
        ]);
        foreach (['administrator', 'editor'] as $name) {
            $role = get_role($name);
            if (!$role) {
                continue;
            }
            foreach (array_keys($caps) as $cap) {
                if (!array_key_exists($cap, $role->capabilities)) {
                    $role->add_cap($cap);
                }
            }
        }

        // WordPress may already have loaded the current user's pre-upgrade capabilities.
        wp_get_current_user()->get_role_caps();
        update_option(self::OPTION, self::VERSION);
    }
}
