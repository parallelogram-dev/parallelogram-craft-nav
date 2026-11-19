<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Craft;

use Craft;
use parallelogram\nav\craft\DbTrees;
use parallelogram\nav\craft\MenuConfig;
use parallelogram\nav\migrations\Install;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * Drops and recreates the trees table in the test install, leaving it as it
 * was.
 *
 * @internal
 */
#[CoversClass(Install::class)]
#[Group('integration')]
#[Group('craft')]
final class InstallTest extends TestCase
{
    /**
     * @throws Throwable
     */
    #[Test]
    public function createsAndDropsItsTableAndMenus(): void
    {
        $db      = Craft::$app->getDb();
        $install = new Install(['compact' => true]);
        $exists  = static fn(): bool => null !== $db->getTableSchema(DbTrees::TABLE, refresh: true);

        Craft::$app->getProjectConfig()->set(MenuConfig::PATH . '.9b0c1d2e-3f4a-4b5c-8d6e-7f8a9b0c1d2e', [
            'handle' => 'temp',
        ]);
        $install->safeDown();
        $dropped = [$exists(), Craft::$app->getProjectConfig()->get(MenuConfig::ROOT)];
        $install->safeUp();

        static::assertSame([[false, null], true, true], [$dropped, $exists(), $install->safeUp()]);
    }
}
