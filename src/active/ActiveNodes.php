<?php

declare(strict_types=1);

namespace parallelogram\nav\active;

use Closure;
use parallelogram\nav\resolve\LinkedElement;
use parallelogram\nav\resolve\ResolvedNode;

/**
 * Works out which nodes are current and active on the page being viewed.
 *
 * A node is current when it links to the page: its element is the page's
 * element, or its URL path is the page's path. It's active when it's
 * current, when the page is a structure descendant of its element, when the
 * page sits below its URL path, when the page relates to its element
 * through the configured relation field, or when one of its children is
 * active.
 *
 * @api
 */
final readonly class ActiveNodes
{
    /**
     * @param Closure(LinkedElement): ?object $loader Loads a node's element when a template asks for it.
     * @param Closure(ResolvedNode, PageContext, bool): bool|null $modify Lets a module change each node's active state.
     */
    public function __construct(
        private Closure $loader,
        private ?Closure $modify = null,
    ) {}

    /**
     * @param list<NavNode> $nodes
     */
    private static function anyActive(array $nodes): bool
    {
        foreach ($nodes as $node) {
            if ($node->state->active) {
                return true;
            }
        }

        return false;
    }

    private static function isActiveByPage(ResolvedNode $node, PageContext $page): bool
    {
        $elementId = $node->target->element?->id;

        if (null !== $elementId && ($page->isAncestor($elementId) || $page->isRelated($elementId))) {
            return true;
        }

        $path = $node->path();

        return null !== $path && $page->isUnder($path);
    }

    private static function isCurrent(ResolvedNode $node, PageContext $page): bool
    {
        $elementId = $node->target->element?->id;

        if (null !== $elementId && $elementId === $page->elementId) {
            return true;
        }

        $path = $node->path();

        return null !== $path && $path === $page->path;
    }

    /**
     * @param list<ResolvedNode> $nodes
     *
     * @return list<NavNode>
     */
    public function apply(array $nodes, PageContext $page, int $level = 1): array
    {
        $applied = [];

        foreach ($nodes as $node) {
            $children       = $this->apply($node->children, $page, $level + 1);
            $current        = self::isCurrent($node, $page);
            $hasActiveChild = self::anyActive($children);
            $active         = $current || $hasActiveChild || self::isActiveByPage($node, $page);

            if (null !== $this->modify) {
                $active = ($this->modify)($node, $page, $active);
            }

            $applied[] = new NavNode(
                $node,
                new NodeState($level, $current, $active, $hasActiveChild),
                $children,
                $this->loader,
            );
        }

        return $applied;
    }
}
