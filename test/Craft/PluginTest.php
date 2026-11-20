<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Craft;

use Craft;
use craft\events\RegisterUrlRulesEvent;
use craft\services\UserPermissions;
use Override;
use parallelogram\craftkit\craft\cp\UiController;
use parallelogram\nav\models\Settings;
use parallelogram\nav\Plugin;
use parallelogram\nav\test\Trait\MakesCpRequestsTrait;
use parallelogram\nav\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;
use yii\base\Event;

/**
 * @internal
 */
#[CoversClass(Plugin::class)]
#[CoversClass(Settings::class)]
#[Group('integration')]
#[Group('craft')]
final class PluginTest extends TestCase
{
    use MakesCpRequestsTrait;
    use UsesCraftAppTrait;

    #[Test]
    public function addsControlPanelRoutes(): void
    {
        $event = new RegisterUrlRulesEvent();
        Plugin::registerCpRoutes($event);

        static::assertSame(
            [
                'p-nav'                                                             => 'p-nav/editor/index',
                'p-nav/editor/<uid:{uid}>'                                          => 'p-nav/editor/edit',
                'p-nav/editor/<uid:{uid}>/<site:{handle}>'                          => 'p-nav/editor/edit',
                'p-nav/history/<uid:{uid}>'                                         => 'p-nav/history/index',
                'p-nav/history/<uid:{uid}>/<site:{handle}>'                         => 'p-nav/history/index',
                'p-nav/history/<uid:{uid}>/<site:{handle}>/version/<versionId:\d+>' => 'p-nav/history/view',
                'p-nav/menus'                                                       => 'p-nav/menus/index',
                'p-nav/menus/new'                                                   => 'p-nav/menus/edit',
                'p-nav/menus/<uid:{uid}>'                                           => 'p-nav/menus/edit',
            ],
            $event->rules,
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function addsCraftPNavToTemplates(): void
    {
        static::assertSame('0', self::view()->renderString("{{ craft.pNav.tree('nope')|length }}"));
    }

    #[Test]
    public function addsTheCpUiKit(): void
    {
        static::assertSame(UiController::class, Plugin::getInstance()?->controllerMap['pk-ui'] ?? null);
    }

    #[Test]
    public function checksTheRelationFieldHandle(): void
    {
        $valid   = new Settings(['activeRelationField' => ' categories ']);
        $invalid = new Settings(['activeRelationField' => 'not a handle']);

        static::assertSame([true, 'categories', false], [
            $valid->validate(),
            $valid->activeRelationField,
            $invalid->validate(),
        ]);
    }

    #[Test]
    public function registersMenuPermissions(): void
    {
        static::assertTrue(Event::hasHandlers(UserPermissions::class, UserPermissions::EVENT_REGISTER_PERMISSIONS));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function showsItsSettings(): void
    {
        $this->setUpCpRequest();

        static::assertStringContainsString(
            'activeRelationField',
            $this->render($this->get('plugins/edit-plugin-settings', ['handle' => 'p-nav'])),
        );
    }

    /**
     * A fresh instance runs init() as Craft would; handlers it registers
     * again are ignored as duplicates.
     *
     * @throws Throwable
     */
    #[Test]
    public function startsUp(): void
    {
        $original = Plugin::getInstance();

        try {
            $fresh = new Plugin('p-nav', Craft::$app);
        } finally {
            Plugin::setInstance($original);
        }

        static::assertInstanceOf(Settings::class, $fresh->getSettings());
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->tearDownCpRequest();
        $this->tearDownCraft();
    }
}
