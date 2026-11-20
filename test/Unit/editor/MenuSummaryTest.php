<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Unit\editor;

use DateTimeImmutable;
use parallelogram\nav\editor\MenuSummary;
use parallelogram\nav\editor\TreeElements;
use parallelogram\nav\history\Saved;
use parallelogram\nav\menus\NodeKind;
use parallelogram\nav\test\TestAsset\Factory\NodeFactory;
use parallelogram\nav\tree\AutoChildren;
use parallelogram\nav\tree\ElementRef;
use parallelogram\nav\tree\Link;
use parallelogram\nav\tree\Node;
use parallelogram\nav\tree\NodeDetails;
use parallelogram\nav\tree\SiteOverride;
use parallelogram\nav\tree\Tree;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(MenuSummary::class)]
#[UsesClass(AutoChildren::class)]
#[UsesClass(ElementRef::class)]
#[UsesClass(Link::class)]
#[UsesClass(Node::class)]
#[UsesClass(NodeDetails::class)]
#[UsesClass(Saved::class)]
#[UsesClass(SiteOverride::class)]
#[UsesClass(Tree::class)]
#[UsesClass(TreeElements::class)]
#[Group('unit')]
final class MenuSummaryTest extends TestCase
{
    private static function tree(): Tree
    {
        return new Tree([
            new Node(
                'a',
                NodeKind::Url,
                new NodeDetails(
                    link: new Link('url', '/a'),
                    sites: ['site-a' => new SiteOverride(hidden: true), 'site-b' => new SiteOverride('B')],
                ),
                [NodeFactory::entry('b', entryId: 4)],
            ),
            NodeFactory::entry('c', entryId: 5, children: [NodeFactory::heading('d')]),
        ]);
    }

    #[Test]
    public function countsItemsAtEveryLevelHiddenOnesAndBrokenLinks(): void
    {
        $saved    = new Saved(7, new DateTimeImmutable('2026-11-20 10:00'));
        $elements = new TreeElements(['b' => 'entry:4', 'c' => 'entry:5'], statuses: ['entry:5' => 'missing']);

        static::assertEquals(
            new MenuSummary(
                total: 4,
                hidden: 1,
                dead: 1,
                saved: $saved,
            ),
            MenuSummary::of(self::tree(), siteUid: 'site-a', elements: $elements, saved: $saved),
        );
    }

    #[Test]
    public function countsNothingHiddenWithoutASite(): void
    {
        static::assertEquals(
            new MenuSummary(total: 4),
            MenuSummary::of(self::tree(), siteUid: '', elements: new TreeElements(), saved: null),
        );
    }

    #[Test]
    public function summarisesAnEmptyMenu(): void
    {
        static::assertEquals(
            new MenuSummary(),
            MenuSummary::of(new Tree(), siteUid: 'site-a', elements: new TreeElements(), saved: null),
        );
    }
}
