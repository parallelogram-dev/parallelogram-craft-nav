<?php

declare(strict_types=1);

namespace parallelogram\nav\tree;

use parallelogram\nav\menus\NodeKind;
use parallelogram\nav\support\Read;

use function array_map;
use function trim;

/**
 * Reads stored nodes, checking each with {@see NodeChecks}.
 *
 * @internal
 */
final class NodeReader
{
    /**
     * @throws InvalidTreeException When the node is missing something its kind needs.
     */
    public static function read(mixed $data): Node
    {
        $source = Read::array($data);
        $id     = trim(Read::scalar($source['id'] ?? null));
        $kind   = NodeKind::tryFrom(Read::string($source['kind'] ?? null));

        if ('' === $id || null === $kind) {
            throw new InvalidTreeException('Every node needs an ID and a known kind.');
        }

        $node = new Node(
            $id,
            $kind,
            new NodeDetails(
                trim(Read::string($source['title'] ?? null)),
                Link::fromArray($source['link'] ?? null),
                AutoChildren::fromArray($source['auto'] ?? null),
                self::attributes($source['attributes'] ?? null),
            ),
            array_map(self::read(...), Read::list($source['children'] ?? null)),
        );

        $problem = NodeChecks::problem($node);

        if (null !== $problem) {
            throw new InvalidTreeException("Node “{$id}”: {$problem}");
        }

        return $node;
    }

    /**
     * @return array<string, string>
     */
    private static function attributes(mixed $value): array
    {
        $attributes = [];
        $source     = Read::map($value);

        foreach ($source as $name => $text) {
            $key = trim($name);

            if ('' !== $key) {
                $attributes[$key] = $text;
            }
        }

        return $attributes;
    }
}
