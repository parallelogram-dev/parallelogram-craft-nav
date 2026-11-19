<?php

declare(strict_types=1);

namespace parallelogram\nav\craft;

use parallelogram\nav\history\VersionStoreInterface;
use parallelogram\nav\tree\TreeStoreInterface;

/**
 * Where menu trees and their saved versions are kept, with the UIDs that
 * shared menus key their per-site overrides by.
 *
 * @internal
 */
final readonly class MenuTrees
{
    /**
     * @param array<int, string> $siteUids Site UIDs keyed by site ID.
     */
    public function __construct(
        public TreeStoreInterface $trees,
        public VersionStoreInterface $versions,
        public array $siteUids = [],
    ) {}

    public function siteUid(int $siteId): string
    {
        return $this->siteUids[$siteId] ?? '';
    }
}
