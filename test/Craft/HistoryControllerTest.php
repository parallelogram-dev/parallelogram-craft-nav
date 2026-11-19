<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Craft;

use Craft;
use craft\enums\CmsEdition;
use Override;
use parallelogram\nav\controllers\HistoryController;
use parallelogram\nav\craft\EditableMenus;
use parallelogram\nav\craft\Services;
use parallelogram\nav\menus\Menu;
use parallelogram\nav\menus\MenuRules;
use parallelogram\nav\menus\NodeKind;
use parallelogram\nav\menus\SiteMode;
use parallelogram\nav\test\TestAsset\Factory\NodeFactory;
use parallelogram\nav\test\TestAsset\Fake\PermittedUser;
use parallelogram\nav\test\Trait\MakesCpRequestsTrait;
use parallelogram\nav\test\Trait\UsesCraftAppTrait;
use parallelogram\nav\tree\Tree;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

use function count;
use function str_contains;

/**
 * @internal
 */
#[CoversClass(HistoryController::class)]
#[CoversClass(EditableMenus::class)]
#[Group('integration')]
#[Group('craft')]
final class HistoryControllerTest extends TestCase
{
    use MakesCpRequestsTrait;
    use UsesCraftAppTrait;

    private const string MAIN = '5c6d7e8f-9a0b-4c1d-8e2f-3a4b5c6d7e8f';

    private CmsEdition $edition = CmsEdition::Solo;

    private static function location(Response $response): string
    {
        return (string) $response->getHeaders()->get('Location');
    }

    /**
     * @throws Throwable
     */
    private static function menu(?int $maxDepth = 2, SiteMode $mode = SiteMode::Independent): Menu
    {
        $menu = new Menu(
            self::MAIN,
            'main',
            'Main menu',
            new MenuRules([NodeKind::Element, NodeKind::Url, NodeKind::Heading], $mode, $maxDepth),
        );
        Services::menus()->save($menu);

        return $menu;
    }

    private static function response(mixed $response): Response
    {
        return $response instanceof Response ? $response : new Response();
    }

    /**
     * Saves two versions of the menu for the default site: a link to
     * Contact and a heading above it, then an empty tree.
     *
     * @return array{int, int}
     *
     * @throws Throwable
     */
    private static function twoVersions(Menu $menu): array
    {
        Services::nav()->save($menu, siteId: 1, tree: new Tree([
            NodeFactory::heading('h', title: 'Studio'),
            NodeFactory::url('c', url: '/contact', title: 'Contact'),
        ]));
        Services::nav()->save($menu, siteId: 1, tree: new Tree());
        $versions = Services::nav()->versions($menu, siteId: 1);

        return [$versions[1]->id ?? 0, $versions[0]->id ?? 0];
    }

    private static function webResponse(): Response
    {
        return self::response(Craft::$app->getResponse());
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function listsASharedMenusSingleHistory(): void
    {
        $menu = self::menu(mode: SiteMode::Shared);
        Services::nav()->save($menu, siteId: 1, tree: new Tree([NodeFactory::url('a', url: '/a')]));

        $html = $this->render($this->get('p-nav/history/index', ['uid' => self::MAIN]));

        static::assertSame(
            [true, false],
            [str_contains($html, '/version/'), str_contains($html, 'class="p-nav-sites"')],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function listsTheVersionsNewestFirst(): void
    {
        [$older, $newer] = self::twoVersions(self::menu());

        $html = $this->render($this->get('p-nav/history/index', ['uid' => self::MAIN, 'site' => 'default']));

        static::assertSame(
            [true, true, true],
            [
                str_contains($html, "/version/{$older}"),
                str_contains($html, "/version/{$newer}"),
                str_contains($html, 'Command line or a deleted user'),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function namesTheUserWhoSavedAVersion(): void
    {
        $menu = self::menu();
        Services::nav()->save($menu, siteId: 1, tree: new Tree(), userId: Services::userId());

        $html = $this->render($this->get('p-nav/history/index', ['uid' => self::MAIN]));

        static::assertStringNotContainsString('Command line or a deleted user', $html);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function previewsAVersionWithoutChangingTheMenu(): void
    {
        $menu = self::menu();
        [$older] = self::twoVersions($menu);

        $html = $this->render($this->get('p-nav/history/view', [
            'uid'       => self::MAIN,
            'site'      => 'default',
            'versionId' => $older,
        ]));

        static::assertSame(
            [true, true, []],
            [
                str_contains($html, 'Studio'),
                str_contains($html, 'Contact'),
                Services::nav()->tree($menu, siteId: 1)->nodes,
            ],
        );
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

        $this->get('p-nav/history/index', ['uid' => self::MAIN]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function reportsARestoreOfAMissingVersion(): void
    {
        self::menu();

        $this->expectException(NotFoundHttpException::class);

        $this->post('p-nav/history/restore', ['menuId' => self::MAIN, 'site' => 'default', 'versionId' => '999999']);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function reportsARestoreWithNoVersion(): void
    {
        self::menu();

        $this->expectException(BadRequestHttpException::class);

        $this->post('p-nav/history/restore', ['menuId' => self::MAIN]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function reportsAVersionOfAnotherMenu(): void
    {
        self::menu();

        $this->expectException(NotFoundHttpException::class);
        $this->expectExceptionMessage('Version not found.');

        $this->get('p-nav/history/view', ['uid' => self::MAIN, 'site' => 'default', 'versionId' => 999_999]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function restoresAVersionAndReturnsToTheEditor(): void
    {
        $menu = self::menu();
        [$older] = self::twoVersions($menu);

        $response = self::response($this->post('p-nav/history/restore', [
            'menuId'    => self::MAIN,
            'versionId' => (string) $older,
        ]));

        static::assertSame(
            [true, 2, 3],
            [
                str_contains(self::location($response), 'p-nav/editor/' . self::MAIN . '/default'),
                count(Services::nav()->tree($menu, siteId: 1)->nodes),
                count(Services::nav()->versions($menu, siteId: 1)),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function returnsToTheHistoryWhenAVersionNoLongerFits(): void
    {
        $menu = self::menu(maxDepth: null);
        Services::nav()->save($menu, siteId: 1, tree: new Tree([
            NodeFactory::url('a', url: '/a', children: [NodeFactory::heading('b')]),
        ]));
        Services::nav()->save($menu, siteId: 1, tree: new Tree());
        $older = Services::nav()->versions($menu, siteId: 1)[1]->id ?? 0;
        self::menu(maxDepth: 1);

        $response = self::response($this->post('p-nav/history/restore', [
            'menuId'    => self::MAIN,
            'site'      => 'default',
            'versionId' => (string) $older,
        ]));

        static::assertSame(
            [true, []],
            [
                str_contains(self::location($response), 'p-nav/history/' . self::MAIN . '/default'),
                Services::nav()->tree($menu, siteId: 1)->nodes,
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function saysWhenThereAreNoVersionsYet(): void
    {
        self::menu();

        static::assertStringContainsString(
            'No saved versions yet.',
            $this->render($this->get('p-nav/history/index', ['uid' => self::MAIN])),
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
        self::webResponse()->setStatusCode(200);
        self::webResponse()->getHeaders()->remove('Location');
        $this->tearDownCpRequest();
        $this->tearDownCraft();
    }
}
