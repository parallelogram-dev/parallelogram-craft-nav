<?php

declare(strict_types=1);

namespace parallelogram\nav\craft;

use craft\base\ElementInterface;
use craft\elements\Entry;
use Override;
use parallelogram\nav\resolve\AutoChildrenSourceInterface;
use parallelogram\nav\resolve\AutoTree;
use parallelogram\nav\resolve\FlatEntry;
use parallelogram\nav\tree\AutoChildren;

/**
 * Finds a structure entry's live descendants in the site, in structure
 * order. The query is tagged by Craft, so a new, moved or saved child
 * invalidates the cached tree.
 *
 * @internal
 */
final readonly class CraftAutoChildren implements AutoChildrenSourceInterface
{
    /**
     * Whether the entry's exclude field (a lightswitch) is on. An empty
     * handle, or a field the entry doesn't have, never excludes it.
     */
    public static function excludes(ElementInterface $entry, string $handle): bool
    {
        return '' !== $handle && true === ($entry->getFieldValues([$handle])[$handle] ?? null);
    }

    #[Override]
    public function children(AutoChildren $auto, int $siteId, int $depth): array
    {
        $parent = CraftElementLookup::element(Entry::find()->id($auto->entryId)->siteId($siteId)->one());

        if ($depth < 1 || ! $parent instanceof Entry || null === $parent->structureId) {
            return [];
        }

        $base    = (int) $parent->level;
        $entries = [];

        foreach (CraftElementLookup::elements($parent->getDescendants($depth)->all()) as $entry) {
            $entries[] = new FlatEntry(
                CraftElementLookup::linked($entry),
                (int) $entry->level - $base,
                self::excludes($entry, $auto->excludeField),
            );
        }

        return AutoTree::build($entries);
    }
}
