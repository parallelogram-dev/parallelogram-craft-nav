<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Craft;

use Craft;
use craft\enums\CmsEdition;
use Override;
use parallelogram\nav\controllers\EditorController;
use parallelogram\nav\craft\Services;
use parallelogram\nav\menus\Menu;
use parallelogram\nav\menus\MenuPermissions;
use parallelogram\nav\menus\MenuRules;
use parallelogram\nav\menus\NodeKind;
use parallelogram\nav\menus\SiteMode;
use parallelogram\nav\resolve\ResolvedNode;
use parallelogram\nav\test\TestAsset\Factory\NodeFactory;
use parallelogram\nav\test\TestAsset\Fake\PermittedUser;
use parallelogram\nav\test\Trait\MakesCpRequestsTrait;
use parallelogram\nav\test\Trait\UsesCraftAppTrait;
use parallelogram\nav\tree\Tree;
use parallelogram\nav\web\assets\editor\EditorAsset;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

use function array_map;
use function count;
use function json_encode;
use function preg_match;
use function str_contains;

use const JSON_THROW_ON_ERROR;

/**
 * @internal
 */
#[CoversClass(EditorController::class)]
#[CoversClass(EditorAsset::class)]
#[Group('integration')]
#[Group('craft')]
final class EditorControllerTest extends TestCase
{
    use MakesCpRequestsTrait;
    use UsesCraftAppTrait;

    private const string MAIN = '3a4b5c6d-7e8f-4a9b-8c0d-1e2f3a4b5c6d';

    private CmsEdition $edition = CmsEdition::Solo;

    /**
     * @throws Throwable
     */
    private static function menu(SiteMode $mode = SiteMode::Shared): Menu
    {
        $menu = new Menu(
            self::MAIN,
            'main',
            'Main menu',
            new MenuRules([NodeKind::Element, NodeKind::Url], $mode, maxDepth: 2),
        );
        Services::menus()->save($menu);

        return $menu;
    }

    private static function response(mixed $response): Response
    {
        return $response instanceof Response ? $response : new Response();
    }

