<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Unit\tree;

use parallelogram\nav\tree\ElementRef;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(ElementRef::class)]
#[Group('unit')]
final class ElementRefTest extends TestCase
{
    /**
     * @return array<string, array{string, ElementRef|null}>
     */
    public static function provideValues(): array
    {
        return [
            'entry in a site' => ['{entry:12@1:url}', new ElementRef('entry', 12)],
            'category'        => ['{category:4:url}', new ElementRef('category', 4)],
            'a URL'           => ['https://example.test/', null],
            'no ID'           => ['{entry:@1:url}', null],
        ];
    }

    #[Test]
    #[DataProvider('provideValues')]
    public function readsLinkFieldReferenceTags(string $value, ?ElementRef $expected): void
    {
        static::assertEquals($expected, ElementRef::fromValue($value));
    }

    #[Test]
    public function writesItsKeyAndValue(): void
    {
        $ref = new ElementRef('entry', 12);

        static::assertSame(['entry:12', '{entry:12:url}'], [$ref->key(), $ref->value()]);
    }
}
