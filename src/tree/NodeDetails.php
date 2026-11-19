<?php

declare(strict_types=1);

namespace parallelogram\nav\tree;

/**
 * What a node holds besides its place in the tree: a title that overrides
 * the linked element's own, a link (in the Link field's value format) or
 * child-entry settings, free key/value attributes, and, in a shared menu,
 * how each site shows it ({@see SiteOverride}, keyed by site UID).
 *
 * @api
 */
final readonly class NodeDetails
{
    /**
     * @param array<string, string> $customAttributes
     * @param array<string, SiteOverride> $sites Keyed by site UID.
     */
    public function __construct(
        public string $title = '',
        public ?Link $link = null,
        public ?AutoChildren $auto = null,
        public array $customAttributes = [],
        public array $sites = [],
    ) {}

    /**
     * The same details without per-site overrides, with the site's title in
     * place of the node's own when it has one.
     */
    public function forSite(?SiteOverride $override): self
    {
        $title = null === $override || '' === $override->title ? $this->title : $override->title;

        return new self($title, $this->link, $this->auto, $this->customAttributes);
    }

    /**
     * The stored form. `sites` is only there when a site overrides the node.
     *
     * @return array{title: string, link: array<string, string>|null, auto: array{entryId: int, depth: int, excludeField: string}|null, attributes: array<string, string>, sites?: array<string, array{title: string, hidden: bool}>}
     */
    public function toArray(): array
    {
        $data = [
            'title'      => $this->title,
            'link'       => $this->link?->toArray(),
            'auto'       => $this->auto?->toArray(),
            'attributes' => $this->customAttributes,
        ];

        if ([] === $this->sites) {
            return $data;
        }

        $sites = [];

        foreach ($this->sites as $uid => $override) {
            $sites[$uid] = $override->toArray();
        }

        return [...$data, 'sites' => $sites];
    }
}
