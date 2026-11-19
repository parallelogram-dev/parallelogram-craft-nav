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
    private const string UNREADABLE = 'Every node needs an ID and a known kind.';

    /**
     * @throws InvalidTreeException When the node, or a node below it, is missing something its kind needs.
     */
    public static function read(mixed $data): Node
    {
        $source = Read::array($data);
        $id     = self::id($source);
        $kind   = self::kind($source, $id);

        return self::build($id, $kind, $source, array_map(self::read(...), Read::list($source['children'] ?? null)));
    }

    /**
     * Reads one node with children that have already been read, so every
     * node's problem can be collected rather than stopping at the first.
     *
     * @param list<Node> $children
     *
     * @throws InvalidTreeException When the node is missing something its kind needs.
     */
    public static function withChildren(mixed $data, array $children): Node
    {
        $source = Read::array($data);
        $id     = self::id($source);

        return self::build($id, self::kind($source, $id), $source, $children);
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

    /**
     * @param array<array-key, mixed> $source
     * @param list<Node> $children
     *
     * @throws InvalidTreeException When the node is missing something its kind needs.
     */
    private static function build(string $id, NodeKind $kind, array $source, array $children): Node
    {
        $node = new Node(
            $id,
            $kind,
            new NodeDetails(
                trim(Read::string($source['title'] ?? null)),
                Link::fromArray($source['link'] ?? null),
                AutoChildren::fromArray($source['auto'] ?? null),
                self::attributes($source['attributes'] ?? null),
                SiteOverride::mapFrom($source['sites'] ?? null),
            ),
            $children,
        );

        $problem = NodeChecks::problem($node);

        if (null !== $problem) {
            throw InvalidTreeException::forNode($id, $problem);
        }

        return $node;
    }

    /**
     * @param array<array-key, mixed> $source
     *
     * @throws InvalidTreeException When the node has no ID.
     */
    private static function id(array $source): string
    {
        $id = trim(Read::scalar($source['id'] ?? null));

        return '' === $id ? throw InvalidTreeException::forNode('', problem: self::UNREADABLE) : $id;
    }

    /**
     * @param array<array-key, mixed> $source
     *
     * @throws InvalidTreeException When the kind isn't one this plugin knows.
     */
    private static function kind(array $source, string $id): NodeKind
    {
        return (
            NodeKind::tryFrom(Read::string($source['kind'] ?? null))
                ?? throw InvalidTreeException::forNode($id, problem: self::UNREADABLE)
        );
    }
}
