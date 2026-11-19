<?php

declare(strict_types=1);

namespace parallelogram\nav\resolve;

use parallelogram\nav\tree\ElementRef;

/**
 * Loads the elements a tree names in one site whatever their status, for
 * the control panel to flag links that won't show on the front end.
 *
 * @api
 */
interface ElementStatusLookupInterface
{
    /**
     * Every element that exists in the site, live or not, keyed by
     * `{refHandle}:{id}`. Deleted elements, and elements that aren't in the
     * site, are left out: the caller treats them as {@see LinkStatus::Missing}.
     *
     * @param list<ElementRef> $refs
     *
     * @return array<string, ElementStatus>
     */
    public function statuses(array $refs, int $siteId): array;
}
