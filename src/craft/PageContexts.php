<?php

declare(strict_types=1);

namespace parallelogram\nav\craft;

use craft\base\ElementInterface;
use craft\elements\db\ElementQueryInterface;
use craft\elements\ElementCollection;
use parallelogram\nav\active\PageContext;

use function array_map;
use function array_values;
use function intval;

/**
 * The page context for active states, from the request's path and the
 * element its URL matched.
 *
 * @internal
 */
final class PageContexts
{
    /**
     * @param string $relationField A relation field's handle, or empty for none.
     */
    public static function for(string $path, ?ElementInterface $element, string $relationField = ''): PageContext
    {
        if (null === $element) {
            return new PageContext($path);
        }

        return new PageContext(
            $path,
            (int) $element->id,
            self::ancestorIds($element),
            self::relatedIds($element, $relationField),
        );
    }

    /**
     * @return list<int>
     */
    private static function ancestorIds(ElementInterface $element): array
    {
        if (null === $element->structureId) {
            return [];
        }

        return self::ids($element->getAncestors());
    }

    /**
     * @return list<int>
     */
    private static function ids(mixed $value): array
    {
        $ids = match (true) {
            $value instanceof ElementQueryInterface => $value->ids(),
            $value instanceof ElementCollection     => $value->ids()->all(),
            default                                 => [],
        };

        return array_values(array_map(intval(...), $ids));
    }

    /**
     * @return list<int>
     */
    private static function relatedIds(ElementInterface $element, string $handle): array
    {
        if ('' === $handle) {
            return [];
        }

        return self::ids($element->getFieldValues([$handle])[$handle] ?? null);
    }
}
