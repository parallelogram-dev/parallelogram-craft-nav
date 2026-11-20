<?php

declare(strict_types=1);

namespace parallelogram\nav\editor;

use parallelogram\nav\resolve\ElementStatusLookupInterface;
use parallelogram\nav\resolve\LinkStatus;
use parallelogram\nav\tree\ElementRef;
use parallelogram\nav\tree\Node;
use parallelogram\nav\tree\Tree;

use function array_values;

/**
 * The elements a tree names, as the editor shows them: which element each
 * node names, each element's title and card (thumbnail, URL, group, type
 * and edit page), and the status of each one that won't show on the front
 * end (missing ones included), keyed by `{refHandle}:{id}`.
 *
 * @api
 */
final readonly class TreeElements
{
    /**
     * @param array<string, string> $keys Element keys, keyed by the ID of the node naming the element.
     * @param array<string, string> $titles
     * @param array<string, string> $statuses {@see LinkStatus} values.
     * @param array<string, array{thumb: string|null, url: string, group: string, type: string, editUrl: string}> $cards
     */
    public function __construct(
        public array $keys = [],
        public array $titles = [],
        public array $statuses = [],
        public array $cards = [],
    ) {}

    public static function of(Tree $tree, int $siteId, ElementStatusLookupInterface $lookup): self
    {
        $refs = [];

        self::collect($tree->nodes, $refs);

        $found    = [] === $refs ? [] : $lookup->statuses(array_values($refs), $siteId);
        $keys     = [];
        $titles   = [];
        $statuses = [];
        $cards    = [];

        foreach ($refs as $nodeId => $ref) {
            $key           = $ref->key();
            $keys[$nodeId] = $key;
            $element       = $found[$key] ?? null;
            $status        = $element->status ?? LinkStatus::Missing;

            if (null !== $element) {
                $titles[$key] = $element->title;
                $cards[$key]  = $element->facts->toArray();
            }

            if (LinkStatus::Live !== $status) {
                $statuses[$key] = $status->value;
            }
        }

        return new self($keys, $titles, $statuses, $cards);
    }

    /**
     * Labels for the statuses the editor flags.
     *
     * @return array<string, string>
     */
    public static function statusLabels(): array
    {
        $labels = [];

        foreach (LinkStatus::cases() as $status) {
            if (LinkStatus::Live === $status) {
                continue;
            }

            $labels[$status->value] = $status->label();
        }

        return $labels;
    }

    /**
     * Every element the tree names, keyed by the ID of the node naming it: a
     * linked element, or the entry child entries come from.
     *
     * @param list<Node> $nodes
     * @param array<string, ElementRef> $refs
     */
    private static function collect(array $nodes, array &$refs): void
    {
        foreach ($nodes as $node) {
            $auto = $node->details->auto;
            $ref =
                $node->details->link?->element() ?? (null === $auto ? null : new ElementRef('entry', $auto->entryId));

            if (null !== $ref) {
                $refs[$node->id] = $ref;
            }

            self::collect($node->children, $refs);
        }
    }
}
