<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Unit\resolve;

use parallelogram\nav\resolve\LinkStatus;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(LinkStatus::class)]
#[Group('unit')]
final class LinkStatusTest extends TestCase
{
    /**
     * @return array<string, array{string|null, LinkStatus}>
     */
    public static function provideCraftStatuses(): array
    {
        return [
            'live entry'      => ['live', LinkStatus::Live],
            'enabled element' => ['enabled', LinkStatus::Live],
            'pending entry'   => ['pending', LinkStatus::Pending],
            'expired entry'   => ['expired', LinkStatus::Expired],
            'disabled'        => ['disabled', LinkStatus::Disabled],
            'archived'        => ['archived', LinkStatus::Disabled],
            'no status'       => [null, LinkStatus::Disabled],
        ];
    }

    #[Test]
    public function namesEachStatusForEditors(): void
    {
        static::assertSame(
            ['Disabled', 'Expired', 'Live', 'Missing', 'Not live yet'],
            [
                LinkStatus::Disabled->label(),
                LinkStatus::Expired->label(),
                LinkStatus::Live->label(),
                LinkStatus::Missing->label(),
                LinkStatus::Pending->label(),
            ],
        );
    }

    #[DataProvider('provideCraftStatuses')]
    #[Test]
    public function readsCraftsStatus(?string $status, LinkStatus $expected): void
    {
        static::assertSame($expected, LinkStatus::fromCraft($status));
    }
}
