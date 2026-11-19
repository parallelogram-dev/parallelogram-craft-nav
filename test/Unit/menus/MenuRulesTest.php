<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Unit\menus;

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
#[CoversClass(MenuRules::class)]
#[UsesClass(Read::class)]
#[Group('unit')]
final class MenuRulesTest extends TestCase
{
    /**
     * @return array<string, array{mixed, int|null}>
     */
    public static function provideDepths(): array
    {
        return [
            'a number'    => [3, 3],
            'digits'      => ['2', 2],
            'zero'        => [0, null],
            'blank'       => ['', null],
            'not a depth' => [['3'], null],
        ];
    }

    #[Test]
    public function allowsOnlyItsOwnKinds(): void
    {
        $rules = new MenuRules([NodeKind::Element]);

        static::assertSame([true, false], [$rules->allows(NodeKind::Element), $rules->allows(NodeKind::Heading)]);
    }

    #[Test]
    public function knowsWhetherItsSitesShareATree(): void
    {
        static::assertSame(
            [true, false],
            [(new MenuRules([]))->isShared(), (new MenuRules([], SiteMode::Independent))->isShared()],
        );
    }

    #[Test]
    public function listsEveryKindInEditorOrder(): void
    {
        static::assertSame(
            [
                NodeKind::Element,
                NodeKind::Url,
                NodeKind::Email,
                NodeKind::Phone,
                NodeKind::Heading,
                NodeKind::AutoChildren,
            ],
            MenuRules::allKinds(),
        );
    }

    #[Test]
    #[DataProvider('provideDepths')]
    public function readsADepthOfOneOrMore(mixed $value, ?int $expected): void
    {
        static::assertSame($expected, MenuRules::from([], siteMode: null, maxDepth: $value)->maxDepth);
    }

    #[Test]
    public function readsKnownKindsAndASiteMode(): void
    {
        $rules = MenuRules::from(['element', 'nonsense', 'heading'], siteMode: 'independent', maxDepth: null);

        static::assertEquals(new MenuRules([NodeKind::Element, NodeKind::Heading], SiteMode::Independent), $rules);
    }

    #[Test]
    public function sharesSitesWhenTheModeIsUnknown(): void
    {
        static::assertSame(SiteMode::Shared, MenuRules::from([], siteMode: 'sometimes', maxDepth: null)->siteMode);
    }

    #[Test]
    public function writesItsProjectConfig(): void
    {
        static::assertSame(
            ['kinds' => ['url', 'heading'], 'siteMode' => 'independent', 'maxDepth' => 2],
            (new MenuRules([NodeKind::Url, NodeKind::Heading], SiteMode::Independent, maxDepth: 2))->toConfig(),
        );
    }
}
