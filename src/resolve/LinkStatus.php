<?php

declare(strict_types=1);

namespace parallelogram\nav\resolve;

use function ucfirst;

/**
 * Whether a linked element shows on the front end in a site, and why not
 * when it doesn't. Only {@see Live} elements are shown; the editor flags
 * the rest.
 *
 * @api
 */
enum LinkStatus: string
{
    case Disabled = 'disabled';
    case Expired  = 'expired';
    case Live     = 'live';
    case Missing  = 'missing';
    case Pending  = 'pending';

    /**
     * The status for an element's Craft status in a site: `live` and
     * `enabled` are live, `pending` and `expired` are kept, and anything
     * else (disabled, archived) is disabled.
     */
    public static function fromCraft(?string $status): self
    {
        return match ($status) {
            'live', 'enabled' => self::Live,
            'pending'         => self::Pending,
            'expired'         => self::Expired,
            default           => self::Disabled,
        };
    }

    public function label(): string
    {
        return self::Pending === $this ? 'Not live yet' : ucfirst($this->value);
    }
}
