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
use parallelogram\nav\craft\MenuTrees;
use parallelogram\nav\craft\NavCache;
use parallelogram\nav\craft\NavService;
use parallelogram\nav\history\Version;
use parallelogram\nav\menus\Menu;
use parallelogram\nav\menus\MenuRules;
use parallelogram\nav\menus\NodeKind;
use parallelogram\nav\menus\SiteMode;
use parallelogram\nav\resolve\ResolvedNode;
use parallelogram\nav\resolve\TreeResolver;
use parallelogram\nav\test\TestAsset\Factory\NodeFactory;
use parallelogram\nav\test\TestAsset\Fake\InMemoryTrees;
use parallelogram\nav\test\TestAsset\Fake\InMemoryVersions;
use parallelogram\nav\test\TestAsset\Fake\StaticAutoChildren;
use parallelogram\nav\test\TestAsset\Fake\StaticElementLookup;
use parallelogram\nav\test\Trait\UsesCraftAppTrait;
use parallelogram\nav\tree\Link;
use parallelogram\nav\tree\Node;
use parallelogram\nav\tree\NodeDetails;
use parallelogram\nav\tree\SiteOverride;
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
#[CoversClass(MenuTrees::class)]
#[Group('integration')]
#[Group('craft')]
final class NavServiceTest extends TestCase
{
    use UsesCraftAppTrait;

    private const string MAIN = '0c1d2e3f-4a5b-4c6d-8e7f-9a0b1c2d3e4f';

    private const string FRENCH = 'site-fr-uid';

    private InMemoryTagCollector $collector;

    private RecordingInvalidator $invalidator;

    private InMemoryTaggedStore $store;

    private InMemoryTrees $trees;

    private InMemoryVersions $versions;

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
     * @param list<Version> $versions
     *
     * @return list<array{int, int|null}>
     */
    private static function summary(array $versions): array
    {
        return array_map(
            /** @return array{int, int|null} */
            static fn(Version $version): array => [$version->id, $version->saved->userId],
            $versions,
        );
    }

    /**
     * @param list<ResolvedNode> $nodes
     *
     * @return list<string>
     */
    private static function titles(array $nodes): array
    {
        return array_map(static fn(ResolvedNode $node): string => $node->title, $nodes);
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
    public function findsOnlyTheMenusOwnVersionsForTheSite(): void
    {
        $service = $this->service();
        $tree    = new Tree([NodeFactory::url('a', url: '/a')]);
        $service->save(self::menu(SiteMode::Independent), siteId: 1, tree: $tree);
        $this->versions->record('another-menu', siteId: 1, tree: $tree, userId: null);

        static::assertSame([true, null, null, null], [
            null !== $service->version(self::menu(SiteMode::Independent), siteId: 1, versionId: 1),
            $service->version(self::menu(SiteMode::Independent), siteId: 2, versionId: 1),
            $service->version(self::menu(SiteMode::Independent), siteId: 1, versionId: 2),
            $service->version(self::menu(SiteMode::Independent), siteId: 1, versionId: 99),
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function keepsAVersionForEachSaveThatChangesTheTree(): void
    {
        $service = $this->service();
        $first   = new Tree([NodeFactory::url('a', url: '/a')]);
        $later   = new Tree([NodeFactory::url('b', url: '/b')]);

        $service->save(self::menu(), siteId: 1, tree: $first, userId: 5);
        $service->save(self::menu(), siteId: 2, tree: $first, userId: 6);
        $service->save(self::menu(), siteId: 1, tree: $later);

        static::assertSame([[2, null], [1, 5]], self::summary($service->versions(self::menu(), siteId: 2)));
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

    /**
     * @throws Throwable
     */
    #[Test]
    public function refusesToRestoreAVersionThatNoLongerFitsTheMenu(): void
    {
        $service = $this->service();
        $deep    = new Tree([NodeFactory::url('a', url: '/a', children: [NodeFactory::heading('b')])]);
        $service->save(self::menu(), siteId: 1, tree: $deep);

        static::assertSame(
            [['“Main” allows 1 level(s); node “b” is on level 2.'], null],
            [
                $service->restore(self::menu(maxDepth: 1), siteId: 1, versionId: 1),
                $service->restore(self::menu(), siteId: 1, versionId: 42),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function refusesTreesThatDontFitTheMenu(): void
    {
        $errors = $this->service()->save(self::menu(maxDepth: 1), siteId: 1, tree: new Tree([NodeFactory::url(
            'a',
            url: '/a',
            children: [NodeFactory::heading('b')],
        )]));

        static::assertSame([['“Main” allows 1 level(s); node “b” is on level 2.'], [], [], []], [
            $errors,
            $this->trees->trees,
            $this->invalidator->calls(),
            $this->versions->versions,
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function resolvesAnIndependentMenusTreeAsStored(): void
    {
        $this->trees->save(self::MAIN, siteId: 2, tree: new Tree([
            new Node('a', NodeKind::Url, new NodeDetails('Projets', new Link('url', '/projets'), sites: [
                self::FRENCH => new SiteOverride(hidden: true),
            ])),
        ]));

        static::assertSame(
            ['Projets'],
            self::titles($this->service()->resolved(
                self::menu(SiteMode::Independent),
                siteId: 2,
            )),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function resolvesASharedMenuAsEachSiteShowsIt(): void
    {
        $service = $this->service();
        $this->trees->save(self::MAIN, TreeStoreInterface::SHARED, new Tree([
            new Node('a', NodeKind::Url, new NodeDetails('Projects', new Link('url', '/projects'), sites: [
                self::FRENCH => new SiteOverride('Projets'),
            ])),
            new Node('b', NodeKind::Url, new NodeDetails('Shop', new Link('url', '/shop'), sites: [
                self::FRENCH => new SiteOverride(hidden: true),
            ])),
        ]));

        static::assertSame([['Projets'], ['Projects', 'Shop'], ['Projects', 'Shop']], [
            self::titles($service->resolved(self::menu(), siteId: 2)),
            self::titles($service->resolved(self::menu(), siteId: 1)),
            self::titles($service->resolved(self::menu(), siteId: 3)),
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function restoresAnEarlierVersionAsANewOne(): void
    {
        $service = $this->service();
        $first   = new Tree([NodeFactory::url('a', url: '/a')]);
        $service->save(self::menu(), siteId: 1, tree: $first);
        $service->save(self::menu(), siteId: 1, tree: new Tree());

        $errors = $service->restore(self::menu(), siteId: 1, versionId: 1, userId: 7);

        static::assertEquals([[], $first, [[3, 7], [2, null], [1, null]]], [
            $errors,
            $service->tree(self::menu(), siteId: 1),
            self::summary($service->versions(self::menu(), siteId: 1)),
        ]);
    }

    /**
     * @throws Throwable
     */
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
    #[Test]
    public function skipsAVersionWhenNothingChanged(): void
    {
        $service = $this->service();
        $tree    = new Tree([NodeFactory::url('a', url: '/a')]);

        $service->save(self::menu(), siteId: 1, tree: $tree);
        $service->save(self::menu(), siteId: 1, tree: $tree);

        static::assertSame([[1, null]], self::summary($service->versions(self::menu(), siteId: 1)));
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
        $this->versions    = new InMemoryVersions();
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
            new MenuTrees($this->trees, $this->versions, [1 => 'site-en-uid', 2 => self::FRENCH]),
            new TreeResolver(new StaticElementLookup(), new StaticAutoChildren()),
            new NavCache(new TaggedCache($this->store, $this->collector), $this->collector),
            $this->invalidator,
        );
    }
}
