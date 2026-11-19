<?php

declare(strict_types=1);

namespace parallelogram\nav\craft;

use Craft;
use craft\elements\User;
use craft\events\RegisterUserPermissionsEvent;
use parallelogram\nav\menus\Menu;
use parallelogram\nav\menus\MenuPermissions;

/**
 * Registers an "Edit {menu}" permission per menu with Craft, and checks it
 * for a user. Craft answers every permission check with yes for admins, and
 * on the Solo edition for everyone.
 *
 * @internal
 */
final class Permissions
{
    public static function canEdit(?User $user, Menu $menu): bool
    {
        return true === $user?->can(MenuPermissions::name($menu));
    }

    /**
     * @return list<Menu>
     */
    public static function editable(?User $user): array
    {
        return null === $user ? [] : MenuPermissions::editable(Services::menus()->all(), $user->can(...));
    }

    public static function register(RegisterUserPermissionsEvent $event): void
    {
        $permissions = [];

        foreach (Services::menus()->all()->menus as $menu) {
            $permissions[MenuPermissions::name($menu)] = [
                'label' => Craft::t('p-nav', message: 'Edit “{name}”', params: ['name' => $menu->name]),
            ];
        }

        if ([] !== $permissions) {
            $event->permissions[] = [
                'heading'     => Craft::t('p-nav', message: 'Parallelogram Nav'),
                'permissions' => $permissions,
            ];
        }
    }
}
