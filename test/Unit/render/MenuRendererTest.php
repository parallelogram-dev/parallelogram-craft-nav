<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Unit\render;

use parallelogram\nav\active\ActiveNodes;
use parallelogram\nav\active\NavNode;
use parallelogram\nav\active\NodeState;
use parallelogram\nav\active\PageContext;
use parallelogram\nav\menus\NodeKind;
use parallelogram\nav\render\Html;
use parallelogram\nav\render\LinkMarkup;
use parallelogram\nav\render\MenuRenderer;
use parallelogram\nav\resolve\Attributes;
use parallelogram\nav\resolve\LinkedElement;
use parallelogram\nav\resolve\ResolvedNode;
use parallelogram\nav\resolve\Target;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(MenuRenderer::class)]
#[CoversClass(LinkMarkup::class)]
#[CoversClass(Html::class)]
#[UsesClass(ActiveNodes::class)]
#[UsesClass(Attributes::class)]
#[UsesClass(LinkedElement::class)]
#[UsesClass(NavNode::class)]
#[UsesClass(NodeState::class)]
#[UsesClass(PageContext::class)]
#[UsesClass(ResolvedNode::class)]
#[UsesClass(Target::class)]
#[Group('unit')]
final class MenuRendererTest extends TestCase
{
    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function provideLinkAttributes(): array
    {
        return [
            'id and language'         => [['id' => 'nav-x', 'hreflang' => 'fr'], ' href="/x" id="nav-x" hreflang="fr"'],
            'download under its name' => [['download' => '1'], ' href="/x" download=""'],
            'download under a new name' => [['download' => 'Brochure.pdf'], ' href="/x" download="Brochure.pdf"'],
            'no download'               => [['download' => ''], ' href="/x"'],
        ];
    }

    /**
     * @return list<NavNode>
     */
    private static function nodes(): array
    {
        $tree = [
            new ResolvedNode(
                'a',
                NodeKind::Url,
                'Projects',
                new Target('/projects', attributes: new Attributes('big', ['target' => '_blank', 'rel' => 'noopener'])),
                [
                    new ResolvedNode(
                        'b',
                        NodeKind::Url,
                        'House & Garden',
                        new Target('/projects/house', attributes: new Attributes(custom: ['data-x' => '"1"'])),
                    ),
                ],
            ),
            new ResolvedNode('c', NodeKind::Heading, 'Shop', new Target(attributes: new Attributes(custom: [
                'id' => 'shop',
            ]))),
        ];

        return (new ActiveNodes(static fn(LinkedElement $element): object => $element))->apply(
            $tree,
            new PageContext('/projects/house'),
        );
    }

    #[Test]
    public function rendersNestedBemListsWithStatesAndAttributes(): void
    {
        static::assertSame(
            '<ul class="nav">'
                . '<li class="nav__item nav__item--active nav__item--has-children">'
                . '<a class="nav__link nav__link--active big" href="/projects" target="_blank" rel="noopener">Projects</a>'
                . '<ul class="nav__list nav__list--level-2">'
                . '<li class="nav__item nav__item--current nav__item--active">'
                . '<a class="nav__link nav__link--current nav__link--active" href="/projects/house" aria-current="page" data-x="&quot;1&quot;">House &amp; Garden</a>'
                . '</li></ul></li>'
                . '<li class="nav__item"><span class="nav__link nav__link--passive" id="shop">Shop</span></li>'
                . '</ul>',
            (new MenuRenderer())->render(self::nodes()),
        );
    }

    #[Test]
    public function rendersNothingForAnEmptyMenu(): void
    {
        static::assertSame('', (new MenuRenderer())->render([]));
    }

    #[Test]
    public function rendersOnlyTheLevelsAskedFor(): void
    {
        static::assertSame(
            '<ul class="menu"><li class="menu__item menu__item--active">'
                . '<a class="menu__link menu__link--active big" href="/projects" target="_blank" rel="noopener">Projects</a></li>'
                . '<li class="menu__item"><span class="menu__link menu__link--passive" id="shop">Shop</span></li></ul>',
            (new MenuRenderer('menu', depth: 1))->render(self::nodes()),
        );
    }

    /**
     * @param array<string, string> $link
     */
    #[Test]
    #[DataProvider('provideLinkAttributes')]
    public function rendersTheLinkFieldsIdLanguageAndDownload(array $link, string $expected): void
    {
        $nodes = (new ActiveNodes(static fn(LinkedElement $element): object => $element))->apply(
            [new ResolvedNode('x', NodeKind::Url, 'X', new Target('/x', attributes: new Attributes(link: $link)))],
            new PageContext('/elsewhere'),
        );

        static::assertSame(
            "<ul class=\"nav\"><li class=\"nav__item\"><a class=\"nav__link\"{$expected}>X</a></li></ul>",
            (new MenuRenderer())->render($nodes),
        );
    }
}
