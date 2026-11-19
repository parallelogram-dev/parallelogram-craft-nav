<?php

declare(strict_types=1);

namespace parallelogram\nav\menus;

/**
 * What a menu node is.
 *
 * @api
 */
enum NodeKind: string
{
    /**
     * A structure entry's live children, inserted in structure order.
     */
    case AutoChildren = 'autoChildren';

    /**
     * A link to an element (entry, category, asset and so on).
     */
    case Element = 'element';

    case Email = 'email';

    /**
     * A passive heading, rendered as a `<span>` with no link.
     */
    case Heading = 'heading';

    case Phone = 'phone';

    /**
     * A custom URL.
     */
    case Url = 'url';

    public function label(): string
    {
        return match ($this) {
            self::Element => 'Element link',
            self::Url     => 'Custom URL',
            self::Email   => 'Email address',
            self::Phone   => 'Phone number',
            self::Heading => 'Heading',
            default       => 'Child entries',
        };
    }
}
