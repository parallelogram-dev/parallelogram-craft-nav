<?php

declare(strict_types=1);

namespace parallelogram\nav\tree;

use parallelogram\nav\menus\NodeKind;

/**
 * One node in a menu's tree, as stored: its ID, its kind, its
 * {@see NodeDetails} and its children.
 *
 * @api
 */
final readonly class Node
{
    /**
     * @param list<Node> $children
     */
    public function __construct(
        public string $id,
        public NodeKind $kind,
        public NodeDetails $details = new NodeDetails(),
        public array $children = [],
    ) {}

    /**
     * A node from its stored form.
     *
     * @throws InvalidTreeException When the node is missing something its kind needs.
     */
    public static function fromArray(mixed $data): self
    {
        return NodeReader::read($data);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $children = [];

        foreach ($this->children as $child) {
            $children[] = $child->toArray();
        }

        return ['id' => $this->id, 'kind' => $this->kind->value, ...$this->details->toArray(), 'children' => $children];
    }
}
