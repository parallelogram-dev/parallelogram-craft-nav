<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Unit\menus;

use parallelogram\nav\menus\NodeKind;
use parallelogram\nav\menus\SiteMode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function array_map;

/**
 * @internal
 */
#[CoversClass(NodeKind::class)]
#[CoversClass(SiteMode::class)]
#[Group('unit')]
final class NodeKindTest extends TestCase
{
    #[Test]
    public function namesEachKindAndSiteModeForEditors(): void
    {
        static::assertSame(
            [
                'Child entries',
                'Element link',
                'Email address',
                'Heading',
                'Phone number',
                'Custom URL',
                'A separate tree for each site',
                'One tree for every site',
            ],
            array_map(
                static fn(NodeKind|SiteMode $case): string => $case->label(),
                [...NodeKind::cases(), ...SiteMode::cases()],
            ),
        );
    }
}
