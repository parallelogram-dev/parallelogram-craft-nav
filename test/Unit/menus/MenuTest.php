<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Unit\menus;

use parallelogram\nav\menus\Menu;
use parallelogram\nav\menus\MenuRules;
use parallelogram\nav\menus\NodeKind;
use parallelogram\nav\menus\SiteMode;
use parallelogram\nav\support\Read;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Menu::class)]
#[UsesClass(MenuRules::class)]
#[UsesClass(Read::class)]
#[Group('unit')]
final class MenuTest extends TestCase
{
    /**
     * @return array<string, array{Menu, array<string, string>}>
     */
    public static function provideDefinitions(): array
    {
        $rules = new MenuRules([NodeKind::Url]);

        return [
            'valid'      => [new Menu('u', 'mainMenu', 'Main', $rules), []],
            'bad handle' => [
                new Menu('u', '1main', 'Main', $rules),
                ['handle' => 'Use letters, numbers and underscores, starting with a letter.'],
            ],
            'no name'    => [new Menu('u', 'main', '  ', $rules), ['name' => 'Give the menu a name.']],
            'no kinds'   => [
                new Menu('u', 'main', 'Main', new MenuRules([])),
                ['kinds' => 'Allow at least one kind of node.'],
            ],
        ];
    }

    /**
     * @param array<string, string> $expected
     */
    #[Test]
    #[DataProvider('provideDefinitions')]
    public function explainsWhatsWrongWithADefinition(Menu $menu, array $expected): void
    {
        static::assertSame($expected, $menu->errors());
    }

    #[Test]
    public function ignoresConfigWithoutAHandle(): void
    {
        static::assertNull(Menu::fromConfig('u', ['name' => 'Main', 'handle' => ' ']));
    }

    #[Test]
    public function readsItsProjectConfig(): void
    {
        $menu = Menu::fromConfig('u', [
            'handle'   => ' footer ',
            'name'     => 'Footer',
            'kinds'    => ['url'],
            'siteMode' => 'independent',
            'maxDepth' => 1,
        ]);

        static::assertEquals(
            new Menu('u', 'footer', 'Footer', new MenuRules([NodeKind::Url], SiteMode::Independent, maxDepth: 1)),
            $menu,
        );
    }

    #[Test]
    public function usesItsHandleWithoutANameAndAllowsEveryKindWithoutKinds(): void
    {
        static::assertEquals(
            new Menu('u', 'main', 'main', new MenuRules(MenuRules::allKinds())),
            Menu::fromConfig('u', ['handle' => 'main']),
        );
    }

    #[Test]
    public function writesItsProjectConfig(): void
    {
        static::assertSame(
            ['handle' => 'main', 'name' => 'Main', 'kinds' => ['url'], 'siteMode' => 'shared', 'maxDepth' => null],
            (new Menu('u', 'main', 'Main', new MenuRules([NodeKind::Url])))->toConfig(),
        );
    }
}
