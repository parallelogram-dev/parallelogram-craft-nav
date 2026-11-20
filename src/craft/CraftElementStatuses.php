<?php

declare(strict_types=1);

namespace parallelogram\nav\craft;

use craft\elements\db\ElementQueryInterface;
use craft\services\Elements;
use Override;
use parallelogram\nav\resolve\ElementStatus;
use parallelogram\nav\resolve\ElementStatusLookupInterface;
use parallelogram\nav\resolve\LinkStatus;

/**
 * Loads the elements a tree names in one site whatever their status, so the
 * editor can flag the ones that won't show: disabled, expired or not live
 * yet, with what the editor shows about each ({@see ElementCards}). Deleted
 * elements, and elements that aren't in the site, aren't found at all.
 *
 * @internal
 */
final readonly class CraftElementStatuses implements ElementStatusLookupInterface
{
    private ElementLoader $loader;

    public function __construct(Elements $elements)
    {
        $this->loader = new ElementLoader($elements, static function (ElementQueryInterface $query): void {
            $query->status(null);
        });
    }

    #[Override]
    public function statuses(array $refs, int $siteId): array
    {
        $found = [];

        foreach ($this->loader->load($refs, $siteId) as $key => $element) {
            $found[$key] = new ElementStatus(
                CraftElementLookup::linked($element)->title,
                LinkStatus::fromCraft($element->getStatus()),
                ElementCards::facts($element),
            );
        }

        return $found;
    }
}
