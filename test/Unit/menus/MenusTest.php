<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Unit\menus;

use parallelogram\nav\menus\Menu;
use parallelogram\nav\menus\MenuRules;
use parallelogram\nav\menus\Menus;
use parallelogram\nav\support\Read;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

use function array_map;

/**
 * @internal
 */
#[CoversClass(Menus::class)]
#[UsesClass(Menu::class)]
#[UsesClass(MenuRules::class)]
#[UsesClass(Read::class)]
#[Group('unit')]
final class MenusTest extends TestCase
{
    private static function menus(): Menus
    {
        return Menus::fromConfig([
            'b' => ['handle' => 'footer', 'name' => 'footer'],
            'a' => ['handle' => 'main', 'name' => 'Main'],
            7   => ['handle' => 'numbered'],
            'c' => ['name' => 'No handle'],
        ]);
    }

    #[Test]
    public function findsMenusByHandle(): void
    {
        static::assertSame(['a', null], [self::menus()->byHandle('main')?->uid, self::menus()->byHandle('nope')]);
    }

    #[Test]
    public function findsMenusByUid(): void
    {
        static::assertSame(['footer', null], [self::menus()->byUid('b')?->handle, self::menus()->byUid('z')]);
    }

    #[Test]
    public function readsMenusWithHandlesSortedByName(): void
    {
        static::assertSame(
            ['footer', 'main'],
            array_map(static fn(Menu $menu): string => $menu->handle, self::menus()->menus),
        );
    }

    #[Test]
    public function readsNothingFromMissingConfig(): void
    {
        static::assertSame([], Menus::fromConfig(null)->menus);
    }
}
