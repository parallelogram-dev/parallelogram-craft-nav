<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Craft;

use Craft;
use Override;
use parallelogram\craftkit\cache\TaggedCache;
use parallelogram\craftkit\testing\InMemoryTagCollector;
use parallelogram\craftkit\testing\InMemoryTaggedStore;
use parallelogram\craftkit\testing\RecordingInvalidator;
use parallelogram\nav\craft\MenuConfig;
use parallelogram\nav\craft\NavCache;
use parallelogram\nav\craft\NavService;
use parallelogram\nav\menus\Menu;
use parallelogram\nav\menus\MenuRules;
use parallelogram\nav\menus\NodeKind;
use parallelogram\nav\menus\SiteMode;
use parallelogram\nav\resolve\TreeResolver;
use parallelogram\nav\test\TestAsset\Factory\NodeFactory;
use parallelogram\nav\test\TestAsset\Fake\InMemoryTrees;
use parallelogram\nav\test\TestAsset\Fake\StaticAutoChildren;
use parallelogram\nav\test\TestAsset\Fake\StaticElementLookup;
use parallelogram\nav\test\Trait\UsesCraftAppTrait;
use parallelogram\nav\tree\Tree;
use parallelogram\nav\tree\TreeStoreInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

use function array_map;

/**
 * @internal
 */
#[CoversClass(NavService::class)]
#[CoversClass(NavCache::class)]
#[Group('integration')]
#[Group('craft')]
final class NavServiceTest extends TestCase
{
    use UsesCraftAppTrait;

    private const string MAIN = '0c1d2e3f-4a5b-4c6d-8e7f-9a0b1c2d3e4f';

    private InMemoryTagCollector $collector;

    private RecordingInvalidator $invalidator;

    private InMemoryTaggedStore $store;

    private InMemoryTrees $trees;

    private static function menu(SiteMode $mode = SiteMode::Shared, ?int $maxDepth = null): Menu
    {
        return new Menu(
            self::MAIN,
            'main',
            'Main',
            new MenuRules([NodeKind::Url, NodeKind::Heading], $mode, $maxDepth),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function cachesResolvedTreesUnderTheMenusTag(): void
    {
        $service = $this->service();
        $this->trees->save(self::MAIN, TreeStoreInterface::SHARED, new Tree([NodeFactory::url('a', url: '/a')]));

        $first = $service->resolved(self::menu(), siteId: 1);
        $this->trees->save(self::MAIN, TreeStoreInterface::SHARED, new Tree());
        $second = $service->resolved(self::menu(), siteId: 1);

        static::assertEquals([$first, ['p::nav:main']], [
            $second,
            $this->store->get('p-nav:' . self::MAIN . ':1')?->tags,
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function listsMenusFromProjectConfig(): void
    {
        $service = $this->service();
        (new MenuConfig(Craft::$app->getProjectConfig(), $this->invalidator, $this->trees))->save(self::menu());

        static::assertSame(
            ['main'],
            array_map(static fn(Menu $menu): string => $menu->handle, $service->menus()->menus),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function readsAnEmptyTreeForASiteWithoutOne(): void
    {
        static::assertEquals(new Tree(), $this->service()->tree(self::menu(SiteMode::Independent), siteId: 2));
    }

    #[Test]
    public function refusesTreesThatDontFitTheMenu(): void
    {
        $errors = $this->service()->save(self::menu(maxDepth: 1), siteId: 1, tree: new Tree([NodeFactory::url(
            'a',
            url: '/a',
            children: [NodeFactory::heading('b')],
        )]));

        static::assertSame([['“Main” allows 1 level(s); node “b” is on level 2.'], [], []], [
            $errors,
            $this->trees->trees,
            $this->invalidator->calls(),
        ]);
    }

    #[Test]
    public function savesSharedAndPerSiteTreesAndPurgesTheMenu(): void
    {
        $service = $this->service();
        $tree    = new Tree([NodeFactory::url('a', url: '/a')]);

        $service->save(self::menu(), siteId: 2, tree: $tree);
        $service->save(self::menu(SiteMode::Independent), siteId: 2, tree: $tree);

        static::assertEquals(
            [[self::MAIN => [0 => $tree, 2 => $tree]], [['p::nav:main'], ['p::nav:main']]],
            [$this->trees->trees, $this->invalidator->calls()],
        );
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
        $this->collector   = new InMemoryTagCollector();
        $this->invalidator = new RecordingInvalidator();
        $this->store       = new InMemoryTaggedStore();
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

    private function service(): NavService
    {
        return new NavService(
            new MenuConfig(Craft::$app->getProjectConfig(), $this->invalidator, $this->trees),
            $this->trees,
            new TreeResolver(new StaticElementLookup(), new StaticAutoChildren()),
            new NavCache(new TaggedCache($this->store, $this->collector), $this->collector),
            $this->invalidator,
        );
    }
}
