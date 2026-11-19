<?php

declare(strict_types=1);

namespace parallelogram\nav\menus;

use parallelogram\nav\support\Read;

use function preg_match;
use function trim;

/**
 * A menu's definition, kept in project config so it deploys with the code:
 * its handle, name and {@see MenuRules}.
 *
 * @api
 */
final readonly class Menu
{
    public function __construct(
        public string $uid,
        public string $handle,
        public string $name,
        public MenuRules $rules,
    ) {}

    /**
     * A definition from its project config, or null when it has no handle.
     * A definition without kinds allows them all.
     */
    public static function fromConfig(string $uid, mixed $config): ?self
    {
        $data   = Read::array($config);
        $handle = trim(Read::string($data['handle'] ?? null));

        if ('' === $handle) {
            return null;
        }

        $rules = MenuRules::from($data['kinds'] ?? null, $data['siteMode'] ?? null, $data['maxDepth'] ?? null);

        return new self(
            $uid,
            $handle,
            Read::string($data['name'] ?? null, $handle),
            [] === $rules->kinds ? new MenuRules(MenuRules::allKinds(), $rules->siteMode, $rules->maxDepth) : $rules,
        );
    }

    /**
     * What's wrong with the definition, for the CP form.
     *
     * @return array<string, string> Messages keyed by form field.
     */
    public function errors(): array
    {
        $errors = [];

        if (1 !== preg_match('/^[a-zA-Z][a-zA-Z0-9_]*$/', $this->handle)) {
            $errors['handle'] = 'Use letters, numbers and underscores, starting with a letter.';
        }

        if ('' === trim($this->name)) {
            $errors['name'] = 'Give the menu a name.';
        }

        if ([] === $this->rules->kinds) {
            $errors['kinds'] = 'Allow at least one kind of node.';
        }

        return $errors;
    }

    /**
     * @return array{handle: string, name: string, kinds: list<string>, siteMode: string, maxDepth: int|null}
     */
    public function toConfig(): array
    {
        return ['handle' => $this->handle, 'name' => $this->name, ...$this->rules->toConfig()];
    }
}
