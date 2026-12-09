<?php

declare(strict_types=1);

namespace parallelogram\nav\history;

use DateTime;

/**
 * Who saved a version and when. The user is null when no one was signed in,
 * as for an import from the command line, or once the user is deleted.
 *
 * The date is a mutable DateTime because Craft's date formatter rejects
 * DateTimeImmutable (5.12), which the templates pass it to.
 *
 * @api
 */
final readonly class Saved
{
    public function __construct(
        public ?int $userId,
        public DateTime $date,
    ) {}
}
