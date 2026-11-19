<?php

declare(strict_types=1);

namespace parallelogram\nav\resolve;

/**
 * An entry below a child-entries node, in structure order: its level below
 * that node (1 for a direct child) and whether its exclude field is on.
 *
 * @api
 */
final readonly class FlatEntry
{
    public function __construct(
        public LinkedElement $element,
        public int $level,
        public bool $excluded = false,
    ) {}
}
