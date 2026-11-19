<?php

declare(strict_types=1);

namespace parallelogram\nav\tree;

use JsonException;
use parallelogram\nav\menus\Menu;
use parallelogram\nav\support\Read;

use function array_key_exists;
use function array_map;
use function json_decode;
use function json_encode;

use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;

/**
 * A menu's tree for one site (or every site, for a shared menu), as stored
 * in the database.
 *
 * @api
 */
final readonly class Tree
{
    /**
     * @param list<Node> $nodes
     */
    public function __construct(
        public array $nodes = [],
    ) {}

    /**
     * @throws InvalidTreeException When a node can't be read.
     */
    public static function fromArray(mixed $data): self
    {
        return new self(array_map(NodeReader::read(...), Read::list($data)));
    }

    /**
     * @throws InvalidTreeException When the JSON or a node can't be read.
     */
    public static function fromJson(string $json): self
    {
        try {
            return self::fromArray(json_decode($json, associative: true, flags: JSON_THROW_ON_ERROR));
        } catch (JsonException $exception) {
            throw new InvalidTreeException('The tree isn’t valid JSON.', previous: $exception);
        }
    }

    /**
     * @param list<Node> $nodes
     * @param list<ElementRef> $refs
     */
    private static function collect(array $nodes, array &$refs): void
    {
        foreach ($nodes as $node) {
            $ref = $node->details->link?->element();

            if (null !== $ref) {
                $refs[] = $ref;
            }

            self::collect($node->children, $refs);
        }
    }

    /**
     * Every element the tree links to, for loading in one go.
     *
     * @return list<ElementRef>
     */
    public function elements(): array
    {
        $refs = [];

        self::collect($this->nodes, $refs);

        return $refs;
    }

    /**
     * Why the tree doesn't fit its menu: nodes deeper than it allows, kinds
     * it doesn't allow, and IDs used twice.
     *
     * @return list<string>
     */
    public function errors(Menu $menu): array
    {
        $errors = [];

        foreach ($this->problems($menu) as $problem) {
            $errors[] = $problem->message;
        }

        return $errors;
    }

    /**
     * The same as {@see errors()}, each with the node it's about.
     *
     * @return list<TreeProblem>
     */
    public function problems(Menu $menu): array
    {
        $seen     = [];
        $problems = [];

        $this->check($menu, $this->nodes, level: 1, seen: $seen, problems: $problems);

        return $problems;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function toArray(): array
    {
        $nodes = [];

        foreach ($this->nodes as $node) {
            $nodes[] = $node->toArray();
        }

        return $nodes;
    }

    /**
     * @throws JsonException Never: the tree holds only strings, numbers and nulls.
     */
    public function toJson(): string
    {
        return json_encode($this->toArray(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * @param list<Node> $nodes
     * @param array<string, true> $seen
     * @param list<TreeProblem> $problems
     */
    private function check(Menu $menu, array $nodes, int $level, array &$seen, array &$problems): void
    {
        foreach ($nodes as $node) {
            if (array_key_exists($node->id, $seen)) {
                $problems[] = new TreeProblem($node->id, "Node ID “{$node->id}” is used more than once.");
            }

            $seen[$node->id] = true;

            if (! $menu->rules->allows($node->kind)) {
                $problems[] = new TreeProblem($node->id, "“{$menu->name}” doesn’t allow {$node->kind->label()} nodes.");
            }

            $maxDepth = $menu->rules->maxDepth;

            if (null !== $maxDepth && $level > $maxDepth) {
                $problems[] = new TreeProblem(
                    $node->id,
                    "“{$menu->name}” allows {$maxDepth} level(s); node “{$node->id}” is on level {$level}.",
                );
            }

            $this->check($menu, $node->children, $level + 1, $seen, $problems);
        }
    }
}
