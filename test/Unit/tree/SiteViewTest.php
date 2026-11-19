<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Unit\tree;

use parallelogram\nav\menus\NodeKind;
use parallelogram\nav\test\TestAsset\Factory\NodeFactory;
use parallelogram\nav\tree\Link;
use parallelogram\nav\tree\Node;
use parallelogram\nav\tree\NodeDetails;
use parallelogram\nav\tree\SiteOverride;
use parallelogram\nav\tree\SiteView;
use parallelogram\nav\tree\Tree;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(SiteView::class)]
#[UsesClass(Link::class)]
#[UsesClass(Node::class)]
#[UsesClass(NodeDetails::class)]
#[UsesClass(NodeKind::class)]
#[UsesClass(SiteOverride::class)]
#[UsesClass(Tree::class)]
#[Group('unit')]
final class SiteViewTest extends TestCase
{
    private const string FRENCH = 'site-fr';

    /**
     * @param array<string, SiteOverride> $sites
     * @param list<Node> $children
     */
    private static function node(string $id, string $title, array $sites = [], array $children = []): Node
    {
        return new Node(
            $id,
            NodeKind::Url,
            new NodeDetails($title, new Link('url', "/{$id}"), sites: $sites),
            $children,
        );
    }

    #[Test]
    public function countsNodesAtEveryLevel(): void
    {
        $tree = new Tree([
            NodeFactory::url('a', url: '/a', children: [
                NodeFactory::url('b', url: '/b'),
                NodeFactory::url('c', url: '/c'),
            ]),
            NodeFactory::url('d', url: '/d'),
        ]);

        static::assertSame([4, 0], [SiteView::count($tree), SiteView::count(new Tree())]);
    }

    #[Test]
    public function leavesOutWhatTheSiteHidesWithEverythingBelowIt(): void
    {
        $tree = new Tree([
            self::node(
                'a',
                title: 'About',
                sites: [self::FRENCH => new SiteOverride(hidden: true)],
                children: [self::node('b', title: 'Team')],
            ),
            self::node('c', title: 'Contact'),
        ]);

        static::assertEquals(new Tree([self::node('c', title: 'Contact')]), SiteView::for($tree, self::FRENCH));
    }

    #[Test]
    public function showsOtherSitesTheSharedTitlesWithoutOverrides(): void
    {
        $tree = new Tree([self::node('a', title: 'Projects', sites: [self::FRENCH => new SiteOverride('Projets')])]);

        static::assertEquals(new Tree([self::node('a', title: 'Projects')]), SiteView::for($tree, siteUid: 'site-en'));
    }

    #[Test]
    public function usesTheSitesOwnTitlesAtEveryLevel(): void
    {
        $tree = new Tree([self::node(
            'a',
            title: 'Projects',
            sites: [self::FRENCH => new SiteOverride('Projets')],
            children: [
                self::node('b', title: 'Houses', sites: [self::FRENCH => new SiteOverride('Maisons', hidden: false)]),
                self::node('c', title: 'Shops'),
            ],
        )]);

        static::assertEquals(
            new Tree([self::node('a', title: 'Projets', children: [
                self::node('b', title: 'Maisons'),
                self::node('c', title: 'Shops'),
            ])]),
            SiteView::for($tree, self::FRENCH),
        );
    }
}
