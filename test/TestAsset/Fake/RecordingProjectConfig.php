<?php

declare(strict_types=1);

namespace parallelogram\nav\test\TestAsset\Fake;

use craft\services\ProjectConfig;
use Override;

/**
 * Project config that records the change handlers registered on it instead
 * of attaching them, so tests can call them without touching Craft's own.
 *
 * @internal
 */
final class RecordingProjectConfig extends ProjectConfig
{
    /**
     * @var list<array{string, string, callable}>
     */
    public array $handlers = [];

    #[Override]
    public function onAdd(string $path, callable $handler, mixed $data = null): static
    {
        $this->handlers[] = ['add', $path, $handler];

        return $this;
    }

    #[Override]
    public function onRemove(string $path, callable $handler, mixed $data = null): static
    {
        $this->handlers[] = ['remove', $path, $handler];

        return $this;
    }

    #[Override]
    public function onUpdate(string $path, callable $handler, mixed $data = null): static
    {
        $this->handlers[] = ['update', $path, $handler];

        return $this;
    }
}
