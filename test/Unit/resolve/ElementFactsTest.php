<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Unit\resolve;

use parallelogram\nav\resolve\ElementFacts;
use parallelogram\nav\resolve\ElementStatus;
use parallelogram\nav\resolve\LinkStatus;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(ElementFacts::class)]
#[CoversClass(ElementStatus::class)]
#[Group('unit')]
final class ElementFactsTest extends TestCase
{
    #[Test]
    public function givesTheEditorWhatItShowsAboutAnElement(): void
    {
        static::assertSame(
            [
                'thumb'   => '/t.jpg',
                'url'     => 'https://x.test/a',
                'group'   => 'Projects',
                'type'    => 'Entry',
                'editUrl' => '/admin/a',
            ],
            (new ElementFacts('/t.jpg', 'https://x.test/a', 'Projects', 'Entry', '/admin/a'))->toArray(),
        );
    }

    #[Test]
    public function knowsNothingAboutAnElementByDefault(): void
    {
        static::assertEquals(
            new ElementFacts(),
            (new ElementStatus('Title', LinkStatus::Live))->facts,
        );
    }
}
