<?php

declare(strict_types=1);

namespace parallelogram\nav\migrations;

use Craft;
use craft\db\Migration;
use Override;
use parallelogram\nav\craft\DbTrees;
use parallelogram\nav\craft\MenuConfig;

/**
 * Creates the trees table. Uninstalling drops it and removes the menu
 * definitions from project config.
 *
 * @internal
 */
final class Install extends Migration
{
    #[Override]
    public function safeDown(): bool
    {
        $this->dropTableIfExists(DbTrees::TABLE);
        Craft::$app->getProjectConfig()->remove(MenuConfig::ROOT, message: 'Uninstall Parallelogram Nav');

        return true;
    }

    #[Override]
    public function safeUp(): bool
    {
        if ($this->db->tableExists(DbTrees::TABLE)) {
            return true;
        }

        $this->createTable(DbTrees::TABLE, [
            'id'          => $this->primaryKey(),
            'menuUid'     => $this->uid()->notNull(),
            'siteId'      => $this->integer()->notNull()->defaultValue(0),
            'tree'        => $this->mediumText()->notNull(),
            'dateCreated' => $this->dateTime()->notNull(),
            'dateUpdated' => $this->dateTime()->notNull(),
            'uid'         => $this->uid(),
        ]);
        $this->createIndex(null, DbTrees::TABLE, ['menuUid', 'siteId'], unique: true);

        return true;
    }
}
