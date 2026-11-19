<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Unit\tree;

use parallelogram\nav\support\Read;
use parallelogram\nav\tree\SiteOverride;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(SiteOverride::class)]
#[UsesClass(Read::class)]
#[Group('unit')]
final class SiteOverrideTest extends TestCase
{
    /**
     * @return array<string, array{mixed}>
     */
    public static function provideOverridesThatChangeNothing(): array
    {
        return [
            'not an array'           => ['hidden'],
            'blank title'            => [['title' => '  ']],
            'hidden written as text' => [['hidden' => 'true']],
            'neither'                => [['title' => '', 'hidden' => false]],
        ];
    }

    #[Test]
    public function readsANodesOverridesByNonBlankSiteUid(): void
    {
        static::assertEquals(
            ['site-fr' => new SiteOverride('Projets'), 'site-de' => new SiteOverride(hidden: true)],
            SiteOverride::mapFrom([
                'site-fr' => ['title' => 'Projets'],
                ' '       => ['title' => 'Blank UID'],
                'site-es' => ['title' => ''],
                'site-de' => ['hidden' => true],
            ]),
        );
    }

    #[Test]
    public function readsATrimmedTitleAndTheHiddenFlag(): void
    {
        static::assertEquals(
            new SiteOverride('Projets', hidden: true),
            SiteOverride::fromArray(['title' => ' Projets ', 'hidden' => true]),
        );
    }

    #[Test]
    public function readsNoOverridesFromSomethingElse(): void
    {
        static::assertSame([], SiteOverride::mapFrom('nope'));
    }

    #[DataProvider('provideOverridesThatChangeNothing')]
    #[Test]
    public function readsNothingFromAnOverrideThatChangesNothing(mixed $data): void
    {
        static::assertNull(SiteOverride::fromArray($data));
    }

    #[Test]
    public function writesItsStoredForm(): void
    {
        static::assertSame(['title' => 'Projets', 'hidden' => false], (new SiteOverride('Projets'))->toArray());
    }
}
