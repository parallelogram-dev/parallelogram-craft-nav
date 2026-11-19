<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Unit\resolve;

use parallelogram\nav\resolve\AutoChild;
use parallelogram\nav\resolve\AutoTree;
use parallelogram\nav\resolve\FlatEntry;
use parallelogram\nav\resolve\LinkedElement;
use parallelogram\nav\test\TestAsset\Factory\NodeFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(AutoTree::class)]
#[UsesClass(AutoChild::class)]
#[UsesClass(FlatEntry::class)]
#[UsesClass(LinkedElement::class)]
#[Group('unit')]
final class AutoTreeTest extends TestCase
{
    private static function entry(int $id): LinkedElement
    {
        return NodeFactory::linked($id, title: "Entry {$id}", url: "/{$id}");
    }

    #[Test]
    public function leavesOutExcludedEntriesAndEverythingBelowThem(): void
    {
        $entries = [
            new FlatEntry(self::entry(1), level: 1, excluded: true),
            new FlatEntry(self::entry(2), level: 2),
            new FlatEntry(self::entry(3), level: 1),
        ];

        static::assertEquals([new AutoChild(self::entry(3))], AutoTree::build($entries));
    }

    #[Test]
    public function nestsEntriesByLevel(): void
    {
        $entries = [
            new FlatEntry(self::entry(1), level: 1),
            new FlatEntry(self::entry(2), level: 2),
            new FlatEntry(self::entry(3), level: 3),
            new FlatEntry(self::entry(4), level: 2),
            new FlatEntry(self::entry(5), level: 1),
        ];

        static::assertEquals(
            [
                new AutoChild(self::entry(1), [
                    new AutoChild(self::entry(2), [new AutoChild(self::entry(3))]),
                    new AutoChild(self::entry(4)),
                ]),
                new AutoChild(self::entry(5)),
            ],
            AutoTree::build($entries),
        );
    }

    #[Test]
    public function skipsEntriesDeeperThanTheirParentAllows(): void
    {
        $entries = [new FlatEntry(self::entry(1), level: 2), new FlatEntry(self::entry(2), level: 1)];

        static::assertEquals([new AutoChild(self::entry(2))], AutoTree::build($entries));
    }
}
