<?php

declare(strict_types=1);

namespace parallelogram\nav\tree;

use RuntimeException;

/**
 * A stored or posted tree that can't be read.
 *
 * @api
 */
final class InvalidTreeException extends RuntimeException {}
