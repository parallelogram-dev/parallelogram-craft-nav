<?php

declare(strict_types=1);

namespace parallelogram\nav\render;

use parallelogram\nav\active\NavNode;

/**
 * Renders a menu as nested BEM lists:
 *
 * ```html
 * <ul class="nav">
 *   <li class="nav__item nav__item--active nav__item--has-children">
 *     <a class="nav__link nav__link--active" href="/projects">Projects</a>
 *     <ul class="nav__list nav__list--level-2">
 *       <li class="nav__item nav__item--current nav__item--active">
 *         <a class="nav__link nav__link--current nav__link--active" href="/projects/house" aria-current="page">House</a>
 *       </li>
 *     </ul>
 *   </li>
 * </ul>
 * ```
 *
 * Nodes without a URL render as a `<span>` instead of an `<a>`.
 *
 * @api
 */
final readonly class MenuRenderer
{
    private LinkMarkup $links;

    /**
     * @param int|null $depth Levels to render, or null for all.
     */
    public function __construct(
        private string $block = 'nav',
        private ?int $depth = null,
    ) {
        $this->links = new LinkMarkup($block);
    }

    /**
     * @param list<NavNode> $nodes
     */
    public function render(array $nodes): string
    {
        return $this->list($nodes, level: 1);
    }

    private function item(NavNode $node, int $level): string
    {
        $block    = $this->block;
        $children = $this->list($node->children, $level + 1);
        $classes  = Html::classes([
            "{$block}__item",
            $node->state->current ? "{$block}__item--current" : false,
            $node->state->active ? "{$block}__item--active" : false,
            '' === $children ? false : "{$block}__item--has-children",
        ]);

        return '<li class="' . Html::escape($classes) . '">' . $this->links->render($node) . $children . '</li>';
    }

    /**
     * @param list<NavNode> $nodes
     */
    private function list(array $nodes, int $level): string
    {
        if ([] === $nodes || (null !== $this->depth && $level > $this->depth)) {
            return '';
        }

        $classes = 1 === $level ? $this->block : "{$this->block}__list {$this->block}__list--level-{$level}";
        $items   = '';

        foreach ($nodes as $node) {
            $items .= $this->item($node, $level);
        }

        return '<ul class="' . Html::escape($classes) . '">' . $items . '</ul>';
    }
}
