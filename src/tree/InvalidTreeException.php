<?php

declare(strict_types=1);

namespace parallelogram\nav\tree;

use RuntimeException;

/**
 * A stored or posted tree that can't be read. When one node is at fault,
 * {@see nodeId()} names it and {@see problem()} says why, so an editor can
 * show the message beside it.
 *
 * @api
 */
final class InvalidTreeException extends RuntimeException
{
    private string $nodeId = '';

    private string $problem = '';

    /**
     * A node that can't be used. The message names the node when it has an
     * ID; a node without one has an empty {@see nodeId()}.
     */
    public static function forNode(string $nodeId, string $problem): self
    {
        $exception          = new self('' === $nodeId ? $problem : "Node “{$nodeId}”: {$problem}");
        $exception->nodeId  = $nodeId;
        $exception->problem = $problem;

        return $exception;
    }

    public function nodeId(): string
    {
        return $this->nodeId;
    }

    /**
     * Why the node can't be used, without its ID; the whole message for an
     * exception that isn't about one node.
     */
    public function problem(): string
    {
        return '' === $this->problem ? $this->getMessage() : $this->problem;
    }
}
