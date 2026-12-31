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
            return $tree->getActiveChildren()->select([CmsTree::tableName().'.id'])->column();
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
}
