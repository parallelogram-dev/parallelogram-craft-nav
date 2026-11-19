<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Unit\active;

use parallelogram\nav\active\PageContext;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(PageContext::class)]
#[Group('unit')]
final class PageContextTest extends TestCase
{
    /**
     * @return array<string, array{string, string, bool}>
     */
    public static function provideNesting(): array
    {
        return [
            'below the path'      => ['/projects/house', '/projects', true],
            'the path itself'     => ['/projects', '/projects', false],
            'a similar path'      => ['/projects-old', '/projects', false],
            'below the home page' => ['/projects', '/', false],
        ];
    }

    #[Test]
    public function knowsItsAncestorsAndRelatedElements(): void
    {
        $page = new PageContext('/', 5, ancestorIds: [1, 2], relatedIds: [9]);

        static::assertSame(
            [true, false, true, false],
            [$page->isAncestor(2), $page->isAncestor(9), $page->isRelated(9), $page->isRelated(1)],
        );
    }

    #[Test]
    #[DataProvider('provideNesting')]
    public function knowsWhetherItSitsBelowAPath(string $page, string $path, bool $expected): void
    {
        static::assertSame($expected, (new PageContext($page))->isUnder($path));
    }

    #[Test]
    public function normalisesItsPath(): void
    {
        static::assertSame(['/projects', '/'], [(new PageContext('projects/'))->path, (new PageContext(''))->path]);
    }
}
