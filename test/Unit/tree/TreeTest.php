<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Unit\tree;

use parallelogram\nav\menus\Menu;
use parallelogram\nav\menus\MenuRules;
use parallelogram\nav\menus\NodeKind;
use parallelogram\nav\support\Read;
use parallelogram\nav\test\TestAsset\Factory\NodeFactory;
use parallelogram\nav\tree\AutoChildren;
use parallelogram\nav\tree\ElementRef;
use parallelogram\nav\tree\InvalidTreeException;
use parallelogram\nav\tree\Link;
use parallelogram\nav\tree\Node;
use parallelogram\nav\tree\NodeChecks;
use parallelogram\nav\tree\NodeDetails;
use parallelogram\nav\tree\NodeReader;
use parallelogram\nav\tree\SiteOverride;
use parallelogram\nav\tree\Tree;
use parallelogram\nav\tree\TreeProblem;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * @internal
 */
#[CoversClass(Tree::class)]
#[CoversClass(TreeProblem::class)]
#[UsesClass(AutoChildren::class)]
#[UsesClass(ElementRef::class)]
#[UsesClass(Link::class)]
#[UsesClass(Menu::class)]
#[UsesClass(MenuRules::class)]
#[UsesClass(Node::class)]
#[UsesClass(NodeKind::class)]
#[UsesClass(NodeChecks::class)]
#[UsesClass(NodeDetails::class)]
#[UsesClass(NodeReader::class)]
#[UsesClass(SiteOverride::class)]
#[UsesClass(Read::class)]
#[Group('unit')]
final class TreeTest extends TestCase
{
    private static function tree(): Tree
    {
        return new Tree([
            NodeFactory::entry('a', entryId: 1, children: [NodeFactory::url(
                'b',
                url: '/x',
                children: [NodeFactory::entry('c', entryId: 2)],
            )]),
            NodeFactory::heading('d'),
            NodeFactory::entry('a', entryId: 3),
        ]);
    }

    #[Test]
    public function explainsHowItDoesntFitItsMenu(): void
    {
        $menu = new Menu('u', 'main', 'Main', new MenuRules([NodeKind::Element, NodeKind::Url], maxDepth: 2));

        static::assertSame(
            [
                '“Main” allows 2 level(s); node “c” is on level 3.',
                '“Main” doesn’t allow Heading nodes.',
                'Node ID “a” is used more than once.',
            ],
            self::tree()->errors($menu),
        );
    }

    #[Test]
    public function fitsAMenuThatAllowsEverything(): void
    {
        $menu = new Menu('u', 'main', 'Main', new MenuRules(MenuRules::allKinds()));

        static::assertSame([], (new Tree([NodeFactory::heading('a'), NodeFactory::url('b', url: '/')]))->errors($menu));
    }

    #[Test]
    public function listsEveryElementItLinksTo(): void
    {
        static::assertEquals(
            [new ElementRef('entry', 1), new ElementRef('entry', 2), new ElementRef('entry', 3)],
            self::tree()->elements(),
        );
    }

    #[Test]
    public function namesTheNodeEachProblemIsAbout(): void
    {
        $menu = new Menu('u', 'main', 'Main', new MenuRules([NodeKind::Element, NodeKind::Url], maxDepth: 2));

        static::assertEquals(
            [
                new TreeProblem('c', '“Main” allows 2 level(s); node “c” is on level 3.'),
                new TreeProblem('d', '“Main” doesn’t allow Heading nodes.'),
                new TreeProblem('a', 'Node ID “a” is used more than once.'),
            ],
            self::tree()->problems($menu),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function readsAndWritesJson(): void
    {
        $tree = new Tree([NodeFactory::url('a', url: '/über', title: 'Ünder')]);

        static::assertEquals($tree, Tree::fromJson($tree->toJson()));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function readsNothingFromSomethingElse(): void
    {
        static::assertEquals(new Tree(), Tree::fromArray('nope'));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function refusesJsonItCantRead(): void
    {
        $this->expectException(InvalidTreeException::class);
        $this->expectExceptionMessage('The tree isn’t valid JSON.');

        Tree::fromJson('{');
    }

    #[Test]
    public function writesItsNodes(): void
    {
        static::assertSame([NodeFactory::heading('d')->toArray()], (new Tree([NodeFactory::heading('d')]))->toArray());
    }
}
