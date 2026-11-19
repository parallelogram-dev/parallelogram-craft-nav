<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Craft;

use craft\helpers\Db;
use Override;
use parallelogram\nav\craft\DbTrees;
use parallelogram\nav\test\TestAsset\Factory\NodeFactory;
use parallelogram\nav\test\Trait\UsesCraftAppTrait;
use parallelogram\nav\tree\InvalidTreeException;
use parallelogram\nav\tree\Tree;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * @internal
 */
#[CoversClass(DbTrees::class)]
#[Group('integration')]
#[Group('craft')]
final class DbTreesTest extends TestCase
{
    use UsesCraftAppTrait;

    private const string MENU = '1a2b3c4d-5e6f-4a7b-8c9d-0e1f2a3b4c5d';

    /**
     * @throws Throwable
     */
    #[Test]
    public function forgetsEveryTreeOfAMenu(): void
    {
        $trees = new DbTrees();
        $trees->save(self::MENU, siteId: 0, tree: new Tree());
        $trees->save(self::MENU, siteId: 1, tree: new Tree());

        $trees->forget(self::MENU);

        static::assertSame([null, null], [$trees->get(self::MENU, siteId: 0), $trees->get(self::MENU, siteId: 1)]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function keepsOneTreePerMenuAndSite(): void
    {
        $trees = new DbTrees();
        $first = new Tree([NodeFactory::url('a', url: '/a')]);
        $later = new Tree([NodeFactory::url('b', url: '/b')]);

        $trees->save(self::MENU, siteId: 1, tree: $first);
        $trees->save(self::MENU, siteId: 1, tree: $later);
        $trees->save(self::MENU, siteId: 2, tree: $first);

        static::assertEquals([$later, $first, null], [
            $trees->get(self::MENU, siteId: 1),
            $trees->get(self::MENU, siteId: 2),
            $trees->get(self::MENU, siteId: 3),
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function refusesAStoredTreeItCantRead(): void
    {
        Db::insert(DbTrees::TABLE, ['menuUid' => self::MENU, 'siteId' => 1, 'tree' => '{']);

        $this->expectException(InvalidTreeException::class);

        (new DbTrees())->get(self::MENU, siteId: 1);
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
        $this->tearDownCraft();
    }
}
