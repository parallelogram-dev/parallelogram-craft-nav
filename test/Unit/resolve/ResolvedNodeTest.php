<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Unit\resolve;

use parallelogram\nav\menus\NodeKind;
use parallelogram\nav\resolve\Attributes;
use parallelogram\nav\resolve\ResolvedNode;
use parallelogram\nav\resolve\Target;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(ResolvedNode::class)]
#[UsesClass(Attributes::class)]
#[UsesClass(Target::class)]
#[Group('unit')]
final class ResolvedNodeTest extends TestCase
{
    /**
     * @return array<string, array{NodeKind, string|null, string|null}>
     */
    public static function providePaths(): array
    {
        return [
            'absolute URL'      => [NodeKind::Element, 'https://example.test/projects/', '/projects'],
            'home page'         => [NodeKind::Element, 'https://example.test/', '/'],
            'root-relative URL' => [NodeKind::Url, '/about?x=1', '/about'],
            'host only'         => [NodeKind::Url, 'https://example.test', null],
            'fragment only'     => [NodeKind::Url, '#contact', null],
            'email'             => [NodeKind::Email, 'mailto:a@example.test', null],
            'phone'             => [NodeKind::Phone, 'tel:123', null],
            'no URL'            => [NodeKind::Heading, null, null],
        ];
    }

    #[Test]
    #[DataProvider('providePaths')]
    public function readsThePathItLinksTo(NodeKind $kind, ?string $url, ?string $expected): void
    {
        static::assertSame($expected, (new ResolvedNode('a', $kind, 'A', new Target($url)))->path());
    }
}
