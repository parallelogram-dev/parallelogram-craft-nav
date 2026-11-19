<?php

declare(strict_types=1);

namespace parallelogram\nav\test\Trait;

use Craft;
use craft\elements\Entry;
use craft\models\Structure;
use parallelogram\nav\craft\MenuConfig;
use parallelogram\nav\Plugin;
use Throwable;
use yii\base\ErrorException;
use yii\base\Exception;
use yii\db\Transaction;

use function implode;

/**
 * For tests that run inside the booted sandbox site: each test runs in a
 * database transaction that's rolled back, gets the plugin's original
 * settings back, and leaves no menus in project config and nothing in the
 * data cache.
 *
 * Call {@see setUpCraft()} from setUp() and {@see tearDownCraft()} from tearDown().
 *
 * @internal
 */
trait UsesCraftAppTrait
{
    private ?Transaction $craftTransaction = null;

    /**
     * @var array<array-key, mixed>
     */
    private array $originalSettings = [];

    /**
     * Saves an entry in the sandbox's Pages section.
     *
     * @throws Exception When the entry can't be saved.
     * @throws Throwable
     */
    protected function makePage(string $title = 'Church House', bool $enabled = true): Entry
    {
        $section = Craft::$app->getEntries()->getSectionByHandle('pages') ?? throw new Exception(
            'The sandbox has no Pages section.',
        );
        $entry = new Entry();

        $entry->sectionId = $section->id;
        $entry->typeId    = (int) ($section->getEntryTypes()[0]->id ?? 0);
        $entry->title     = $title;
        $entry->enabled   = $enabled;

        if (! Craft::$app->getElements()->saveElement($entry)) {
            throw new Exception('The test entry could not be saved: ' . implode(' ', $entry->getFirstErrors()));
        }

        return $entry;
    }

    /**
     * Puts Pages entries in a new structure: each one under the entry before
     * it in the list it's in, so `[a, [b, [c]], d]` makes b a child of a and
     * c a child of b.
     *
     * @param list<Entry> $roots The entries at the top level.
     * @param array<int, list<Entry>> $children Child entries keyed by their parent's ID.
     *
     * @throws Exception When the structure can't be saved.
     * @throws Throwable
     */
    protected function makeStructure(array $roots, array $children = []): int
    {
        $structure = new Structure();

        if (! Craft::$app->getStructures()->saveStructure($structure)) {
            throw new Exception('The test structure could not be saved.');
        }

        $structureId = (int) $structure->id;

        foreach ($roots as $root) {
            Craft::$app->getStructures()->appendToRoot($structureId, $root);
            $this->appendChildren($structureId, $root, $children);
        }

        return $structureId;
    }

    /**
     * @throws Exception When the plugin isn't installed in the test site.
     */
    protected function plugin(): Plugin
    {
        return Plugin::getInstance() ?? throw new Exception('Parallelogram Nav is not installed in the test site.');
    }

    /**
     * @throws Exception
     */
    protected function setUpCraft(): void
    {
        $this->craftTransaction = Craft::$app->getDb()->beginTransaction();
        $this->originalSettings = $this->plugin()->getSettings()->toArray();
    }

    /**
     * @throws ErrorException|Exception|Throwable
     */
    protected function tearDownCraft(): void
    {
        Craft::$app->getProjectConfig()->remove(MenuConfig::ROOT);
        $this->craftTransaction?->rollBack();
        $this->plugin()->setSettings($this->originalSettings);
        Craft::$app->getCache()?->flush();
    }

    /**
     * @param array<int, list<Entry>> $children
     *
     * @throws Exception
     * @throws Throwable
     */
    private function appendChildren(int $structureId, Entry $parent, array $children): void
    {
        foreach ($children[(int) $parent->id] ?? [] as $child) {
            Craft::$app->getStructures()->append($structureId, $child, $parent);
            $this->appendChildren($structureId, $child, $children);
        }
    }
}
