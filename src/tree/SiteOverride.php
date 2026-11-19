<?php

declare(strict_types=1);

namespace parallelogram\nav\tree;

use parallelogram\nav\support\Read;

use function array_keys;
use function trim;

/**
 * How one site shows a node of a shared menu: its own title in place of the
 * node's, or the node (and everything below it) hidden.
 *
 * @api
 */
final readonly class SiteOverride
{
    public function __construct(
        public string $title = '',
        public bool $hidden = false,
    ) {}

    /**
     * An override from its stored form, or null when it changes nothing.
     */
    public static function fromArray(mixed $data): ?self
    {
        $source   = Read::array($data);
        $override = new self(trim(Read::string($source['title'] ?? null)), true === ($source['hidden'] ?? null));

        return $override->isEmpty() ? null : $override;
    }

    /**
     * A node's overrides from their stored form, keyed by site UID, leaving
     * out any that change nothing.
     *
     * @return array<string, self>
     */
    public static function mapFrom(mixed $data): array
    {
        $sites  = [];
        $source = Read::array($data);

        foreach (array_keys($source) as $uid) {
            $override = self::fromArray($source[$uid] ?? null);
            $key      = trim((string) $uid);

            if (null !== $override && '' !== $key) {
                $sites[$key] = $override;
            }
        }

        return $sites;
    }

    public function isEmpty(): bool
    {
        return '' === $this->title && ! $this->hidden;
    }

    /**
     * @return array{title: string, hidden: bool}
     */
    public function toArray(): array
    {
        return ['title' => $this->title, 'hidden' => $this->hidden];
    }
}
