<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Unit\tree;

use parallelogram\nav\menus\Menu;
use parallelogram\nav\menus\MenuRules;
use parallelogram\nav\menus\NodeKind;
use parallelogram\nav\menus\SiteMode;
use parallelogram\nav\support\Read;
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
use parallelogram\nav\tree\TreeCheck;
use parallelogram\nav\tree\TreeProblem;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(TreeCheck::class)]
#[CoversClass(TreeProblem::class)]
#[UsesClass(AutoChildren::class)]
#[UsesClass(ElementRef::class)]
#[UsesClass(InvalidTreeException::class)]
#[UsesClass(Link::class)]
#[UsesClass(Menu::class)]
#[UsesClass(MenuRules::class)]
#[UsesClass(Node::class)]
#[UsesClass(NodeChecks::class)]
#[UsesClass(NodeDetails::class)]
#[UsesClass(NodeKind::class)]
#[UsesClass(NodeReader::class)]
#[UsesClass(SiteOverride::class)]
#[UsesClass(Read::class)]
#[UsesClass(Tree::class)]
#[Group('unit')]
final class TreeCheckTest extends TestCase
{
    private static function menu(?int $maxDepth = null): Menu
    {
        return new Menu('uid', 'main', 'Main', new MenuRules(
            [NodeKind::Url, NodeKind::Heading],
            SiteMode::Shared,
            $maxDepth,
        ));
    }

    /**
     * @param list<array<string, mixed>> $children
     *
     * @return array<string, mixed>
     */
    private static function url(string $id, string $value = '/', array $children = []): array
    {
        return ['id' => $id, 'kind' => 'url', 'link' => ['type' => 'url', 'value' => $value], 'children' => $children];
    }

    #[Test]
    public function keepsAProblemWithNoNodeOutOfTheNodeMessages(): void
    {
        $check = TreeCheck::of([['kind' => 'url']], self::menu());

        static::assertSame([['Every node needs an ID and a known kind.'], []], [$check->general(), $check->byNode()]);
    }

    #[Test]
    public function marksEveryNodeThatCantBeRead(): void
    {
        $check = TreeCheck::of(
            [
                self::url('a', value: 'javascript:alert(1)', children: [self::url('b', value: 'ftp://x')]),
                self::url('c'),
            ],
            self::menu(),
        );

        static::assertSame(
            [
                null,
                [
                    'b' => ['its link doesn’t suit its kind.'],
                    'a' => ['its link doesn’t suit its kind.'],
                ],
                [],
            ],
            [$check->tree, $check->byNode(), $check->general()],
        );
    }

    #[Test]
    public function marksNodesThatDontFitTheMenu(): void
    {
        $check = TreeCheck::of(
            [
                self::url('a', children: [self::url('b')]),
                ['id' => 'a', 'kind' => 'email', 'link' => ['type' => 'email', 'value' => 'mailto:a@example.com']],
            ],
            self::menu(maxDepth: 1),
        );

        static::assertSame(
            [
                null,
                [
                    'b' => ['“Main” allows 1 level(s); node “b” is on level 2.'],
                    'a' => ['Node ID “a” is used more than once.', '“Main” doesn’t allow Email address nodes.'],
                ],
            ],
            [$check->tree, $check->byNode()],
        );
    }

    /**
     * @throws InvalidTreeException
     */
    #[Test]
    public function readsATreeThatFits(): void
    {
        $posted = [self::url('a', value: '/about', children: [self::url('b', value: '/about/team')])];
        $check  = TreeCheck::of($posted, self::menu());

        static::assertEquals([Tree::fromArray($posted), []], [$check->tree, $check->problems]);
    }

    #[Test]
    public function readsNothingFromSomethingElse(): void
    {
        $check = TreeCheck::of('not a tree', self::menu());

        static::assertEquals([new Tree(), []], [$check->tree, $check->problems]);
    }
}
