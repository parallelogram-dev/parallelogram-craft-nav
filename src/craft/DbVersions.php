<?php

declare(strict_types=1);

namespace parallelogram\nav\craft;

use craft\db\Query;
use craft\helpers\Db;
use DateTimeImmutable;
use DateTimeZone;
use Exception as PhpException;
use JsonException;
use Override;
use parallelogram\nav\history\Saved;
use parallelogram\nav\history\Version;
use parallelogram\nav\history\VersionStoreInterface;
use parallelogram\nav\support\Read;
use parallelogram\nav\tree\Tree;
use yii\db\Exception;

use function array_keys;

use const SORT_DESC;

/**
 * Keeps saved versions of menu trees in the `pnav_versions` table, the
 * newest {@see VersionStoreInterface::KEEP} per menu and site. Rows are
 * ordered by ID, which follows the order they were saved in, and dates are
 * stored in UTC as Craft stores its own.
 *
 * @internal
 */
final readonly class DbVersions implements VersionStoreInterface
{
    public const string TABLE = '{{%pnav_versions}}';

    private static function query(): Query
    {
        return (new Query())->select(['id', 'menuUid', 'siteId', 'tree', 'userId', 'dateCreated'])
            ->from(self::TABLE);
    }

    /**
     * @param array<array-key, mixed> $row
     *
     * @throws PhpException When the stored date can't be read.
     */
    private static function version(array $row): Version
    {
        return new Version(
            Read::int($row['id'] ?? null) ?? 0,
            Read::string($row['menuUid'] ?? null),
            Read::int($row['siteId'] ?? null) ?? 0,
            Tree::fromJson(Read::scalar($row['tree'] ?? null)),
            new Saved(
                Read::int($row['userId'] ?? null),
                new DateTimeImmutable(Read::string($row['dateCreated'] ?? null), new DateTimeZone('UTC')),
            ),
        );
    }

    /**
     * @throws PhpException When a stored date can't be read.
     */
    #[Override]
    public function all(string $menuUid, int $siteId): array
    {
        $rows = self::query()
            ->where(['menuUid' => $menuUid, 'siteId' => $siteId])
            ->orderBy(['id' => SORT_DESC])
            ->limit(self::KEEP)
            ->all();

        $versions = [];

        foreach (array_keys($rows) as $key) {
            $versions[] = self::version(Read::array($rows[$key] ?? null));
        }

        return $versions;
    }

    /**
     * @throws PhpException When the stored date can't be read.
     */
    #[Override]
    public function get(int $id): ?Version
    {
        $row = Read::array(self::query()->where(['id' => $id])->one());

        return [] === $row ? null : self::version($row);
    }

    /**
     * @throws Exception When the row can't be written or old ones deleted.
     * @throws JsonException Never: trees hold only strings, numbers and nulls.
     */
    #[Override]
    public function record(string $menuUid, int $siteId, Tree $tree, ?int $userId): void
    {
        Db::insert(self::TABLE, [
            'menuUid' => $menuUid,
            'siteId'  => $siteId,
            'tree'    => $tree->toJson(),
            'userId'  => $userId,
        ]);

        $old = (new Query())->select('id')
            ->from(self::TABLE)
            ->where(['menuUid' => $menuUid, 'siteId' => $siteId])
            ->orderBy(['id' => SORT_DESC])
            ->offset(self::KEEP)
            ->column();

        if ([] !== $old) {
            Db::delete(self::TABLE, ['id' => $old]);
        }
    }
}
