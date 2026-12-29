<?php
declare(strict_types=1);

namespace Rebroker;

final class Capabilities
{
    public const ROLE = 'rebroker_integrator';
    public const OFFER = 'rebroker_offer';
    public const AGENT = 'rebroker_agent';
    public const IMAGES = 'manage_rebroker_images';
    public const SYNC = 'sync_rebroker_imports';

    private const VERSION = '2';
    private const OPTION = 'rebroker_roles_version';

    private static function postCapabilities(): array
    {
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

        return $caps;
    }

    public static function isDedicatedIntegrator(\WP_User $user): bool
    {
        $expected = self::postCapabilities() + [self::ROLE => true, 'read' => true, self::IMAGES => true, self::SYNC => true];
        $actual = array_filter($user->allcaps);
        return array_values($user->roles) === [self::ROLE]
            && !array_diff_key($actual, $expected) && !array_diff_key($expected, $actual);
    }

    public static function install(): void
    {
        // Also runs on the first request after an upgrade, per site on multisite.
        if (get_option(self::OPTION) === self::VERSION) {
            return;
        }

        $caps = self::postCapabilities();

        add_role(self::ROLE, 'Rebroker Integrator', $caps + [
            'read' => true,
            self::IMAGES => true,
        ]);
        $integrator = get_role(self::ROLE);
        if ($integrator && !array_key_exists(self::SYNC, $integrator->capabilities)) {
            $integrator->add_cap(self::SYNC);
        }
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
