<?php

declare(strict_types=1);

namespace parallelogram\nav\tree;

use function preg_match;

/**
 * The element a link points to, read from a Link field reference tag such
 * as `{entry:12@1:url}`. The site in the tag is ignored: links resolve in
 * whichever site the menu is shown in.
 *
 * @api
 */
final readonly class ElementRef
{
    public function __construct(
        public string $refHandle,
        public int $id,
    ) {}

    public static function fromValue(string $value): ?self
    {
        $match = [];

        if (1 !== preg_match('/^\{([a-zA-Z]\w*):(\d+)(?:@\d+)?:url\}$/', $value, $match)) {
            return null;
        }

        return new self($match[1] ?? '', (int) ($match[2] ?? 0));
    }

    /**
     * `{refHandle}:{id}`, for keying loaded elements.
     */
    public function key(): string
    {
        return "{$this->refHandle}:{$this->id}";
    }

    /**
     * The Link field value that points to this element.
     */
    public function value(): string
    {
        return "{{$this->refHandle}:{$this->id}:url}";
    }
}
