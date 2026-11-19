<?php

declare(strict_types=1);

namespace parallelogram\nav\menus;

/**
 * How a menu behaves across sites.
 *
 * @api
 */
enum SiteMode: string
{
    /**
     * A separate tree for each site.
     */
    case Independent = 'independent';

    /**
     * One tree for every site, with links resolved in each site.
     */
    case Shared = 'shared';

    public function label(): string
    {
        return match ($this) {
            self::Shared => 'One tree for every site',
            default      => 'A separate tree for each site',
        };
    }
}
