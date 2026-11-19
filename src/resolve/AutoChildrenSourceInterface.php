<?php

declare(strict_types=1);

namespace parallelogram\nav\resolve;

use parallelogram\nav\tree\AutoChildren;

/**
 * Finds a structure entry's live children for a child-entries node.
 *
 * @api
 */
interface AutoChildrenSourceInterface
{
    /**
     * The entry's live children in structure order, down to the given
     * number of levels, leaving out any whose exclude field is on (and
     * everything below them).
     *
     * @return list<AutoChild>
     */
    public function children(AutoChildren $auto, int $siteId, int $depth): array;
}
