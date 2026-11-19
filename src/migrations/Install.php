<?php

declare(strict_types=1);

namespace parallelogram\nav\migrations;

use Craft;
use craft\db\Migration;
use craft\db\Table;
use Override;
use parallelogram\nav\craft\DbTrees;
use parallelogram\nav\craft\DbVersions;
use parallelogram\nav\craft\MenuConfig;

/**
 * Creates the trees and versions tables, each only if it's missing.
 * Uninstalling drops them and removes the menu definitions from project
 * config.
 *
 * @internal
 */
final class Install extends Migration
{
    #[Override]
    public function safeDown(): bool
    {
        $this->dropTableIfExists(DbVersions::TABLE);
        $this->dropTableIfExists(DbTrees::TABLE);
        Craft::$app->getProjectConfig()->remove(MenuConfig::ROOT, message: 'Uninstall Parallelogram Nav');

        return true;
    }

    #[Override]
    public function safeUp(): bool
    {
        if (! $this->db->tableExists(DbTrees::TABLE)) {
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
        }

        if (! $this->db->tableExists(DbVersions::TABLE)) {
            $this->createTable(DbVersions::TABLE, [
                'id'          => $this->primaryKey(),
                'menuUid'     => $this->uid()->notNull(),
                'siteId'      => $this->integer()->notNull()->defaultValue(0),
                'tree'        => $this->mediumText()->notNull(),
                'userId'      => $this->integer(),
                'dateCreated' => $this->dateTime()->notNull(),
                'dateUpdated' => $this->dateTime()->notNull(),
                'uid'         => $this->uid(),
            ]);
            $this->createIndex(null, DbVersions::TABLE, ['menuUid', 'siteId']);
            $this->addForeignKey(
                null,
                DbVersions::TABLE,
                columns: 'userId',
                refTable: Table::USERS,
                refColumns: 'id',
                delete: 'SET NULL',
            );
        }

        return true;
    }
}
