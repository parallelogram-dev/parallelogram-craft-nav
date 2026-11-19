<?php

declare(strict_types=1);

namespace parallelogram\nav\craft;

use Craft;
use craft\errors\SiteNotFoundException;
use craft\models\Site;
use parallelogram\nav\menus\Menu;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;

/**
 * Finds the menu a control panel request is about, refusing users without
 * its edit permission, and the site it's shown in. Editing a tree, its
 * history and restoring a version all need the same permission.
 *
 * @internal
 */
final class EditableMenus
{
    /**
     * @throws ForbiddenHttpException When the user can't edit the menu.
     * @throws NotFoundHttpException When the menu doesn't exist.
     */
    public static function find(string $uid): Menu
    {
        $menu = Services::menus()->all()->byUid($uid) ?? throw new NotFoundHttpException('Menu not found.');

        if (! Permissions::canEdit(Craft::$app->getUser()->getIdentity(), $menu)) {
            throw new ForbiddenHttpException('You can’t edit this menu.');
        }

        return $menu;
    }

    /**
     * The site with the handle, or the primary site when there's none.
     *
     * @throws NotFoundHttpException When there's no such site.
     * @throws SiteNotFoundException When there is no primary site.
     */
    public static function site(?string $handle): Site
    {
        $sites = Craft::$app->getSites();

        return (
            (null === $handle ? $sites->getPrimarySite() : $sites->getSiteByHandle($handle))
                ?? throw new NotFoundHttpException('Site not found.')
        );
    }
}
