<?php

declare(strict_types=1);

namespace parallelogram\nav\craft;

use craft\base\ElementInterface;
use craft\services\Elements;
use parallelogram\nav\editor\ElementType;

use function assert;
use function in_array;
use function is_subclass_of;

/**
 * The element types the tree editor offers to link to: entries, categories
 * and assets, and Commerce products when Commerce is installed.
 *
 * @internal
 */
final readonly class ElementTypes
{
    public const array REF_HANDLES = ['entry', 'category', 'asset', 'product'];

    public function __construct(
        private Elements $elements,
    ) {}

    /**
     * @return list<ElementType>
     */
    public function linkable(): array
    {
        $types = [];

        foreach ($this->elements->getAllElementTypes() as $class) {
            assert(is_subclass_of($class, ElementInterface::class), description: 'Craft registers only element types.');

            $refHandle = $class::refHandle();

            if (null !== $refHandle && in_array($refHandle, self::REF_HANDLES, strict: true)) {
                $types[] = new ElementType($refHandle, $class, $class::pluralDisplayName());
            }
        }

        return $types;
    }
}
