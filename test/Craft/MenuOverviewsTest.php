<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Craft;

use Craft;
use craft\elements\User;
use DateTimeImmutable;
use parallelogram\nav\craft\MenuOverviews;
use parallelogram\nav\craft\Services;
use parallelogram\nav\editor\MenuSummary;
use parallelogram\nav\history\Saved;
use parallelogram\nav\menus\Menu;
use parallelogram\nav\menus\MenuRules;
use parallelogram\nav\menus\NodeKind;
use parallelogram\nav\menus\SiteMode;
use parallelogram\nav\test\TestAsset\Factory\NodeFactory;
use parallelogram\nav\test\Trait\UsesCraftAppTrait;
use parallelogram\nav\tree\Tree;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * Menus at a glance for the menus list and the editor's heading, against the
 * sandbox's Pages entries.
 *
 * @internal
 */
#[CoversClass(MenuOverviews::class)]
#[Group('integration')]
#[Group('craft')]
final class MenuOverviewsTest extends TestCase
{
    use UsesCraftAppTrait;

    private const string MAIN = '6b7c8d9e-0f1a-4b2c-9d3e-4f5a6b7c8d9e';

    #[Test]
    public function namesWhoSavedAVersion(): void
    {
        $user   = User::find()->admin()->one();
        $userId = $user instanceof User ? (int) $user->id : 0;
        $name   = $user instanceof User ? $user->getName() : '';

        static::assertSame(
            [$name, 'A deleted user', 'Imported', 'Imported'],
            [
                MenuOverviews::author(new Saved($userId, new DateTimeImmutable())),
                MenuOverviews::author(new Saved(999_999_999, new DateTimeImmutable())),
                MenuOverviews::author(new Saved(null, new DateTimeImmutable())),
                MenuOverviews::author(null),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function summarisesAnIndependentMenuWithoutHiddenItems(): void
    {
        $menu = new Menu(self::MAIN, 'overview', 'Overview', new MenuRules([NodeKind::Url], SiteMode::Independent));
        Services::menus()->save($menu);

        static::assertEquals(new MenuSummary(), MenuOverviews::summary($menu, siteId: 1, siteUid: 'any'));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function summarisesASharedMenuWithItsHiddenItemsAndBrokenLinks(): void
    {
        $menu = new Menu(
            self::MAIN,
            'overview',
            'Overview',
            new MenuRules([NodeKind::Element, NodeKind::Url], SiteMode::Shared),
        );
        Services::menus()->save($menu);
        $draft   = (int) $this->makePage('Draft', enabled: false)->id;
        $siteUid = (string) Craft::$app->getSites()->getPrimarySite()->uid;
        $hidden =
            ['sites' => [$siteUid => ['title' => '', 'hidden' => true]]] + NodeFactory::url('a', url: '/a')->toArray();
        Services::nav()->save(
            $menu,
            siteId: 1,
            tree: Tree::fromArray([$hidden, NodeFactory::entry('b', entryId: $draft)->toArray()]),
            userId: null,
        );

        $summary = MenuOverviews::summary($menu, siteId: 1, siteUid: $siteUid);

        static::assertSame(
            [2, 1, 1, null],
            [$summary->total, $summary->hidden, $summary->dead, $summary->saved?->userId],
        );
    }
}
