<?php

declare(strict_types=1);

namespace parallelogram\nav\menus;

use Closure;

/**
 * Who may edit a menu's tree: users granted the menu's own
 * `p-nav:edit:{uid}` permission, which admins always have. Defining menus
 * stays with admins.
 *
 * @api
 */
final class MenuPermissions
{
    public const string PREFIX = 'p-nav:edit:';

    /**
     * The menus a user may edit, in their usual order.
     *
     * @param Closure(string): bool $can Whether the user has a permission (true for admins, as Craft answers).
     *
     * @return list<Menu>
     */
    public static function editable(Menus $menus, Closure $can): array
    {
        $editable = [];

        foreach ($menus->menus as $menu) {
            if (! $can(self::name($menu))) {
                continue;
            }

            $editable[] = $menu;
        }

        return $editable;
    }

    public static function name(Menu $menu): string
    {
        return self::PREFIX . $menu->uid;
    }
}
