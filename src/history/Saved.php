<?php

declare(strict_types=1);

namespace parallelogram\nav\history;

use DateTime;

/**
 * Who saved a version and when. The user is null when no one was signed in,
 * as for an import from the command line, or once the user is deleted.
 *
 * The date is a mutable DateTime because craft\i18n\Formatter's private
 * formatDateWithoutIntl() takes `int|string|DateTime`, so a DateTimeImmutable
 * raises a TypeError. The editor reaches it through the `timestamp` filter,
 * but only once the date is more than a week old: asTimestamp() answers
 * "Today", "Yesterday" or a weekday name without calling asDate() at all.
 * Every Craft 5.7 to 5.12 behaves this way.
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
