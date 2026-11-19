<?php

declare(strict_types=1);

namespace parallelogram\nav\craft;

use Craft;
use craft\errors\SiteNotFoundException;
use craft\web\Request as WebRequest;
use parallelogram\craftkit\cache\TaggedCache;
use parallelogram\craftkit\craft\CraftInvalidator;
use parallelogram\craftkit\craft\CraftTagCollector;
use parallelogram\craftkit\craft\YiiTaggedStore;
use parallelogram\nav\active\ActiveNodes;
use parallelogram\nav\active\PageContext;
use parallelogram\nav\editor\EditorPayload;
use parallelogram\nav\events\ModifyActiveEvent;
use parallelogram\nav\models\Settings;
use parallelogram\nav\Plugin;
use parallelogram\nav\resolve\LinkedElement;
use parallelogram\nav\resolve\ResolvedNode;
use parallelogram\nav\resolve\TreeResolver;
use yii\base\Event;
use yii\base\InvalidConfigException;
use yii\caching\CacheInterface;

use function assert;
use function is_string;
use function parse_url;

use const PHP_URL_PATH;

/**
 * Builds the plugin's services from Craft's components.
 *
 * @internal
 */
final class Services
{
    /**
     * Applies active states, firing {@see Plugin::EVENT_MODIFY_ACTIVE} for
     * each node when anything listens for it.
     */
    public static function active(): ActiveNodes
    {
        return new ActiveNodes(
            /** @throws SiteNotFoundException When there is no current site. */
            static fn(LinkedElement $element): ?object => Craft::$app->getElements()
                ->getElementById(
                    $element->id,
                    siteId: Craft::$app->getSites()->getCurrentSite()->id,
                ),
            Event::hasHandlers(Plugin::class, Plugin::EVENT_MODIFY_ACTIVE) ? self::modifyActive(...) : null,
        );
    }

    public static function cache(): CacheInterface
    {
        $cache = Craft::$app->getCache();
        assert(null !== $cache, description: 'Craft always configures a cache component.');

        return $cache;
    }

    /**
     * What the tree editor starts from, with Craft's linkable element types.
     */
    public static function editorPayload(): EditorPayload
    {
        $elements = Craft::$app->getElements();

        return new EditorPayload(new CraftElementStatuses($elements), (new ElementTypes($elements))->linkable());
    }

    public static function menus(): MenuConfig
    {
        return new MenuConfig(Craft::$app->getProjectConfig(), new CraftInvalidator(self::cache()), new DbTrees());
    }

    /**
     * Fires {@see Plugin::EVENT_MODIFY_ACTIVE} for a node and returns the
     * active state its handlers leave.
     */
    public static function modifyActive(ResolvedNode $node, PageContext $page, bool $active): bool
    {
        $event = new ModifyActiveEvent(['node' => $node, 'page' => $page, 'active' => $active]);
        Event::trigger(Plugin::class, Plugin::EVENT_MODIFY_ACTIVE, $event);

        return $event->active;
    }

    public static function nav(): NavService
    {
        $collector = new CraftTagCollector(Craft::$app->getElements());

        $siteUids = [];

        foreach (Craft::$app->getSites()->getAllSites() as $site) {
            $siteUids[(int) $site->id] = (string) $site->uid;
        }

        return new NavService(
            self::menus(),
            new MenuTrees(new DbTrees(), new DbVersions(), $siteUids),
            new TreeResolver(new CraftElementLookup(Craft::$app->getElements()), new CraftAutoChildren()),
            new NavCache(new TaggedCache(new YiiTaggedStore(self::cache()), $collector), $collector),
            new CraftInvalidator(self::cache()),
        );
    }

    /**
     * Menus for the current request: its site, path and matched element.
     */
    public static function navigation(Settings $settings): Navigation
    {
        return new Navigation(
            self::nav(),
            self::active(),
            /** @throws InvalidConfigException When the request can't be parsed. */
            static fn(): PageContext => self::pageContext(
                Craft::$app->getRequest(),
                Craft::$app->getUrlManager(),
                $settings->activeRelationField,
            ),
            /** @throws SiteNotFoundException When there is no current site. */
            static fn(): int => (int) Craft::$app->getSites()->getCurrentSite()->id,
        );
    }

    /**
     * The page a request is for: its URL's path, the element its URL
     * matched, and that element's ancestors and related elements. A console
     * request is the home page with no element.
     *
     * @throws InvalidConfigException When the request can't be parsed.
     */
    public static function pageContext(object $request, object $urlManager, string $relationField): PageContext
    {
        $path = parse_url($request instanceof WebRequest ? $request->getUrl() : '/', PHP_URL_PATH);

        return PageContexts::for(
            is_string($path) ? $path : '/',
            MatchedElement::from($urlManager),
            $relationField,
        );
    }

    /**
     * Exports and imports trees, matching sites by handle.
     */
    public static function porter(): TreePorter
    {
        $sites = [];

        foreach (Craft::$app->getSites()->getAllSites() as $site) {
            $sites[(string) $site->handle] = (int) $site->id;
        }

        return new TreePorter(self::nav(), $sites);
    }

    /**
     * The signed-in user's ID, for the versions they save, or null.
     */
    public static function userId(): ?int
    {
        $id = Craft::$app->getUser()->getId();

        return null === $id ? null : (int) $id;
    }
}
