<?php

declare(strict_types=1);

namespace parallelogram\nav\history;

use parallelogram\nav\tree\Tree;

/**
 * A menu tree as it was saved once, for which menu and site (site 0 for a
 * shared menu), with who saved it and when.
 *
 * @api
 */
final readonly class Version
{
    public function __construct(
        public int $id,
        public string $menuUid,
        public int $siteId,
        public Tree $tree,
        public Saved $saved,
    ) {}
}
