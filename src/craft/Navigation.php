<?php

declare(strict_types=1);

namespace parallelogram\nav\craft;

use Closure;
use parallelogram\nav\active\ActiveNodes;
use parallelogram\nav\active\NavNode;
use parallelogram\nav\active\PageContext;
use parallelogram\nav\menus\Menu;
use parallelogram\nav\tree\InvalidTreeException;

/**
 * Menus as the current page sees them: resolved for the current site, with
 * active states for the current page. Each menu is worked out once per
 * request.
 *
 * @internal
 */
final class Navigation
{
    /**
     * @var array<string, list<NavNode>>
     */
    private array $nodes = [];

    /**
     * @param Closure(): PageContext $page
     * @param Closure(): int $siteId
     */
    public function __construct(
        private readonly NavService $service,
        private readonly ActiveNodes $active,
        private readonly Closure $page,
        private readonly Closure $siteId,
    ) {}

    /**
     * Every menu's handle, sorted by name.
     *
     * @return list<string>
     */
    public function handles(): array
    {
        $handles = [];

        foreach ($this->service->menus()->menus as $menu) {
            $handles[] = $menu->handle;
        }

        return $handles;
    }

    public function menu(string $handle): ?Menu
    {
        return $this->service->menus()->byHandle($handle);
    }

    /**
     * The menu's nodes for the current site and page, or none for a menu
     * that doesn't exist.
     *
     * @return list<NavNode>
     *
     * @throws InvalidTreeException When the stored tree can't be read.
     */
    public function nodes(string $handle): array
    {
        $known = $this->nodes[$handle] ?? null;

        if (null !== $known) {
            return $known;
        }

        $menu  = $this->menu($handle);
        $nodes = null === $menu
            ? []
            : $this->active->apply($this->service->resolved($menu, ($this->siteId)()), ($this->page)());

        $this->nodes[$handle] = $nodes;

        return $nodes;
    }
}
