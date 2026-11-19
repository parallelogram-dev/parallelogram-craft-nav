<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Craft;

use Override;
use parallelogram\nav\craft\Services;
use parallelogram\nav\craft\TreePorter;
use parallelogram\nav\menus\Menu;
use parallelogram\nav\menus\MenuRules;
use parallelogram\nav\menus\NodeKind;
use parallelogram\nav\menus\SiteMode;
use parallelogram\nav\test\TestAsset\Factory\NodeFactory;
use parallelogram\nav\test\Trait\UsesCraftAppTrait;
use parallelogram\nav\tree\InvalidTreeException;
use parallelogram\nav\tree\Tree;
use parallelogram\nav\tree\TreeTransfer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * Exporting and importing between a shared "main" menu and a per-site
 * "footer" menu, on the sandbox's site (1) and a site 2 that only the
 * porter knows about.
 *
 * @internal
 */
#[CoversClass(TreePorter::class)]
#[Group('integration')]
#[Group('craft')]
final class TreePorterTest extends TestCase
{
    use UsesCraftAppTrait;

    private const string FOOTER = '7f8a9b0c-1d2e-4f3a-8b4c-5d6e7f8a9b0c';

    private const string MAIN = '8a9b0c1d-2e3f-4a4b-8c5d-6e7f8a9b0c1d';

    private static function footer(): Menu
    {
        return new Menu(
            self::FOOTER,
            'footer',
            'Footer',
            new MenuRules([NodeKind::Url], SiteMode::Independent, maxDepth: 1),
        );
    }

    private static function main(): Menu
    {
        return new Menu(self::MAIN, 'main', 'Main', new MenuRules([NodeKind::Url]));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function exportsSharedAndPerSiteTrees(): void
    {
        $porter = $this->porter();
        $tree   = new Tree([NodeFactory::url('a', url: '/a')]);
        Services::nav()->save(self::main(), siteId: 1, tree: $tree);
        Services::nav()->save(self::footer(), siteId: 2, tree: $tree);

        static::assertEquals(
            [
                ['main' => [TreeTransfer::SHARED => $tree], 'footer' => ['default' => new Tree(), 'fr' => $tree]],
                ['footer' => ['default' => new Tree(), 'fr' => $tree]],
            ],
            [TreeTransfer::decode($porter->export()), TreeTransfer::decode($porter->export('footer'))],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function importsWhatFitsAndReportsTheRest(): void
    {
        $porter = $this->porter();
        $tree   = new Tree([NodeFactory::url('a', url: '/a')]);
        $deep   = new Tree([NodeFactory::url('a', url: '/a', children: [NodeFactory::url('b', url: '/b')])]);

        $report = $porter->import(TreeTransfer::encode([
            'main'   => [TreeTransfer::SHARED => $tree, 'default' => $tree],
            'footer' => ['fr' => $tree, 'de' => $tree, TreeTransfer::SHARED => $tree, 'default' => $deep],
            'gone'   => ['default' => $tree],
        ]));

        static::assertEquals(
            [
                [
                    'Imported “main” for “*”.',
                    'Skipped “main” for “default”: it doesn\'t match a site, or the menu\'s site mode, here.',
                    'Imported “footer” for “fr”.',
                    'Skipped “footer” for “de”: it doesn\'t match a site, or the menu\'s site mode, here.',
                    'Skipped “footer” for “*”: it doesn\'t match a site, or the menu\'s site mode, here.',
                    'Skipped “footer” for “default”: “Footer” allows 1 level(s); node “b” is on level 2.',
                    'Skipped “gone”: there\'s no such menu here.',
                ],
                $tree,
                $tree,
            ],
            [$report, Services::nav()->tree(self::main(), siteId: 1), Services::nav()->tree(self::footer(), siteId: 2)],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function refusesAFileItCantRead(): void
    {
        $this->expectException(InvalidTreeException::class);

        $this->porter()->import('{');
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
    private function porter(): TreePorter
    {
        Services::menus()->save(self::main());
        Services::menus()->save(self::footer());

        return new TreePorter(Services::nav(), ['default' => 1, 'fr' => 2]);
    }
}
