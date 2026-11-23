<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Craft;

use Craft;
use Override;
use parallelogram\nav\controllers\MenusController;
use parallelogram\nav\craft\Services;
use parallelogram\nav\menus\Menu;
use parallelogram\nav\menus\MenuRules;
use parallelogram\nav\menus\NodeKind;
use parallelogram\nav\menus\SiteMode;
use parallelogram\nav\test\Trait\MakesCpRequestsTrait;
use parallelogram\nav\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;
use yii\web\NotFoundHttpException;
use yii\web\Response;

use function str_contains;

/**
 * @internal
 */
#[CoversClass(MenusController::class)]
#[Group('integration')]
#[Group('craft')]
final class MenusControllerTest extends TestCase
{
    use MakesCpRequestsTrait;
    use UsesCraftAppTrait;

    private const string MAIN = '0d1e2f3a-4b5c-4d6e-8f7a-8b9c0d1e2f3a';

    /**
     * @throws Throwable
     */
    private static function main(): Menu
    {
        $menu = new Menu(
            self::MAIN,
            'main',
            'Main menu',
            new MenuRules([NodeKind::Url], SiteMode::Independent, maxDepth: 2),
        );
        Services::menus()->save($menu);

        return $menu;
    }

    private static function response(mixed $response): Response
    {
        return $response instanceof Response ? $response : new Response();
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function deletesAMenu(): void
    {
        self::main();

        $this->post('p-nav/menus/delete', ['id' => self::MAIN]);

        static::assertNull(Services::menus()->all()->byUid(self::MAIN));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function editsAnExistingMenu(): void
    {
        self::main();

        $html = $this->render($this->get('p-nav/menus/edit', ['uid' => self::MAIN]));

        static::assertStringContainsString('value="Main menu"', $html);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function offersAFormForANewMenu(): void
    {
        static::assertStringContainsString('New menu', $this->render($this->get('p-nav/menus/edit')));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function refusesAHandleAnotherMenuUses(): void
    {
        self::main();

        $response = self::response($this->post('p-nav/menus/save', [
            'id'     => '1e2f3a4b-5c6d-4e7f-8a9b-0c1d2e3f4a5b',
            'handle' => 'main',
            'name'   => 'Second',
            'kinds'  => ['url'],
        ]));

        static::assertStringContainsString('Another menu already uses this handle.', $this->render($response));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function refusesAnInvalidMenu(): void
    {
        $response = self::response($this->post('p-nav/menus/save', [
            'id'     => self::MAIN,
            'handle' => '9',
            'name'   => 'Nine',
        ]));

        static::assertSame(
            [null, true],
            [
                Services::menus()->all()->byUid(self::MAIN),
                str_contains(
                    $this->render($response),
                    'Allow at least one kind of node.',
                ),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function reportsAMissingMenu(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $this->get('p-nav/menus/edit', ['uid' => '2f3a4b5c-6d7e-4f8a-9b0c-1d2e3f4a5b6d']);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function savesAMenu(): void
    {
        $this->post('p-nav/menus/save', [
            'id'       => self::MAIN,
            'handle'   => 'main',
            'name'     => 'Main menu',
            'kinds'    => ['url', 'heading'],
            'siteMode' => 'independent',
            'maxDepth' => '2',
        ]);

        static::assertEquals(
            new Menu(
                self::MAIN,
                'main',
                'Main menu',
                new MenuRules([NodeKind::Url, NodeKind::Heading], SiteMode::Independent, maxDepth: 2),
            ),
            Services::menus()->all()->byUid(self::MAIN),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function sendsTheOldListOfMenusToTheEditor(): void
    {
        static::assertStringEndsWith('p-nav', (string) $this->get('p-nav/menus/index')->getHeaders()->get('Location'));
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
        $this->setUpCpRequest();
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        $response = self::response(Craft::$app->getResponse());
        $response->setStatusCode(200);
        $response->getHeaders()->remove('Location');
        $this->tearDownCpRequest();
        $this->tearDownCraft();
    }
}
