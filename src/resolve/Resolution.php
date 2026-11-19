<?php

declare(strict_types=1);

namespace parallelogram\nav\resolve;

use parallelogram\nav\tree\Link;

/**
 * What one tree resolution works from: the live elements its links point
 * to, the site and how deep to go.
 *
 * @internal
 */
final readonly class Resolution
{
    /**
     * @param array<string, LinkedElement> $elements Keyed by `{refHandle}:{id}`.
     */
    public function __construct(
        private array $elements,
        public int $siteId,
        public ?int $maxDepth,
    ) {}

    public function allowsLevel(int $level): bool
    {
        return null === $this->maxDepth || $level <= $this->maxDepth;
    }

    public function element(Link $link): ?LinkedElement
    {
        $ref = $link->element();

        return null === $ref ? null : $this->elements[$ref->key()] ?? null;
    }
}
