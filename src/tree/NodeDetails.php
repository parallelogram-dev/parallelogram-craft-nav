<?php

declare(strict_types=1);

namespace parallelogram\nav\tree;

/**
 * What a node holds besides its place in the tree: a title that overrides
 * the linked element's own, a link (in the Link field's value format) or
 * child-entry settings, and free key/value attributes.
 *
 * @api
 */
final readonly class NodeDetails
{
    /**
     * @param array<string, string> $customAttributes
     */
    public function __construct(
        public string $title = '',
        public ?Link $link = null,
        public ?AutoChildren $auto = null,
        public array $customAttributes = [],
    ) {}

    /**
     * @return array{title: string, link: array<string, string>|null, auto: array{entryId: int, depth: int, excludeField: string}|null, attributes: array<string, string>}
     */
    public function toArray(): array
    {
        return [
            'title'      => $this->title,
            'link'       => $this->link?->toArray(),
            'auto'       => $this->auto?->toArray(),
            'attributes' => $this->customAttributes,
        ];
    }
}
