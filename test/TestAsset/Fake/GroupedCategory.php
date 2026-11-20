<?php

declare(strict_types=1);

namespace parallelogram\nav\test\TestAsset\Fake;

use craft\elements\Category;
use craft\models\CategoryGroup;
use Override;

/**
 * A category in a named group that isn't saved anywhere, for code that only
 * reads a category's group.
 *
 * @internal
 */
final class GroupedCategory extends Category
{
    public string $groupName = '';

    #[Override]
    public function getGroup(): CategoryGroup
    {
        return new CategoryGroup(['name' => $this->groupName]);
    }
}
