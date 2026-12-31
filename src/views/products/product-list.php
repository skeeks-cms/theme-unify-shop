<?php
/**
 * @author Semenov Alexander <semenov@skeeks.com>
 * @link http://skeeks.com/
 * @copyright 2010 SkeekS (СкикС)
 * @date 25.05.2015
 */
/* @var $this   yii\web\View */
/* @var $dataProvider \yii\data\ActiveDataProvider */

/*print_r($dataProvider->query->createCommand()->rawSql);die;*/

//TODO:Подумать почему то понормальному не работает!
/*$q = clone $dataProvider->query;
$total = $q->limit(-1)->offset(-1)->orderBy([])->count('*');
$dataProvider->setTotalCount($total);*/
$dataProvider->pagination->defaultPageSize = $this->theme->catalog_per_page;
$dataProvider->query->with(['image', 'images', 'shopProduct']); // цены, единицы, главные товары и предложения загрузит ProductCardData
// Своя карточка из шаблона сайта; null — её нет, и карточку выводит тема.
$cards = \skeeks\cms\shop\helpers\ListCards::of('product', $dataProvider->getModels(), __DIR__.'/product-list-item.php');
$cardData = $cards === null ? \skeeks\cms\shop\helpers\ProductCardData::load($dataProvider->getModels(), \Yii::$app->shop) : null;

if ($cards !== null) {
    \skeeks\cms\themes\unifyshop\helpers\OwnCards::register($this);
}

//Для ItemList в микроразметке раздела (modules/cms/tree/catalog): записываем только выведенные товары и только первый список страницы
if (isset($this->params['sxCatalogLdItems']) && $this->params['sxCatalogLdItems'] === []) {
    foreach ($dataProvider->getModels() as $sxLdElement) {
        $this->params['sxCatalogLdItems'][] = [
            'url'  => $sxLdElement->getAbsoluteUrl(),
            'name' => (string)$sxLdElement->name,
        ];
    }
}
?>
<? echo \yii\widgets\ListView::widget([
    'dataProvider' => $dataProvider,
    'viewParams'   => ['cardData' => $cardData],
    'itemView'     => $cards === null ? '@app/views/products/product-list-item' : function ($model) use ($cards) { return $cards[$model->id]; },
    'emptyText'    => '',
    'options'      => [
        'class' => '',
        'tag'   => 'div',
    ],
    'itemOptions'  => \yii\helpers\ArrayHelper::merge([
        'tag'   => 'div',
        'class' => \Yii::$app->view->theme->prooductListItemCssClasses . ' sx-product-card-wrapper' . ($cards === null ? '' : ' '.\skeeks\cms\themes\unifyshop\helpers\OwnCards::CSS_CLASS),
    ], (array)@$itemOptions),
    'pager'        => \yii\helpers\ArrayHelper::merge([
        'container' => '.sx-product-list',
        'item'      => '.sx-product-card-wrapper',
        'class'     => \skeeks\cms\themes\unify\widgets\ScrollAndSpPager::class,
        'triggerOffset'     => (int) $this->theme->pagination_trigger_offset,
    ], $pagerOptions ?? []),
    //'summary'      => "Всего товаров: {totalCount}",
    'summary'      => false,
    //"\n{items}<div class=\"box-paging\">{pager}</div>{summary}<div class='sx-js-pagination'></div>",
    'layout'       => '<div class="row"><div class="col-md-12 sx-product-list-summary">{summary}</div></div>
    <div class="no-gutters row sx-product-list">{items}</div>
    <div class="row"><div class="col-md-12">{pager}</div></div>',
])
?>
