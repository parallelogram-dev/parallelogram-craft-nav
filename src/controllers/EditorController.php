<?php

declare(strict_types=1);

namespace parallelogram\nav\controllers;

use Craft;
use craft\errors\SiteNotFoundException;
use craft\web\Controller;
use JsonException;
use parallelogram\nav\craft\Permissions;
use parallelogram\nav\craft\Services;
use parallelogram\nav\menus\Menu;
use parallelogram\nav\support\Read;
use parallelogram\nav\tree\InvalidTreeException;
use parallelogram\nav\tree\TreeCheck;
use parallelogram\nav\web\assets\editor\EditorAsset;
use yii\base\InvalidConfigException;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\MethodNotAllowedHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

use function is_string;
use function json_decode;

use const JSON_THROW_ON_ERROR;

/**
 * The tree editor: the menus a user may edit, a menu's tree for a site, and
 * saving it. Saving posts the whole tree, which is checked against the menu
 * before anything is stored; problems come back keyed by node ID.
 *
 * @internal
 */
final class EditorController extends Controller
{
    /**
     * @throws BadRequestHttpException When the posted tree isn't JSON.
     */
    private static function treeData(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        try {
            return json_decode($value, associative: true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new BadRequestHttpException('The tree isn’t valid JSON.', previous: $exception);
        }
    }

    /**
     * @throws ForbiddenHttpException When the user can't edit the menu.
     * @throws InvalidConfigException|InvalidTreeException When the stored tree or the editor's assets can't be loaded.
     * @throws NotFoundHttpException When the menu or the site doesn't exist.
     * @throws SiteNotFoundException When there is no primary site.
     */
    public function actionEdit(string $uid, ?string $site = null): Response
    {
        $menu  = $this->editableMenu($uid);
        $sites = Craft::$app->getSites();
        $shown = null === $site ? $sites->getPrimarySite() : $sites->getSiteByHandle($site);

        if (null === $shown) {
            throw new NotFoundHttpException('Site not found.');
        }

        $siteId = (int) $shown->id;
        $this->view->registerAssetBundle(EditorAsset::class);

        return $this->renderTemplate('p-nav/_editor/edit', [
            'menu'    => $menu,
            'site'    => $shown,
            'sites'   => $menu->rules->isShared() ? [] : $sites->getEditableSites(),
            'payload' => Services::editorPayload()->for($menu, Services::nav()->tree($menu, $siteId), $siteId),
        ]);
    }

    public function actionIndex(): Response
    {
        return $this->renderTemplate('p-nav/_editor/index', [
            'menus'   => Permissions::editable(Craft::$app->getUser()->getIdentity()),
            'isAdmin' => Craft::$app->getUser()->getIsAdmin(),
        ]);
    }

    /**
     * @throws BadRequestHttpException When the request doesn't accept JSON or the tree isn't JSON.
     * @throws ForbiddenHttpException When the user can't edit the menu.
     * @throws MethodNotAllowedHttpException When the request isn't a POST.
     * @throws NotFoundHttpException When the menu doesn't exist.
     * @throws SiteNotFoundException When no site is posted and there is no primary site.
     */
    public function actionSave(): ?Response
    {
        $this->requirePostRequest();
        $this->requireAcceptsJson();

        $request = $this->request;
        $menu    = $this->editableMenu(Read::string($request->getBodyParam('menuId')));
        $siteId  = Read::int($request->getBodyParam('siteId')) ?? (int) Craft::$app->getSites()->getPrimarySite()->id;
        $check   = TreeCheck::of(self::treeData($request->getBodyParam('tree')), $menu);
        $tree    = $check->tree;

        if (null === $tree) {
            return $this->asFailure(Craft::t('p-nav', message: 'Couldn’t save the menu.'), [
                'errors'     => $check->general(),
                'nodeErrors' => $check->byNode(),
            ]);
        }

        Services::nav()->save($menu, $siteId, $tree);

        return $this->asSuccess(Craft::t('p-nav', message: 'Menu saved.'), ['tree' => $tree->toArray()]);
    }

    /**
     * @throws ForbiddenHttpException When the user can't edit the menu.
     * @throws NotFoundHttpException When the menu doesn't exist.
     */
    private function editableMenu(string $uid): Menu
    {
        $menu = Services::menus()->all()->byUid($uid) ?? throw new NotFoundHttpException('Menu not found.');

        if (! Permissions::canEdit(Craft::$app->getUser()->getIdentity(), $menu)) {
            throw new ForbiddenHttpException('You can’t edit this menu.');
        }

        return $menu;
    }
}
