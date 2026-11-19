<?php

declare(strict_types=1);

namespace parallelogram\nav\tree;

/**
 * A shared menu's tree as one site shows it: nodes the site hides are left
 * out with everything below them, the site's titles replace the nodes'
 * own, and no per-site overrides are left in the result.
 *
 * @api
 */
final class SiteView
{
    /**
     * How many nodes the tree holds, at every level.
     */
    public static function count(Tree $tree): int
    {
        return self::countNodes($tree->nodes);
    }

    public static function for(Tree $tree, string $siteUid): Tree
    {
        return new Tree(self::nodes($tree->nodes, $siteUid));
    }

    /**
     * @param list<Node> $nodes
     */
    private static function countNodes(array $nodes): int
    {
        $count = 0;

        foreach ($nodes as $node) {
            $count += 1 + self::countNodes($node->children);
        }

        return $count;
    }

    /**
     * @param list<Node> $nodes
     *
     * @return list<Node>
     */
    private static function nodes(array $nodes, string $siteUid): array
    {
        $shown = [];

        foreach ($nodes as $node) {
            $override = $node->details->sites[$siteUid] ?? null;

            if (true === $override?->hidden) {
                continue;
            }

            $shown[] = new Node(
                $node->id,
                $node->kind,
                $node->details->forSite($override),
                self::nodes($node->children, $siteUid),
            );
        }

        return $shown;
    }
}
