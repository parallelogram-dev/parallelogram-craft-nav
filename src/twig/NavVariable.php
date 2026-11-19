<?php

declare(strict_types=1);

namespace parallelogram\nav\twig;

use Closure;
use parallelogram\nav\active\NavNode;
use parallelogram\nav\craft\Navigation;
use parallelogram\nav\render\MenuRenderer;
use parallelogram\nav\support\Read;
use parallelogram\nav\tree\InvalidTreeException;
use Twig\Markup;

/**
 * `craft.pNav` in templates.
 *
 * ```twig
 * {% for node in craft.pNav.tree('mainMenu') %}…{% endfor %}
 * {{ craft.pNav.render('mainMenu', { block: 'menu', depth: 2 }) }}
 * {% set here = craft.pNav.activeNode('mainMenu') %}
 * ```
 *
 * @api
 */
final readonly class NavVariable
{
    public function __construct(
        private Navigation $navigation,
    ) {}

    /**
     * The deepest node that matches, searching each branch before its parent.
     *
     * @param list<NavNode> $nodes
     * @param Closure(NavNode): bool $matches
     */
    private static function deepest(array $nodes, Closure $matches): ?NavNode
    {
        foreach ($nodes as $node) {
            $below = self::deepest($node->children, $matches);

            if (null !== $below) {
                return $below;
            }

            if ($matches($node)) {
                return $node;
            }
        }

        return null;
    }

    /**
     * The node for the page being viewed: the deepest current node, or
     * failing that the deepest active one. Searches one menu, or every menu
     * in name order when no handle is given.
     *
     * @throws InvalidTreeException When a stored tree can't be read.
     */
    public function activeNode(?string $handle = null): ?NavNode
    {
        $handles = null === $handle ? $this->navigation->handles() : [$handle];
        $found   = null;

        foreach ($handles as $one) {
            $nodes   = $this->navigation->nodes($one);
            $current = self::deepest($nodes, static fn(NavNode $node): bool => $node->state->current);

            if (null !== $current) {
                return $current;
            }

            $found ??= self::deepest($nodes, static fn(NavNode $node): bool => $node->state->active);
        }

        return $found;
    }

    /**
     * The menu as nested BEM lists.
     *
     * @param array<array-key, mixed> $options `block` (the BEM block, `nav` by default) and `depth` (levels to render).
     *
     * @throws InvalidTreeException When the stored tree can't be read.
     */
    public function render(string $handle, array $options = []): Markup
    {
        $renderer = new MenuRenderer(
            Read::string($options['block'] ?? null, default: 'nav'),
            Read::int($options['depth'] ?? null),
        );

        return new Markup($renderer->render($this->navigation->nodes($handle)), 'UTF-8');
    }

    /**
     * The menu's nodes, for templates to loop over.
     *
     * @return list<NavNode>
     *
     * @throws InvalidTreeException When the stored tree can't be read.
     */
    public function tree(string $handle): array
    {
        return $this->navigation->nodes($handle);
    }
}
