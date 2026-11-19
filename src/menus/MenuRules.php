<?php

declare(strict_types=1);

namespace parallelogram\nav\menus;

use parallelogram\nav\support\Read;

use function array_map;
use function array_values;
use function in_array;

/**
 * What a menu's tree may hold: the kinds of node editors may add, how deep
 * it may go, and whether its sites share one tree.
 *
 * @api
 */
final readonly class MenuRules
{
    /**
     * @param list<NodeKind> $kinds
     * @param int|null $maxDepth Levels allowed, or null for any.
     */
    public function __construct(
        public array $kinds,
        public SiteMode $siteMode = SiteMode::Shared,
        public ?int $maxDepth = null,
    ) {}

    /**
     * Every node kind, in the order the editor offers them.
     *
     * @return list<NodeKind>
     */
    public static function allKinds(): array
    {
        return [
            NodeKind::Element,
            NodeKind::Url,
            NodeKind::Email,
            NodeKind::Phone,
            NodeKind::Heading,
            NodeKind::AutoChildren,
        ];
    }

    /**
     * Rules from project config or a form post: known kind names (every
     * kind when there are none), a site mode, and a depth of 1 or more.
     */
    public static function from(mixed $kinds, mixed $siteMode, mixed $maxDepth): self
    {
        $known = [];

        foreach (Read::strings($kinds) as $value) {
            $kind = NodeKind::tryFrom($value);

            if (null !== $kind) {
                $known[] = $kind;
            }
        }

        $depth = Read::int($maxDepth);

        return new self(
            $known,
            SiteMode::tryFrom(Read::string($siteMode)) ?? SiteMode::Shared,
            null === $depth || $depth < 1 ? null : $depth,
        );
    }

    public function allows(NodeKind $kind): bool
    {
        return in_array($kind, $this->kinds, strict: true);
    }

    public function isShared(): bool
    {
        return SiteMode::Shared === $this->siteMode;
    }

    /**
     * @return array{kinds: list<string>, siteMode: string, maxDepth: int|null}
     */
    public function toConfig(): array
    {
        return [
            'kinds'    => array_values(array_map(static fn(NodeKind $kind): string => $kind->value, $this->kinds)),
            'siteMode' => $this->siteMode->value,
            'maxDepth' => $this->maxDepth,
        ];
    }
}
