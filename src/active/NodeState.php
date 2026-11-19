<?php

declare(strict_types=1);

namespace parallelogram\nav\active;

/**
 * A node's place and state on the page being viewed.
 *
 * @api
 */
final readonly class NodeState
{
    public function __construct(
        public int $level = 1,
        public bool $current = false,
        public bool $active = false,
        public bool $hasActiveChild = false,
    ) {}
}
