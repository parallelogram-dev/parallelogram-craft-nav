<?php

declare(strict_types=1);

namespace parallelogram\nav\craft;

use craft\base\ElementInterface;
use craft\services\Elements;
use Override;
use parallelogram\nav\resolve\ElementLookupInterface;
use parallelogram\nav\resolve\LinkedElement;

use function array_keys;
use function is_array;
use function is_string;

/**
 * Loads linked elements with one query per element type, in the site the
 * menu is shown in. Each type's default status applies, so disabled and
 * expired entries are left out. The queries are tagged by Craft, so saving
 * a linked element invalidates the cached tree.
 *
 * @internal
 */
final readonly class CraftElementLookup implements ElementLookupInterface
{
    private ElementLoader $loader;

    public function __construct(Elements $elements)
    {
        $this->loader = new ElementLoader($elements);
    }

    public static function element(mixed $value): ?ElementInterface
    {
        return $value instanceof ElementInterface ? $value : null;
    }

    /**
     * The elements in a query result, ignoring anything else.
     *
     * @return list<ElementInterface>
     */
    public static function elements(mixed $results): array
    {
        $elements = [];
        $list     = is_array($results) ? $results : [];

        foreach (array_keys($list) as $key) {
            $element = self::element($list[$key] ?? null);

            if (null !== $element) {
                $elements[] = $element;
            }
        }

        return $elements;
    }

    public static function linked(ElementInterface $element): LinkedElement
    {
        $title = $element->title;

        return new LinkedElement(
            (int) $element->id,
            $element::class,
            is_string($title) && '' !== $title ? $title : (string) $element,
            $element->getUrl(),
        );
    }

    #[Override]
    public function find(array $refs, int $siteId): array
    {
        $found = [];

        foreach ($this->loader->load($refs, $siteId) as $key => $element) {
            $found[$key] = self::linked($element);
        }

        return $found;
    }
}
