<?php

declare(strict_types=1);

namespace parallelogram\nav\active;

use function in_array;
use function str_starts_with;
use function trim;

/**
 * The page being viewed, as far as active states need it: its path, the
 * element it shows, that element's structure ancestors, and the elements it
 * relates to through the configured relation field.
 *
 * @api
 */
final readonly class PageContext
{
    public string $path;

    /**
     * @param list<int> $ancestorIds
     * @param list<int> $relatedIds
     */
    public function __construct(
        string $path,
        public ?int $elementId = null,
        public array $ancestorIds = [],
        public array $relatedIds = [],
    ) {
        $this->path = '/' . trim($path, characters: '/');
    }

    public function isAncestor(int $elementId): bool
    {
        return in_array($elementId, $this->ancestorIds, strict: true);
    }

    public function isRelated(int $elementId): bool
    {
        return in_array($elementId, $this->relatedIds, strict: true);
    }

    /**
     * Whether the page sits below a path, as `/projects/house` does below
     * `/projects`. Nothing sits below the home page this way.
     */
    public function isUnder(string $path): bool
    {
        return '/' !== $path && str_starts_with($this->path, "{$path}/");
    }
}
