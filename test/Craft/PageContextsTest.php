<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Craft;

use craft\elements\ElementCollection;
use craft\elements\Entry;
use Override;
use parallelogram\nav\active\PageContext;
use parallelogram\nav\craft\CraftElementLookup;
use parallelogram\nav\craft\MatchedElement;
use parallelogram\nav\craft\PageContexts;
use parallelogram\nav\test\TestAsset\Fake\FieldValuesEntry;
use parallelogram\nav\test\TestAsset\Fake\StaticUrlManager;
use parallelogram\nav\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use stdClass;
use Throwable;

/**
 * @internal
 */
#[CoversClass(PageContexts::class)]
#[CoversClass(MatchedElement::class)]
#[UsesClass(CraftElementLookup::class)]
#[Group('integration')]
#[Group('craft')]
final class PageContextsTest extends TestCase
{
    use UsesCraftAppTrait;

    /**
     * @throws Throwable
     */
    #[Test]
    public function findsTheMatchedElementOnAUrlManager(): void
    {
        $entry = new Entry();

        static::assertSame(
            [$entry, null, null],
            [
                MatchedElement::from(new StaticUrlManager($entry)),
                MatchedElement::from(new StaticUrlManager(false)),
                MatchedElement::from(new stdClass()),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function listsTheStructureAncestorsOfThePagesElement(): void
    {
        $parent = $this->makePage('Parent');
        $child  = $this->makePage('Child');
        $this->makeStructure([$parent], [(int) $parent->id => [$child]]);
        static::assertEquals(
            new PageContext('/parent/child', (int) $child->id, [(int) $parent->id]),
            PageContexts::for(
                '/parent/child',
                CraftElementLookup::element(Entry::find()->id($child->id)->siteId(1)->one()),
            ),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function readsRelatedElementsFromTheRelationField(): void
    {
        $category = $this->makePage('Category');
        $query    = new FieldValuesEntry(['categories' => Entry::find()->id($category->id)]);
        $listed   = new FieldValuesEntry(['categories' => new ElementCollection([$category])]);
        $other    = new FieldValuesEntry(['categories' => 'not related']);

        foreach ([$query, $listed, $other] as $element) {
            $element->id = 50;
        }

        static::assertSame(
            [[(int) $category->id], [(int) $category->id], [], []],
            [
                PageContexts::for('/', $query, relationField: 'categories')->relatedIds,
                PageContexts::for('/', $listed, relationField: 'categories')->relatedIds,
                PageContexts::for('/', $other, relationField: 'categories')->relatedIds,
                PageContexts::for('/', $query)->relatedIds,
            ],
        );
    }

    #[Test]
    public function readsThePathWithoutAnElement(): void
    {
        static::assertEquals(new PageContext('/about'), PageContexts::for('/about', element: null));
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
