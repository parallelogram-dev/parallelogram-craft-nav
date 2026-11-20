<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Unit\tree;

use parallelogram\nav\menus\NodeKind;
use parallelogram\nav\test\TestAsset\Factory\NodeFactory;
use parallelogram\nav\tree\AutoChildren;
use parallelogram\nav\tree\ElementRef;
use parallelogram\nav\tree\Link;
use parallelogram\nav\tree\Node;
use parallelogram\nav\tree\NodeChecks;
use parallelogram\nav\tree\NodeDetails;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(NodeChecks::class)]
#[UsesClass(AutoChildren::class)]
#[UsesClass(ElementRef::class)]
#[UsesClass(Link::class)]
#[UsesClass(Node::class)]
#[UsesClass(NodeDetails::class)]
#[Group('unit')]
final class NodeChecksTest extends TestCase
{
    /**
     * @return array<string, array{Node, string|null}>
     */
    public static function provideNodes(): array
    {
        return [
            'heading'                        => [NodeFactory::heading('a'), null],
            'heading without a title'        => [NodeFactory::heading('a', title: ''), 'a heading needs a title.'],
            'child entries'                  => [NodeFactory::auto('a', entryId: 3), null],
            'child entries, no entry'        => [new Node('a', NodeKind::AutoChildren), 'child entries need an entry.'],
            'child entries with nodes below' => [
                NodeFactory::auto('a', entryId: 3, children: [NodeFactory::heading('b')]),
                'child entries can’t have nodes of their own below them.',
            ],
            'element link'                   => [NodeFactory::entry('a', entryId: 3), null],
            'element without a link'         => [new Node('a', NodeKind::Element), 'its link doesn’t suit its kind.'],
            'custom URL'                     => [NodeFactory::url('a', url: '/about'), null],
            'custom attribute'               => [self::withAttributes(['data-track' => 'nav']), null],
            'reserved custom attribute'      => [
                self::withAttributes(['data-ok' => '1', 'Class' => 'x']),
                'the custom attribute “Class” is set by the menu itself.',
            ],
            'invalid custom attribute'       => [
                self::withAttributes(['has space' => 'x']),
                'the custom attribute “has space” isn’t a valid attribute name.',
            ],
            'attribute problem comes first'  => [
                new Node('a', NodeKind::Element, new NodeDetails(customAttributes: ['href' => '/x'])),
                'the custom attribute “href” is set by the menu itself.',
            ],
        ];
    }

    /**
     * @param array<string, string> $attributes
     */
    private static function withAttributes(array $attributes): Node
    {
        return new Node('a', NodeKind::Url, new NodeDetails(
            link: new Link('url', '/about'),
            customAttributes: $attributes,
        ));
    }

    #[Test]
    #[DataProvider('provideNodes')]
    public function explainsWhatANodeIsMissing(Node $node, ?string $expected): void
    {
        static::assertSame($expected, NodeChecks::problem($node));
    }
}
