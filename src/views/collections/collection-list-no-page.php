<?php
/**
 * @author Semenov Alexander <semenov@skeeks.com>
 * @link http://skeeks.com/
 * @copyright 2010 SkeekS (СкикС)
 * @date 25.05.2015
 */
/* @var $this   yii\web\View */
/* @var $dataProvider \yii\data\BaseDataProvider */
/* @var $cards string[]|null номер коллекции => HTML своей карточки. Выбирает её тот, кто выводит список: он может лежать в кеше, а своя карточка — нет */
$cards = $cards ?? null;
if ($cards === null) {
    // Загружаем связи карточек одним набором запросов для текущей страницы.
    $dataProvider->query->with(['image', 'images', 'shopCollectionStickers', 'brand.country']);
}
if (!@$itemClasses) {
    $itemClasses = 'col-sm-6 col-lg-4';
}
$this->render('@app/views/collections/_collection-list-css');
?>
<div class="sx-products-slider-wrapper">
        <? if ($label) : ?>
            <div class="sx-products-slider--title">
                <div class="h2"><?= $label; ?></div>
                <!--<p class="lead">We want to create a range of beautiful, practical and modern outerwear that doesn't cost the earth – but let's you still live life in style.</p>-->
            </div>
        <? endif; ?>
<!--<meta itemprop="offerCount" content="<?php /*echo $total; */?>">-->
<? echo \yii\widgets\ListView::widget([
    'dataProvider' => $dataProvider,
    'itemView'     => $cards === null ? '@app/views/collections/collection-list-item' : function ($model) use ($cards) { return $cards[$model->id]; },
    'emptyText'    => '',
    'options'      => [
        'class' => '',
        'tag'   => false,
    ],
    /*'itemOptions'  => [
        'tag'   => 'div',
        'class' => $itemClasses . ' item sx-collection-list-item-wrapper',
    ],*/
    'itemOptions'  => \yii\helpers\ArrayHelper::merge([
        'tag'   => 'div',
        'class' => \Yii::$app->view->theme->prooductListItemCssClasses . ' item sx-collection-list-item-wrapper'.($cards === null ? '' : ' '.\skeeks\cms\themes\unifyshop\helpers\OwnCards::CSS_CLASS),
    ], (array)@$itemOptions),
    'pager'        => [
        'container' => '.sx-product-list',
        'item'      => '.sx-product-card-wrapper',
        'class'     => \skeeks\cms\themes\unify\widgets\ScrollAndSpPager::class,
    ],
    //'summary'      => "Всего коллекций: {totalCount}",
    'summary'      => false,
    //"\n{items}<div class=\"box-paging\">{pager}</div>{summary}<div class='sx-js-pagination'></div>",
    'layout'       => '<div class="row"><div class="col-md-12 sx-product-list-summary">{summary}</div></div>
    <div class="no-gutters row list-view sx-collection-list">{items}</div>
    ',
])
?>
</div>
