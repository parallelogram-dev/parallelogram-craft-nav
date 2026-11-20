<?php

declare(strict_types=1);

namespace parallelogram\nav\craft;

use Craft;
use parallelogram\nav\editor\MenuSummary;
use parallelogram\nav\editor\TreeElements;
use parallelogram\nav\history\Saved;
use parallelogram\nav\menus\Menu;
use parallelogram\nav\tree\InvalidTreeException;

/**
 * Menus at a glance in a site, for the menus list and the editor's heading,
 * and the names of the people who saved them.
 *
 * @internal
 */
final class MenuOverviews
{
    /**
     * Who saved a version: their name, "Imported" when no one was signed in
     * (an import or another command-line save, or a user removed for good),
     * or "A deleted user" when the user is in the trash.
     */
    public static function author(?Saved $saved): string
    {
        $userId = $saved?->userId;

        if (null === $userId) {
            return Craft::t('p-nav', message: 'Imported');
        }

        return (
            Craft::$app->getUsers()->getUserById($userId)?->getName()
                ?? Craft::t('p-nav', message: 'A deleted user')
        );
    }

    /**
     * @throws InvalidTreeException When the stored tree or a version can't be read.
     */
    public static function summary(Menu $menu, int $siteId, string $siteUid): MenuSummary
    {
        $nav      = Services::nav();
        $tree     = $nav->tree($menu, $siteId);
        $elements = TreeElements::of($tree, $siteId, new CraftElementStatuses(Craft::$app->getElements()));
        $latest   = $nav->versions($menu, $siteId)[0] ?? null;

        return MenuSummary::of($tree, $menu->rules->isShared() ? $siteUid : '', $elements, $latest?->saved);
    }
}
