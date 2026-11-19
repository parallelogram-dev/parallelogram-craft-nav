<?php

declare(strict_types=1);

namespace parallelogram\nav\craft;

use Closure;
use parallelogram\craftkit\cache\TagCollectorInterface;
use parallelogram\craftkit\cache\TaggedCache;
use parallelogram\nav\menus\Menu;
use parallelogram\nav\resolve\ResolvedNode;

/**
 * Caches resolved trees per menu and site through craft-kit, so they carry
 * (and replay into the page) the tags of the elements they loaded and the
 * menu's own `nav:{handle}` tag.
 *
 * @internal
 */
final readonly class NavCache
{
    public function __construct(
        private TaggedCache $cache,
        private TagCollectorInterface $collector,
    ) {}

    /**
     * @param Closure(): list<ResolvedNode> $resolve
     *
     * @return list<ResolvedNode>
     */
    public function remember(Menu $menu, int $siteId, Closure $resolve): array
    {
        return $this->cache->remember("p-nav:{$menu->uid}:{$siteId}", function () use ($menu, $resolve): array {
            $this->collector->collect([MenuConfig::tag($menu->handle)]);

            return $resolve();
        });
    }
}
