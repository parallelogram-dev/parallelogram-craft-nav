<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Craft;

use Craft;
use craft\events\ConfigEvent;
use craft\services\ProjectConfig;
use Override;
use parallelogram\craftkit\testing\RecordingInvalidator;
use parallelogram\nav\craft\MenuConfig;
use parallelogram\nav\menus\Menu;
use parallelogram\nav\menus\MenuRules;
use parallelogram\nav\menus\NodeKind;
use parallelogram\nav\test\TestAsset\Fake\InMemoryTrees;
use parallelogram\nav\test\TestAsset\Fake\RecordingProjectConfig;
use parallelogram\nav\test\Trait\UsesCraftAppTrait;
use parallelogram\nav\tree\Tree;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

use function array_keys;
use function array_map;

/**
 * @internal
 */
#[CoversClass(MenuConfig::class)]
#[Group('integration')]
#[Group('craft')]
final class MenuConfigTest extends TestCase
{
    use UsesCraftAppTrait;

    private RecordingInvalidator $invalidator;

    private InMemoryTrees $trees;

    /**
     * @param array<string, mixed>|null $old
     * @param array<string, mixed>|null $new
     */
    private static function event(?array $old, ?array $new, string $uid = 'u1'): ConfigEvent
    {
        return new ConfigEvent(['tokenMatches' => [$uid], 'oldValue' => $old, 'newValue' => $new]);
    }

    #[Test]
    public function forgetsTheTreesOfARemovedMenu(): void
    {
        $this->trees->save('u1', siteId: 0, tree: new Tree());
        $this->trees->save('u2', siteId: 0, tree: new Tree());

        $this->config()->handleChange(self::event(['handle' => 'main'], new: null));

        static::assertSame(['u2'], array_keys($this->trees->trees));
    }

    #[Test]
    public function purgesAMenuUnderItsOldAndNewHandles(): void
    {
        $config = $this->config();

        $config->handleChange(self::event(null, ['handle' => 'main']));
        $config->handleChange(self::event(['handle' => 'main'], ['handle' => 'primary']));
        $config->handleChange(self::event(['handle' => 'main'], ['handle' => 'main', 'name' => 'Renamed']));
        $config->handleChange(self::event(null, ['name' => 'No handle']));

        static::assertSame(
            [['p::nav:main'], ['p::nav:main', 'p::nav:primary'], ['p::nav:main'], []],
            $this->invalidator->calls(),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function savesListsAndDeletesMenusInProjectConfig(): void
    {
        $config = $this->config();
        $menu   = new Menu('7b0e2f4a-1c3d-4e5f-8a9b-0c1d2e3f4a5b', 'main', 'Main', new MenuRules([NodeKind::Url]));

        $config->save($menu);
        $saved = $config->all()->byHandle('main');
        $config->delete($menu->uid);

        static::assertEquals([$menu, null], [$saved, $config->all()->byHandle('main')]);
    }

    #[Test]
    public function watchesAddedChangedAndRemovedMenus(): void
    {
        $projectConfig = new RecordingProjectConfig();
        $config        = $this->config($projectConfig);

        $config->register();

        foreach ($projectConfig->handlers as [, , $handler]) {
            $handler(self::event(null, ['handle' => 'footer']));
        }

        static::assertSame(
            [
                [
                    ['add',    'pNav.menus.{uid}'],
                    ['update', 'pNav.menus.{uid}'],
                    ['remove', 'pNav.menus.{uid}'],
                ],
                [['p::nav:footer'], ['p::nav:footer'], ['p::nav:footer']],
            ],
            [
                array_map(
                    /**
                     * @param array{string, string, callable} $handler
                     *
                     * @return array{string, string}
                     */
                    static fn(array $handler): array => [$handler[0], $handler[1]],
                    $projectConfig->handlers,
                ),
                $this->invalidator->calls(),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
        $this->invalidator = new RecordingInvalidator();
        $this->trees       = new InMemoryTrees();
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->tearDownCraft();
    }

    private function config(?ProjectConfig $projectConfig = null): MenuConfig
    {
        return new MenuConfig($projectConfig ?? Craft::$app->getProjectConfig(), $this->invalidator, $this->trees);
    }
}
