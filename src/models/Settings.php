<?php

declare(strict_types=1);

namespace parallelogram\nav\models;

use craft\base\Model;
use Override;

/**
 * Plugin settings.
 *
 * @internal
 */
final class Settings extends Model
{
    /**
     * A relation field's handle. A page whose element relates to a node's
     * element through it makes that node active: products under their
     * category nodes, say. Empty to turn this off.
     */
    public string $activeRelationField = '';

    /**
     * @return array<array-key, mixed>
     */
    #[Override]
    public function defineRules(): array
    {
        return [
            [['activeRelationField'], 'trim'],
            [['activeRelationField'], 'match', 'pattern' => '/^([a-zA-Z][a-zA-Z0-9_]*)?$/'],
        ];
    }
}
