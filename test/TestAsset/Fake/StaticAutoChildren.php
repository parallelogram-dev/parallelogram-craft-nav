<?php

declare(strict_types=1);

namespace parallelogram\nav\test\TestAsset\Fake;

use Override;
use parallelogram\nav\resolve\AutoChild;
use parallelogram\nav\resolve\AutoChildrenSourceInterface;
use parallelogram\nav\tree\AutoChildren;

/**
 * Returns fixed children and records the depth it was asked for.
 *
 * @internal
 */
final class StaticAutoChildren implements AutoChildrenSourceInterface
{
    /**
     * @var list<int>
     */
    public array $depths = [];

    /**
     * @param list<AutoChild> $children
     */
    public function __construct(
        private readonly array $children = [],
    ) {}

    #[Override]
    public function children(AutoChildren $auto, int $siteId, int $depth): array
    {
        $this->depths[] = $depth;

        return $this->children;
    }
}
