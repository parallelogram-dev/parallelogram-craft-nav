<?php

declare(strict_types=1);

namespace parallelogram\nav\craft;

use craft\base\ElementInterface;
use craft\web\UrlManager;
use yii\base\InvalidConfigException;

/**
 * The element the current URL matched, if any.
 *
 * @internal
 */
final class MatchedElement
{
    /**
     * @throws InvalidConfigException When the request can't be parsed.
     */
    public static function from(object $urlManager): ?ElementInterface
    {
        return $urlManager instanceof UrlManager ? self::element($urlManager->getMatchedElement()) : null;
    }

    private static function element(mixed $value): ?ElementInterface
    {
        return $value instanceof ElementInterface ? $value : null;
    }
}
