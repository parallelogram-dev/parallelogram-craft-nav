<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Unit\editor;

use parallelogram\nav\editor\EditorPayload;
use parallelogram\nav\editor\EditorSite;
use parallelogram\nav\editor\ElementType;
use parallelogram\nav\editor\TreeElements;
use parallelogram\nav\menus\Menu;
use parallelogram\nav\menus\MenuRules;
use parallelogram\nav\menus\NodeKind;
use parallelogram\nav\menus\SiteMode;
use parallelogram\nav\resolve\ElementFacts;
use parallelogram\nav\resolve\ElementStatus;
use parallelogram\nav\resolve\LinkStatus;
use parallelogram\nav\test\TestAsset\Factory\NodeFactory;
use parallelogram\nav\test\TestAsset\Fake\StaticElementStatuses;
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
#[UsesClass(ElementFacts::class)]
#[CoversClass(EditorSite::class)]
#[CoversClass(ElementType::class)]
#[UsesClass(AutoChildren::class)]
#[UsesClass(ElementRef::class)]
#[UsesClass(ElementStatus::class)]
#[UsesClass(Link::class)]
#[UsesClass(LinkStatus::class)]
#[UsesClass(Menu::class)]
#[UsesClass(MenuRules::class)]
#[UsesClass(Node::class)]
#[UsesClass(NodeDetails::class)]
#[UsesClass(NodeKind::class)]
#[UsesClass(Tree::class)]
#[UsesClass(TreeElements::class)]
#[Group('unit')]
final class EditorPayloadTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private static function payload(SiteMode $mode, EditorSite $site): array
    {
        $lookup = new StaticElementStatuses([
            'entry:4' => new ElementStatus('Projects', LinkStatus::Live),
            'entry:9' => new ElementStatus('Practice', LinkStatus::Pending),
        ]);
        $menu = new Menu('uid', 'main', 'Main', new MenuRules(
            [NodeKind::Element, NodeKind::AutoChildren],
            $mode,
            maxDepth: 3,
        ));
        $tree = new Tree([
            NodeFactory::entry('a', entryId: 4, children: [NodeFactory::auto('b', entryId: 9)]),
            NodeFactory::entry('c', entryId: 5),
        ]);

        return (new EditorPayload($lookup, [new ElementType('entry', 'craft\elements\Entry', 'Entries')]))->for(
            $menu,
            $tree,
            $site,
        );
    }

    #[Test]
    public function offersHidingInAnySharedMenuAndTitlesOnlyWithOtherSites(): void
    {
        $site = new EditorSite(2, 'site-fr', 'French', overrides: true);

        static::assertSame(
            [
                ['uid' => 'site-fr', 'name' => 'French', 'overrides' => true, 'visibility' => true],
                ['uid' => 'site-fr', 'name' => 'French', 'overrides' => false, 'visibility' => false],
                ['uid' => '', 'name' => '', 'overrides' => false, 'visibility' => true],
            ],
            [
                self::payload(SiteMode::Shared, $site)['site'] ?? null,
                self::payload(SiteMode::Independent, $site)['site'] ?? null,
                self::payload(SiteMode::Shared, new EditorSite(1))['site'] ?? null,
            ],
        );
    }

    #[Test]
    public function startsTheEditorWithTheMenuItsTreeTitlesAndFlags(): void
    {
        $payload = self::payload(SiteMode::Independent, new EditorSite(2));
        unset($payload['site'], $payload['tree']);

        static::assertSame(
            [
                'menu'         => ['uid' => 'uid', 'name' => 'Main', 'maxDepth' => 3, 'shared' => false],
                'siteId'       => 2,
                'kinds'        => [
                    ['value' => 'element', 'label' => 'Element link'],
                    ['value' => 'autoChildren', 'label' => 'Child entries'],
                ],
                'types'        => [['refHandle' => 'entry', 'class' => 'craft\elements\Entry', 'label' => 'Entries']],
                'keys'         => ['a' => 'entry:4', 'b' => 'entry:9', 'c' => 'entry:5'],
                'titles'       => ['entry:4' => 'Projects', 'entry:9' => 'Practice'],
                'statuses'     => ['entry:9' => 'pending', 'entry:5' => 'missing'],
                'cards'        => [
                    'entry:4' => (new ElementFacts())->toArray(),
                    'entry:9' => (new ElementFacts())->toArray(),
                ],
                'statusLabels' => TreeElements::statusLabels(),
            ],
            $payload,
        );
    }
}
