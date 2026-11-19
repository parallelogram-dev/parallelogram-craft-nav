<?php

declare(strict_types=1);

namespace parallelogram\nav\craft;

use JsonException;
use parallelogram\craftkit\cache\InvalidatorInterface;
use parallelogram\nav\history\Version;
use parallelogram\nav\menus\Menu;
use parallelogram\nav\menus\Menus;
use parallelogram\nav\resolve\ResolvedNode;
use parallelogram\nav\resolve\TreeResolver;
use parallelogram\nav\tree\InvalidTreeException;
use parallelogram\nav\tree\SiteView;
use parallelogram\nav\tree\Tree;
use parallelogram\nav\tree\TreeStoreInterface;

/**
 * Menus, their trees, their saved versions, and their trees resolved for a
 * site.
 *
 * A resolved tree is cached per menu and site through craft-kit, carrying
 * the tags of the elements it loaded and its menu's `nav:{handle}` tag. A
 * page that shows the menu picks up the same tags, so saving a linked
 * element, adding a child entry, or saving the menu purges both. A shared
 * menu's tree is resolved as the site shows it ({@see SiteView}).
 *
 * @internal
 */
final readonly class NavService
{
    public function __construct(
        private MenuConfig $menus,
        private MenuTrees $trees,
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
            fn(): array => $this->resolver->resolve($this->shown($menu, $siteId), $siteId, $menu->rules->maxDepth),
        );
    }

    /**
     * Saves one of the menu's earlier versions as its tree again, as a new
     * version.
     *
     * @return list<string>|null Why it wasn't restored (empty once it is), or null when there's no such version.
     *
     * @throws InvalidTreeException When a stored tree can't be read.
     * @throws JsonException Never: trees hold only strings, numbers and nulls.
     */
    public function restore(Menu $menu, int $siteId, int $versionId, ?int $userId = null): ?array
    {
        $version = $this->version($menu, $siteId, $versionId);

        return null === $version ? null : $this->save($menu, $siteId, $version->tree, $userId);
    }

    /**
     * Saves the menu's tree for the site, unless it doesn't fit the menu,
     * and keeps it as a version unless it's the same as the latest one.
     *
     * @return list<string> Why the tree wasn't saved; empty once it is.
     *
     * @throws InvalidTreeException When a stored version can't be read.
     * @throws JsonException Never: trees hold only strings, numbers and nulls.
     */
    public function save(Menu $menu, int $siteId, Tree $tree, ?int $userId = null): array
    {
        $errors = $tree->errors($menu);

        if ([] !== $errors) {
            return $errors;
        }

        $storeSite = self::storeSite($menu, $siteId);
        $latest    = $this->trees->versions->all($menu->uid, $storeSite)[0] ?? null;

        $this->trees->trees->save($menu->uid, $storeSite, $tree);
        $this->invalidator->invalidate([MenuConfig::tag($menu->handle)]);

        if (null === $latest || $latest->tree->toJson() !== $tree->toJson()) {
            $this->trees->versions->record($menu->uid, $storeSite, $tree, $userId);
        }

        return [];
    }

    /**
     * The menu's stored tree for the site, or an empty one.
     *
     * @throws InvalidTreeException When the stored tree can't be read.
     */
    public function tree(Menu $menu, int $siteId): Tree
    {
        return $this->trees->trees->get($menu->uid, self::storeSite($menu, $siteId)) ?? new Tree();
    }

    /**
     * One of the menu's saved versions for the site, or null when it isn't
     * one of them.
     *
     * @throws InvalidTreeException When the stored tree can't be read.
     */
    public function version(Menu $menu, int $siteId, int $versionId): ?Version
    {
        $version = $this->trees->versions->get($versionId);

        return null !== $version
        && $version->menuUid === $menu->uid
        && $version->siteId === self::storeSite($menu, $siteId)
            ? $version
            : null;
    }

    /**
     * The menu's saved versions for the site, newest first.
     *
     * @return list<Version>
     *
     * @throws InvalidTreeException When a stored tree can't be read.
     */
    public function versions(Menu $menu, int $siteId): array
    {
        return $this->trees->versions->all($menu->uid, self::storeSite($menu, $siteId));
    }

    /**
     * The tree as the site shows it: a shared menu's per-site overrides
     * applied, an independent menu's tree as stored.
     *
     * @throws InvalidTreeException When the stored tree can't be read.
     */
    private function shown(Menu $menu, int $siteId): Tree
    {
        $tree = $this->tree($menu, $siteId);

        return $menu->rules->isShared() ? SiteView::for($tree, $this->trees->siteUid($siteId)) : $tree;
    }
}
