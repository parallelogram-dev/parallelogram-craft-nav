<?php

declare(strict_types=1);

namespace parallelogram\nav\controllers;

use Craft;
use craft\errors\SiteNotFoundException;
use craft\helpers\UrlHelper;
use craft\web\Controller;
use JsonException;
use parallelogram\nav\craft\EditableMenus;
use parallelogram\nav\craft\Services;
use parallelogram\nav\editor\EditorSite;
use parallelogram\nav\history\Version;
use parallelogram\nav\support\Read;
use parallelogram\nav\tree\InvalidTreeException;
use parallelogram\nav\tree\SiteView;
use parallelogram\nav\web\assets\editor\EditorAsset;
use yii\base\InvalidConfigException;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\MethodNotAllowedHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

use function implode;

/**
 * A menu's saved versions for a site: the list, a read-only preview of one,
 * and restoring one, which saves it as the menu's tree again (and so as a
 * new version). Every action needs the menu's edit permission.
 *
 * @internal
 */
final class HistoryController extends Controller
{
    /**
     * Who saved a version, for the list.
     */
    private static function author(Version $version): string
    {
        $userId = $version->saved->userId;
        $user   = null === $userId ? null : Craft::$app->getUsers()->getUserById($userId);

        return null === $user
            ? Craft::t('p-nav', message: 'Command line or a deleted user')
            : $user->getName();
    }

    /**
     * @throws ForbiddenHttpException When the user can't edit the menu.
     * @throws InvalidConfigException|InvalidTreeException When a stored version or the styles can't be loaded.
     * @throws NotFoundHttpException When the menu or the site doesn't exist.
     * @throws SiteNotFoundException When there is no primary site.
     */
    public function actionIndex(string $uid, ?string $site = null): Response
    {
        $menu  = EditableMenus::find($uid);
        $shown = EditableMenus::site($site);
        $rows  = [];

        $this->view->registerAssetBundle(EditorAsset::class);

        foreach (Services::nav()->versions($menu, (int) $shown->id) as $version) {
            $rows[] = [
                'id'     => $version->id,
                'date'   => $version->saved->date,
                'author' => self::author($version),
                'count'  => SiteView::count($version->tree),
            ];
        }

        return $this->renderTemplate('p-nav/_history/index', [
            'menu'  => $menu,
            'site'  => $shown,
            'sites' => $menu->rules->isShared() ? [] : Craft::$app->getSites()->getEditableSites(),
            'rows'  => $rows,
        ]);
    }

    /**
     * @throws BadRequestHttpException When the version ID is missing.
     * @throws ForbiddenHttpException When the user can't edit the menu.
     * @throws InvalidTreeException When a stored version can't be read.
     * @throws JsonException Never: trees hold only strings, numbers and nulls.
     * @throws MethodNotAllowedHttpException When the request isn't a POST.
     * @throws NotFoundHttpException When the menu, the site or the version doesn't exist.
     * @throws SiteNotFoundException When there is no primary site.
     */
    public function actionRestore(): Response
    {
        $this->requirePostRequest();

        $request   = $this->request;
        $handle    = Read::string($request->getBodyParam('site'));
        $menu      = EditableMenus::find(Read::string($request->getBodyParam('menuId')));
        $shown     = EditableMenus::site('' === $handle ? null : $handle);
        $versionId = Read::int($request->getBodyParam('versionId')) ?? throw new BadRequestHttpException(
            'No version given.',
        );
        $errors = Services::nav()->restore($menu, (int) $shown->id, $versionId, Services::userId())
            ?? throw new NotFoundHttpException('Version not found.');

        if ([] !== $errors) {
            $this->setFailFlash(Craft::t('p-nav', message: 'Couldn’t restore the version: {errors}', params: [
                'errors' => implode(' ', $errors),
            ]));

            return $this->redirect(UrlHelper::cpUrl("p-nav/history/{$menu->uid}/{$shown->handle}"));
        }

        $this->setSuccessFlash(Craft::t('p-nav', message: 'Version restored.'));

        return $this->redirect(UrlHelper::cpUrl("p-nav/editor/{$menu->uid}/{$shown->handle}"));
    }

    /**
     * @throws ForbiddenHttpException When the user can't edit the menu.
     * @throws InvalidConfigException|InvalidTreeException When a stored version can't be read.
     * @throws NotFoundHttpException When the menu, the site or the version doesn't exist.
     * @throws SiteNotFoundException When there is no primary site.
     */
    public function actionView(string $uid, int $versionId, ?string $site = null): Response
    {
        $menu    = EditableMenus::find($uid);
        $shown   = EditableMenus::site($site);
        $version = Services::nav()->version($menu, (int) $shown->id, $versionId)
            ?? throw new NotFoundHttpException('Version not found.');

        $this->view->registerAssetBundle(EditorAsset::class);

        return $this->renderTemplate('p-nav/_history/view', [
            'menu'    => $menu,
            'site'    => $shown,
            'version' => $version,
            'author'  => self::author($version),
            'payload' => Services::editorPayload()->for(
                $menu,
                $version->tree,
                new EditorSite((int) $shown->id, (string) $shown->uid, $shown->name, overrides: true),
            ),
        ]);
    }
}
