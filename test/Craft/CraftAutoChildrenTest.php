<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Craft;

use Override;
use parallelogram\nav\craft\CraftAutoChildren;
use parallelogram\nav\craft\CraftElementLookup;
use parallelogram\nav\resolve\AutoChild;
use parallelogram\nav\test\TestAsset\Fake\FieldValuesEntry;
use parallelogram\nav\test\Trait\UsesCraftAppTrait;
use parallelogram\nav\tree\AutoChildren;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

use function array_map;

/**
 * Child entries from a structure of the sandbox's Pages entries.
 *
 * @internal
 */
#[CoversClass(CraftAutoChildren::class)]
#[CoversClass(CraftElementLookup::class)]
#[Group('integration')]
#[Group('craft')]
final class CraftAutoChildrenTest extends TestCase
{
    use UsesCraftAppTrait;

    /**
     * @param list<AutoChild> $children
     *
     * @return list<mixed>
     */
    private static function ids(array $children): array
    {
        return array_map(
            /** @return array{int, list<mixed>} */
            static fn(AutoChild $child): array => [$child->element->id, self::ids($child->children)],
            $children,
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function findsLiveDescendantsInStructureOrderToTheGivenDepth(): void
    {
        $projects = $this->makePage('Projects');
        $house    = $this->makePage('House');
        $room     = $this->makePage('Room');
        $hidden   = $this->makePage('Hidden', enabled: false);
        $shop     = $this->makePage('Shop');
        $this->makeStructure([$projects], [
            (int) $projects->id => [$house, $hidden, $shop],
            (int) $house->id    => [$room],
        ]);

        $source = new CraftAutoChildren();
        $auto   = new AutoChildren((int) $projects->id);

        static::assertSame(
            [
                [[$house->id, [[$room->id, []]]], [$shop->id, []]],
                [[$house->id, []], [$shop->id, []]],
            ],
            [
                self::ids($source->children($auto, siteId: 1, depth: 2)),
                self::ids($source->children($auto, siteId: 1, depth: 1)),
            ],
        );
    }

    #[Test]
    public function readsTheExcludeLightswitch(): void
    {
        static::assertSame(
            [true, false, false, false],
            [
                CraftAutoChildren::excludes(new FieldValuesEntry(['hide' => true]), handle: 'hide'),
                CraftAutoChildren::excludes(new FieldValuesEntry(['hide' => false]), handle: 'hide'),
                CraftAutoChildren::excludes(new FieldValuesEntry(['hide' => '1']), handle: 'hide'),
                CraftAutoChildren::excludes(new FieldValuesEntry(['hide' => true]), handle: ''),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function returnsNothingWithoutALiveStructureEntryOrDepth(): void
    {
        $loose  = $this->makePage('Loose');
        $parent = $this->makePage('Parent');
        $this->makeStructure([$parent], [(int) $parent->id => [$this->makePage('Child')]]);
        $source = new CraftAutoChildren();

        static::assertSame(
            [[], [], []],
            [
                $source->children(new AutoChildren((int) $loose->id), siteId: 1, depth: 1),
                $source->children(new AutoChildren(999_999_999), siteId: 1, depth: 1),
                $source->children(new AutoChildren((int) $parent->id), siteId: 1, depth: 0),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->tearDownCraft();
    }
}
