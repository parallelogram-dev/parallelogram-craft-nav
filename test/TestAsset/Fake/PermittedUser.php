<?php

declare(strict_types=1);

namespace parallelogram\nav\test\TestAsset\Fake;

use craft\elements\User;
use Override;

use function in_array;
use function strtolower;

/**
 * A signed-in user who isn't an admin and holds only the permissions given,
 * plus `accessCp` so control panel actions let them in. Craft's edition
 * must be one that checks permissions (not Solo).
 *
 * @internal
 */
final class PermittedUser extends User
{
    /**
     * @var list<string>
     */
    public array $permitted = [];

    /**
     * @param list<string> $permissions
     */
    public static function with(array $permissions = []): self
    {
        $user            = new self(['admin' => false]);
        $user->permitted = ['accesscp', ...$permissions];

        return $user;
    }

    #[Override]
    public function can(string $permission): bool
    {
        return in_array(strtolower($permission), $this->permitted, strict: true);
    }
}
