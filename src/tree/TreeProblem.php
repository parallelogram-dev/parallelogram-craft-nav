<?php

declare(strict_types=1);

namespace parallelogram\nav\tree;

/**
 * Something wrong with a tree, and the node it's about: an empty node ID
 * for a problem with the tree as a whole, or with a node that has no ID.
 *
 * @api
 */
final readonly class TreeProblem
{
    public function __construct(
        public string $nodeId,
        public string $message,
    ) {}
}
