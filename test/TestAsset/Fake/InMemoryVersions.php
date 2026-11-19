<?php

declare(strict_types=1);

namespace parallelogram\nav\test\TestAsset\Fake;

use DateTimeImmutable;
use Override;
use parallelogram\nav\history\Saved;
use parallelogram\nav\history\Version;
use parallelogram\nav\history\VersionStoreInterface;
use parallelogram\nav\tree\Tree;

use function array_filter;
use function array_reverse;
use function array_slice;
use function array_values;
use function count;

/**
 * Keeps saved versions in memory, numbered from 1 in the order they're
 * recorded, and dated a fixed time.
 *
 * @internal
 */
final class InMemoryVersions implements VersionStoreInterface
{
    /**
     * @var array<int, Version>
     */
    public array $versions = [];

    #[Override]
    public function all(string $menuUid, int $siteId): array
    {
        $mine = array_filter(
            $this->versions,
            static fn(Version $version): bool => $version->menuUid === $menuUid && $version->siteId === $siteId,
        );

        return array_slice(array_values(array_reverse($mine)), offset: 0, length: self::KEEP);
    }

    #[Override]
    public function get(int $id): ?Version
    {
        return $this->versions[$id] ?? null;
    }

    #[Override]
    public function record(string $menuUid, int $siteId, Tree $tree, ?int $userId): void
    {
        $id                  = 1 + count($this->versions);
        $this->versions[$id] = new Version(
            $id,
            $menuUid,
            $siteId,
            $tree,
            new Saved($userId, new DateTimeImmutable('2026-11-20 10:00:00')),
        );
    }
}
