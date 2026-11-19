<?php

declare(strict_types=1);

namespace parallelogram\nav\craft;

use JsonException;
use parallelogram\nav\menus\Menu;
use parallelogram\nav\tree\InvalidTreeException;
use parallelogram\nav\tree\Tree;
use parallelogram\nav\tree\TreeStoreInterface;
use parallelogram\nav\tree\TreeTransfer;

use function implode;

/**
 * Exports menu trees to JSON and imports them, matching menus and sites by
 * handle.
 *
 * @internal
 */
final readonly class TreePorter
{
    /**
     * @param array<string, int> $sites Site IDs keyed by handle.
     */
    public function __construct(
        private NavService $service,
        private array $sites,
    ) {}

    /**
     * Every menu's trees, or one menu's when a handle is given.
     *
     * @throws InvalidTreeException When a stored tree can't be read.
     * @throws JsonException Never: trees hold only strings, numbers and nulls.
     */
    public function export(?string $handle = null): string
    {
        $menus = [];

        foreach ($this->service->menus()->menus as $menu) {
            if (null !== $handle && $handle !== $menu->handle) {
                continue;
            }

            $menus[$menu->handle] = $this->trees($menu);
        }

        return TreeTransfer::encode($menus);
    }

    /**
     * Saves the trees in an export, skipping menus and sites that aren't
     * here and trees that don't fit their menu.
     *
     * @return list<string> What was imported and what was skipped, one line each.
     *
     * @throws InvalidTreeException When the file, a tree in it or a saved version can't be read.
     * @throws JsonException Never: trees hold only strings, numbers and nulls.
     */
    public function import(string $json): array
    {
        $report = [];
        $menus  = $this->service->menus();

        foreach (TreeTransfer::decode($json) as $handle => $trees) {
            $menu = $menus->byHandle($handle);

            if (null === $menu) {
                $report[] = "Skipped “{$handle}”: there's no such menu here.";

                continue;
            }

            foreach ($trees as $site => $tree) {
                $report[] = $this->importOne($menu, $site, $tree);
            }
        }

        return $report;
    }

    /**
     * @throws InvalidTreeException When a saved version can't be read.
     * @throws JsonException Never: trees hold only strings, numbers and nulls.
     */
    private function importOne(Menu $menu, string $site, Tree $tree): string
    {
        $shared = $menu->rules->isShared();
        $siteId = TreeTransfer::SHARED === $site ? TreeStoreInterface::SHARED : $this->sites[$site] ?? null;

        if (null === $siteId || $shared !== (TreeStoreInterface::SHARED === $siteId)) {
            return "Skipped “{$menu->handle}” for “{$site}”: it doesn't match a site, or the menu's site mode, here.";
        }

        $errors = $this->service->save($menu, $siteId, $tree);

        return [] === $errors
            ? "Imported “{$menu->handle}” for “{$site}”."
            : "Skipped “{$menu->handle}” for “{$site}”: " . implode(' ', $errors);
    }

    /**
     * @return array<string, Tree>
     *
     * @throws InvalidTreeException When a stored tree can't be read.
     */
    private function trees(Menu $menu): array
    {
        if ($menu->rules->isShared()) {
            return [TreeTransfer::SHARED => $this->service->tree($menu, TreeStoreInterface::SHARED)];
        }

        $trees = [];

        foreach ($this->sites as $site => $siteId) {
            $trees[$site] = $this->service->tree($menu, $siteId);
        }

        return $trees;
    }
}
