<?php

declare(strict_types=1);

namespace parallelogram\nav\tree;

use parallelogram\nav\menus\NodeKind;

use function array_keys;
use function in_array;
use function preg_match;
use function strtolower;

/**
 * Checks a node has what its kind needs: a title for a heading, an entry
 * for child entries (with no nodes of its own below), and a link that suits
 * the kind for everything else; and that its custom attributes have valid
 * names that the menu doesn't set itself.
 *
 * @internal
 */
final class NodeChecks
{
    /**
     * Attributes the menu sets on every link itself, so a custom one would
     * clash: the address, the BEM classes and the current-page marker.
     */
    public const array RESERVED_ATTRIBUTES = ['href', 'class', 'aria-current'];

    /**
     * Why the node can't be used as it is, or null when it can.
     */
    public static function problem(Node $node): ?string
    {
        return self::attributeProblem($node->details->customAttributes) ?? self::kindProblem($node);
    }

    /**
     * @param array<string, string> $attributes
     */
    private static function attributeProblem(array $attributes): ?string
    {
        foreach (array_keys($attributes) as $name) {
            if (1 !== preg_match('/^[A-Za-z_:][-A-Za-z0-9_:.]*$/', $name)) {
                return "the custom attribute “{$name}” isn’t a valid attribute name.";
            }

            if (in_array(strtolower($name), self::RESERVED_ATTRIBUTES, strict: true)) {
                return "the custom attribute “{$name}” is set by the menu itself.";
            }
        }

        return null;
    }

    private static function autoProblem(Node $node): ?string
    {
        if (null === $node->details->auto) {
            return 'child entries need an entry.';
        }

        return [] === $node->children ? null : 'child entries can’t have nodes of their own below them.';
    }

    private static function kindProblem(Node $node): ?string
    {
        return match ($node->kind) {
            NodeKind::Heading      => '' === $node->details->title ? 'a heading needs a title.' : null,
            NodeKind::AutoChildren => self::autoProblem($node),
            default                => true === $node->details->link?->fits($node->kind)
                ? null
                : 'its link doesn’t suit its kind.',
        };
    }
}
