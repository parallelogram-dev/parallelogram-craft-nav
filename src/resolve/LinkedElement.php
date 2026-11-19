<?php

declare(strict_types=1);

namespace parallelogram\nav\resolve;

/**
 * What a menu needs from a live element in the site it's shown in.
 *
 * @api
 */
final readonly class LinkedElement
{
    /**
     * @param class-string $type
     */
    public function __construct(
        public int $id,
        public string $type,
        public string $title,
        public ?string $url,
    ) {}
}
