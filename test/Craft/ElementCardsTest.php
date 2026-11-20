<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Craft;

use Craft;
use craft\elements\Asset;
use craft\elements\Entry;
use craft\elements\User;
use parallelogram\nav\craft\ElementCards;
use parallelogram\nav\resolve\ElementFacts;
use parallelogram\nav\test\TestAsset\Fake\GroupedCategory;
use parallelogram\nav\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Throwable;
use yii\base\InvalidConfigException;

/**
 * What the tree editor shows about an element: Craft's thumbnail, its URL,
 * its entry type, group or volume, its type and its edit page.
 *
 * @internal
 */
#[CoversClass(ElementCards::class)]
#[UsesClass(ElementFacts::class)]
#[Group('integration')]
#[Group('craft')]
final class ElementCardsTest extends TestCase
{
    use UsesCraftAppTrait;

    /**
     * @return array<string, array{string|null, string|null}>
     */
    public static function provideThumbHtml(): array
    {
        return [
            'no thumbnail'      => [null, null],
            'an image'          => ['<div class="thumb" data-srcset="/a.jpg 96w, /b.jpg 192w"></div>', '/a.jpg'],
            'an encoded URL'    => ['<div class="thumb" data-srcset="/t.jpg?x=1&amp;y=2 96w"></div>', '/t.jpg?x=1&y=2'],
            'an icon, no image' => ['<div class="thumb"><svg></svg></div>', null],
        ];
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function describesAPagesEntry(): void
    {
        $entry = $this->makePage('Practice');

        static::assertEquals(
            new ElementFacts(null, '', 'Page', 'Entry', (string) $entry->getCpEditUrl()),
            ElementCards::facts($entry),
        );
    }

    #[Test]
    public function leavesOutAGroupThatIsGone(): void
    {
        static::assertSame('', ElementCards::group(new Entry(['typeId' => 999_999_999])));
    }

    /**
     * @throws InvalidConfigException
     */
    #[Test]
    public function namesTheGroupOrVolumeAnElementIsIn(): void
    {
        $category            = new GroupedCategory();
        $category->groupName = 'Topics';

        static::assertSame(
            ['Topics', (string) Craft::$app->getVolumes()->getTemporaryVolume()->name, '', ''],
            [
                ElementCards::group($category),
                ElementCards::group(new Asset()),
                ElementCards::group(new Entry()),
                ElementCards::group(new User()),
            ],
        );
    }

    #[Test]
    #[DataProvider('provideThumbHtml')]
    public function readsTheImageFromCraftsThumbnail(?string $html, ?string $expected): void
    {
        static::assertSame($expected, ElementCards::thumb($html));
    }
}
