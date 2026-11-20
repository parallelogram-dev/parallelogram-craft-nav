<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Craft;

use Craft;
use craft\elements\Entry;
use DateTime;
use Override;
use parallelogram\nav\craft\CraftElementLookup;
use parallelogram\nav\craft\CraftElementStatuses;
use parallelogram\nav\craft\ElementCards;
use parallelogram\nav\craft\ElementLoader;
use parallelogram\nav\resolve\ElementStatus;
use parallelogram\nav\resolve\LinkStatus;
use parallelogram\nav\test\Trait\UsesCraftAppTrait;
use parallelogram\nav\tree\ElementRef;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;
use yii\base\Exception;

/**
 * Flagging linked Pages entries in the sandbox that won't show on the front
 * end: disabled, expired, not live yet, deleted.
 *
 * @internal
 */
#[CoversClass(CraftElementStatuses::class)]
#[CoversClass(ElementLoader::class)]
#[Group('integration')]
#[Group('craft')]
final class CraftElementStatusesTest extends TestCase
{
    use UsesCraftAppTrait;

    /**
     * @throws Exception|Throwable
     */
    private static function dated(Entry $entry, string $postDate, ?string $expiryDate = null): Entry
    {
        $entry->postDate   = new DateTime($postDate);
        $entry->expiryDate = null === $expiryDate ? null : new DateTime($expiryDate);

        if (! Craft::$app->getElements()->saveElement($entry)) {
            throw new Exception('The test entry could not be dated.');
        }

        return $entry;
    }

    private static function title(Entry $entry): string
    {
        return CraftElementLookup::linked($entry)->title;
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function findsEveryLinkedElementWhateverItsStatus(): void
    {
        $live     = $this->makePage('Live');
        $disabled = $this->makePage('Disabled', enabled: false);
        $pending  = self::dated($this->makePage('Pending'), postDate: '+1 year');
        $expired  = self::dated($this->makePage('Expired'), postDate: '-2 years', expiryDate: '-1 year');
        $deleted  = $this->makePage('Deleted');
        Craft::$app->getElements()->deleteElement($deleted);

        $found = (new CraftElementStatuses(Craft::$app->getElements()))->statuses(
            [
                new ElementRef('entry', (int) $live->id),
                new ElementRef('entry', (int) $disabled->id),
                new ElementRef('entry', (int) $pending->id),
                new ElementRef('entry', (int) $expired->id),
                new ElementRef('entry', (int) $deleted->id),
                new ElementRef('nonsense', 1),
            ],
            siteId: 1,
        );

        static::assertEquals(
            [
                "entry:{$live->id}"     => new ElementStatus(
                    self::title($live),
                    LinkStatus::Live,
                    ElementCards::facts($live),
                ),
                "entry:{$disabled->id}" => new ElementStatus(
                    self::title($disabled),
                    LinkStatus::Disabled,
                    ElementCards::facts($disabled),
                ),
                "entry:{$pending->id}"  => new ElementStatus(
                    self::title($pending),
                    LinkStatus::Pending,
                    ElementCards::facts($pending),
                ),
                "entry:{$expired->id}"  => new ElementStatus(
                    self::title($expired),
                    LinkStatus::Expired,
                    ElementCards::facts($expired),
                ),
            ],
            $found,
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
