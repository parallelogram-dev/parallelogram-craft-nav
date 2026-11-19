<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Craft;

use Craft;
use craft\elements\Asset;
use craft\elements\Category;
use craft\elements\Entry;
use parallelogram\nav\craft\ElementTypes;
use parallelogram\nav\editor\ElementType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function array_map;
use function sort;

/**
 * Commerce isn't installed in the sandbox, so products aren't offered.
 *
 * @internal
 */
#[CoversClass(ElementTypes::class)]
#[Group('integration')]
#[Group('craft')]
final class ElementTypesTest extends TestCase
{
    #[Test]
    public function offersEntriesCategoriesAndAssetsOnly(): void
    {
        $classes = array_map(
            static fn(ElementType $type): string => $type->class,
            (new ElementTypes(Craft::$app->getElements()))->linkable(),
        );
        sort($classes);

        $expected = [Asset::class, Category::class, Entry::class];
        sort($expected);

        static::assertSame($expected, $classes);
    }
}
