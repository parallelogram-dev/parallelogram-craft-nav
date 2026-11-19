<?php

declare(strict_types=1);

namespace parallelogram\nav\tree;

use parallelogram\nav\menus\Menu;
use parallelogram\nav\support\Read;

use function array_keys;

/**
 * Reads a tree an editor posted and checks it against its menu, collecting
 * a problem for every node at fault instead of stopping at the first, so
 * the editor can mark each one.
 *
 * @api
 */
final readonly class TreeCheck
{
    /**
     * @param list<TreeProblem> $problems
     */
    private function __construct(
        public ?Tree $tree,
        public array $problems,
    ) {}

    /**
     * The tree when every node reads and it fits the menu; otherwise no tree
     * and what's wrong.
     */
    public static function of(mixed $data, Menu $menu): self
    {
        $problems = [];
        $nodes    = self::nodes(Read::list($data), $problems);

        if ([] !== $problems) {
            return new self(null, $problems);
        }

        $tree     = new Tree($nodes);
        $problems = $tree->problems($menu);

        return new self([] === $problems ? $tree : null, $problems);
    }

    /**
     * @param list<mixed> $items
     * @param list<TreeProblem> $problems
     *
     * @return list<Node>
     */
    private static function nodes(array $items, array &$problems): array
    {
        $nodes = [];

        foreach (array_keys($items) as $index) {
            $children = self::nodes(Read::list(Read::array($items[$index] ?? null)['children'] ?? null), $problems);

            try {
                $nodes[] = NodeReader::withChildren($items[$index] ?? null, $children);
            } catch (InvalidTreeException $exception) {
                $problems[] = new TreeProblem($exception->nodeId(), $exception->problem());
            }
        }

        return $nodes;
    }

    /**
     * Messages keyed by the ID of the node they're about.
     *
     * @return array<string, list<string>>
     */
    public function byNode(): array
    {
        $messages = [];

        foreach ($this->problems as $problem) {
            if ('' === $problem->nodeId) {
                continue;
            }

            $messages[$problem->nodeId][] = $problem->message;
        }

        return $messages;
    }

    /**
     * Messages for the tree as a whole, and for nodes without an ID.
     *
     * @return list<string>
     */
    public function general(): array
    {
        $messages = [];

        foreach ($this->problems as $problem) {
            if ('' !== $problem->nodeId) {
                continue;
            }

            $messages[] = $problem->message;
        }

        return $messages;
    }
}
