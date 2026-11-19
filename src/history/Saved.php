<?php

declare(strict_types=1);

namespace parallelogram\nav\history;

use DateTimeImmutable;

/**
 * Who saved a version and when. The user is null when no one was signed in,
 * as for an import from the command line, or once the user is deleted.
 *
 * @api
 */
final readonly class Saved
{
    public function __construct(
        public ?int $userId,
        public DateTimeImmutable $date,
    ) {}
}
