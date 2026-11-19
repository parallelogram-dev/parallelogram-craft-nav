<?php

declare(strict_types=1);

namespace parallelogram\nav\resolve;

/**
 * A node's HTML attributes: its classes, the Link field attributes that
 * become the `<a>`'s own (`target`, `title`, `rel`, `ariaLabel`), and free
 * key/value attributes.
 *
 * @api
 */
final readonly class Attributes
{
    /**
     * @param array<string, string> $link
     * @param array<string, string> $custom
     */
    public function __construct(
        public string $classes = '',
        public array $link = [],
        public array $custom = [],
    ) {}
}
