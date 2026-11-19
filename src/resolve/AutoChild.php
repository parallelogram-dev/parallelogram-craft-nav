<?php

declare(strict_types=1);

namespace parallelogram\nav\resolve;

/**
 * A live entry inserted by a child-entries node, with its own children.
 *
 * @api
 */
final readonly class AutoChild
{
    /**
     * @param list<AutoChild> $children
     */
    public function __construct(
        public LinkedElement $element,
        public array $children = [],
    ) {}
}
