<?php

declare(strict_types=1);

namespace parallelogram\nav\test\TestAsset\Fake;

use Override;
use parallelogram\nav\resolve\ElementLookupInterface;
use parallelogram\nav\resolve\LinkedElement;

/**
 * Answers lookups from a fixed list of live elements, keyed by
 * `{refHandle}:{id}`, and remembers how often it was asked.
 *
 * @internal
 */
final class StaticElementLookup implements ElementLookupInterface
{
    public int $calls = 0;

    /**
     * @param array<string, LinkedElement> $elements
     */
    public function __construct(
        private readonly array $elements = [],
    ) {}

    #[Override]
    public function find(array $refs, int $siteId): array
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
