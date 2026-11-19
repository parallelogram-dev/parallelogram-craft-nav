<?php

declare(strict_types=1);

namespace parallelogram\nav\resolve;

use parallelogram\nav\tree\ElementRef;

/**
 * Loads the live elements a tree links to, in one site.
 *
 * @api
 */
interface ElementLookupInterface
{
    /**
     * The elements that are live in the site, keyed by `{refHandle}:{id}`.
     * Disabled, expired and missing elements are left out.
     *
     * @param list<ElementRef> $refs
     *
     * @return array<string, LinkedElement>
     */
    public function find(array $refs, int $siteId): array;
}
