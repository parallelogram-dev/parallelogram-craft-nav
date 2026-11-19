<?php

declare(strict_types=1);

namespace parallelogram\nav\craft;

use craft\events\ConfigEvent;
use craft\services\ProjectConfig;
use parallelogram\craftkit\cache\InvalidatorInterface;
use parallelogram\craftkit\cache\Tag;
use parallelogram\nav\menus\Menu;
use parallelogram\nav\menus\Menus;
use parallelogram\nav\tree\TreeStoreInterface;
use yii\base\ErrorException;
use yii\base\Exception;
use yii\base\InvalidConfigException;
use yii\base\NotSupportedException;
use yii\web\ServerErrorHttpException;

use function array_filter;
use function array_map;
use function array_unique;
use function array_values;

/**
 * Menu definitions in project config, under `pNav.menus.{uid}`. When one is
 * added, changed or removed (including by a deploy applying project
 * config), the menu's `nav:{handle}` tag is invalidated, so its cached trees
 * and the pages showing it are purged.
 *
 * @internal
 */
final readonly class MenuConfig
{
    public const string PATH = self::ROOT . '.menus';

    public const string ROOT = 'pNav';

    public function __construct(
        private ProjectConfig $config,
        private InvalidatorInterface $invalidator,
        private TreeStoreInterface $trees,
    ) {}

    /**
     * The tag on everything that shows a menu.
     */
    public static function tag(string $handle): string
    {
        return Tag::custom('nav', $handle);
    }

    private static function tagFor(string $uid, mixed $config): string
    {
        $menu = Menu::fromConfig($uid, $config);

        return null === $menu ? '' : self::tag($menu->handle);
    }

    public function all(): Menus
    {
        return Menus::fromConfig($this->config->get(self::PATH));
    }

    /**
     * @throws ErrorException|Exception|InvalidConfigException|NotSupportedException|ServerErrorHttpException
     */
    public function delete(string $uid): void
    {
        $this->config->remove(self::PATH . ".{$uid}", "Delete menu “{$uid}”");
    }

    /**
     * Purges the menu under its handle before and after the change, and
     * forgets its trees when it's removed.
     */
    public function handleChange(ConfigEvent $event): void
    {
        $uid = $event->tokenMatches[0] ?? '';

        if (null === $event->newValue && '' !== $uid) {
            $this->trees->forget($uid);
        }

        $tags = array_map(
            static fn(mixed $config): string => self::tagFor($uid, $config),
            [$event->oldValue, $event->newValue],
        );

        $this->invalidator->invalidate(array_values(array_unique(array_filter(
            $tags,
            static fn(string $tag): bool => '' !== $tag,
        ))));
    }

    public function register(): void
    {
        $path    = self::PATH . '.{uid}';
        $handler = $this->handleChange(...);

        $this->config->onAdd($path, $handler)->onUpdate($path, $handler)->onRemove($path, $handler);
    }

    /**
     * @throws ErrorException|Exception|InvalidConfigException|NotSupportedException|ServerErrorHttpException
     */
    public function save(Menu $menu): void
    {
        $this->config->set(self::PATH . ".{$menu->uid}", $menu->toConfig(), "Save menu “{$menu->handle}”");
    }
}
