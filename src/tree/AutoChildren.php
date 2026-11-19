<?php

declare(strict_types=1);

namespace parallelogram\nav\tree;

use parallelogram\nav\support\Read;

use function max;
use function trim;

/**
 * Settings for a node that inserts a structure entry's live children: the
 * entry, how many levels below it to include, and a lightswitch field that
 * leaves an entry (and everything below it) out when it's on.
 *
 * @api
 */
final readonly class AutoChildren
{
    public function __construct(
        public int $entryId,
        public int $depth = 1,
        public string $excludeField = '',
    ) {}

    /**
     * Settings from their stored form, or null without an entry.
     */
    public static function fromArray(mixed $data): ?self
    {
        $source  = Read::array($data);
        $entryId = Read::int($source['entryId'] ?? null);

        if (null === $entryId || $entryId < 1) {
            return null;
        }

        return new self(
            $entryId,
            max(1, Read::int($source['depth'] ?? null) ?? 1),
            trim(Read::string($source['excludeField'] ?? null)),
        );
    }

    /**
     * @return array{entryId: int, depth: int, excludeField: string}
     */
    public function toArray(): array
    {
        return ['entryId' => $this->entryId, 'depth' => $this->depth, 'excludeField' => $this->excludeField];
    }
}
