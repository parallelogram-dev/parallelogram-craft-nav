<?php

declare(strict_types=1);

namespace parallelogram\nav\tree;

use parallelogram\nav\menus\NodeKind;
use parallelogram\nav\support\Read;

use function str_starts_with;
use function trim;

/**
 * A node's link, in the value format of Craft's own Link field: a link type
 * (`entry`, `category`, `asset`, `url`, `email`, `tel` and so on), its value
 * (`{entry:12@1:url}`, `https://…`, `mailto:…`, `tel:…`) and the Link
 * field's attributes.
 *
 * @api
 */
final readonly class Link
{
    /**
     * The Link field attributes a node can carry. `urlSuffix` holds a query
     * string and an anchor together, as Craft's Link field stores them
     * (`?tab=residential#team`); `download` is `1` to download the file as
     * it is named, or the name to save it as; `hreflang` names the linked
     * page's language.
     */
    public const array ATTRIBUTES = [
        'urlSuffix',
        'target',
        'title',
        'class',
        'id',
        'rel',
        'ariaLabel',
        'download',
        'hreflang',
    ];

    /**
     * @param array<string, string> $attributes Values for {@see ATTRIBUTES}, without empty ones.
     */
    public function __construct(
        public string $type,
        public string $value,
        public array $attributes = [],
    ) {}

    /**
     * A link from its stored form, or null without a type and value.
     */
    public static function fromArray(mixed $data): ?self
    {
        $source = Read::array($data);
        $type   = trim(Read::string($source['type'] ?? null));
        $value  = trim(Read::string($source['value'] ?? null));

        if ('' === $type || '' === $value) {
            return null;
        }

        $attributes = [];

        foreach (self::ATTRIBUTES as $name) {
            $text = trim(Read::scalar($source[$name] ?? null));

            if ('' !== $text) {
                $attributes[$name] = $text;
            }
        }

        return new self($type, $value, $attributes);
    }

    private static function isUrl(string $value): bool
    {
        foreach (['https://', 'http://', '/', '#', '?'] as $start) {
            if (str_starts_with($value, $start)) {
                return true;
            }
        }

        return false;
    }

    public function attribute(string $name): string
    {
        return $this->attributes[$name] ?? '';
    }

    public function element(): ?ElementRef
    {
        return ElementRef::fromValue($this->value);
    }

    /**
     * Whether the value suits the node kind it's on: a reference tag for an
     * element link, `mailto:` for email, `tel:` for a phone number and an
     * absolute, root-relative or fragment URL for a custom one.
     */
    public function fits(NodeKind $kind): bool
    {
        return match ($kind) {
            NodeKind::Element => null !== $this->element(),
            NodeKind::Email   => 'email' === $this->type && str_starts_with($this->value, 'mailto:'),
            NodeKind::Phone   => 'tel' === $this->type && str_starts_with($this->value, 'tel:'),
            default           => 'url' === $this->type && self::isUrl($this->value),
        };
    }

    /**
     * The URL for a link that isn't to an element, with its suffix.
     */
    public function href(): string
    {
        return $this->value . $this->attribute('urlSuffix');
    }

    public function opensNewWindow(): bool
    {
        return '_blank' === $this->attribute('target');
    }

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return ['type' => $this->type, 'value' => $this->value, ...$this->attributes];
    }
}
