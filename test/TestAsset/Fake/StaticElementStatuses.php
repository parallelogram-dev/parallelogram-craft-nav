<?php

declare(strict_types=1);

namespace parallelogram\nav\test\TestAsset\Fake;

use Override;
use parallelogram\nav\resolve\ElementStatus;
use parallelogram\nav\resolve\ElementStatusLookupInterface;

/**
 * Answers status lookups from a fixed list, keyed by `{refHandle}:{id}`, and
 * remembers how often it was asked.
 *
 * @internal
 */
final class StaticElementStatuses implements ElementStatusLookupInterface
{
    public int $calls = 0;

    /**
     * @param array<string, ElementStatus> $elements
     */
    public function __construct(
        private readonly array $elements = [],
    ) {}

    #[Override]
    public function statuses(array $refs, int $siteId): array
    {
        ++$this->calls;
        $found = [];

        foreach ($refs as $ref) {
            $element = $this->elements[$ref->key()] ?? null;

            if (null !== $element) {
                $found[$ref->key()] = $element;
            }
        }

        return $found;
    }
}