    private static function webResponse(): Response
    {
        return self::response(Craft::$app->getResponse());
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function emptiesAMenuOnlyWhenTheSaveSaysSo(): void
    {
        $menu = self::menu();
        Services::nav()->save($menu, siteId: 1, tree: new Tree([NodeFactory::url('a', url: '/')]));

        $refused = $this->save(['menuId' => self::MAIN, 'siteId' => '1', 'tree' => '[]']);
        $results = [$refused->getStatusCode(), $refused->data['confirmEmpty'] ?? null];
        $kept    = count(Services::nav()->tree($menu, siteId: 1)->nodes);
        self::webResponse()->setStatusCode(200);

        $confirmed = $this->save(['menuId' => self::MAIN, 'siteId' => '1', 'tree' => '[]', 'confirmEmpty' => '1']);

        static::assertSame(
            [400, true, 1, 200, []],
            [...$results, $kept, $confirmed->getStatusCode(), Services::nav()->tree($menu, siteId: 1)->toArray()],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function flagsLinksThatWontShowAndLinksToTheHistory(): void
    {
        $menu = self::menu();
        $id   = (int) $this->makePage('Draft', enabled: false)->id;
        Services::nav()->save($menu, siteId: 1, tree: new Tree([NodeFactory::entry('a', entryId: $id)]));

        $html = $this->render($this->get('p-nav/editor/edit', ['uid' => self::MAIN]));

        static::assertSame(
            [true, true],
            [
                str_contains($html, "&quot;statuses&quot;:{&quot;entry:{$id}&quot;:&quot;disabled&quot;}"),
                str_contains($html, 'p-nav/history/' . self::MAIN . '/default'),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function hidesAnItemOnASingleSiteAndKeepsItHidden(): void
    {
        $menu = self::menu();
        $uid  = (string) Craft::$app->getSites()->getPrimarySite()->uid;
        $tree = [
            ['sites' => [$uid => ['title' => '', 'hidden' => true]]] + NodeFactory::url('a', url: '/a')->toArray(),
            NodeFactory::url('b', url: '/b')->toArray(),
        ];

        $this->save(['menuId' => self::MAIN, 'siteId' => '1', 'tree' => $tree]);

        static::assertSame(
            [[$uid => ['title' => '', 'hidden' => true]], ['b']],
            [
                Services::nav()->tree($menu, siteId: 1)->toArray()[0]['sites'] ?? null,
                array_map(
                    static fn(ResolvedNode $node): string => $node->id,
                    Services::nav()->resolved($menu, siteId: 1),
                ),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function keepsAVersionNamingWhoSavedIt(): void
    {
        $menu = self::menu();

        $this->save(['menuId' => self::MAIN, 'tree' => [NodeFactory::url('a', url: '/')->toArray()]]);

        static::assertSame(
            Craft::$app->getUser()->getId(),
            Services::nav()->versions($menu, siteId: 1)[0]->saved->userId ?? null,
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function leavesOutTabsWithOnlyOneMenu(): void
    {
        $menu = self::menu();

        static::assertStringNotContainsString(
            'pane-header',
            $this->render($this->get('p-nav/editor/edit', ['uid' => $menu->uid])),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function letsAUserEditAMenuTheyAreGranted(): void
    {
        $menu                = self::menu();
        Craft::$app->edition = CmsEdition::Team;
        Craft::$app->getUser()->setIdentity(PermittedUser::with([MenuPermissions::name($menu)]));

        static::assertStringContainsString(
            'p-nav/editor/' . self::MAIN,
            (string) $this->get('p-nav/editor/index')->getHeaders()->get('Location'),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function linksBackToNavigationFromTheEditor(): void
    {
        $menu = self::menu();
        $html = $this->render($this->get('p-nav/editor/edit', ['uid' => $menu->uid]));

        static::assertSame(
            [true, true],
            [str_contains($html, '<span>Navigation</span>'), str_contains($html, "<span>{$menu->name}</span>")],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function linksToEveryEditableMenuInCraftsCardTabs(): void
    {
        $menu   = self::menu();
        $footer = new Menu(
            '5c6d7e8f-9a0b-4c1d-8e2f-3a4b5c6d7e8f',
            'footer',
            'Footer',
            new MenuRules([NodeKind::Url], SiteMode::Shared),
        );
        Services::menus()->save($footer);

        $html = $this->render($this->get('p-nav/editor/edit', ['uid' => $menu->uid]));

        static::assertSame(
            [true, true, true],
            [
                str_contains($html, '<header id="content-header" class="pane-header">'),
                1 === preg_match(
                    "#<a id=\"tab-{$menu->uid}\" class=\"sel\"[^>]*href=\"[^\"]*/p-nav/editor/{$menu->uid}/default\"#",
                    $html,
                ),
                1 === preg_match(
                    "#<a id=\"tab-{$footer->uid}\"[^>]*href=\"[^\"]*/p-nav/editor/{$footer->uid}/default\"#",
                    $html,
                ),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function marksNodesTheMenuDoesntAllow(): void
    {
        self::menu();

        $response = $this->save([
            'menuId' => self::MAIN,
            'tree'   => json_encode([NodeFactory::heading('h')->toArray()], JSON_THROW_ON_ERROR),
        ]);

        static::assertSame(
            [400, ['h' => ['“Main menu” doesn’t allow Heading nodes.']], []],
            [$response->getStatusCode(), $response->data['nodeErrors'] ?? null, $response->data['errors'] ?? null],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function opensAnIndependentMenuInTheSiteAsked(): void
    {
        self::menu(SiteMode::Independent);

        $html = $this->render($this->get('p-nav/editor/edit', ['uid' => self::MAIN, 'site' => 'default']));

        static::assertStringNotContainsString('Every site shares this tree', $html);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function opensTheEditorWithTheTreeAndLiveTitles(): void
    {
        $menu = self::menu();
        $id   = (int) $this->makePage()->id;
        Services::nav()->save($menu, siteId: 1, tree: new Tree([NodeFactory::entry('a', entryId: $id)]));

        $html = $this->render($this->get('p-nav/editor/edit', ['uid' => self::MAIN]));

        static::assertSame(
            [true, true, true, true],
            [
                str_contains($html, 'data-p-nav-editor'),
                str_contains($html, "entry:{$id}"),
                str_contains($html, '<span class="pk-count">1 item</span>'),
                str_contains($html, ' · Imported '),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function opensTheFirstMenuTheUserMayEdit(): void
    {
        self::menu();

        static::assertStringContainsString(
            'p-nav/editor/' . self::MAIN,
            (string) $this->get('p-nav/editor/index')->getHeaders()->get('Location'),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function refusesAPostedTreeThatIsntJson(): void
    {
        self::menu();

        $this->expectException(BadRequestHttpException::class);

        $this->save(['menuId' => self::MAIN, 'tree' => '[{']);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function refusesUsersWithoutTheMenusPermission(): void
    {
        self::menu();
        Craft::$app->edition = CmsEdition::Team;
        Craft::$app->getUser()->setIdentity(PermittedUser::with());

        $this->expectException(ForbiddenHttpException::class);
        $this->expectExceptionMessage('You can’t edit this menu.');

        $this->get('p-nav/editor/edit', ['uid' => self::MAIN]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function reportsAMissingMenu(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $this->get('p-nav/editor/edit', ['uid' => '4b5c6d7e-8f9a-4b0c-9d1e-2f3a4b5c6d7e']);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function reportsAMissingSite(): void
    {
        self::menu();

        $this->expectException(NotFoundHttpException::class);

        $this->get('p-nav/editor/edit', ['uid' => self::MAIN, 'site' => 'nowhere']);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function savesAnEmptyTreeForAMenuThatIsAlreadyEmpty(): void
    {
        $menu = self::menu();

        $response = $this->save(['menuId' => self::MAIN, 'siteId' => '1', 'tree' => '[]']);

        static::assertSame([200, []], [$response->getStatusCode(), Services::nav()->tree($menu, siteId: 1)->toArray()]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function savesAPostedTree(): void
    {
        $menu = self::menu();
        $tree = [NodeFactory::url('a', url: '/about')->toArray()];

        $response = $this->save(['menuId' => self::MAIN, 'siteId' => '1', 'tree' => $tree]);

        static::assertSame(
            [200, $tree, $tree],
            [
                $response->getStatusCode(),
                $response->data['tree'] ?? null,
                Services::nav()->tree($menu, siteId: 1)->toArray(),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function savesForThePrimarySiteWhenNoneIsPosted(): void
    {
        $menu = self::menu(SiteMode::Independent);
        $tree = [NodeFactory::url('a', url: '/')->toArray()];

        $this->save(['menuId' => self::MAIN, 'tree' => json_encode($tree, JSON_THROW_ON_ERROR)]);

        static::assertSame(
            $tree,
            Services::nav()->tree($menu, (int) Craft::$app->getSites()->getPrimarySite()->id)->toArray(),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function saysThereAreNoMenusYet(): void
    {
        static::assertStringContainsString('No menus yet.', $this->render($this->get('p-nav/editor/index')));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function showsAnEmptyListWhenThereAreNoMenus(): void
    {
        static::assertStringContainsString('No menus yet.', $this->render($this->get('p-nav/editor/index')));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function showsHowFullTheMenuIsAndWhoSavedItAboveTheEditor(): void
    {
        $menu  = self::menu(SiteMode::Independent);
        $draft = (int) $this->makePage('Draft', enabled: false)->id;
        $this->save([
            'menuId' => self::MAIN,
            'tree'   => [
                NodeFactory::url('a', url: '/')->toArray(),
                NodeFactory::entry('b', entryId: $draft)->toArray(),
            ],
        ]);
        $name   = (string) Craft::$app->getUser()->getIdentity()?->getName();
        $editor = $this->render($this->get('p-nav/editor/edit', ['uid' => $menu->uid]));

        static::assertSame(
            [true, true, true],
            [
                str_contains($editor, '<span class="pk-count">2 items</span>'),
                str_contains($editor, '1 broken link'),
                str_contains($editor, "by {$name}"),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function tellsAUserWithNoMenusSo(): void
    {
        self::menu();
        Craft::$app->edition = CmsEdition::Team;
        Craft::$app->getUser()->setIdentity(PermittedUser::with());

        static::assertStringContainsString(
            'There are no menus you can edit.',
            $this->render($this->get('p-nav/editor/index')),
        );
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
        $this->setUpCpRequest();
        $this->edition = Craft::$app->edition;
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        Craft::$app->edition = $this->edition;
        self::request()->setAcceptableContentTypes([]);
        self::webResponse()->setStatusCode(200);
        self::webResponse()->getHeaders()->remove('Location');
        $this->tearDownCpRequest();
        $this->tearDownCraft();
    }

    /**
     * @param array<string, mixed> $body
     *
     * @throws Throwable
     */
    private function save(array $body): Response
    {
        self::request()->setAcceptableContentTypes(['application/json' => ['q' => 1]]);

        return self::response($this->post('p-nav/editor/save', $body));
    }
}
