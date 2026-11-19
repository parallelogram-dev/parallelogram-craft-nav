<?php

declare(strict_types=1);

namespace parallelogram\nav\test\TestAsset\Fake;

use craft\elements\Entry;
use Override;

use function array_key_exists;

/**
 * An entry whose field values are given, without a field layout.
 *
 * @internal
 */
final class FieldValuesEntry extends Entry
{
    /**
     * @param array<string, mixed> $values
     */
    public function __construct(
        private readonly array $values = [],
    ) {
        parent::__construct();
    }

    /**
     * @param list<string>|null $fieldHandles
     *
     * @return array<string, mixed>
     */
    #[Override]
    public function getFieldValues(?array $fieldHandles = null): array
    {
        $values = [];

        foreach ($fieldHandles ?? [] as $handle) {
            if (! array_key_exists($handle, $this->values)) {
                continue;
            }

            $values[$handle] = $this->values[$handle];
        }

        return $values;
    }
}
