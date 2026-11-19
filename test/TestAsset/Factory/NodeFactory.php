<?php

declare(strict_types=1);

namespace parallelogram\nav\test\TestAsset\Factory;

use parallelogram\nav\menus\NodeKind;
use parallelogram\nav\resolve\Attributes;
use parallelogram\nav\resolve\LinkedElement;
use parallelogram\nav\resolve\ResolvedNode;
use parallelogram\nav\resolve\Target;
use parallelogram\nav\tree\AutoChildren;
use parallelogram\nav\tree\Link;
use parallelogram\nav\tree\Node;
use parallelogram\nav\tree\NodeDetails;

/**
 * Builds stored and resolved nodes for tests.
 *
 * @internal
 */
final class NodeFactory
{
    /**
     * @param list<Node> $children
     */
    public static function auto(string $id, int $entryId, int $depth = 1, array $children = []): Node
    {
        return new Node(
            $id,
            NodeKind::AutoChildren,
            new NodeDetails(auto: new AutoChildren($entryId, $depth)),
            $children,
        );
    }

    /**
     * @param list<Node> $children
     * @param array<string, string> $attributes Link field attributes.
     */
    public static function entry(
        string $id,
        int $entryId,
        string $title = '',
        array $children = [],
        array $attributes = [],
    ): Node {
        return new Node(
            $id,
            NodeKind::Element,
            new NodeDetails($title, new Link('entry', "{entry:{$entryId}@1:url}", $attributes)),
            $children,
        );
    }

    public static function heading(string $id, string $title = 'Heading'): Node
    {
        return new Node($id, NodeKind::Heading, new NodeDetails($title));
    }

    public static function linked(int $id, string $title, ?string $url): LinkedElement
    {
        return new LinkedElement($id, 'craft\elements\Entry', $title, $url);
    }

    /**
     * @param list<ResolvedNode> $children
     */
    public static function resolved(
        string $id,
        ?string $url,
        ?LinkedElement $element = null,
        array $children = [],
        Attributes $attributes = new Attributes(),
    ): ResolvedNode {
        return new ResolvedNode(
            $id,
            null === $element ? NodeKind::Url : NodeKind::Element,
            "Title {$id}",
            new Target($url, $element, $attributes),
            $children,
        );
    }

    /**
     * @param list<Node> $children
     */
    public static function url(string $id, string $url, string $title = '', array $children = []): Node
    {
        return new Node($id, NodeKind::Url, new NodeDetails($title, new Link('url', $url)), $children);
    }
}
