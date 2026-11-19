<?php

declare(strict_types=1);

namespace parallelogram\nav\editor;

/**
 * An element type editors can link to: its reference handle (as in
 * `{entry:12:url}`), its class for Craft's element selector, and its name.
 *
 * @api
 */
final readonly class ElementType
{
    /**
     * @param class-string $class
     */
    public function __construct(
        public string $refHandle,
        public string $class,
        public string $label,
    ) {}
}
