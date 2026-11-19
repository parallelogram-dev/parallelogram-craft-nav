<?php

declare(strict_types=1);

namespace parallelogram\nav\resolve;

use parallelogram\nav\menus\NodeKind;
use parallelogram\nav\tree\Link;
use parallelogram\nav\tree\Node;

use function array_diff_key;
use function array_flip;
use function str_starts_with;
use function strlen;
use function substr;

/**
 * Works out a stored node's title and target in a site: an element link
 * takes the live element's title and URL (a title override wins), and any
 * other link uses its own value.
 *
 * @internal
 */
final class Targets
{
    /**
     * Link field attributes that don't become the `<a>`'s own: the URL
     * suffix is part of the URL and the class goes in `classes`.
     */
    private const array SKIPPED = ['urlSuffix', 'class'];

    /**
     * The node's title and target, or null for an element link whose
     * element isn't live in the site.
     *
     * @return array{string, Target}|null
     */
    public static function for(Node $node, Resolution $resolution): ?array
    {
        $details = $node->details;
        $link    = $details->link;

        if (null === $link) {
            return [$details->title, new Target(attributes: new Attributes(custom: $details->customAttributes))];
        }

        $attributes = new Attributes(
            $link->attribute('class'),
            array_diff_key($link->attributes, array_flip(self::SKIPPED)),
            $details->customAttributes,
        );

        if (NodeKind::Element !== $node->kind) {
            return [
                self::title($details->title, self::linkText($link)),
                new Target($link->href(), attributes: $attributes),
            ];
        }

        $element = $resolution->element($link);

        if (null === $element) {
            return null;
        }

        $url = null === $element->url ? null : $element->url . $link->attribute('urlSuffix');

        return [self::title($details->title, $element->title), new Target($url, $element, $attributes)];
    }

    /**
     * The text shown for a link with no title: the address without its
     * `mailto:` or `tel:`.
     */
    private static function linkText(Link $link): string
    {
        foreach (['mailto:', 'tel:'] as $prefix) {
            if (str_starts_with($link->value, $prefix)) {
                return substr($link->value, offset: strlen($prefix));
            }
        }

        return $link->value;
    }

    private static function title(string $override, string $fallback): string
    {
        return '' === $override ? $fallback : $override;
    }
}
