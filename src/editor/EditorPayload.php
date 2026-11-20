<?php

declare(strict_types=1);

namespace parallelogram\nav\editor;

use parallelogram\nav\menus\Menu;
use parallelogram\nav\resolve\ElementStatusLookupInterface;
use parallelogram\nav\tree\Tree;

/**
 * What the control panel tree editor starts from: the menu's rules, the
 * stored tree, the titles of the elements it names (shown where a node has
 * no title of its own) and their cards (thumbnail, URL, group, type, edit
 * page), which of them won't show on the front end and why
 * ({@see TreeElements}), the element types editors can link, and, for a
 * shared menu, the site whose titles and hiding are being edited: hiding
 * (`visibility`) in any shared menu, titles too (`overrides`) only when
 * there is more than one site to tell apart.
 *
 * @api
 */
final readonly class EditorPayload
{
    /**
     * @param list<ElementType> $types
     */
    public function __construct(
        private ElementStatusLookupInterface $lookup,
        private array $types,
    ) {}

    /**
     * @param EditorSite $site The site shown, and whether editors set its own titles and hiding.
     *
     * @return array{
     *     menu: array{uid: string, name: string, maxDepth: int|null, shared: bool},
     *     siteId: int,
     *     site: array{uid: string, name: string, overrides: bool, visibility: bool},
     *     kinds: list<array{value: string, label: string}>,
     *     types: list<array{refHandle: string, class: string, label: string}>,
     *     keys: array<string, string>,
     *     titles: array<string, string>,
     *     statuses: array<string, string>,
     *     cards: array<string, array{thumb: string|null, url: string, group: string, type: string, editUrl: string}>,
     *     statusLabels: array<string, string>,
     *     tree: list<array<string, mixed>>,
     * }
     */
    public function for(Menu $menu, Tree $tree, EditorSite $site): array
    {
        $elements = TreeElements::of($tree, $site->id, $this->lookup);
        $kinds    = [];

        foreach ($menu->rules->kinds as $kind) {
            $kinds[] = ['value' => $kind->value, 'label' => $kind->label()];
        }

        $types = [];

        foreach ($this->types as $type) {
            $types[] = ['refHandle' => $type->refHandle, 'class' => $type->class, 'label' => $type->label];
        }

        return [
            'menu'         => [
                'uid'      => $menu->uid,
                'name'     => $menu->name,
                'maxDepth' => $menu->rules->maxDepth,
                'shared'   => $menu->rules->isShared(),
            ],
            'siteId'       => $site->id,
            'site'         => [
                'uid'        => $site->uid,
                'name'       => $site->name,
                'overrides'  => $menu->rules->isShared() && $site->overrides,
                'visibility' => $menu->rules->isShared(),
            ],
            'kinds'        => $kinds,
            'types'        => $types,
            'keys'         => $elements->keys,
            'titles'       => $elements->titles,
            'statuses'     => $elements->statuses,
            'cards'        => $elements->cards,
            'statusLabels' => TreeElements::statusLabels(),
            'tree'         => $tree->toArray(),
        ];
    }
}
