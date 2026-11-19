<?php

declare(strict_types=1);

namespace parallelogram\nav\craft;

use craft\db\Query;
use craft\helpers\Db;
use JsonException;
use Override;
use parallelogram\nav\support\Read;
use parallelogram\nav\tree\Tree;
use parallelogram\nav\tree\TreeStoreInterface;
use yii\db\Exception;

/**
 * Keeps menu trees as JSON in the `pnav_trees` table, one row per menu per
 * site (site 0 for a shared menu).
 *
 * @internal
 */
final readonly class DbTrees implements TreeStoreInterface
{
    public const string TABLE = '{{%pnav_trees}}';

    /**
     * Forgets the menu's trees and their saved versions.
     *
     * @throws Exception When the rows can't be deleted.
     */
    #[Override]
    public function forget(string $menuUid): void
    {
        Db::delete(self::TABLE, ['menuUid' => $menuUid]);
        Db::delete(DbVersions::TABLE, ['menuUid' => $menuUid]);
    }

    #[Override]
    public function get(string $menuUid, int $siteId): ?Tree
    {
        $json = (new Query())->select('tree')
            ->from(self::TABLE)
            ->where(['menuUid' => $menuUid, 'siteId' => $siteId])
            ->scalar();

        return false === $json ? null : Tree::fromJson(Read::scalar($json));
    }

    /**
     * @throws Exception When the row can't be written.
     * @throws JsonException Never: trees hold only strings, numbers and nulls.
     */
    #[Override]
    public function save(string $menuUid, int $siteId, Tree $tree): void
    {
        $json = $tree->toJson();

        Db::upsert(self::TABLE, ['menuUid' => $menuUid, 'siteId' => $siteId, 'tree' => $json], ['tree' => $json]);
    }
}
