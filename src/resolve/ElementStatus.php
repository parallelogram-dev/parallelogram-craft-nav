<?php

declare(strict_types=1);

namespace parallelogram\nav\resolve;

/**
 * A linked element's title and status in a site, whether or not it's live,
 * and what the tree editor shows about it ({@see ElementFacts}).
 *
 * @api
 */
final readonly class ElementStatus
{
    public function __construct(
        public string $title,
        public LinkStatus $status,
        public ElementFacts $facts = new ElementFacts(),
    ) {}
}
