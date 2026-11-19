<?php

declare(strict_types=1);

namespace parallelogram\nav\tree;

/**
 * Where menu trees are kept: one per menu per site, or one per menu for a
 * shared menu ({@see SHARED}).
 *
 * @api
 */
interface TreeStoreInterface
{
    /**
     * The site ID a shared menu's single tree is kept under.
     */
    public const int SHARED = 0;

    /**
     * Forgets every tree of a deleted menu.
     */
    public function forget(string $menuUid): void;

    /**
     * The menu's tree for the site, or null when it has none yet.
     *
     * @throws InvalidTreeException When the stored tree can't be read.
     */
    public function get(string $menuUid, int $siteId): ?Tree;

    public function save(string $menuUid, int $siteId, Tree $tree): void;
}
