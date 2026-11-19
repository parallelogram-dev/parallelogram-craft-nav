<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Craft;

use Override;
use parallelogram\nav\active\ActiveNodes;
use parallelogram\nav\active\NavNode;
use parallelogram\nav\active\PageContext;
use parallelogram\nav\craft\Navigation;
use parallelogram\nav\craft\Services;
use parallelogram\nav\menus\Menu;
use parallelogram\nav\menus\MenuRules;
use parallelogram\nav\menus\NodeKind;
use parallelogram\nav\resolve\LinkedElement;
use parallelogram\nav\test\TestAsset\Factory\NodeFactory;
use parallelogram\nav\test\Trait\UsesCraftAppTrait;
use parallelogram\nav\tree\Tree;
use parallelogram\nav\twig\NavVariable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

use function array_map;

/**
 * `craft.pNav` over two menus: "main" with Projects › House and About, and
 * "footer" with About.
 *
 * @internal
 */
#[CoversClass(NavVariable::class)]
#[Group('integration')]
#[Group('craft')]
final class NavVariableTest extends TestCase
{
    use UsesCraftAppTrait;

    /**
     * @throws Throwable
     */
    #[Test]
    public function fallsBackToTheDeepestActiveNode(): void
    {
        static::assertSame('projects', $this->variable('/projects/garden')->activeNode()?->id);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function findsTheDeepestCurrentNode(): void
    {
        $variable = $this->variable('/projects/house');

        static::assertSame(['house', 'house', null], [
            $variable->activeNode('main')?->id,
            $variable->activeNode()?->id,
            $variable->activeNode('footer')?->id,
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function findsTheFirstMenuWithACurrentNode(): void
    {
        static::assertSame('f-about', $this->variable('/about')->activeNode()?->id);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function rendersAMenu(): void
    {
        static::assertSame(
            '<ul class="menu"><li class="menu__item menu__item--current menu__item--active">'
                . '<a class="menu__link menu__link--current menu__link--active" href="/about" aria-current="page">About</a></li></ul>',
            (string) $this->variable('/about')->render('footer', ['block' => 'menu', 'depth' => '1']),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function returnsAMenusNodes(): void
    {
        static::assertSame(['projects', 'about'], array_map(
            static fn(NavNode $node): string => $node->node->id,
            $this->variable('/')->tree('main'),
        ));
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->tearDownCraft();
    }

    /**
     * @throws Throwable
     */
    private function variable(string $path): NavVariable
    {
        $rules = new MenuRules([NodeKind::Url]);
        $main  = new Menu('4b5c6d7e-8f9a-4b0c-8d1e-2f3a4b5c6d7e', 'main', 'Main', $rules);
        $foot  = new Menu('5c6d7e8f-9a0b-4c1d-8e2f-3a4b5c6d7e8f', 'footer', 'Footer', $rules);

        Services::menus()->save($main);
        Services::menus()->save($foot);
        Services::nav()->save($main, siteId: 1, tree: new Tree([
            NodeFactory::url('projects', url: '/projects', title: 'Projects', children: [
                NodeFactory::url('house', url: '/projects/house', title: 'House'),
            ]),
            NodeFactory::url('about', url: '/about', title: 'About'),
        ]));
        Services::nav()->save($foot, siteId: 1, tree: new Tree([NodeFactory::url(
            'f-about',
            url: '/about',
            title: 'About',
        )]));

        return new NavVariable(new Navigation(
            Services::nav(),
            new ActiveNodes(static fn(LinkedElement $element): object => $element),
            static fn(): PageContext => new PageContext($path),
            static fn(): int => 1,
        ));
    }
}
