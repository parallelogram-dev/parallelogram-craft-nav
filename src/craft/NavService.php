<?php

declare(strict_types=1);

namespace parallelogram\nav\craft;

use parallelogram\craftkit\cache\InvalidatorInterface;
use parallelogram\nav\menus\Menu;
use parallelogram\nav\menus\Menus;
use parallelogram\nav\resolve\ResolvedNode;
use parallelogram\nav\resolve\TreeResolver;
use parallelogram\nav\tree\InvalidTreeException;
use parallelogram\nav\tree\Tree;
use parallelogram\nav\tree\TreeStoreInterface;

/**
 * Menus, their trees, and their trees resolved for a site.
 *
 * A resolved tree is cached per menu and site through craft-kit, carrying
 * the tags of the elements it loaded and its menu's `nav:{handle}` tag. A
 * page that shows the menu picks up the same tags, so saving a linked
 * element, adding a child entry, or saving the menu purges both.
 *
 * @internal
 */
final readonly class NavService
{
    public function __construct(
        private MenuConfig $menus,
        private TreeStoreInterface $trees,
        private TreeResolver $resolver,
        private NavCache $cache,
        private InvalidatorInterface $invalidator,
    ) {}

    /**
     * Where a menu's tree for a site is kept: under the site, or under
     * {@see TreeStoreInterface::SHARED} for a shared menu.
     */
    public static function storeSite(Menu $menu, int $siteId): int
    {
        return $menu->rules->isShared() ? TreeStoreInterface::SHARED : $siteId;
    }

    public function menus(): Menus
    {
        return $this->menus->all();
    }

    /**
     * The menu's tree resolved for the site, from the cache when it can be.
     *
     * @return list<ResolvedNode>
     *
     * @throws InvalidTreeException When the stored tree can't be read.
     */
    public function resolved(Menu $menu, int $siteId): array
    {
        return $this->cache->remember(
            $menu,
            $siteId,
            /**
             * @return list<ResolvedNode>
             *
             * @throws InvalidTreeException
             */
            fn(): array => $this->resolver->resolve($this->tree($menu, $siteId), $siteId, $menu->rules->maxDepth),
        );
    }

    /**
     * Saves the menu's tree for the site, unless it doesn't fit the menu.
     *
     * @return list<string> Why the tree wasn't saved; empty once it is.
     */
    public function save(Menu $menu, int $siteId, Tree $tree): array
    {
        $errors = $tree->errors($menu);

        if ([] !== $errors) {
            return $errors;
        }

        $this->trees->save($menu->uid, self::storeSite($menu, $siteId), $tree);
        $this->invalidator->invalidate([MenuConfig::tag($menu->handle)]);

        return [];
    }

    /**
     * The menu's stored tree for the site, or an empty one.
     *
     * @throws InvalidTreeException When the stored tree can't be read.
     */
    public function tree(Menu $menu, int $siteId): Tree
    {
        return $this->trees->get($menu->uid, self::storeSite($menu, $siteId)) ?? new Tree();
    }
}
