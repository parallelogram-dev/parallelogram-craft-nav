<?php

declare(strict_types=1);

namespace parallelogram\nav\controllers;

use Craft;
use craft\errors\SiteNotFoundException;
use craft\web\Controller;
use JsonException;
use parallelogram\nav\craft\EditableMenus;
use parallelogram\nav\craft\MenuOverviews;
use parallelogram\nav\craft\Permissions;
use parallelogram\nav\craft\Services;
use parallelogram\nav\editor\EditorSite;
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

use function count;
use function is_string;
use function json_decode;

use const JSON_THROW_ON_ERROR;

/**
 * The tree editor: the menus a user may edit, a menu's tree for a site, and
 * saving it. Saving posts the whole tree, which is checked against the menu
 * before anything is stored; problems come back keyed by node ID.
 *
 * A shared menu's tree is the same in every site, but each site can give a
 * node its own title or hide it; the editor sets those for the site it's
 * showing.
 *
 * A save that would leave a menu with items empty is refused unless it says
 * so (`confirmEmpty`), so an editor that failed to load can't wipe a menu.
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
        $menu   = EditableMenus::find($uid);
        $shown  = EditableMenus::site($site);
        $siteId = (int) $shown->id;
        $sites  = Craft::$app->getSites();

        $this->view->registerAssetBundle(EditorAsset::class);
        $summary = MenuOverviews::summary($menu, $siteId, (string) $shown->uid);

        return $this->renderTemplate('p-nav/_editor/edit', [
            'menu'    => $menu,
            'menus'   => Permissions::editable(Craft::$app->getUser()->getIdentity()),
            'site'    => $shown,
            'sites'   => $sites->getEditableSites(),
            'summary' => $summary,
            'author'  => null === $summary->saved ? null : MenuOverviews::author($summary->saved),
            'payload' => Services::editorPayload()->for(
                $menu,
                Services::nav()->tree($menu, $siteId),
                new EditorSite($siteId, (string) $shown->uid, $shown->name, count($sites->getAllSites()) > 1),
            ),
        ]);
    }

    /**
     * The menus the user may edit, each at a glance in the primary site.
     *
     * @throws InvalidTreeException When a stored tree or version can't be read.
     * @throws NotFoundHttpException|SiteNotFoundException When there is no primary site.
     */
    public function actionIndex(): Response
    {
        $site = EditableMenus::site(null);
        $rows = [];

        foreach (Permissions::editable(Craft::$app->getUser()->getIdentity()) as $menu) {
            $summary = MenuOverviews::summary($menu, (int) $site->id, (string) $site->uid);
            $rows[]  = [
                'menu'    => $menu,
                'summary' => $summary,
                'author'  => null === $summary->saved ? null : MenuOverviews::author($summary->saved),
            ];
        }

        return $this->renderTemplate('p-nav/_editor/index', [
            'rows'    => $rows,
            'isAdmin' => Craft::$app->getUser()->getIsAdmin(),
        ]);
    }

    /**
     * @throws BadRequestHttpException When the request doesn't accept JSON or the tree isn't JSON.
     * @throws ForbiddenHttpException When the user can't edit the menu.
     * @throws InvalidTreeException When a stored version can't be read.
     * @throws JsonException Never: trees hold only strings, numbers and nulls.
     * @throws MethodNotAllowedHttpException When the request isn't a POST.
     * @throws NotFoundHttpException When the menu doesn't exist.
     * @throws SiteNotFoundException When no site is posted and there is no primary site.
     */
    public function actionSave(): ?Response
    {
        $this->requirePostRequest();
        $this->requireAcceptsJson();

        $request = $this->request;
        $menu    = EditableMenus::find(Read::string($request->getBodyParam('menuId')));
        $siteId  = Read::int($request->getBodyParam('siteId')) ?? (int) Craft::$app->getSites()->getPrimarySite()->id;
        $check   = TreeCheck::of(self::treeData($request->getBodyParam('tree')), $menu);
        $tree    = $check->tree;

        if (null === $tree) {
            return $this->asFailure(Craft::t('p-nav', message: 'Couldn’t save the menu.'), [
                'errors'     => $check->general(),
                'nodeErrors' => $check->byNode(),
            ]);
        }

        if (
            [] === $tree->nodes
            && ! Read::bool($request->getBodyParam('confirmEmpty'), default: false)
            && [] !== Services::nav()->tree($menu, $siteId)->nodes
        ) {
            return $this->asFailure(
                Craft::t('p-nav', message: 'This would remove every item from the menu.'),
                ['confirmEmpty' => true],
            );
        }

        Services::nav()->save($menu, $siteId, $tree, Services::userId());

        return $this->asSuccess(Craft::t('p-nav', message: 'Menu saved.'), ['tree' => $tree->toArray()]);
    }
}
