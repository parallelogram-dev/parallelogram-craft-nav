<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Craft;

use Craft;
use craft\elements\User;
use craft\enums\CmsEdition;
use craft\events\RegisterUserPermissionsEvent;
use Override;
use parallelogram\nav\craft\Permissions;
use parallelogram\nav\craft\Services;
use parallelogram\nav\menus\Menu;
use parallelogram\nav\menus\MenuRules;
use parallelogram\nav\menus\NodeKind;
use parallelogram\nav\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * @internal
 */
#[CoversClass(Permissions::class)]
#[Group('integration')]
#[Group('craft')]
final class PermissionsTest extends TestCase
{
    use UsesCraftAppTrait;

    private CmsEdition $edition = CmsEdition::Solo;

    /**
     * @throws Throwable
     */
    private static function menu(): Menu
    {
        $menu = new Menu('5c6d7e8f-9a0b-4c1d-8e2f-3a4b5c6d7e8f', 'main', 'Main menu', new MenuRules([NodeKind::Url]));
        Services::menus()->save($menu);

        return $menu;
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function addsAPermissionForEachMenu(): void
    {
        $menu  = self::menu();
        $event = new RegisterUserPermissionsEvent();

        Permissions::register($event);

        static::assertSame(
            [[
                'heading'     => 'Parallelogram Nav',
                'permissions' => ["p-nav:edit:{$menu->uid}" => ['label' => 'Edit “Main menu”']],
            ]],
            $event->permissions,
        );
    }

    #[Test]
    public function addsNoPermissionsWithoutMenus(): void
    {
        $event = new RegisterUserPermissionsEvent();

        Permissions::register($event);

        static::assertSame([], $event->permissions);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function letsAdminsEditEveryMenu(): void
    {
        $menu  = self::menu();
        $admin = new User(['admin' => true]);

        static::assertEquals([true, [$menu]], [Permissions::canEdit($admin, $menu), Permissions::editable($admin)]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function letsNobodyEditWithoutAUser(): void
    {
        $menu = self::menu();

        static::assertSame([false, []], [Permissions::canEdit(null, $menu), Permissions::editable(null)]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function refusesUsersWithoutThePermission(): void
    {
        $menu                = self::menu();
        $user                = new User(['admin' => false]);
        Craft::$app->edition = CmsEdition::Team;

        static::assertSame([false, []], [Permissions::canEdit($user, $menu), Permissions::editable($user)]);
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
        $this->edition = Craft::$app->edition;
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        Craft::$app->edition = $this->edition;
        $this->tearDownCraft();
    }
}
