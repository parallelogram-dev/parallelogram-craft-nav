<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Craft;

use Craft;
use craft\elements\Entry;
use craft\elements\User;
use Override;
use parallelogram\nav\craft\CraftElementLookup;
use parallelogram\nav\resolve\LinkedElement;
use parallelogram\nav\test\Trait\UsesCraftAppTrait;
use parallelogram\nav\tree\ElementRef;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use stdClass;
use Throwable;

/**
 * Loading linked elements from the sandbox: Pages entries (which have no
 * URLs or titles of their own) and the test install's admin user.
 *
 * @internal
 */
#[CoversClass(CraftElementLookup::class)]
#[Group('integration')]
#[Group('craft')]
final class CraftElementLookupTest extends TestCase
{
    use UsesCraftAppTrait;

    private static function admin(): User
    {
        $user = User::find()->admin(true)->one();

        return $user instanceof User ? $user : static::fail('The test install has no admin.');
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function findsLiveElementsOfEachTypeInTheSite(): void
    {
        $live     = $this->makePage('Live');
        $disabled = $this->makePage('Disabled', enabled: false);
        $user     = self::admin();
        $lookup   = new CraftElementLookup(Craft::$app->getElements());

        $found = $lookup->find(
            [
                new ElementRef('entry', (int) $live->id),
                new ElementRef('entry', (int) $disabled->id),
                new ElementRef('user', (int) $user->id),
                new ElementRef('nonsense', 1),
            ],
            siteId: 1,
        );

        static::assertEquals(
            [
                "entry:{$live->id}" => new LinkedElement((int) $live->id, Entry::class, (string) $live, null),
                "user:{$user->id}"  => new LinkedElement((int) $user->id, User::class, (string) $user, null),
            ],
            $found,
        );
    }

    #[Test]
    public function keepsOnlyElementsFromAQueryResult(): void
    {
        $entry = new Entry();

        static::assertSame(
            [[$entry], [], null],
            [
                CraftElementLookup::elements([new stdClass(), $entry]),
                CraftElementLookup::elements('nope'),
                CraftElementLookup::element(7),
            ],
        );
    }

    #[Test]
    public function usesAnElementsTitleWhenItHasOne(): void
    {
        $entry        = new Entry();
        $entry->id    = 5;
        $entry->title = 'Projects';

        static::assertEquals(new LinkedElement(5, Entry::class, 'Projects', null), CraftElementLookup::linked($entry));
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
