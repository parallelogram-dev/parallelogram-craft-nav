<?php

declare(strict_types=1);

namespace parallelogram\nav\controllers;

use Craft;
use craft\helpers\StringHelper;
use craft\web\Controller;
use Exception as PhpException;
use parallelogram\nav\craft\Services;
use parallelogram\nav\menus\Menu;
use parallelogram\nav\menus\MenuRules;
use parallelogram\nav\menus\SiteMode;
use parallelogram\nav\support\Read;
use yii\base\ErrorException;
use yii\base\Exception;
use yii\base\InvalidConfigException;
use yii\base\NotSupportedException;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\MethodNotAllowedHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;
use yii\web\ServerErrorHttpException;

/**
 * Menu definitions: listing them for admins, and editing them where admin
 * changes are allowed. They are saved to project config.
 *
 * @internal
 */
final class MenusController extends Controller
{
    /**
     * @throws BadRequestHttpException When the menu ID is missing.
     * @throws ErrorException|Exception|InvalidConfigException|NotSupportedException|ServerErrorHttpException When project config can't be written.
     * @throws ForbiddenHttpException When the user isn't an admin or admin changes aren't allowed.
     * @throws MethodNotAllowedHttpException When the request isn't a POST.
     */
    public function actionDelete(): ?Response
    {
        $this->requirePostRequest();
        $this->requireAdmin();

        Services::menus()->delete(Read::string($this->request->getRequiredBodyParam('id')));

        return $this->asSuccess('Menu deleted.');
    }

    /**
     * @throws ForbiddenHttpException When the user isn't an admin or admin changes aren't allowed.
     * @throws NotFoundHttpException When the menu doesn't exist.
     * @throws PhpException When a UID for a new menu can't be generated.
     */
    public function actionEdit(?string $uid = null): Response
    {
        $this->requireAdmin();

        $menu = null === $uid ? null : Services::menus()->all()->byUid($uid);

        if (null !== $uid && null === $menu) {
            throw new NotFoundHttpException('Menu not found.');
        }

        return $this->form($menu, $menu->uid ?? StringHelper::UUID());
    }

    /**
     * @throws ForbiddenHttpException When the user isn't an admin.
     */
    public function actionIndex(): Response
    {
        $this->requireAdmin(requireAdminChanges: false);

        return $this->renderTemplate('p-nav/_menus/index', [
            'menus'    => Services::menus()->all()->menus,
            'readOnly' => ! Craft::$app->getConfig()->getGeneral()->allowAdminChanges,
        ]);
    }

    /**
     * @throws BadRequestHttpException When the menu ID is missing.
     * @throws ErrorException|Exception|InvalidConfigException|NotSupportedException|ServerErrorHttpException When project config can't be written.
     * @throws ForbiddenHttpException When the user isn't an admin or admin changes aren't allowed.
     * @throws MethodNotAllowedHttpException When the request isn't a POST.
     */
    public function actionSave(): ?Response
    {
        $this->requirePostRequest();
        $this->requireAdmin();

        $request = $this->request;
        $menu    = new Menu(
            Read::string($request->getRequiredBodyParam('id')),
            Read::string($request->getBodyParam('handle')),
            Read::string($request->getBodyParam('name')),
            MenuRules::from(
                $request->getBodyParam('kinds'),
                $request->getBodyParam('siteMode'),
                $request->getBodyParam('maxDepth'),
            ),
        );
        $errors = $menu->errors();
        $taken  = Services::menus()->all()->byHandle($menu->handle);

        if (null !== $taken && $taken->uid !== $menu->uid) {
            $errors['handle'] = 'Another menu already uses this handle.';
        }

        if ([] !== $errors) {
            $this->setFailFlash('Couldn’t save the menu.');

            return $this->form($menu, $menu->uid, $errors);
        }

        Services::menus()->save($menu);

        return $this->asSuccess('Menu saved.');
    }

    /**
     * @param array<string, string> $errors
     */
    private function form(?Menu $menu, string $uid, array $errors = []): Response
    {
        return $this->renderTemplate('p-nav/_menus/edit', [
            'menu'      => $menu,
            'uid'       => $uid,
            'kinds'     => MenuRules::allKinds(),
            'siteModes' => SiteMode::cases(),
            'errors'    => $errors,
        ]);
    }
}
