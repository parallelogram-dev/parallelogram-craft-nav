<?php

declare(strict_types=1);

namespace parallelogram\nav\render;

use function array_filter;
use function array_keys;
use function htmlspecialchars;
use function implode;

use const ENT_HTML5;
use const ENT_QUOTES;

/**
 * Small HTML helpers for the menu renderer.
 *
 * @internal
 */
final class Html
{
    /**
     * Attributes with values, escaped; null values are left out.
     *
     * @param array<string, string|null> $attributes
     */
    public static function attributes(array $attributes): string
    {
        $html = '';

        foreach (array_keys($attributes) as $name) {
            $value = $attributes[$name] ?? null;

            if (null !== $value) {
                $html .= ' ' . self::escape($name) . '="' . self::escape($value) . '"';
            }
        }

        return $html;
    }

    /**
     * Class names joined with spaces, leaving out empty ones and `false`.
     *
     * @param list<string|false> $classes
     */
    public static function classes(array $classes): string
    {
        return implode(' ', array_filter(
            $classes,
            static fn(string|false $class): bool => false !== $class && '' !== $class,
        ));
    }

    public static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_HTML5, encoding: 'UTF-8');
    }
}
