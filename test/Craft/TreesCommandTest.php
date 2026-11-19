<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Craft;

use parallelogram\nav\console\controllers\TreesController;
use parallelogram\nav\test\Trait\RunsCraftCommandsTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

use function file_get_contents;
use function file_put_contents;
use function sys_get_temp_dir;
use function tempnam;
use function unlink;

/**
 * `p-nav/trees/*` run as `php craft` would, against the Nav test install,
 * which has no menus. They run in their own processes, so their lines
 * aren't counted towards coverage.
 *
 * @internal
 */
#[CoversClass(TreesController::class)]
#[Group('integration')]
#[Group('craft')]
#[Group('slow')]
final class TreesCommandTest extends TestCase
{
    use RunsCraftCommandsTrait;

    /**
     * @throws Throwable
     */
    #[Test]
    public function exportsToTheScreenOrAFile(): void
    {
        $file = (string) tempnam(sys_get_temp_dir(), prefix: 'p-nav-');

        try {
            $screen  = self::execute('p-nav/trees/export --menu=main');
            $written = self::execute("p-nav/trees/export {$file}");
            $saved   = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        static::assertSame(
            [
                [0, "{\n    \"version\": 1,\n    \"menus\": {}\n}\n"],
                [0, "Exported menu trees to {$file}.\n"],
                "{\n    \"version\": 1,\n    \"menus\": {}\n}\n",
            ],
            [[$screen[0], $screen[1]], [$written[0], $written[1]], $saved],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function importsAndReportsWhatItSkipped(): void
    {
        $file = (string) tempnam(sys_get_temp_dir(), prefix: 'p-nav-');
        $bad  = (string) tempnam(sys_get_temp_dir(), prefix: 'p-nav-');
        file_put_contents($file, data: '{"version": 1, "menus": {"main": {"*": []}}}');
        file_put_contents($bad, data: '{');

        try {
            $imported = self::execute("p-nav/trees/import {$file}");
            $refused  = self::execute("p-nav/trees/import {$bad}");
        } finally {
            unlink($file);
            unlink($bad);
        }

        static::assertSame(
            [
                [0,  "Skipped “main”: there's no such menu here.\n"],
                [65, "The file isn’t valid JSON.\n"],
            ],
            [[$imported[0], $imported[1]], [$refused[0], $refused[2]]],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function reportsFilesItCantUse(): void
    {
        $unreadable = self::execute('p-nav/trees/import /nonexistent/trees.json');
        $unwritable = self::execute('p-nav/trees/export /nonexistent/folder/trees.json');

        static::assertSame(
            [
                [66, "Couldn't read /nonexistent/trees.json.\n"],
                [73, "Couldn't write /nonexistent/folder/trees.json.\n"],
            ],
            [[$unreadable[0], $unreadable[2]], [$unwritable[0], $unwritable[2]]],
        );
    }
}
