<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Unit\support;

use parallelogram\nav\support\Read;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Read::class)]
#[Group('unit')]
final class ReadTest extends TestCase
{
    /**
     * @return array<string, array{mixed, bool, bool}>
     */
    public static function provideBooleans(): array
    {
        return [
            'missing, default on'  => [null, true, true],
            'missing, default off' => [null, false, false],
            'true'                 => [true, false, true],
            'false'                => [false, true, false],
            'lightswitch on'       => ['1', false, true],
            'lightswitch off'      => ['', true, false],
            'anything else'        => [['1'], true, false],
        ];
    }

    /**
     * @return array<string, array{mixed, int|null}>
     */
    public static function provideIntegers(): array
    {
        return [
            'integer'    => [7, 7],
            'digits'     => ['12', 12],
            'other text' => ['twelve', null],
            'float'      => [1.5, null],
            'null'       => [null, null],
        ];
    }

    /**
     * @return array<string, array{mixed, string}>
     */
    public static function provideScalars(): array
    {
        return [
            'text'    => ['2', '2'],
            'integer' => [3, '3'],
            'array'   => [['3'], ''],
            'null'    => [null, ''],
        ];
    }

    #[Test]
    public function readsArraysOrNothing(): void
    {
        static::assertSame([['a' => 1], []], [Read::array(['a' => 1]), Read::array('a')]);
    }

    #[Test]
    #[DataProvider('provideBooleans')]
    public function readsBooleansAndLightswitches(mixed $value, bool $default, bool $expected): void
    {
        static::assertSame($expected, Read::bool($value, $default));
    }

    #[Test]
    #[DataProvider('provideIntegers')]
    public function readsIntegers(mixed $value, ?int $expected): void
    {
        static::assertSame($expected, Read::int($value));
    }

    #[Test]
    public function readsListsOrNothing(): void
    {
        static::assertSame([['a', 'b'], []], [Read::list(['x' => 'a', 'y' => 'b']), Read::list('a')]);
    }

    #[Test]
    #[DataProvider('provideScalars')]
    public function readsScalarsAsText(mixed $value, string $expected): void
    {
        static::assertSame($expected, Read::scalar($value));
    }

    #[Test]
    public function readsStringListsTrimmedWithoutBlanks(): void
    {
        static::assertSame(['a', 'b'], Read::strings([' a ', '', 'b', 5, null]));
    }

    #[Test]
    public function readsStringMapsSkippingEverythingElse(): void
    {
        static::assertSame(['ga4' => 'G-1'], Read::map(['ga4' => 'G-1', 'gtm' => '', 3 => 'x', 'pixel' => 4]));
    }

    #[Test]
    public function readsStringsOrTheDefault(): void
    {
        static::assertSame(['x', 'fallback'], [
            Read::string('x', default: 'fallback'),
            Read::string(5, default: 'fallback'),
        ]);
    }
}
