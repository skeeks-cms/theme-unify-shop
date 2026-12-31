<?php
/**
 * @link https://cms.skeeks.com/
 * @copyright Copyright (c) 2010 SkeekS
 * @license https://cms.skeeks.com/license/
 */

namespace skeeks\cms\themes\unifyshop\helpers;

use skeeks\cms\shop\helpers\ListCards;
use skeeks\cms\shop\models\ShopCollection;
use yii\caching\TagDependency;
use yii\data\ArrayDataProvider;
use yii\db\Query;

/**
 * "Popular collections" and "New collections" of the home page with an own card. The theme keeps the ready HTML of these lists for eight hours, and an
 * own card may not lie there. So only the choice of the collections is kept, for the same time and with the same tag; the cards are made on each view.
 */
class HomeCollections
{
    /** @return array<int, array{label: string, dataProvider: ArrayDataProvider, cards: string[]}>|null number in the id of the list => list */
    public static function cards(): ?array
    {
        $cardFile = dirname(__DIR__).'/views/collections/collection-list-item.php';
        if (!ListCards::has(ListCards::COLLECTION, $cardFile)) {
            return null;
        }
        $site = \Yii::$app->skeeks->site;
        $chosen = \Yii::$app->cache->getOrSet(['home-collections-ids-v1', $site->id], [self::class, 'choose'], 8 * 3600, new TagDependency(['tags' => [$site->cacheTag]]));
        $ids = array_unique(array_merge($chosen['show_counter'], $chosen['created_at']));
        $models = $ids ? ShopCollection::find()->andWhere(['id' => $ids])->indexBy('id')->all() : [];
        $cards = ListCards::of(ListCards::COLLECTION, array_values($models), $cardFile);
        if ($cards === null) {
            return null;
        }
        $result = [];
        foreach ([2 => ['show_counter', 'Популярные коллекции'], 1 => ['created_at', 'Новые коллекции']] as $number => [$order, $label]) {
            $list = [];
            foreach ($chosen[$order] as $id) {
                if (isset($models[$id])) { // it may have been deleted since the choice was kept
                    $list[] = $models[$id];
                }
            }
            $result[$number] = ['label' => $label, 'cards' => $cards, 'dataProvider' => new ArrayDataProvider(['allModels' => $list, 'pagination' => false])];
        }

        return $result;
    }

    /** The same collections as in views/modules/cms/tree/home.php: with a photo and with products. @return array<string, int[]> */
    public static function choose(): array
    {
        $result = [];
        foreach (['show_counter', 'created_at'] as $order) {
            $result[$order] = array_map('intval', (new Query())->select('c.id')->from(['c' => ShopCollection::tableName()])->andWhere(['is not', 'c.cms_image_id', null])
                ->andWhere(['exists', (new Query())->select('l.shop_collection_id')->from(['l' => '{{%shop_product2collection}}'])->andWhere('l.shop_collection_id = c.id')])
                ->orderBy(['c.'.$order => SORT_DESC])->addOrderBy(['c.id' => SORT_DESC])->limit(4)->column(\Yii::$app->db));
        }

        return $result;
    }
}
