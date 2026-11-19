<?php

declare(strict_types=1);

namespace parallelogram\nav\test\TestAsset\Fake;

use Override;
use parallelogram\nav\tree\Tree;
use parallelogram\nav\tree\TreeStoreInterface;

/**
 * Keeps trees in memory, keyed by menu UID and site.
 *
 * @internal
 */
final class InMemoryTrees implements TreeStoreInterface
{
    /**
     * @var array<string, array<int, Tree>>
     */
    public array $trees = [];

    #[Override]
    public function forget(string $menuUid): void
    {
        unset($this->trees[$menuUid]);
    }

    #[Override]
    public function get(string $menuUid, int $siteId): ?Tree
    {
        return $this->trees[$menuUid][$siteId] ?? null;
    }

    #[Override]
    public function save(string $menuUid, int $siteId, Tree $tree): void
    {
        $this->trees[$menuUid][$siteId] = $tree;
    }
}
