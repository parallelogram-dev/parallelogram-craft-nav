<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Unit\editor;

use parallelogram\nav\editor\TreeElements;
use parallelogram\nav\menus\NodeKind;
use parallelogram\nav\resolve\ElementFacts;
use parallelogram\nav\resolve\ElementStatus;
use parallelogram\nav\resolve\LinkStatus;
use parallelogram\nav\test\TestAsset\Factory\NodeFactory;
use parallelogram\nav\test\TestAsset\Fake\StaticElementStatuses;
use parallelogram\nav\tree\AutoChildren;
use parallelogram\nav\tree\ElementRef;
use parallelogram\nav\tree\Link;
use parallelogram\nav\tree\Node;
use parallelogram\nav\tree\NodeDetails;
use parallelogram\nav\tree\Tree;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(TreeElements::class)]
#[CoversClass(ElementFacts::class)]
#[UsesClass(AutoChildren::class)]
#[UsesClass(ElementRef::class)]
#[UsesClass(ElementStatus::class)]
#[UsesClass(Link::class)]
#[UsesClass(LinkStatus::class)]
#[UsesClass(Node::class)]
#[UsesClass(NodeDetails::class)]
#[UsesClass(NodeKind::class)]
#[UsesClass(Tree::class)]
#[Group('unit')]
final class TreeElementsTest extends TestCase
{
    #[Test]
    public function asksForNothingWhenTheTreeNamesNoElements(): void
    {
        $lookup = new StaticElementStatuses();

        $elements = TreeElements::of(new Tree([NodeFactory::url('a', url: '/a')]), siteId: 1, lookup: $lookup);

        static::assertEquals([new TreeElements(), 0], [$elements, $lookup->calls]);
    }

    #[Test]
    public function flagsElementsThatWontShowWithTheMissingOnesIncluded(): void
    {
        $lookup = new StaticElementStatuses([
            'entry:4' => new ElementStatus(
                'Projects',
                LinkStatus::Live,
                new ElementFacts('/t.jpg', 'https://x.test/project', 'Pages', 'Entry', '/admin/4'),
            ),
            'entry:5' => new ElementStatus('Old news', LinkStatus::Expired),
            'entry:9' => new ElementStatus('Practice', LinkStatus::Disabled),
        ]);
        $none = (new ElementFacts())->toArray();
        $tree = new Tree([
            NodeFactory::entry('a', entryId: 4, children: [NodeFactory::auto('b', entryId: 9)]),
            NodeFactory::entry('c', entryId: 5),
            NodeFactory::entry('d', entryId: 6),
        ]);

        static::assertEquals(
            new TreeElements(
                ['a' => 'entry:4', 'b' => 'entry:9', 'c' => 'entry:5', 'd' => 'entry:6'],
                ['entry:4' => 'Projects', 'entry:9' => 'Practice', 'entry:5' => 'Old news'],
                ['entry:9' => 'disabled', 'entry:5' => 'expired', 'entry:6' => 'missing'],
                [
                    'entry:4' => [
                        'thumb'   => '/t.jpg',
                        'url'     => 'https://x.test/project',
                        'group'   => 'Pages',
                        'type'    => 'Entry',
                        'editUrl' => '/admin/4',
                    ],
                    'entry:9' => $none,
                    'entry:5' => $none,
                ],
            ),
            TreeElements::of($tree, siteId: 2, lookup: $lookup),
        );
    }

    #[Test]
    public function labelsEveryStatusButLive(): void
    {
        static::assertSame(
            ['disabled' => 'Disabled', 'expired' => 'Expired', 'missing' => 'Missing', 'pending' => 'Not live yet'],
            TreeElements::statusLabels(),
        );
    }
}
