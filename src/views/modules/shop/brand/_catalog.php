<?php
/**
 * The catalog of a brand in one piece: filter, order, number, collections or products, loading of the next pages, empty answer. The standard page and an own page
 * made of a template of the site show the same file.
 *
 * @var $this yii\web\View
 * @var $page \skeeks\cms\themes\unifyshop\helpers\BrandPage
 */
$model = $page->model;
$dataProvider = $page->dataProvider;
$filtersWidget = $page->filtersWidget;
$appliedValues = $page->appliedValues;
$totalOffers = $page->totalOffers;
$hasCollections = $page->hasCollections;
$viewMode = $page->viewMode;
?>
                    <div class="sx-brand-catalog">
                        <div class="row">
                            <div class="order-md-2 sx-content-col-main">
                                <div class="sx-catalog-h1-wrapper">
                                    <h2 class="sx-breadcrumbs-h1 sx-catalog-h1">
                                        Товары <?= $model->seoName; ?>
                                        <?php if ($appliedValues) : ?>
                                            <span class="sx-applied-filters-text">+ применены фильтры</span>
                                        <?php endif; ?>
                                    </h2>
                                    <div class="sx-catalog-total-offers" style="color: #979797; display: contents; margin-top: auto; margin-left: 12px; font-size: 15px;">
                                        (<?php echo \Yii::t('app', '{n, plural, =0{нет&nbsp;товаров} =1{#&nbsp;товар} one{#&nbsp;товар} few{#&nbsp;товара} many{#&nbsp;товаров} other{#&nbsp;товаров}}', ['n' => $totalOffers]); ?>)
                                    </div>
                                </div>

                                <?php if ($appliedValues) : ?>
                                    <div class="sx-saved-filters-list sx-saved-filters-list--after" style="margin-top: 0;">
                                        <ul class="list-unstyled list-inline" style="margin-bottom: 10px;">
                                            <?php foreach ($appliedValues as $data) : ?>
                                                <?php
                                                $name = \yii\helpers\ArrayHelper::getValue($data, "name");
                                                $value = \yii\helpers\ArrayHelper::getValue($data, "value");
                                                $property_id = '';
                                                if ($property_id = \yii\helpers\ArrayHelper::getValue($data, "property_id")) {
                                                } elseif ($property = \yii\helpers\ArrayHelper::getValue($data, "property")) {
                                                    $property_id = $property->id;
                                                }
                                                ?>
                                                <?php echo $this->render("@app/views/modules/cms/tree/catalogs/_filter", [
                                                    'isActive'    => true,
                                                    'value_id'    => $value,
                                                    'property_id' => $property_id,
                                                    'seoName'     => $model->seoName." ".\skeeks\cms\helpers\StringHelper::lcfirst($name),
                                                    'displayName' => $model->name." ".\skeeks\cms\helpers\StringHelper::lcfirst($name),
                                                ]); ?>
                                            <?php endforeach; ?>
                                            <li class="list-inline-item sx-active" style="margin-bottom: 5px;">
                                                <a href="<?php echo $model->url; ?>" class="btn btn-default">
                                                    <span data-toggle="tooltip" data-html="true" data-original-title="Сбросить примененные фильтры">Очистить все</span>
                                                    <i class="hs-icon hs-icon-close sx-close-btn"></i>
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                <?php endif; ?>

                                <div class="row sx-mobile-filters-block js-sticky-block" id="sx-mobile-filters-block" data-has-sticky-header="true" data-start-point="#sx-mobile-filters-block" data-end-point=".sx-footer">
                                    <div class="col-12 sx-mobile-filters-block--inner">
                                        <div class="btn-group" style="width: 100%;">
                                            <? if (\Yii::$app->view->theme->is_allow_filters) : ?>
                                                <a href="#" class="sx-btn-filter btn sx-btn-white sx-icon-arrow-down--after">Фильтры</a>
                                            <? endif; ?>
                                            <a href="#" class="btn dropdown-toggle sx-btn-white sx-btn-sort-select sx-icon-arrow-down--after" data-toggle="dropdown">
                                                <?php echo $filtersWidget->getSortHandler()->valueAsText; ?>
                                            </a>
                                            <div class="dropdown-menu" aria-labelledby="dropdownMenuButton">
                                                <? foreach ($filtersWidget->getSortHandler()->getSortOptions() as $code => $name) : ?>
                                                    <a class="dropdown-item sx-select-sort sx-filter-action" href="#" data-filter="#s-value" data-filter-value="<?php echo $code; ?>"><?php echo $name; ?></a>
                                                <? endforeach; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row sx-fast-filters">
                                    <div class="col-12">
                                        <span class="sorting sx-filters-form">
                                            <? if ($filtersWidget->getSortHandler()) : ?>
                                                <?php echo $filtersWidget->getSortHandler()->renderVisible(); ?>
                                            <? endif; ?>
                                            <? if ($filtersWidget->getAvailabilityHandler()) : ?>
                                                <?= $filtersWidget->getAvailabilityHandler()->renderVisible(); ?>
                                            <? endif; ?>
                                        </span>
                                        <div class="sx-filters-selected-wrapper" style="display: none;"></div>
                                    </div>
                                </div>

                                <?php if ($hasCollections) : ?>
                                    <div class="btn-group btn-block sx-btn-view-mode" role="group" aria-label="Basic example">
                                        <a href="<?php echo \yii\helpers\Url::current(['sx-catalog-view' => 'collection']); ?>" type="button" class="btn btn-xl <?php echo $viewMode == "collection" ? "btn-primary" : "btn-secondary"; ?>">Коллекции</a>
                                        <a href="<?php echo \yii\helpers\Url::current(['sx-catalog-view' => 'product']); ?>" type="button" class="btn btn-xl <?php echo $viewMode == "product" ? "btn-primary" : "btn-secondary"; ?>">Товары</a>
                                    </div>
                                <?php endif; ?>

                                <?php if ($hasCollections && $viewMode == "collection") : ?>
                                    <?php
                                    $this->registerCss(<<<CSS
.sx-brand-catalog .sorting,
.sx-brand-catalog .sx-btn-sort-select {
    display: none;
}
CSS
                                    );

                                    $collectionsDataProvider = new \yii\data\ActiveDataProvider([
                                        'query'      => \skeeks\cms\themes\unifyshop\helpers\CollectionsByProducts::query($dataProvider->query),
                                        'pagination' => [
                                            'pageSize' => 24,
                                        ],
                                    ]);
                                    ?>
                                    <?php echo $this->render("@app/views/collections/collection-list", [
                                        'dataProvider' => $collectionsDataProvider,
                                    ]); ?>
                                <?php elseif ($totalOffers > 0) : ?>
                                    <?php
                                    //Товары для ItemList записывает product-list (только выведенные на странице)
                                    if (!$page->hasOwnSchema()) {
                                        $page->collectItems();
                                    }
                                    ?>
                                    <?php echo $this->render("@app/views/products/product-list", [
                                        'dataProvider' => $dataProvider,
                                    ]); ?>
                                <?php else : ?>
                                    <div class="sx-catalog-no-products" style="display: flex; align-items: center; justify-content: center; min-height: 300px;">
                                        <div class="sx-empty-content" style="text-align: center;">
                                            <div class="h1">Товары не найдены!</div>
                                            <?php if ($appliedValues) : ?>
                                                <div style="margin-bottom: 20px;">У вас применены фильтры, попробуйте изменить условия!</div>
                                                <a href="<?php echo $model->url; ?>" class="btn btn-primary btn-xxl">Сбросить фильтры</a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="order-md-1 g-bg-secondary sx-content-col-left">
                                <div class="sx-col-left-block">
                                    <div class="js-sticky-block-no">
                                        <div class="sx-filters-left-wrapper js-scrollbar-no">
                                            <?php
                                            \skeeks\cms\themes\unify\widgets\filters\assets\FiltersWidgetAsset::register($this);
                                            $pjax = \skeeks\cms\widgets\PjaxLazyLoad::begin($page->pjax()); ?>
                                            <?php if ($pjax->isPjax) : ?>
                                                <? echo $filtersWidget->run(); ?>
                                            <?php else : ?>
                                                <? $form = \yii\widgets\ActiveForm::begin([]); ?>
                                                <? \yii\widgets\ActiveForm::end(); ?>
                                            <?php endif; ?>
                                            <? $pjax::end(); ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
