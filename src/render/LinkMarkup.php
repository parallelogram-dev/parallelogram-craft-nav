<?php

declare(strict_types=1);

namespace parallelogram\nav\render;

use parallelogram\nav\active\NavNode;

/**
 * A node's `<a>`, or its `<span>` when it has no URL, with BEM classes for
 * its state, its Link field attributes and its custom attributes.
 *
 * @internal
 */
final readonly class LinkMarkup
{
    /**
     * The Link field attributes a node carries, and the HTML attributes they
     * become.
     */
    private const array LINK_ATTRIBUTES = [
        'target'    => 'target',
        'title'     => 'title',
        'rel'       => 'rel',
        'ariaLabel' => 'aria-label',
    ];

    public function __construct(
        private string $block,
    ) {}

    public function render(NavNode $node): string
    {
        $block      = $this->block;
        $state      = $node->state;
        $target     = $node->node->target;
        $passive    = $node->isPassive();
        $attributes = [
            'class' => Html::classes([
                "{$block}__link",
                $state->current ? "{$block}__link--current" : false,
                $state->active ? "{$block}__link--active" : false,
                $passive ? "{$block}__link--passive" : false,
                $target->attributes->classes,
            ]),
        ];

        if (! $passive) {
            $attributes['href'] = $target->url;

            foreach (self::LINK_ATTRIBUTES as $name => $html) {
                $attributes[$html] = $target->attributes->link[$name] ?? null;
            }

            $attributes['aria-current'] = $state->current ? 'page' : null;
        }

        $tag = $passive ? 'span' : 'a';

        return (
            "<{$tag}"
                . Html::attributes([...$attributes, ...$target->attributes->custom])
                . '>'
                . Html::escape($node->node->title)
                . "</{$tag}>"
        );
    }
}
