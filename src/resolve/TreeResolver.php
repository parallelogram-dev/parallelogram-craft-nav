<?php

declare(strict_types=1);

namespace parallelogram\nav\resolve;

use parallelogram\nav\menus\NodeKind;
use parallelogram\nav\tree\Node;
use parallelogram\nav\tree\Tree;

use function min;

/**
 * Resolves a stored tree for one site: element titles and URLs come from the
 * live element in that site (a title override wins), dead links are dropped
 * along with everything below them, and child-entry nodes are replaced by
 * the entries they insert, within the menu's depth.
 *
 * @api
 */
final readonly class TreeResolver
{
    public function __construct(
        private ElementLookupInterface $elements,
        private AutoChildrenSourceInterface $autoChildren,
    ) {}

    /**
     * @param list<AutoChild> $children
     *
     * @return list<ResolvedNode>
     */
    private static function autoNodes(string $prefix, array $children): array
    {
        $nodes = [];

        foreach ($children as $child) {
            $id      = "{$prefix}:{$child->element->id}";
            $nodes[] = new ResolvedNode(
                $id,
                NodeKind::Element,
                $child->element->title,
                new Target($child->element->url, $child->element),
                self::autoNodes($id, $child->children),
            );
        }

        return $nodes;
    }

    /**
     * @param int|null $maxDepth Levels to resolve, or null for all.
     *
     * @return list<ResolvedNode>
     */
    public function resolve(Tree $tree, int $siteId, ?int $maxDepth = null): array
    {
        $refs     = $tree->elements();
        $elements = [] === $refs ? [] : $this->elements->find($refs, $siteId);

        return $this->nodes($tree->nodes, new Resolution($elements, $siteId, $maxDepth), level: 1);
    }

    /**
     * @return list<ResolvedNode>
     */
    private function expand(Node $node, Resolution $resolution, int $level): array
    {
        $auto = $node->details->auto;

        if (null === $auto) {
            return [];
        }

        $depth = null === $resolution->maxDepth ? $auto->depth : min($auto->depth, $resolution->maxDepth - $level + 1);

        return self::autoNodes($node->id, $this->autoChildren->children($auto, $resolution->siteId, $depth));
    }

    /**
     * @return list<ResolvedNode>
     */
    private function node(Node $node, Resolution $resolution, int $level): array
    {
        if (NodeKind::AutoChildren === $node->kind) {
            return $this->expand($node, $resolution, $level);
        }

        $resolved = Targets::for($node, $resolution);

        if (null === $resolved) {
            return [];
        }

        [$title, $target] = $resolved;

        return [new ResolvedNode(
            $node->id,
            $node->kind,
            $title,
            $target,
            $this->nodes($node->children, $resolution, $level + 1),
        )];
    }

    /**
     * @param list<Node> $nodes
     *
     * @return list<ResolvedNode>
     */
    private function nodes(array $nodes, Resolution $resolution, int $level): array
    {
        if (! $resolution->allowsLevel($level)) {
            return [];
        }

        $resolved = [];

        foreach ($nodes as $node) {
            foreach ($this->node($node, $resolution, $level) as $one) {
                $resolved[] = $one;
            }
        }

        return $resolved;
    }
}
