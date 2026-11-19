<?php

declare(strict_types=1);

namespace parallelogram\nav\console\controllers;

use craft\console\Controller;
use JsonException;
use Override;
use parallelogram\nav\craft\Services;
use parallelogram\nav\tree\InvalidTreeException;
use yii\console\ExitCode;

use function dirname;
use function file_get_contents;
use function file_put_contents;
use function implode;
use function is_file;
use function is_writable;

/**
 * Moves menu trees between environments as JSON:
 *
 *     php craft p-nav/trees/export trees.json
 *     php craft p-nav/trees/import trees.json
 *
 * @internal
 */
final class TreesController extends Controller
{
    /**
     * Export only this menu's trees.
     */
    public ?string $menu = null;

    /**
     * Writes every menu's trees to a file, or to the screen without one.
     *
     * @throws InvalidTreeException When a stored tree can't be read.
     * @throws JsonException
     */
    public function actionExport(?string $file = null): int
    {
        $json = Services::porter()->export($this->menu);

        if (null === $file) {
            $this->stdout($json);

            return ExitCode::OK;
        }

        if (! is_writable(dirname($file))) {
            $this->stderr("Couldn't write {$file}.\n");

            return ExitCode::CANTCREAT;
        }

        file_put_contents($file, $json);
        $this->stdout("Exported menu trees to {$file}.\n");

        return ExitCode::OK;
    }

    /**
     * Saves the trees in an export file, matching menus and sites by handle.
     *
     * @throws JsonException Never: trees hold only strings, numbers and nulls.
     */
    public function actionImport(string $file): int
    {
        $json = is_file($file) ? file_get_contents($file) : false;

        if (false === $json) {
            $this->stderr("Couldn't read {$file}.\n");

            return ExitCode::NOINPUT;
        }

        try {
            $report = Services::porter()->import($json);
        } catch (InvalidTreeException $exception) {
            $this->stderr("{$exception->getMessage()}\n");

            return ExitCode::DATAERR;
        }

        $this->stdout(implode("\n", $report) . "\n");

        return ExitCode::OK;
    }

    /**
     * @return list<string>
     */
    #[Override]
    public function options($actionID): array
    {
        return [...parent::options($actionID), ...('export' === $actionID ? ['menu'] : [])];
    }
}
