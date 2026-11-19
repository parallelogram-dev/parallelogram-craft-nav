<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Unit\active;

use parallelogram\nav\active\NavNode;
use parallelogram\nav\active\NodeState;
use parallelogram\nav\menus\NodeKind;
use parallelogram\nav\resolve\Attributes;
use parallelogram\nav\resolve\LinkedElement;
use parallelogram\nav\resolve\ResolvedNode;
use parallelogram\nav\resolve\Target;
use parallelogram\nav\test\TestAsset\Factory\NodeFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(NavNode::class)]
#[UsesClass(Attributes::class)]
#[UsesClass(LinkedElement::class)]
#[UsesClass(NodeState::class)]
#[UsesClass(ResolvedNode::class)]
#[UsesClass(Target::class)]
#[Group('unit')]
final class NavNodeTest extends TestCase
{
    private int $loads = 0;

    #[Test]
    public function answersToVerbbNavigationsPropertyNames(): void
    {
        $node = $this->node(
            NodeFactory::resolved(
                'a',
                url: '/a',
                element: NodeFactory::linked(4, title: 'A', url: '/a'),
                attributes: new Attributes('', ['target' => '_blank'], ['data-x' => '1']),
            ),
            new NodeState(2, current: true, active: true, hasActiveChild: false),
        );

        static::assertEquals(
            [
                'a',
                NodeKind::Element,
                'Title a',
                '/a',
                '',
                ['target' => '_blank'],
                ['data-x' => '1'],
                true,
                2,
                true,
                true,
                false,
                (object) ['id' => 4],
                null,
            ],
            [
                $node->id,
                $node->kind,
                $node->title,
                $node->url,
                $node->classes,
                $node->linkAttributes,
                $node->customAttributes,
                $node->newWindow,
                $node->level,
                $node->current,
                $node->active,
                $node->hasActiveChild,
                $node->element,
                $node->__get('unknown'),
            ],
        );
    }

    #[Test]
    public function loadsItsElementOnce(): void
    {
        $node = $this->node(NodeFactory::resolved(
            'a',
            url: '/a',
            element: NodeFactory::linked(4, title: 'A', url: '/a'),
        ));

        $node->getElement();
        $node->getElement();

        static::assertSame(1, $this->loads);
    }

    #[Test]
    public function saysWhichPropertiesItHas(): void
    {
        $node = $this->node(NodeFactory::resolved('a', url: '/a'));

        static::assertSame([true, true, false], [
            $node->__isset('url'),
            $node->__isset('element'),
            $node->__isset('nonsense'),
        ]);
    }

    #[Test]
    public function treatsNodesWithoutAUrlAsPassive(): void
    {
        $node = $this->node(new ResolvedNode('h', NodeKind::Heading, 'Shop'));

        static::assertSame([true, false, null, 0], [
            $node->isPassive(),
            $node->newWindow,
            $node->getElement(),
            $this->loads,
        ]);
    }

    private function node(ResolvedNode $node, NodeState $state = new NodeState()): NavNode
    {
        return new NavNode($node, $state, [], function (LinkedElement $element): object {
            ++$this->loads;

            return (object) ['id' => $element->id];
        });
    }
}
