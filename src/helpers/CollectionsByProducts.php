<?php
/**
 * @link https://cms.skeeks.com/
 * @copyright Copyright (c) 2010 SkeekS
 * @license https://cms.skeeks.com/license/
 * @author Semenov Alexander <semenov@skeeks.com>
 */

namespace skeeks\cms\themes\unifyshop\helpers;

use skeeks\cms\models\CmsContentElement;
use skeeks\cms\shop\models\ShopCollection;
use yii\db\ActiveQuery;
use yii\db\Query;

/**
 * Коллекции товаров каталога, бренда или сохранённого фильтра для режима «Коллекции».
 *
 * Сначала одним запросом выбираются id коллекций подходящих товаров, затем сами
 * коллекции по списку id. Прежний вариант соединял shop_collection с производной
 * таблицей товаров (INNER JOIN (...) main): MariaDB выполняла её как LATERAL DERIVED
 * для каждой из всех коллекций сайта, и подсчёт со списком занимали 0,4–0,9 с.
 */
class CollectionsByProducts
{
    /**
     * @param ActiveQuery $productsQuery запрос товаров каталога (с примененными фильтрами); не изменяется
     * @return ActiveQuery запрос коллекций, отсортированный по популярности
     */
    public static function query(ActiveQuery $productsQuery)
    {
        $idsQuery = clone $productsQuery;
        $idsQuery->with = [];

        $idsQuery->select(['collection_id' => "collections.id"]);
        $idsQuery->innerJoinWith("shopProduct.collections as collections", false);
        $idsQuery->groupBy(['collections.id']);
        $idsQuery->orderBy([]);
        $idsQuery->limit(-1)->offset(-1);

        if (is_array($productsQuery->select) && isset($productsQuery->select['realPrice'])) {
            //Фильтр цены — HAVING по realPrice: цену проверяем у каждого товара, а не у одного случайного из коллекции
            $idsQuery->addSelect([
                'product_id' => CmsContentElement::tableName().".id",
                'realPrice'  => $productsQuery->select['realPrice'],
            ]);
            $idsQuery->groupBy(['collections.id', CmsContentElement::tableName().".id"]);
            $idsQuery = (new Query())->select(['collection_id'])->distinct()->from(['products' => $idsQuery]);
        }

        $ids = $idsQuery->column();

        return ShopCollection::find()
            ->andWhere([ShopCollection::tableName().".id" => $ids])
            //id — для устойчивого порядка коллекций с одинаковым счётчиком между страницами
            ->orderBy([
                ShopCollection::tableName().".show_counter" => SORT_DESC,
                ShopCollection::tableName().".id"           => SORT_DESC,
            ]);
    }
}
