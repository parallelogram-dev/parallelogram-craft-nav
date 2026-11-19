<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Unit\tree;

use parallelogram\nav\menus\NodeKind;
use parallelogram\nav\support\Read;
use parallelogram\nav\tree\AutoChildren;
use parallelogram\nav\tree\ElementRef;
use parallelogram\nav\tree\InvalidTreeException;
use parallelogram\nav\tree\Link;
use parallelogram\nav\tree\Node;
use parallelogram\nav\tree\NodeChecks;
use parallelogram\nav\tree\NodeDetails;
use parallelogram\nav\tree\NodeReader;
use parallelogram\nav\tree\SiteOverride;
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
#[CoversClass(NodeReader::class)]
#[CoversClass(Node::class)]
#[CoversClass(NodeDetails::class)]
#[UsesClass(AutoChildren::class)]
#[UsesClass(ElementRef::class)]
#[UsesClass(InvalidTreeException::class)]
#[UsesClass(Link::class)]
#[UsesClass(NodeChecks::class)]
#[UsesClass(Read::class)]
#[UsesClass(SiteOverride::class)]
#[Group('unit')]
final class NodeReaderTest extends TestCase
{
    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function provideBrokenNodes(): array
    {
        return [
            'no ID'        => [['kind' => 'heading', 'title' => 'A'], 'Every node needs an ID and a known kind.'],
            'unknown kind' => [['id' => 'a', 'kind' => 'portal'], 'Every node needs an ID and a known kind.'],
            'heading with no title'  => [['id' => 'a', 'kind' => 'heading'], 'Node “a”: a heading needs a title.'],
            'link of the wrong kind' => [
                ['id' => 'a', 'kind' => 'email', 'link' => ['type' => 'url', 'value' => '/']],
                'Node “a”: its link doesn’t suit its kind.',
            ],
            'broken child'           => [
                ['id' => 'a', 'kind' => 'heading', 'title' => 'A', 'children' => [['id' => 'b', 'kind' => 'url']]],
                'Node “b”: its link doesn’t suit its kind.',
            ],
        ];
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function keepsPerSiteTitlesAndHidingThroughARoundTrip(): void
    {
        $stored = [
            'id'         => 'a',
            'kind'       => 'heading',
            'title'      => 'Shop',
            'link'       => null,
            'auto'       => null,
            'attributes' => [],
            'sites'      => [
                'site-fr' => ['title' => 'Boutique', 'hidden' => false],
                'site-de' => ['title' => '', 'hidden' => true],
            ],
            'children'   => [],
        ];

        static::assertSame($stored, NodeReader::read($stored)->toArray());
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function readsANodeAndWritesItBackTheSame(): void
    {
        $data = [
            'id'         => 'n1',
            'kind'       => 'element',
            'title'      => 'Projects',
            'link'       => ['type' => 'entry', 'value' => '{entry:5@1:url}', 'class' => 'big'],
            'auto'       => null,
            'attributes' => ['data-x' => '1'],
            'children'   => [
                [
                    'id'         => 'n2',
                    'kind'       => 'autoChildren',
                    'title'      => '',
                    'link'       => null,
                    'auto'       => ['entryId' => 5, 'depth' => 2, 'excludeField' => 'hide'],
                    'attributes' => [],
                    'children'   => [],
                ],
            ],
        ];

        static::assertSame($data, Node::fromArray($data)->toArray());
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function readsANodeWithChildrenAlreadyRead(): void
    {
        $child = new Node('b', NodeKind::Heading, new NodeDetails('B'));
        $node  = NodeReader::withChildren(
            ['id' => 'a', 'kind' => 'heading', 'title' => 'A', 'children' => [['broken']]],
            [$child],
        );

        static::assertEquals(new Node('a', NodeKind::Heading, new NodeDetails('A'), [$child]), $node);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function readsAttributesWithTrimmedNamesAndValues(): void
    {
        $node = NodeReader::read([
            'id'         => 7,
            'kind'       => 'heading',
            'title'      => ' Shop ',
            'attributes' => [' data-a ' => 'x', '  ' => 'skipped', 'data-b' => '', 'data-c' => ['no']],
        ]);

        static::assertEquals(new Node('7', NodeKind::Heading, new NodeDetails('Shop', customAttributes: [
            'data-a' => 'x',
        ])), $node);
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws Throwable
     */
    #[Test]
    #[DataProvider('provideBrokenNodes')]
    public function refusesNodesMissingWhatTheirKindNeeds(array $data, string $message): void
    {
        $this->expectException(InvalidTreeException::class);
        $this->expectExceptionMessage($message);

        NodeReader::read($data);
    }

    #[Test]
    public function takesASitesTitleWhenItHasOneAndDropsTheOverrides(): void
    {
        $details = new NodeDetails('Shop', sites: ['site-fr' => new SiteOverride('Boutique')]);

        static::assertEquals(
            [new NodeDetails('Boutique'), new NodeDetails('Shop'), new NodeDetails('Shop')],
            [
                $details->forSite(new SiteOverride('Boutique')),
                $details->forSite(new SiteOverride(hidden: true)),
                $details->forSite(null),
            ],
        );
    }
}
