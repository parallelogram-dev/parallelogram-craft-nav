<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Unit\tree;

use parallelogram\nav\support\Read;
use parallelogram\nav\test\TestAsset\Factory\NodeFactory;
use parallelogram\nav\tree\AutoChildren;
use parallelogram\nav\tree\InvalidTreeException;
use parallelogram\nav\tree\Link;
use parallelogram\nav\tree\Node;
use parallelogram\nav\tree\NodeChecks;
use parallelogram\nav\tree\NodeDetails;
use parallelogram\nav\tree\NodeReader;
use parallelogram\nav\tree\SiteOverride;
use parallelogram\nav\tree\Tree;
use parallelogram\nav\tree\TreeTransfer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * @internal
 */
#[CoversClass(TreeTransfer::class)]
#[UsesClass(AutoChildren::class)]
#[UsesClass(Link::class)]
#[UsesClass(Node::class)]
#[UsesClass(NodeChecks::class)]
#[UsesClass(NodeDetails::class)]
#[UsesClass(NodeReader::class)]
#[UsesClass(SiteOverride::class)]
#[UsesClass(Read::class)]
#[UsesClass(Tree::class)]
#[Group('unit')]
final class TreeTransferTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function provideUnreadableFiles(): array
    {
        return [
            'not JSON'      => ['{', 'The file isn’t valid JSON.'],
            'wrong version' => ['{"version": 2, "menus": {}}', 'The file isn’t a menu export this version can read.'],
        ];
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function readsBackWhatItWrites(): void
    {
        $menus = [
            'main'   => [TreeTransfer::SHARED => new Tree([NodeFactory::url('a', url: '/about')])],
            'footer' => ['default' => new Tree(), 'fr' => new Tree([NodeFactory::heading('b')])],
        ];

        static::assertEquals($menus, TreeTransfer::decode(TreeTransfer::encode($menus)));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    #[DataProvider('provideUnreadableFiles')]
    public function refusesFilesItCantRead(string $json, string $message): void
    {
        $this->expectException(InvalidTreeException::class);
        $this->expectExceptionMessage($message);

        TreeTransfer::decode($json);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function skipsTreesWithoutAMenuOrSiteHandle(): void
    {
        static::assertEquals(
            ['main' => ['default' => new Tree()]],
            TreeTransfer::decode('{"version": 1, "menus": {"main": {"default": [], "0": []}, "7": {"default": []}}}'),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function writesAnEmptyExportAsAnObject(): void
    {
        static::assertSame("{\n    \"version\": 1,\n    \"menus\": {}\n}\n", TreeTransfer::encode([]));
    }
}
