<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Unit\tree;

use parallelogram\nav\menus\NodeKind;
use parallelogram\nav\support\Read;
use parallelogram\nav\tree\ElementRef;
use parallelogram\nav\tree\Link;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Link::class)]
#[UsesClass(ElementRef::class)]
#[UsesClass(Read::class)]
#[Group('unit')]
final class LinkTest extends TestCase
{
    /**
     * @return array<string, array{Link, NodeKind, bool}>
     */
    public static function provideFits(): array
    {
        return [
            'entry tag for an element'  => [new Link('entry', '{entry:3:url}'), NodeKind::Element, true],
            'URL for an element'        => [new Link('url', 'https://example.test'), NodeKind::Element, false],
            'mailto for email'          => [new Link('email', 'mailto:hi@example.test'), NodeKind::Email, true],
            'plain address for email'   => [new Link('email', 'hi@example.test'), NodeKind::Email, false],
            'URL type for email'        => [new Link('url', 'mailto:hi@example.test'), NodeKind::Email, false],
            'tel for phone'             => [new Link('tel', 'tel:+61300000000'), NodeKind::Phone, true],
            'email type for phone'      => [new Link('email', 'tel:+61300000000'), NodeKind::Phone, false],
            'number without tel'        => [new Link('tel', '+61300000000'), NodeKind::Phone, false],
            'https URL'                 => [new Link('url', 'https://example.test'), NodeKind::Url, true],
            'http URL'                  => [new Link('url', 'http://example.test'), NodeKind::Url, true],
            'root-relative URL'         => [new Link('url', '/about'), NodeKind::Url, true],
            'fragment'                  => [new Link('url', '#contact'), NodeKind::Url, true],
            'query'                     => [new Link('url', '?page=2'), NodeKind::Url, true],
            'scheme the menu won’t use' => [new Link('url', 'javascript:alert(1)'), NodeKind::Url, false],
            'entry type for a URL'      => [new Link('entry', '/about'), NodeKind::Url, false],
        ];
    }

    #[Test]
    #[DataProvider('provideFits')]
    public function checksTheValueSuitsTheNodeKind(Link $link, NodeKind $kind, bool $expected): void
    {
        static::assertSame($expected, $link->fits($kind));
    }

    #[Test]
    public function ignoresLinksWithoutATypeOrValue(): void
    {
        static::assertSame([null, null, null], [
            Link::fromArray(['type' => 'url', 'value' => ' ']),
            Link::fromArray(['type' => '', 'value' => '/']),
            Link::fromArray('nope'),
        ]);
    }

    #[Test]
    public function keepsAnIdALanguageAndADownloadName(): void
    {
        $link = Link::fromArray([
            'type'     => 'asset',
            'value'    => '{asset:3:url}',
            'id'       => 'brochure',
            'download' => 'Brochure.pdf',
            'hreflang' => 'fr',
        ]);

        static::assertSame(
            [
                'type'     => 'asset',
                'value'    => '{asset:3:url}',
                'id'       => 'brochure',
                'download' => 'Brochure.pdf',
                'hreflang' => 'fr',
            ],
            $link?->toArray(),
        );
    }

    #[Test]
    public function knowsWhenItOpensANewWindow(): void
    {
        static::assertSame(
            [true, false],
            [(new Link('url', '/', [
                'target' => '_blank',
            ]))->opensNewWindow(), (new Link('url', '/'))->opensNewWindow()],
        );
    }

    #[Test]
    public function pointsToItsElement(): void
    {
        static::assertEquals([new ElementRef('entry', 9), null], [
            (new Link('entry', '{entry:9@2:url}'))->element(),
            (new Link('url', '/'))->element(),
        ]);
    }

    #[Test]
    public function readsTheLinkFieldAttributesItKeeps(): void
    {
        $link = Link::fromArray([
            'type'      => 'url',
            'value'     => ' /about ',
            'urlSuffix' => '#team',
            'target'    => '_blank',
            'class'     => ' cta ',
            'rel'       => '',
            'ariaLabel' => 'About us',
            'download'  => true,
            'title'     => 1,
        ]);

        static::assertSame(
            [
                'type'      => 'url',
                'value'     => '/about',
                'urlSuffix' => '#team',
                'target'    => '_blank',
                'title'     => '1',
                'class'     => 'cta',
                'ariaLabel' => 'About us',
                'download'  => '1',
            ],
            $link?->toArray(),
        );
    }

    #[Test]
    public function writesItsUrlWithTheSuffix(): void
    {
        static::assertSame(
            ['/about#team', ''],
            [(new Link('url', '/about', ['urlSuffix' => '#team']))->href(), (new Link('url', '/'))->attribute('rel')],
        );
    }
}
