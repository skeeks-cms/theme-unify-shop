<?php
/**
 * The products of a collection in one piece: filter, order, list, loading of the next pages. The standard page and an own page made of a template of the site show the
 * same file.
 *
 * @var $this yii\web\View
 * @var $page \skeeks\cms\themes\unifyshop\helpers\CollectionPage
 */
$model = $page->model;
?>
    <?php
    \skeeks\cms\themes\unify\widgets\filters\assets\FiltersWidgetAsset::register($this);
    $pjax = \skeeks\cms\widgets\PjaxLazyLoad::begin($page->pjax());

    //До догрузки фильтров покупатель видит тот же набор, что и после неё
    $dataProvider = new \yii\data\ActiveDataProvider([
        'query' => $pjax->isPjax ? $page->query : $page->shownQuery,
    ]);
    $page->dataProvider = $dataProvider;

    ?>
    <?php if ($pjax->isPjax) :
        ?>
        <div class="products-section" id="products-section">
            <div class="sx-container container">
                <?


                $filtersWidget = new \skeeks\cms\themes\unifyshop\filters\StandartShopFiltersWidget([
                    'activeFormConfig' => [
                        'action'  => $model->url,
                        'options' => [
                            'data' => [
                                'pjax' => 1,
                            ],
                        ],
                    ],
                ]);


                $baseQuery = clone $dataProvider->query;
                //Товары без цены, если магазин их не показывает
                \Yii::$app->shop->filterByPriceContentElementQuery($dataProvider->query);

                $eavFiltersHandler = null;
                $shopDataFiltersHandler = null;
                /*$shopDataFiltersHandler = new \skeeks\cms\shop\queryFilter\ShopDataFiltersHandler([
                    'baseQuery' => $baseQuery,
                ]);*/

                $eavFiltersHandler = new \skeeks\cms\shop\queryFilter\ShopEavQueryFilterHandler([
                    'baseQuery' => $baseQuery,
                ]);

                $eavFiltersHandler->openedPropertyIds = \Yii::$app->skeeks->site->shopSite->open_filter_property_ids;
                $eavFiltersHandler->viewFile = '@app/views/filters/eav-filters';
                $rpQuery = $eavFiltersHandler->getRPQuery();

                if ($show_filter_property_ids = \Yii::$app->skeeks->site->shopSite->show_filter_property_ids) {
                    $rpQuery->andWhere([\skeeks\cms\models\CmsContentProperty::tableName().'.id' => $show_filter_property_ids]);
                }
                /*$treeIds = [$model->id];
                $rpQuery->andWhere([
                    'or',
                    ['map.cms_tree_id' => $treeIds],
                    ['map.cms_tree_id' => null],
                ]);*/
                //print_r($rpQuery->createCommand()->rawSql);die;
                $eavFiltersHandler->initRPByQuery($rpQuery);
                $priceFiltersHandler = new \skeeks\cms\shop\queryFilter\PriceFiltersHandler([
                    'baseQuery' => $baseQuery,
                    'viewFile'  => '@app/views/filters/price-filter',
                ]);

                /*$filtersWidget
                    ->registerHandler($priceFiltersHandler, "price");*/

                /*$filtersWidget
                    ->registerHandler($shopDataFiltersHandler, 'data');*/

                $filtersWidget
                    ->registerHandler($eavFiltersHandler, 'eav');

                $filtersWidget->getEavHandler()->viewFile = \Yii::$app->mobileDetect->isMobile ? '@app/views/filters/eav-filters' : '@app/views/filters/eav-filters-inline';

                \yii\helpers\ArrayHelper::remove($_GET, "code");
                $filtersWidget->loadFromRequest();

                $filtersWidget->applyToQuery($dataProvider->query);

                \Yii::$app->shop->filterByTypeContentElementQuery($dataProvider->query);

                $dataProvider->query->addSelect([
                    \skeeks\cms\shop\models\ShopCmsContentElement::tableName() . ".*"
                ])

                ?>
                <?php
                if (!\Yii::$app->mobileDetect->isMobile) {
                    $filtersWidget->getSortHandler()->viewFile = '@app/views/filters/sort-filter-inline';
                    $filtersWidget->getAvailabilityHandler()->viewFile = '@app/views/filters/availability-filter-inline';
                }

                echo $filtersWidget->run();
                ?>


                <?php echo $this->render("@app/views/products/product-list", [
                    'dataProvider' => $dataProvider,
                ]); ?>
            </div>
        </div>

    <?php else : ?>
        <div class="products-section" id="products-section">
            <div class="sx-container container">

                <!--Загрузка фильтров...-->

                <?php echo $this->render("@app/views/products/product-list", [
                    'dataProvider' => $dataProvider,
                ]); ?>
            </div>
        </div>

    <?php endif; ?>
    <? $pjax::end(); ?>
