<?php

declare(strict_types=1);

namespace parallelogram\nav\craft;

use craft\base\ElementInterface;
use craft\elements\Asset;
use craft\elements\Category;
use craft\elements\Entry;
use parallelogram\nav\resolve\ElementFacts;
use yii\base\InvalidConfigException;

use function html_entity_decode;
use function preg_match;

use const ENT_HTML5;
use const ENT_QUOTES;

/**
 * What the tree editor shows about an element besides its title: the
 * thumbnail Craft would show for it (an entry type's chosen thumbnail field,
 * or an image asset itself), its URL, its entry type, category group or
 * volume, its type's name and its edit page.
 *
 * @internal
 */
final class ElementCards
{
    /**
     * The thumbnail size asked of Craft, twice the 48px the editor shows.
     */
    private const int THUMB_SIZE = 96;

    public static function facts(ElementInterface $element): ElementFacts
    {
        return new ElementFacts(
            self::thumb($element->getThumbHtml(self::THUMB_SIZE)),
            $element->getUrl() ?? '',
            self::group($element),
            $element::displayName(),
            $element->getCpEditUrl() ?? '',
        );
    }

    /**
     * An entry's type, or the category group or volume an element is in, or
     * an empty string when it has none or the one it names is gone.
     */
    public static function group(ElementInterface $element): string
    {
        try {
            return match (true) {
                $element instanceof Entry    => (string) $element->getType()->name,
                $element instanceof Category => (string) $element->getGroup()->name,
                $element instanceof Asset    => (string) $element->getVolume()->name,
                default                      => '',
            };
        } catch (InvalidConfigException) {
            return '';
        }
    }

    /**
     * The first image URL in Craft's thumbnail HTML, or null when Craft
     * shows an icon or nothing.
     */
    public static function thumb(?string $html): ?string
    {
        $match = [];

        if (null === $html || 1 !== preg_match('/data-srcset="([^"\s]+)/', $html, $match)) {
            return null;
        }

        return html_entity_decode($match[1] ?? '', ENT_QUOTES | ENT_HTML5, encoding: 'UTF-8');
    }
}
