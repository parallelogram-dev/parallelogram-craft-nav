<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Craft;

use Craft;
use craft\console\Request as ConsoleRequest;
use craft\elements\Entry;
use craft\elements\User;
use craft\web\Request;
use Override;
use parallelogram\nav\active\NavNode;
use parallelogram\nav\active\PageContext;
use parallelogram\nav\craft\Services;
use parallelogram\nav\editor\EditorSite;
use parallelogram\nav\events\ModifyActiveEvent;
use parallelogram\nav\menus\Menu;
use parallelogram\nav\menus\MenuRules;
use parallelogram\nav\menus\NodeKind;
use parallelogram\nav\models\Settings;
use parallelogram\nav\Plugin;
use parallelogram\nav\test\TestAsset\Factory\NodeFactory;
use parallelogram\nav\test\TestAsset\Fake\StaticUrlManager;
use parallelogram\nav\test\Trait\UsesCraftAppTrait;
use parallelogram\nav\tree\Tree;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;
use yii\base\Event;

use function array_map;
use function count;

/**
 * @internal
 */
#[CoversClass(Services::class)]
#[CoversClass(ModifyActiveEvent::class)]
#[Group('integration')]
#[Group('craft')]
final class ServicesTest extends TestCase
{
    use UsesCraftAppTrait;

    private const string MAIN = '6e7f8a9b-0c1d-4e2f-8a3b-4c5d6e7f8a9b';

    public static function onlyBForced(ModifyActiveEvent $event): void
    {
        $event->active = 'b' === $event->node?->id;
    }

    /**
     * @param list<NavNode> $nodes
     *
     * @return list<bool>
     */
    private static function actives(array $nodes): array
    {
        return array_map(static fn(NavNode $node): bool => $node->state->active, $nodes);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function buildsMenusForTheCurrentRequest(): void
    {
        Services::menus()->save(new Menu(self::MAIN, 'main', 'Main', new MenuRules([NodeKind::Url])));
        Services::nav()->save(
            new Menu(self::MAIN, 'main', 'Main', new MenuRules([NodeKind::Url])),
            siteId: 1,
            tree: new Tree([NodeFactory::url('a', url: '/')]),
        );

        $nodes = Services::navigation(new Settings())->nodes('main');

        static::assertSame([1, 'a'], [count($nodes), $nodes[0]->id ?? null]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function buildsTheEditorsStartingPoint(): void
    {
        $entry   = $this->makePage();
        $menu    = new Menu(self::MAIN, 'main', 'Main', new MenuRules([NodeKind::Element]));
        $payload = Services::editorPayload()->for(
            $menu,
            new Tree([NodeFactory::entry('a', entryId: (int) $entry->id)]),
            new EditorSite(1),
        );

        $id = (int) $entry->id;

        static::assertSame(["entry:{$id}" => "Entry {$id}"], $payload['titles']);
    }

    #[Test]
    public function keepsTheActiveStateNoModuleChanges(): void
    {
        static::assertSame(
            [true, false],
            [
                Services::modifyActive(NodeFactory::resolved('a', url: '/'), new PageContext('/'), active: true),
                Services::modifyActive(NodeFactory::resolved('a', url: '/'), new PageContext('/'), active: false),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function letsModulesChangeActiveStates(): void
    {
        $plain = Services::active()->apply([
            NodeFactory::resolved('a', url: '/'),
            NodeFactory::resolved('b', url: '/b'),
        ], new PageContext('/'));
        Event::on(Plugin::class, Plugin::EVENT_MODIFY_ACTIVE, [self::class, 'onlyBForced']);
        $forced = Services::active()->apply([
            NodeFactory::resolved('a', url: '/'),
            NodeFactory::resolved('b', url: '/b'),
        ], new PageContext('/'));

        static::assertSame([[true, false], [false, true]], [self::actives($plain), self::actives($forced)]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function loadsALinkedElementInTheCurrentSite(): void
    {
        $page  = $this->makePage();
        $nodes = Services::active()->apply([NodeFactory::resolved(
            'a',
            url: null,
            element: NodeFactory::linked((int) $page->id, title: 'A', url: null),
        )], new PageContext('/'));

        $element = ($nodes[0] ?? null)?->getElement();

        static::assertSame([Entry::class, $page->id], [
            null === $element ? null : $element::class,
            $element instanceof Entry ? $element->id : null,
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function matchesSitesByHandleWhenPorting(): void
    {
        static::assertStringContainsString('"menus": {}', Services::porter()->export('none'));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function readsThePageFromTheRequest(): void
    {
        $web = new Request();
        $web->setUrl('/projects/house?x=1');
        $query = new Request();
        $query->setUrl('?x=1');

        static::assertEquals(
            [new PageContext('/projects/house'), new PageContext('/'), new PageContext('/')],
            [
                Services::pageContext($web, new StaticUrlManager(false), relationField: ''),
                Services::pageContext($query, new StaticUrlManager(false), relationField: ''),
                Services::pageContext(new ConsoleRequest(), new StaticUrlManager(false), relationField: ''),
            ],
        );
    }

    #[Test]
    public function sharesCraftsCache(): void
    {
        static::assertSame(Craft::$app->getCache(), Services::cache());
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function tellsWhoIsSignedInForTheVersionsTheySave(): void
    {
        $user = User::find()->admin(true)->one();
        Craft::$app->getUser()->setIdentity(null);
        $nobody = Services::userId();
        Craft::$app->getUser()->setIdentity($user instanceof User ? $user : null);
        $admin = Services::userId();
        Craft::$app->getUser()->setIdentity(null);

        static::assertSame([null, $user instanceof User ? $user->id : null], [$nobody, $admin]);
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
        Event::off(Plugin::class, Plugin::EVENT_MODIFY_ACTIVE, [self::class, 'onlyBForced']);
        $this->tearDownCraft();
    }
}
