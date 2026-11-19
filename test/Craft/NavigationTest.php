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
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

use function array_map;

/**
 * @internal
 */
#[CoversClass(Navigation::class)]
#[Group('integration')]
#[Group('craft')]
final class NavigationTest extends TestCase
{
    use UsesCraftAppTrait;

    private int $pages = 0;

    /**
     * @throws Throwable
     */
    #[Test]
    public function findsMenusByHandle(): void
    {
        $navigation = $this->navigation();

        static::assertSame([['footer', 'main'], 'Main', null], [
            $navigation->handles(),
            $navigation->menu('main')?->name,
            $navigation->menu('nope'),
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function resolvesEachMenuOncePerRequest(): void
    {
        $navigation = $this->navigation();

        $first  = $navigation->nodes('main');
        $second = $navigation->nodes('main');

        static::assertSame(
            [[true], 1, true],
            [
                array_map(static fn(NavNode $node): bool => $node->state->current, $first),
                $this->pages,
                $first === $second,
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function showsNothingForAMenuThatDoesntExist(): void
    {
        static::assertSame([], $this->navigation()->nodes('nope'));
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
    private function navigation(): Navigation
    {
        $rules = new MenuRules([NodeKind::Url]);
        $main  = new Menu('2f3a4b5c-6d7e-4f8a-9b0c-1d2e3f4a5b6c', 'main', 'Main', $rules);
        $foot  = new Menu('3a4b5c6d-7e8f-4a9b-8c1d-2e3f4a5b6c7d', 'footer', 'Footer', $rules);

        Services::menus()->save($main);
        Services::menus()->save($foot);
        Services::nav()->save($main, siteId: 1, tree: new Tree([NodeFactory::url('a', url: '/about')]));

        return new Navigation(
            Services::nav(),
            new ActiveNodes(static fn(LinkedElement $element): object => $element),
            function (): PageContext {
                ++$this->pages;

                return new PageContext('/about');
            },
            static fn(): int => 1,
        );
    }
}
