<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Unit\editor;

use parallelogram\nav\editor\EditorPayload;
use parallelogram\nav\editor\ElementType;
use parallelogram\nav\menus\Menu;
use parallelogram\nav\menus\MenuRules;
use parallelogram\nav\menus\NodeKind;
use parallelogram\nav\menus\SiteMode;
use parallelogram\nav\resolve\LinkedElement;
use parallelogram\nav\test\TestAsset\Factory\NodeFactory;
use parallelogram\nav\test\TestAsset\Fake\StaticElementLookup;
use parallelogram\nav\tree\AutoChildren;
use parallelogram\nav\tree\ElementRef;
use parallelogram\nav\tree\Link;
use parallelogram\nav\tree\Node;
use parallelogram\nav\tree\NodeDetails;
use parallelogram\nav\tree\Tree;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(EditorPayload::class)]
#[CoversClass(ElementType::class)]
#[UsesClass(AutoChildren::class)]
#[UsesClass(ElementRef::class)]
#[UsesClass(LinkedElement::class)]
#[UsesClass(Link::class)]
#[UsesClass(Menu::class)]
#[UsesClass(MenuRules::class)]
#[UsesClass(Node::class)]
#[UsesClass(NodeDetails::class)]
#[UsesClass(NodeKind::class)]
#[UsesClass(Tree::class)]
#[Group('unit')]
final class EditorPayloadTest extends TestCase
{
    #[Test]
    public function startsTheEditorWithTheMenuItsTreeAndLiveTitles(): void
    {
        $lookup = new StaticElementLookup([
            'entry:4' => NodeFactory::linked(4, title: 'Projects', url: '/projects'),
            'entry:9' => NodeFactory::linked(9, title: 'Practice', url: '/practice'),
        ]);
        $menu = new Menu('uid', 'main', 'Main', new MenuRules(
            [NodeKind::Element, NodeKind::AutoChildren],
            SiteMode::Independent,
            maxDepth: 3,
        ));
        $tree = new Tree([
            NodeFactory::entry('a', entryId: 4, children: [NodeFactory::auto('b', entryId: 9)]),
            NodeFactory::entry('c', entryId: 5),
        ]);
        $payload = (new EditorPayload($lookup, [new ElementType('entry', 'craft\elements\Entry', 'Entries')]))
            ->for($menu, $tree, siteId: 2);

        static::assertSame(
            [
                'menu'   => ['uid' => 'uid', 'name' => 'Main', 'maxDepth' => 3, 'shared' => false],
                'siteId' => 2,
                'kinds'  => [
                    ['value' => 'element', 'label' => 'Element link'],
                    ['value' => 'autoChildren', 'label' => 'Child entries'],
                ],
                'types'  => [['refHandle' => 'entry', 'class' => 'craft\elements\Entry', 'label' => 'Entries']],
                'titles' => ['entry:4' => 'Projects', 'entry:9' => 'Practice'],
                'tree'   => $tree->toArray(),
            ],
            $payload,
        );
    }
}
