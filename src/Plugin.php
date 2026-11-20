<?php

declare(strict_types=1);

namespace parallelogram\nav;

use Craft;
use craft\base\Model;
use craft\base\Plugin as BasePlugin;
use craft\events\RegisterUrlRulesEvent;
use craft\services\UserPermissions;
use craft\web\UrlManager;
use craft\web\View;
use Override;
use parallelogram\craftkit\craft\cp\CpUi;
use parallelogram\craftkit\craft\CraftVariables;
use parallelogram\nav\craft\Permissions;
use parallelogram\nav\craft\Services;
use parallelogram\nav\events\ModifyActiveEvent;
use parallelogram\nav\models\Settings;
use parallelogram\nav\twig\NavVariable;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;
use yii\base\Event;
use yii\base\Exception;

use function assert;

/**
 * Parallelogram Nav: menus defined in project config, with trees editors
 * manage per site, active states per page and tagged caching.
 *
 * @api
 *
 * @method Settings getSettings()
 */
final class Plugin extends BasePlugin
{
    /**
     * Fired with a {@see ModifyActiveEvent} for each node shown on a page,
     * so a module can change whether it's active.
     */
    public const string EVENT_MODIFY_ACTIVE = 'modifyActive';

    public bool $hasCpSection = true;

    public bool $hasCpSettings = true;

    public string $schemaVersion = '0.1.0';

    public static function registerCpRoutes(RegisterUrlRulesEvent $event): void
    {
        $event->rules['p-nav']                                                             = 'p-nav/editor/index';
        $event->rules['p-nav/editor/<uid:{uid}>']                                          = 'p-nav/editor/edit';
        $event->rules['p-nav/editor/<uid:{uid}>/<site:{handle}>']                          = 'p-nav/editor/edit';
        $event->rules['p-nav/history/<uid:{uid}>']                                         = 'p-nav/history/index';
        $event->rules['p-nav/history/<uid:{uid}>/<site:{handle}>']                         = 'p-nav/history/index';
        $event->rules['p-nav/history/<uid:{uid}>/<site:{handle}>/version/<versionId:\d+>'] = 'p-nav/history/view';
        $event->rules['p-nav/menus']                                                       = 'p-nav/menus/index';
        $event->rules['p-nav/menus/new']                                                   = 'p-nav/menus/edit';
        $event->rules['p-nav/menus/<uid:{uid}>']                                           = 'p-nav/menus/edit';
    }

    #[Override]
    public function init(): void
    {
        parent::init();

        Services::menus()->register();
        Event::on(UrlManager::class, UrlManager::EVENT_REGISTER_CP_URL_RULES, [self::class, 'registerCpRoutes']);
        Event::on(
            UserPermissions::class,
            UserPermissions::EVENT_REGISTER_PERMISSIONS,
            [Permissions::class, 'register'],
        );
        CraftVariables::add('pNav', fn(): NavVariable => new NavVariable(Services::navigation($this->getSettings())));
        CpUi::register($this);
    }

    #[Override]
    protected function createSettingsModel(): ?Model
    {
        return new Settings();
    }

    /**
     * @throws Exception|LoaderError|RuntimeError|SyntaxError When the settings template can't be rendered.
     */
    #[Override]
    protected function settingsHtml(): ?string
    {
        $view = Craft::$app->getView();
        assert($view instanceof View, description: "Craft's view is always its web view.");

        return $view->renderTemplate('p-nav/_settings', ['settings' => $this->getSettings()]);
    }
}
