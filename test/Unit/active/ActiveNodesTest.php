<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Unit\active;

use Closure;
use parallelogram\nav\active\ActiveNodes;
use parallelogram\nav\active\NavNode;
use parallelogram\nav\active\NodeState;
use parallelogram\nav\active\PageContext;
use parallelogram\nav\resolve\Attributes;
use parallelogram\nav\resolve\LinkedElement;
use parallelogram\nav\resolve\ResolvedNode;
use parallelogram\nav\resolve\Target;
use parallelogram\nav\test\TestAsset\Factory\NodeFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

use function array_map;

/**
 * @internal
 */
#[CoversClass(ActiveNodes::class)]
#[UsesClass(Attributes::class)]
#[UsesClass(LinkedElement::class)]
#[UsesClass(NavNode::class)]
#[UsesClass(NodeState::class)]
#[UsesClass(PageContext::class)]
#[UsesClass(ResolvedNode::class)]
#[UsesClass(Target::class)]
#[Group('unit')]
final class ActiveNodesTest extends TestCase
{
    /**
     * @return array<string, array{ResolvedNode, PageContext, array{bool, bool}}>
     */
    public static function provideNodes(): array
    {
        $projects = NodeFactory::linked(3, title: 'Projects', url: 'https://example.test/projects');

        return [
            'its element is the page'       => [
                NodeFactory::resolved('a', url: '/elsewhere', element: $projects),
                new PageContext('/x', 3),
                [true, true],
            ],
            'its path is the page’s'        => [
                NodeFactory::resolved('a', url: '/projects/'),
                new PageContext('/projects'),
                [true, true],
            ],
            'the page is below its element' => [
                NodeFactory::resolved('a', url: null, element: $projects),
                new PageContext('/x', 7, ancestorIds: [3]),
                [false, true],
            ],
            'the page relates to it'        => [
                NodeFactory::resolved('a', url: null, element: $projects),
                new PageContext('/x', 7, relatedIds: [3]),
                [false, true],
            ],
            'the page is below its path'    => [
                NodeFactory::resolved('a', url: 'https://example.test/projects', element: $projects),
                new PageContext('/projects/house', 7),
                [false, true],
            ],
            'another page'                  => [
                NodeFactory::resolved('a', url: '/about', element: $projects),
                new PageContext('/projects', 7),
                [false, false],
            ],
            'a heading' => [NodeFactory::resolved('a', url: null), new PageContext('/'), [false, false]],
        ];
    }

    /**
     * @param (Closure(ResolvedNode, PageContext, bool): bool)|null $modify
     */
    private static function active(?Closure $modify = null): ActiveNodes
    {
        return new ActiveNodes(static fn(LinkedElement $element): object => $element, $modify);
    }

    #[Test]
    public function letsAModuleChangeANodesActiveState(): void
    {
        $nodes = self::active(
            static fn(ResolvedNode $node, PageContext $_page, mixed $_active): bool => 'b' === $node->id,
        )
            ->apply([
                NodeFactory::resolved('a', url: '/'),
                NodeFactory::resolved('b', url: '/b'),
            ], new PageContext('/'));

        static::assertSame([false, true], array_map(static fn(NavNode $node): bool => $node->state->active, $nodes));
    }

    /**
     * @param array{bool, bool} $expected
     */
    #[Test]
    #[DataProvider('provideNodes')]
    public function marksCurrentAndActiveNodes(ResolvedNode $node, PageContext $page, array $expected): void
    {
        $applied = self::active()->apply([$node], $page)[0] ?? null;

        static::assertSame($expected, [$applied?->state->current, $applied?->state->active]);
    }

    #[Test]
    public function marksParentsOfActiveNodes(): void
    {
        $nodes = self::active()
            ->apply(
                [NodeFactory::resolved('a', url: '/a', children: [
                    NodeFactory::resolved('b', url: '/b'),
                    NodeFactory::resolved('c', url: '/c'),
                ])],
                new PageContext('/c'),
            );

        $parent = $nodes[0] ?? null;

        static::assertEquals(
            [new NodeState(1, false, true, true), new NodeState(2), new NodeState(2, true, true)],
            [$parent?->state, ($parent?->children[0] ?? null)?->state, ($parent?->children[1] ?? null)?->state],
        );
    }
}
