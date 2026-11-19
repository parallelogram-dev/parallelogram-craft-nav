<?php

declare(strict_types=1);

namespace parallelogram\nav\test\TestAsset\Fake;

use craft\base\ElementInterface;
use craft\web\UrlManager;
use Override;

/**
 * A URL manager whose matched element is given.
 *
 * @internal
 */
final class StaticUrlManager extends UrlManager
{
    public function __construct(
        private readonly ElementInterface|false $matched,
    ) {
        parent::__construct();
    }

    #[Override]
    public function getMatchedElement(): ElementInterface|false
    {
        return $this->matched;
    }
}
