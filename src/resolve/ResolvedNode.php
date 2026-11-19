<?php

declare(strict_types=1);

namespace parallelogram\nav\resolve;

use parallelogram\nav\menus\NodeKind;

use function is_string;
use function parse_url;
use function trim;

use const PHP_URL_PATH;

/**
 * A node resolved for one site: its title and {@see Target} worked out,
 * dead links dropped and child-entry nodes expanded. It doesn't depend on
 * the page being viewed, so it can be cached; active states are added per
 * request.
 *
 * @api
 */
final readonly class ResolvedNode
{
    /**
     * @param list<ResolvedNode> $children
     */
    public function __construct(
        public string $id,
        public NodeKind $kind,
        public string $title,
        public Target $target = new Target(),
        public array $children = [],
    ) {}

    /**
     * The URL's path without a trailing slash (`/` for the home page), or
     * null for a node with no URL or a URL without a path, such as `mailto:`.
     */
    public function path(): ?string
    {
        $url = $this->target->url;

        if (null === $url || NodeKind::Email === $this->kind || NodeKind::Phone === $this->kind) {
            return null;
        }

        $path = parse_url($url, PHP_URL_PATH);

        return is_string($path) ? '/' . trim($path, characters: '/') : null;
    }
}
