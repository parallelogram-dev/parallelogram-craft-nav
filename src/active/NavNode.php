<?php

declare(strict_types=1);

namespace parallelogram\nav\active;

use Closure;
use parallelogram\nav\resolve\LinkedElement;
use parallelogram\nav\resolve\ResolvedNode;

use function in_array;

/**
 * A menu node as templates see it. It answers to the property names Verbb
 * Navigation's nodes use (`url`, `title`, `active`, `classes`,
 * `customAttributes`, `hasActiveChild`, `children`, `newWindow`,
 * `element`, `isPassive()`), plus `id`, `kind`, `level`, `current` and
 * `linkAttributes`.
 *
 * @api
 *
 * @property-read string $id
 * @property-read \parallelogram\nav\menus\NodeKind $kind
 * @property-read string $title
 * @property-read string|null $url
 * @property-read string $classes
 * @property-read array<string, string> $linkAttributes
 * @property-read array<string, string> $customAttributes
 * @property-read bool $newWindow
 * @property-read int $level
 * @property-read bool $current
 * @property-read bool $active
 * @property-read bool $hasActiveChild
 * @property-read object|null $element
 */
final class NavNode
{
    private const array PROPERTIES = [
        'id',
        'kind',
        'title',
        'url',
        'classes',
        'linkAttributes',
        'customAttributes',
        'newWindow',
        'level',
        'current',
        'active',
        'hasActiveChild',
        'element',
    ];

    /**
     * @var array{0?: object|null}
     */
    private array $loaded = [];

    /**
     * @param list<NavNode> $children
     * @param Closure(LinkedElement): ?object $loader Loads the linked element when a template asks for it.
     */
    public function __construct(
        public readonly ResolvedNode $node,
        public readonly NodeState $state,
        public readonly array $children,
        private readonly Closure $loader,
    ) {}

    /**
     * The linked element, loaded the first time it's asked for; null for
     * nodes that don't link to one.
     */
    public function getElement(): ?object
    {
        if ([] === $this->loaded) {
            $linked       = $this->node->target->element;
            $this->loaded = [null === $linked ? null : ($this->loader)($linked)];
        }

        return $this->loaded[0] ?? null;
    }

    /**
     * Whether the node has no link, like a heading or an element without a
     * URL.
     */
    public function isPassive(): bool
    {
        return null === $this->node->target->url;
    }

    private function stateValue(string $name): int|bool|null
    {
        return match ($name) {
            'level'          => $this->state->level,
            'current'        => $this->state->current,
            'active'         => $this->state->active,
            'hasActiveChild' => $this->state->hasActiveChild,
            default          => null,
        };
    }

    public function __get(string $name): mixed
    {
        $attributes = $this->node->target->attributes;

        return match ($name) {
            'id'               => $this->node->id,
            'kind'             => $this->node->kind,
            'title'            => $this->node->title,
            'url'              => $this->node->target->url,
            'classes'          => $attributes->classes,
            'linkAttributes'   => $attributes->link,
            'customAttributes' => $attributes->custom,
            'newWindow'        => '_blank' === ($attributes->link['target'] ?? ''),
            'element'          => $this->getElement(),
            default            => $this->stateValue($name),
        };
    }

    public function __isset(string $name): bool
    {
        return in_array($name, self::PROPERTIES, strict: true);
    }
}
