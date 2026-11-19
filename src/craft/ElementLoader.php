<?php

declare(strict_types=1);

namespace parallelogram\nav\craft;

use Closure;
use craft\base\ElementInterface;
use craft\elements\db\ElementQueryInterface;
use craft\services\Elements;
use parallelogram\nav\tree\ElementRef;

use function array_values;
use function is_string;
use function is_subclass_of;

/**
 * Loads the elements a tree names in one site, with one query per element
 * type. Each type's default status applies unless the query is prepared
 * otherwise (as for the editor, which loads every status).
 *
 * @internal
 */
final readonly class ElementLoader
{
    /**
     * @param (Closure(ElementQueryInterface): void)|null $prepare Changes each query before it runs.
     */
    public function __construct(
        private Elements $elements,
        private ?Closure $prepare = null,
    ) {}

    /**
     * The elements named, keyed by `{refHandle}:{id}`. Element types Craft
     * doesn't know are skipped.
     *
     * @param list<ElementRef> $refs
     *
     * @return array<string, ElementInterface>
     */
    public function load(array $refs, int $siteId): array
    {
        $ids = [];

        foreach ($refs as $ref) {
            $ids[$ref->refHandle][$ref->id] = $ref->id;
        }

        $found = [];

        foreach ($ids as $refHandle => $set) {
            $type = $this->elements->getElementTypeByRefHandle($refHandle);

            if (! is_string($type) || ! is_subclass_of($type, ElementInterface::class)) {
                continue;
            }

            $query = $type::find()->id(array_values($set))->siteId($siteId);

            if (null !== $this->prepare) {
                ($this->prepare)($query);
            }

            foreach (CraftElementLookup::elements($query->all()) as $element) {
                $found[(new ElementRef($refHandle, (int) $element->id))->key()] = $element;
            }
        }

        return $found;
    }
}
