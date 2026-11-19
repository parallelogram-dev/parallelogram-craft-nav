<?php

declare(strict_types=1);

namespace parallelogram\nav\editor;

/**
 * The site the tree editor is showing: element titles and statuses come
 * from it, and, when it shares a menu with other sites, editors set its
 * own titles and hiding for the shared tree ({@see $overrides}).
 *
 * @api
 */
final readonly class EditorSite
{
    public function __construct(
        public int $id,
        public string $uid = '',
        public string $name = '',
        public bool $overrides = false,
    ) {}
}
