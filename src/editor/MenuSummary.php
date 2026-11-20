<?php

declare(strict_types=1);

namespace parallelogram\nav\editor;

use parallelogram\nav\history\Saved;
use parallelogram\nav\tree\Node;
use parallelogram\nav\tree\Tree;

use function array_key_exists;

/**
 * A menu at a glance in one site, for the menus list and the editor's
 * heading: how many items it holds at every level, how many of them are
 * hidden in the site, how many link to elements that won't show (disabled,
 * expired, not live yet or missing), and who saved it last and when.
 *
 * @api
 */
final readonly class MenuSummary
{
    public function __construct(
        public int $total = 0,
        public int $hidden = 0,
        public int $dead = 0,
        public ?Saved $saved = null,
    ) {}

    /**
     * @param string $siteUid The site whose hidden items are counted, or an empty string for none (an independent menu).
     * @param TreeElements $elements The tree's elements in that site.
     * @param Saved|null $saved The latest saved version's author and date.
     */
    public static function of(Tree $tree, string $siteUid, TreeElements $elements, ?Saved $saved): self
    {
        $counts = ['total' => 0, 'hidden' => 0, 'dead' => 0];

        self::count($tree->nodes, $siteUid, $elements, $counts);

        return new self($counts['total'], $counts['hidden'], $counts['dead'], $saved);
    }

    /**
     * @param list<Node> $nodes
     * @param array{total: int, hidden: int, dead: int} $counts
     */
    private static function count(array $nodes, string $siteUid, TreeElements $elements, array &$counts): void
    {
        foreach ($nodes as $node) {
            $counts['total']++;
            $key = $elements->keys[$node->id] ?? null;

            if (true === ($node->details->sites[$siteUid] ?? null)?->hidden) {
                $counts['hidden']++;
            }

            if (null !== $key && array_key_exists($key, $elements->statuses)) {
                $counts['dead']++;
            }

            self::count($node->children, $siteUid, $elements, $counts);
        }
    }
}
