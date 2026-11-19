<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Unit\tree;

use parallelogram\nav\support\Read;
use parallelogram\nav\tree\AutoChildren;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(AutoChildren::class)]
#[UsesClass(Read::class)]
#[Group('unit')]
final class AutoChildrenTest extends TestCase
{
    /**
     * @return array<string, array{mixed, AutoChildren|null}>
     */
    public static function provideSettings(): array
    {
        return [
            'full'     => [['entryId' => 4, 'depth' => 2, 'excludeField' => ' hide '], new AutoChildren(4, 2, 'hide')],
            'defaults' => [['entryId' => '4'], new AutoChildren(4)],
            'depth below one' => [['entryId' => 4, 'depth' => 0], new AutoChildren(4)],
            'no entry'        => [['depth' => 2], null],
            'entry below one' => [['entryId' => 0], null],
        ];
    }

    #[Test]
    #[DataProvider('provideSettings')]
    public function readsItsStoredForm(mixed $data, ?AutoChildren $expected): void
    {
        static::assertEquals($expected, AutoChildren::fromArray($data));
    }

    #[Test]
    public function writesItsStoredForm(): void
    {
        static::assertSame(
            ['entryId' => 4, 'depth' => 2, 'excludeField' => 'hide'],
            (new AutoChildren(4, 2, 'hide'))->toArray(),
        );
    }
}
