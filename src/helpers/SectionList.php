<?php
/**
 * @link https://cms.skeeks.com/
 * @copyright Copyright (c) 2010 SkeekS
 * @license https://cms.skeeks.com/license/
 */

namespace skeeks\cms\themes\unifyshop\helpers;

use skeeks\cms\models\CmsTree;
use yii\caching\TagDependency;

/**
 * Subsections of the opened section for own cards (ListCards). The theme keeps the ready HTML of these pages until a section is changed, so the choice
 * of the subsections is kept in the same way: the records have only their number, everything else the source of the cards reads itself.
 */
class SectionList
{
    /** @return CmsTree[] */
    public static function current(): array
    {
        $tree = \Yii::$app->cms->currentTree;
        $ids = \Yii::$app->cache->getOrSet(['own-sections-v1', $tree->id], function () use ($tree) {
            return self::query($tree)->select([CmsTree::tableName().'.id'])->column();
        }, 0, new TagDependency([
            'tags' => [
                (new CmsTree())->getTableCacheTagCmsSite(),
                \Yii::$app->cms->cmsSite->getTableCacheTag(),
            ],
        ]));

        return array_map(function ($id) {
            $record = new CmsTree();
            CmsTree::populateRecord($record, ['id' => (int)$id]);

            return $record;
        }, $ids);
    }

    /**
     * Active subsections for the standard tiles. The result also becomes the activeChildren relation, so other templates of the page do not read it again.
     *
     * @param CmsTree $tree
     * @return CmsTree[]
     */
    public static function children($tree): array
    {
        if (!$tree->isRelationPopulated('activeChildren')) {
            $tree->populateRelation('activeChildren', self::query($tree)->all());
        }

        return $tree->activeChildren;
    }

    /** The number of the record is the last key: subsections with an equal priority keep their places. */
    private static function query($tree)
    {
        return $tree->getActiveChildren()->addOrderBy([CmsTree::tableName().'.id' => SORT_ASC]);
    }
}
