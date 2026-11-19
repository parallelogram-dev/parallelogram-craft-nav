<?php

declare(strict_types=1);

namespace parallelogram\nav\events;

use parallelogram\nav\active\PageContext;
use parallelogram\nav\resolve\ResolvedNode;
use yii\base\Event;

/**
 * Fired for each node of a menu shown on a page, after its active state is
 * worked out. Set `active` to change it.
 *
 * @api
 */
final class ModifyActiveEvent extends Event
{
    public bool $active = false;

    public ?ResolvedNode $node = null;

    public ?PageContext $page = null;
}
