<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Unit\menus;

use parallelogram\nav\menus\Menu;
use parallelogram\nav\menus\MenuPermissions;
use parallelogram\nav\menus\MenuRules;
use parallelogram\nav\menus\Menus;
use parallelogram\nav\menus\NodeKind;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(MenuPermissions::class)]
#[UsesClass(Menu::class)]
#[UsesClass(MenuRules::class)]
#[UsesClass(Menus::class)]
#[Group('unit')]
final class MenuPermissionsTest extends TestCase
{
    private static function menu(string $uid, string $name): Menu
    {
        return new Menu($uid, $name, $name, new MenuRules([NodeKind::Url]));
    }

    #[Test]
    public function listsOnlyTheMenusTheUserMayEdit(): void
    {
        $main   = self::menu('main-uid', name: 'main');
        $footer = self::menu('footer-uid', name: 'footer');

        static::assertSame(
            [$footer],
            MenuPermissions::editable(
                new Menus([$main, $footer]),
                static fn(string $permission): bool => 'p-nav:edit:footer-uid' === $permission,
            ),
        );
    }

    #[Test]
    public function namesAPermissionAfterTheMenu(): void
    {
        static::assertSame('p-nav:edit:main-uid', MenuPermissions::name(self::menu('main-uid', name: 'main')));
    }
}
