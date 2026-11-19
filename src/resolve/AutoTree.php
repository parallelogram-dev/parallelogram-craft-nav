<?php

declare(strict_types=1);

namespace parallelogram\nav\resolve;

/**
 * Turns entries listed in structure order, each with its level, back into a
 * tree. An excluded entry is left out along with everything below it.
 *
 * @api
 */
final class AutoTree
{
    /**
     * @param list<FlatEntry> $entries In structure order.
     *
     * @return list<AutoChild>
     */
    public static function build(array $entries): array
    {
        $position = 0;

        return self::level($entries, $position, level: 1);
    }

    /**
     * @param list<FlatEntry> $entries
     *
     * @return list<AutoChild>
     */
    private static function level(array $entries, int &$position, int $level): array
    {
        $nodes = [];
        $entry = $entries[$position] ?? null;

        while (null !== $entry && $entry->level >= $level) {
            ++$position;

            $children = $entry->level > $level ? [] : self::level($entries, $position, $level + 1);

            if ($entry->level === $level && ! $entry->excluded) {
                $nodes[] = new AutoChild($entry->element, $children);
            }

            $entry = $entries[$position] ?? null;
        }

        return $nodes;
    }
}
