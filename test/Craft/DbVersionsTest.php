<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Craft;

use craft\elements\User;
use craft\i18n\Formatter;
use DateTime;
use Override;
use parallelogram\nav\craft\DbTrees;
use parallelogram\nav\craft\DbVersions;
use parallelogram\nav\history\Version;
use parallelogram\nav\history\VersionStoreInterface;
use parallelogram\nav\test\TestAsset\Factory\NodeFactory;
use parallelogram\nav\test\Trait\UsesCraftAppTrait;
use parallelogram\nav\tree\Tree;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

use function array_map;
use function count;
use function range;

/**
 * @internal
 */
#[CoversClass(DbVersions::class)]
#[Group('integration')]
#[Group('craft')]
final class DbVersionsTest extends TestCase
{
    use UsesCraftAppTrait;

    private const string MENU = '2b3c4d5e-6f7a-4b8c-9d0e-1f2a3b4c5d6e';

    /**
     * @param list<Version> $versions
     *
     * @return list<string>
     */
    private static function firstUrls(array $versions): array
    {
        return array_map(
            static fn(Version $version): string => $version->tree->nodes[0]->details->link->value ?? '',
            $versions,
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function forgetsAMenusVersionsWithItsTrees(): void
    {
        $versions = new DbVersions();
        $versions->record(self::MENU, siteId: 1, tree: new Tree(), userId: null);

        (new DbTrees())->forget(self::MENU);

        static::assertSame([], $versions->all(self::MENU, siteId: 1));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function keepsOnlyTheNewestVersionsOfEachMenuAndSite(): void
    {
        $versions = new DbVersions();

        foreach (range(1, VersionStoreInterface::KEEP + 2) as $number) {
            $versions->record(
                self::MENU,
                siteId: 1,
                tree: new Tree([NodeFactory::url('a', url: "/{$number}")]),
                userId: null,
            );
        }

        $versions->record(self::MENU, siteId: 2, tree: new Tree(), userId: null);
        $kept = $versions->all(self::MENU, siteId: 1);

        static::assertSame(
            [VersionStoreInterface::KEEP, '/22', '/3', 1],
            [
                count($kept),
                self::firstUrls($kept)[0] ?? null,
                self::firstUrls($kept)[19] ?? null,
                count(
                    $versions->all(self::MENU, siteId: 2),
                ),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function readsOneVersionWithWhoSavedItAndWhen(): void
    {
        $user     = User::find()->admin(true)->one();
        $userId   = $user instanceof User ? (int) $user->id : null;
        $versions = new DbVersions();
        $tree     = new Tree([NodeFactory::url('a', url: '/a')]);
        $versions->record(self::MENU, siteId: 0, tree: $tree, userId: $userId);
        $id      = $versions->all(self::MENU, siteId: 0)[0]->id ?? 0;
        $version = $versions->get($id);

        static::assertEquals(
            [self::MENU, 0, $tree, $userId, true, null],
            [
                $version?->menuUid,
                $version?->siteId,
                $version?->tree,
                $version?->saved->userId,
                $version?->saved->date instanceof DateTime,
                $versions->get($id + 1000),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function savedDateFormatsThroughCraftsTimestampFilter(): void
    {
        $versions = new DbVersions();
        $versions->record(self::MENU, siteId: 0, tree: new Tree([NodeFactory::url('a', url: '/a')]), userId: null);
        $id      = $versions->all(self::MENU, siteId: 0)[0]->id ?? 0;
        $version = $versions->get($id);

        static::assertNotSame(
            '',
            (new Formatter())->asTimestamp($version?->saved->date ?? 0, format: 'short'),
        );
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
