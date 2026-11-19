<?php

declare(strict_types=1);

namespace parallelogram\nav\editor;

use parallelogram\nav\menus\Menu;
use parallelogram\nav\resolve\ElementLookupInterface;
use parallelogram\nav\tree\ElementRef;
use parallelogram\nav\tree\Node;
use parallelogram\nav\tree\Tree;

/**
 * What the control panel tree editor starts from: the menu's rules, the
 * stored tree, the live titles of the elements it links to (shown where a
 * node has no title of its own), and the element types editors can link.
 *
 * @api
 */
final readonly class EditorPayload
{
    /**
     * @param list<ElementType> $types
     */
    public function __construct(
        private ElementLookupInterface $lookup,
        private array $types,
    ) {}

    /**
     * Every element the tree names: linked elements and the entries child
     * entries come from.
     *
     * @param list<Node> $nodes
     * @param list<ElementRef> $refs
     */
    private static function collect(array $nodes, array &$refs): void
    {
        foreach ($nodes as $node) {
            $link = $node->details->link?->element();
            $auto = $node->details->auto;

            if (null !== $link) {
                $refs[] = $link;
            }

            if (null !== $auto) {
                $refs[] = new ElementRef('entry', $auto->entryId);
            }

            self::collect($node->children, $refs);
        }
    }

    /**
     * @return array{
     *     menu: array{uid: string, name: string, maxDepth: int|null, shared: bool},
     *     siteId: int,
     *     kinds: list<array{value: string, label: string}>,
     *     types: list<array{refHandle: string, class: string, label: string}>,
     *     titles: array<string, string>,
     *     tree: list<array<string, mixed>>,
     * }
     */
    public function for(Menu $menu, Tree $tree, int $siteId): array
    {
        $refs   = [];
        $titles = [];

        self::collect($tree->nodes, $refs);

        foreach ($this->lookup->find($refs, $siteId) as $key => $element) {
            $titles[$key] = $element->title;
        }

        $kinds = [];

        foreach ($menu->rules->kinds as $kind) {
            $kinds[] = ['value' => $kind->value, 'label' => $kind->label()];
        }

        $types = [];

        foreach ($this->types as $type) {
            $types[] = ['refHandle' => $type->refHandle, 'class' => $type->class, 'label' => $type->label];
        }

        return [
            'menu'   => [
                'uid'      => $menu->uid,
                'name'     => $menu->name,
                'maxDepth' => $menu->rules->maxDepth,
                'shared'   => $menu->rules->isShared(),
            ],
            'siteId' => $siteId,
            'kinds'  => $kinds,
            'types'  => $types,
            'titles' => $titles,
            'tree'   => $tree->toArray(),
        ];
    }
}
