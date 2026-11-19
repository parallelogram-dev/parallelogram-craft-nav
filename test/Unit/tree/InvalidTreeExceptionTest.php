<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Unit\tree;

use parallelogram\nav\tree\InvalidTreeException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(InvalidTreeException::class)]
#[Group('unit')]
final class InvalidTreeExceptionTest extends TestCase
{
    #[Test]
    public function leavesTheMessageAloneForANodeWithoutAnId(): void
    {
        $exception = InvalidTreeException::forNode('', problem: 'No ID.');

        static::assertSame(['No ID.', '', 'No ID.'], [
            $exception->getMessage(),
            $exception->nodeId(),
            $exception->problem(),
        ]);
    }

    #[Test]
    public function namesTheNodeItIsAbout(): void
    {
        $exception = InvalidTreeException::forNode('a', problem: 'a heading needs a title.');

        static::assertSame(['Node “a”: a heading needs a title.', 'a', 'a heading needs a title.'], [
            $exception->getMessage(),
            $exception->nodeId(),
            $exception->problem(),
        ]);
    }

    #[Test]
    public function usesItsMessageWhenItIsntAboutANode(): void
    {
        $exception = new InvalidTreeException('The tree isn’t valid JSON.');

        static::assertSame(['', 'The tree isn’t valid JSON.'], [$exception->nodeId(), $exception->problem()]);
    }
}
