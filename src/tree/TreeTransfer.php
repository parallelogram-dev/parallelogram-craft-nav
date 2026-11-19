<?php

declare(strict_types=1);

namespace parallelogram\nav\tree;

use JsonException;
use parallelogram\nav\support\Read;

use function array_keys;
use function is_string;
use function json_decode;
use function json_encode;

use const JSON_PRETTY_PRINT;
use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;

/**
 * Menu trees as a JSON document for moving between environments:
 *
 * ```json
 * {"version": 1, "menus": {"mainMenu": {"*": [...]}, "footer": {"default": [...], "fr": [...]}}}
 * ```
 *
 * Trees are keyed by menu handle, then by site handle, with `*` for a
 * shared menu's single tree.
 *
 * @api
 */
final class TreeTransfer
{
    public const string SHARED = '*';

    private const int VERSION = 1;

    /**
     * @return array<string, array<string, Tree>>
     *
     * @throws InvalidTreeException When the document or a tree can't be read.
     */
    public static function decode(string $json): array
    {
        try {
            $data = Read::array(json_decode($json, associative: true, flags: JSON_THROW_ON_ERROR));
        } catch (JsonException $exception) {
            throw new InvalidTreeException('The file isn’t valid JSON.', previous: $exception);
        }

        if (self::VERSION !== ($data['version'] ?? null)) {
            throw new InvalidTreeException('The file isn’t a menu export this version can read.');
        }

        $menus  = [];
        $source = Read::array($data['menus'] ?? null);

        foreach (array_keys($source) as $handle) {
            $sites = Read::array($source[$handle] ?? null);

            foreach (array_keys($sites) as $site) {
                if (! is_string($handle) || ! is_string($site)) {
                    continue;
                }

                $menus[$handle][$site] = Tree::fromArray($sites[$site] ?? null);
            }
        }

        return $menus;
    }

    /**
     * @param array<string, array<string, Tree>> $menus
     *
     * @throws JsonException Never: trees hold only strings, numbers and nulls.
     */
    public static function encode(array $menus): string
    {
        $data = [];

        foreach ($menus as $handle => $trees) {
            foreach ($trees as $site => $tree) {
                $data[$handle][$site] = $tree->toArray();
            }
        }

        return json_encode(
            ['version' => self::VERSION, 'menus' => (object) $data],
            JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        ) . "\n";
    }
}
