<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Unit\resolve;

use parallelogram\nav\menus\NodeKind;
use parallelogram\nav\resolve\Attributes;
use parallelogram\nav\resolve\AutoChild;
use parallelogram\nav\resolve\LinkedElement;
use parallelogram\nav\resolve\Resolution;
use parallelogram\nav\resolve\ResolvedNode;
use parallelogram\nav\resolve\Target;
use parallelogram\nav\resolve\Targets;
use parallelogram\nav\resolve\TreeResolver;
use parallelogram\nav\test\TestAsset\Factory\NodeFactory;
use parallelogram\nav\test\TestAsset\Fake\StaticAutoChildren;
use parallelogram\nav\test\TestAsset\Fake\StaticElementLookup;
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

use function array_map;

/**
 * @internal
 */
#[CoversClass(TreeResolver::class)]
#[CoversClass(Targets::class)]
#[CoversClass(Resolution::class)]
#[UsesClass(Attributes::class)]
#[UsesClass(AutoChild::class)]
#[UsesClass(AutoChildren::class)]
#[UsesClass(ElementRef::class)]
#[UsesClass(Link::class)]
#[UsesClass(LinkedElement::class)]
#[UsesClass(Node::class)]
#[UsesClass(NodeDetails::class)]
#[UsesClass(ResolvedNode::class)]
#[UsesClass(Target::class)]
#[UsesClass(Tree::class)]
#[Group('unit')]
final class TreeResolverTest extends TestCase
{
    private static function resolver(
        ?StaticAutoChildren $auto = null,
        ?StaticElementLookup $lookup = null,
    ): TreeResolver {
        return new TreeResolver(
            $lookup ?? new StaticElementLookup([
                'entry:1' => NodeFactory::linked(1, title: 'Projects', url: 'https://example.test/projects'),
                'entry:2' => NodeFactory::linked(2, title: 'No page', url: null),
            ]),
            $auto ?? new StaticAutoChildren(),
        );
    }

    #[Test]
    public function dropsDeadLinksAndEverythingBelowThem(): void
    {
        $tree = new Tree([NodeFactory::entry('a', entryId: 99, children: [NodeFactory::heading(
            'b',
        )]), NodeFactory::heading('c')]);

        static::assertSame(
            ['c'],
            array_map(static fn(ResolvedNode $node): string => $node->id, self::resolver()->resolve($tree, siteId: 1)),
        );
    }

    #[Test]
    public function givesCustomLinksTheirAddressAsATitle(): void
    {
        $tree = new Tree([
            new Node('e', NodeKind::Email, new NodeDetails(link: new Link('email', 'mailto:hi@example.test'))),
            new Node('p', NodeKind::Phone, new NodeDetails(link: new Link('tel', 'tel:+61300'))),
            new Node('u', NodeKind::Url, new NodeDetails('Visit', new Link('url', '/visit', ['urlSuffix' => '#map']))),
            new Node('w', NodeKind::Url, new NodeDetails(link: new Link('url', 'https://example.test/'))),
        ]);

        static::assertEquals(
            [
                new ResolvedNode('e', NodeKind::Email, 'hi@example.test', new Target('mailto:hi@example.test')),
                new ResolvedNode('p', NodeKind::Phone, '+61300', new Target('tel:+61300')),
                new ResolvedNode('u', NodeKind::Url, 'Visit', new Target('/visit#map')),
                new ResolvedNode('w', NodeKind::Url, 'https://example.test/', new Target('https://example.test/')),
            ],
            self::resolver()->resolve($tree, siteId: 1),
        );
    }

    #[Test]
    public function keepsHeadingsWithTheirCustomAttributes(): void
    {
        $tree = new Tree([new Node('h', NodeKind::Heading, new NodeDetails('Shop', customAttributes: [
            'data-x' => '1',
        ]))]);

        static::assertEquals(
            [new ResolvedNode('h', NodeKind::Heading, 'Shop', new Target(attributes: new Attributes(custom: [
                'data-x' => '1',
            ])))],
            self::resolver()->resolve($tree, siteId: 1),
        );
    }

    #[Test]
    public function limitsChildEntriesToTheLevelsLeft(): void
    {
        $auto = new StaticAutoChildren();
        $tree = new Tree([NodeFactory::heading('a'), NodeFactory::auto('b', entryId: 4, depth: 5)]);

        self::resolver($auto)->resolve($tree, siteId: 1, maxDepth: 3);
        self::resolver($auto)->resolve($tree, siteId: 1);

        static::assertSame([3, 5], $auto->depths);
    }

    #[Test]
    public function looksNothingUpForATreeWithoutElementLinks(): void
    {
        $lookup = new StaticElementLookup();

        self::resolver(lookup: $lookup)->resolve(new Tree([NodeFactory::heading('a')]), siteId: 1);

        static::assertSame(0, $lookup->calls);
    }

    #[Test]
    public function replacesChildEntryNodesWithTheirEntries(): void
    {
        $house = NodeFactory::linked(8, title: 'House', url: '/projects/house');
        $room  = NodeFactory::linked(9, title: 'Room', url: '/projects/house/room');
        $auto  = new StaticAutoChildren([new AutoChild($house, [new AutoChild($room)])]);

        static::assertEquals(
            [
                new ResolvedNode('b:8', NodeKind::Element, 'House', new Target('/projects/house', $house), [
                    new ResolvedNode('b:8:9', NodeKind::Element, 'Room', new Target('/projects/house/room', $room)),
                ]),
            ],
            self::resolver($auto)->resolve(new Tree([NodeFactory::auto('b', entryId: 4)]), siteId: 1),
        );
    }

    #[Test]
    public function resolvesElementLinksFromTheLiveElement(): void
    {
        $tree = new Tree([
            NodeFactory::entry(
                'a',
                entryId: 1,
                attributes: ['urlSuffix' => '#top', 'class' => 'big', 'target' => '_blank'],
                children: [
                    NodeFactory::entry('b', entryId: 2, title: 'Renamed'),
                ],
            ),
        ]);

        static::assertEquals(
            [
                new ResolvedNode(
                    'a',
                    NodeKind::Element,
                    'Projects',
                    new Target(
                        'https://example.test/projects#top',
                        NodeFactory::linked(1, title: 'Projects', url: 'https://example.test/projects'),
                        new Attributes('big', ['target' => '_blank']),
                    ),
                    [new ResolvedNode(
                        'b',
                        NodeKind::Element,
                        'Renamed',
                        new Target(null, NodeFactory::linked(2, title: 'No page', url: null)),
                    )],
                ),
            ],
            self::resolver()->resolve($tree, siteId: 1),
        );
    }

    #[Test]
    public function skipsLevelsBeyondTheMenusDepth(): void
    {
        $tree = new Tree([NodeFactory::heading('a'), NodeFactory::url('b', url: '/b', children: [NodeFactory::heading(
            'c',
        )])]);

        static::assertSame([], (self::resolver()->resolve($tree, siteId: 1, maxDepth: 1)[1] ?? null)?->children);
    }

    #[Test]
    public function skipsNodesMissingWhatTheirKindNeeds(): void
    {
        $tree = new Tree([
            new Node('a', NodeKind::AutoChildren),
            new Node('b', NodeKind::Element),
            new Node('d', NodeKind::Element, new NodeDetails(link: new Link('url', '/not-an-element'))),
            NodeFactory::heading('c'),
        ]);

        static::assertEquals(
            [new ResolvedNode('b', NodeKind::Element, ''), new ResolvedNode('c', NodeKind::Heading, 'Heading')],
            self::resolver()->resolve($tree, siteId: 1),
        );
    }
}
