<?php

declare(strict_types=1);

namespace parallelogram\nav\history;

use parallelogram\nav\tree\InvalidTreeException;
use parallelogram\nav\tree\Tree;

/**
 * Where saved versions of menu trees are kept: the latest {@see KEEP} per
 * menu and site, newest first.
 *
 * @api
 */
interface VersionStoreInterface
{
    /**
     * How many versions are kept per menu and site.
     */
    public const int KEEP = 20;

    /**
     * The menu's versions for the site, newest first.
     *
     * @return list<Version>
     *
     * @throws InvalidTreeException When a stored tree can't be read.
     */
    public function all(string $menuUid, int $siteId): array;

    /**
     * One version, or null when there's no such version.
     *
     * @throws InvalidTreeException When the stored tree can't be read.
     */
    public function get(int $id): ?Version;

    /**
     * Keeps a newly saved tree, dropping the oldest versions beyond {@see KEEP}.
     */
    public function record(string $menuUid, int $siteId, Tree $tree, ?int $userId): void;
}
