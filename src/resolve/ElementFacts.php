<?php

declare(strict_types=1);

namespace parallelogram\nav\resolve;

/**
 * What the tree editor shows about a linked element besides its title: a
 * thumbnail, its URL, the section, group or volume it belongs to, the name
 * of its type, and where to edit it in the control panel.
 *
 * @api
 */
final readonly class ElementFacts
{
    public function __construct(
        public ?string $thumb = null,
        public string $url = '',
        public string $group = '',
        public string $type = '',
        public string $editUrl = '',
    ) {}

    /**
     * @return array{thumb: string|null, url: string, group: string, type: string, editUrl: string}
     */
    public function toArray(): array
    {
        return [
            'thumb'   => $this->thumb,
            'url'     => $this->url,
            'group'   => $this->group,
            'type'    => $this->type,
            'editUrl' => $this->editUrl,
        ];
    }
}
