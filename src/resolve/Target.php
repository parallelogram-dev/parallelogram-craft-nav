<?php

declare(strict_types=1);

namespace parallelogram\nav\resolve;

/**
 * Where a resolved node points: its URL (null for a heading, or an element
 * without one), the live element it links to, and its attributes.
 *
 * @api
 */
final readonly class Target
{
    public function __construct(
        public ?string $url = null,
        public ?LinkedElement $element = null,
        public Attributes $attributes = new Attributes(),
    ) {}
}
