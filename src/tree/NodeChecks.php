<?php

declare(strict_types=1);

namespace parallelogram\nav\tree;

use parallelogram\nav\menus\NodeKind;

/**
 * Checks a node has what its kind needs: a title for a heading, an entry
 * for child entries (with no nodes of its own below), and a link that suits
 * the kind for everything else.
 *
 * @internal
 */
final class NodeChecks
{
    /**
     * Why the node can't be used as it is, or null when it can.
     */
    public static function problem(Node $node): ?string
    {
        return match ($node->kind) {
            NodeKind::Heading      => '' === $node->details->title ? 'a heading needs a title.' : null,
            NodeKind::AutoChildren => self::autoProblem($node),
            default                => true === $node->details->link?->fits($node->kind)
                ? null
                : 'its link doesn’t suit its kind.',
        };
    }

    private static function autoProblem(Node $node): ?string
    {
        if (null === $node->details->auto) {
            return 'child entries need an entry.';
        }

        return [] === $node->children ? null : 'child entries can’t have nodes of their own below them.';
    }
}
