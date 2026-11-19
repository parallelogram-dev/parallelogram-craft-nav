<?php

declare(strict_types=1);

namespace parallelogram\nav\menus;

use parallelogram\nav\support\Read;

use function array_keys;
use function is_string;
use function strcasecmp;
use function usort;

/**
 * Every menu definition, sorted by name.
 *
 * @api
 */
final readonly class Menus
{
    /**
     * @param list<Menu> $menus
     */
    public function __construct(
        public array $menus = [],
    ) {}

    /**
     * The definitions under `pNav.menus` in project config, keyed by UID.
     */
    public static function fromConfig(mixed $config): self
    {
        $menus  = [];
        $source = Read::array($config);

        foreach (array_keys($source) as $uid) {
            $menu = is_string($uid) ? Menu::fromConfig($uid, $source[$uid] ?? null) : null;

            if (null !== $menu) {
                $menus[] = $menu;
            }
        }

        usort($menus, static fn(Menu $a, Menu $b): int => strcasecmp($a->name, $b->name));

        return new self($menus);
    }

    public function byHandle(string $handle): ?Menu
    {
        foreach ($this->menus as $menu) {
            if ($menu->handle === $handle) {
                return $menu;
            }
        }

        return null;
    }

    public function byUid(string $uid): ?Menu
    {
        foreach ($this->menus as $menu) {
            if ($menu->uid === $uid) {
                return $menu;
            }
        }

        return null;
    }
}
