<?php
/**
 * @link https://cms.skeeks.com/
 * @copyright Copyright (c) 2010 SkeekS
 * @license https://cms.skeeks.com/license/
 * @author Semenov Alexander <semenov@skeeks.com>
 */
/* @var $this yii\web\View */

/**
 * @var $model \skeeks\cms\models\CmsTree
 * @var $savedFilter \skeeks\cms\models\CmsSavedFilter
 */
//print_r($model->toArray());die;
$savedFilter = @$savedFilter;
$dataProvider = new \yii\data\ActiveDataProvider([
    'query' => \skeeks\cms\shop\models\ShopCmsContentElement::find()->cmsSite()->active()->select([
        \skeeks\cms\shop\models\ShopCmsContentElement::tableName() . ".*"
    ]),
]);
//Если нужно учитывать второстепенную привязку разделов, нужно доработать.
$dataProvider->query->cmsTree($model, true, \Yii::$app->view->theme->is_join_second_trees ? true : false);
$dataProvider->pagination->defaultPageSize = \Yii::$app->view->theme->productListPerPageSize;
//$dataProvider->pagination->pageSize = \Yii::$app->view->theme->productListPerPageSize;
$dataProvider->query->with('shopProduct');
$dataProvider->query->with('shopProduct.baseProductPrice');
$dataProvider->query->with('image');
$dataProvider->query->with('images');
$dataProvider->query->innerJoinWith('shopProduct');
$dataProvider->query->groupBy(\skeeks\cms\shop\models\ShopCmsContentElement::tableName().".id");

/*print_r($dataProvider->query);die;*/
//\Yii::$app->shop->filterByMainPidContentElementQuery($dataProvider->query);


$filtersWidget = new \skeeks\cms\themes\unifyshop\filters\StandartShopFiltersWidget([
    'activeFormConfig' => [
        'action' => $model->url,
    ],
]);
$baseQuery = clone $dataProvider->query;
//Товары без цены, если магазин их не показывает: список и все его подсчёты. Варианты фильтров собираются без этого, как и без наличия: так вдвое дешевле
\Yii::$app->shop->filterByPriceContentElementQuery($dataProvider->query);

$priceFiltersHandler = null;
$eavFiltersHandler = null;
$shopDataFiltersHandler = null;
if (\Yii::$app->view->theme->is_allow_filters) {
    $shopDataFiltersHandler = new \skeeks\cms\shop\queryFilter\ShopDataFiltersHandler([
        'baseQuery' => $baseQuery,
    ]);

    $eavFiltersHandler = new \skeeks\cms\shop\queryFilter\ShopEavQueryFilterHandler([
        'baseQuery' => $baseQuery,
    ]);

    $eavFiltersHandler->openedPropertyIds = \Yii::$app->skeeks->site->shopSite->open_filter_property_ids;
    $eavFiltersHandler->viewFile = '@app/views/filters/eav-filters';
    $rpQuery = $eavFiltersHandler->getRPQuery();

    if ($show_filter_property_ids = \Yii::$app->skeeks->site->shopSite->show_filter_property_ids) {
        $rpQuery->andWhere([\skeeks\cms\models\CmsContentProperty::tableName().'.id' => $show_filter_property_ids]);
    }
    $treeIds = [$model->id];
    $rpQuery->andWhere([
        'or',
        ['map.cms_tree_id' => $treeIds],
        ['map.cms_tree_id' => null],
    ]);
    //print_r($rpQuery->createCommand()->rawSql);die;
    $eavFiltersHandler->initRPByQuery($rpQuery);
    $priceFiltersHandler = new \skeeks\cms\shop\queryFilter\PriceFiltersHandler([
        'baseQuery' => $baseQuery,
        'viewFile'  => '@app/views/filters/price-filter',
    ]);

    $filtersWidget
        ->registerHandler($priceFiltersHandler, "price");

    $filtersWidget
        ->registerHandler($shopDataFiltersHandler, 'data');

    $filtersWidget
        ->registerHandler($eavFiltersHandler, 'eav');
}
$filtersWidget->loadFromRequest();

if ($eavFiltersHandler || $shopDataFiltersHandler) {
    if ($savedFilter) {
        //print_r($eavFiltersHandler->toArray());die;
        $eavFiltersHandler->loadFromSavedFilter($savedFilter);
        $shopDataFiltersHandler->loadFromSavedFilter($savedFilter);
        $filtersWidget->applyToQuery($dataProvider->query);
    } else {
        $filtersWidget->applyToQuery($dataProvider->query);
        //Создать фильтр если не заполнена цена и данные для магазина
        if (!$priceFiltersHandler->getApplied() && !$shopDataFiltersHandler->getApplied()) {
            $savedFilterFromRequest = $eavFiltersHandler->savedFilter;
            if ($savedFilterFromRequest) {
                $newUrl = $savedFilterFromRequest->url;
                if ($viewMode = \Yii::$app->request->post("sx-catalog-view")) {
                    $newUrl = $newUrl . "?sx-catalog-view={$viewMode}";
                }
                \Yii::$app->response->redirect($newUrl);
                \Yii::$app->end();
            }
        }

        if (!$priceFiltersHandler->getApplied() && !$eavFiltersHandler->getApplied()) {
            $savedFilterFromRequest = $shopDataFiltersHandler->savedFilter;
            if ($savedFilterFromRequest) {

                $newUrl = $savedFilterFromRequest->url;
                if ($viewMode = \Yii::$app->request->post("sx-catalog-view")) {
                    $newUrl = $newUrl . "?sx-catalog-view={$viewMode}";
                }

                \Yii::$app->response->redirect($newUrl);
                \Yii::$app->end();
            }
        }
    }
} else {
    $filtersWidget->applyToQuery($dataProvider->query);
}



?>
<!--Тут кэш и построение микроразметки-->
<?php

//Фильтры в теме могут быть выключены, тогда обработчиков нет
$filtersData = [];
foreach ([$eavFiltersHandler, $shopDataFiltersHandler, $priceFiltersHandler] as $handler) {
    if ($handler) {
        $filtersData = \yii\helpers\ArrayHelper::merge($filtersData, $handler->getApplied());
    }
}


$data = \skeeks\cms\shop\components\ShopComponent::getAgregateCategoryData($dataProvider->query, @$savedFilter ? $savedFilter : $model, $filtersData, $filtersWidget->getAvailabilityHandler()->value);
//Числа раздела посчитаны только что, а не взяты из кеша — в них есть и число товаров списка
$total = class_exists(\skeeks\cms\shop\helpers\SectionSummary::class) ? \skeeks\cms\shop\helpers\SectionSummary::totalOf($dataProvider->query) : null;
\Yii::$app->shop->filterByTypeContentElementQuery($dataProvider->query);

//print_r($dataProvider->query->createCommand()->rawSql);die;
//Более оптимальный запрос
$q = clone $dataProvider->query;
$realPrice = '';
$select = [
        \skeeks\cms\models\CmsContentElement::tableName().".id"
];
//Цена нужна подсчёту, только если по ней отбирают: у товаров с вариантами она дорогая
if ($q->having && isset($q->select['realPrice'])) {
    $realPrice = $q->select['realPrice'];
    $select['realPrice'] = $realPrice;
}
$total = $total ?? $q->select($select)->limit(-1)->offset(-1)->orderBy([])->count('*');
$dataProvider->setTotalCount($total);

//Пустой листинг не индексируем, но ссылки с него обходим
if (!$total) {
    $this->registerMetaTag([
        'name'    => 'robots',
        'content' => 'noindex, follow',
    ], 'robots');
}

/**
 * Подстановка {=minMoney} в SEO-шаблоны. Если в листинге нет товаров с ценой,
 * фраза «от {=minMoney}» (вместе со словами «цены/цена/стоимость») убирается, а не выводится «от 0 р.».
 */
$sxReplaceMinMoney = function ($template) use ($data) {
    $lowPrice = (float)\yii\helpers\ArrayHelper::getValue($data, 'lowPrice', 0);
    if ($lowPrice > 0) {
        $money = new \skeeks\cms\money\Money((string)$lowPrice, \Yii::$app->money->currencyCode);
        return str_replace("{=minMoney}", (string)$money, $template);
    }

    $result = preg_replace('/[,;]?\s*(?:цены|цена|стоимость)?\s*от\s*\{=minMoney\}/iu', '', $template);
    $result = str_replace("{=minMoney}", "", $result);
    $result = preg_replace('/\s+([.,;!?])/u', '$1', $result);
    $result = preg_replace('/([.,;])\s*\1+/u', '$1', $result);
    return trim(preg_replace('/\s{2,}/u', ' ', $result));
};

/**
 * Формирование по шаблону
 * Это надо вынести куда нибудь в контроллер
 */
$cmsTreeType = $model->cmsTreeType;
/*print_r($model->toArray());die;*/
@$savedFilter;
if (
        (!$model->meta_title && $cmsTreeType->meta_title_template)
    || (@$savedFilter && !$savedFilter->meta_title  && $cmsTreeType->meta_title_template)

) {
    $metaTitle = $cmsTreeType->meta_title_template;
    if (strpos($metaTitle, "{=section.seoName}") !== false) {
        $metaTitle = str_replace("{=section.seoName}", $model->seoName, $metaTitle);
    }
    if (strpos($metaTitle, "{=siteName}") !== false) {
        $metaTitle = str_replace("{=siteName}", \Yii::$app->skeeks->site->name, $metaTitle);
    }
    if (strpos($metaTitle, "{=minMoney}") !== false) {
        $metaTitle = $sxReplaceMinMoney($metaTitle);
    }

    $this->title = $metaTitle;
    $this->registerMetaTag([
        "name"    => 'og:title',
        "content" => $this->title,
    ], 'og:title');
}

if (
    (!$model->meta_description && $cmsTreeType->meta_description_template)
    || (@$savedFilter && !$savedFilter->meta_description  && $cmsTreeType->meta_description_template)
) {
    $metaDescription = $cmsTreeType->meta_description_template;
    if (strpos($metaDescription, "{=section.seoName}") !== false) {
        $metaDescription = str_replace("{=section.seoName}", $model->seoName, $metaDescription);
    }
    if (strpos($metaDescription, "{=siteName}") !== false) {
        $metaDescription = str_replace("{=siteName}", \Yii::$app->skeeks->site->name, $metaDescription);
    }
    if (strpos($metaDescription, "{=minMoney}") !== false) {
        $metaDescription = $sxReplaceMinMoney($metaDescription);
    }


    $this->registerMetaTag([
        "name"    => 'og:description',
        "content" => $metaDescription,
    ], 'og:description');

    $this->registerMetaTag([
        "name"    => 'description',
        "content" => $metaDescription,
    ], 'description');
}

if (!$model->meta_keywords && $cmsTreeType->meta_keywords_template) {
    $metaKeywords = $cmsTreeType->meta_keywords_template;
    if (strpos($metaKeywords, "{=section.seoName}") !== false) {
        $metaKeywords = str_replace("{=section.seoName}", $model->seoName, $metaKeywords);
    }
    if (strpos($metaKeywords, "{=siteName}") !== false) {
        $metaKeywords = str_replace("{=siteName}", \Yii::$app->skeeks->site->name, $metaKeywords);
    }
    if (strpos($metaKeywords, "{=minMoney}") !== false) {
        $metaKeywords = $sxReplaceMinMoney($metaKeywords);
    }

    $this->registerMetaTag([
        "name"    => 'keywords',
        "content" => $metaKeywords,
    ], 'keywords');
}

//print_r($eavFiltersHandler->toArray());die;

/**
 * Микроразметка листинга: CollectionPage + ItemList товаров текущей страницы (JSON-LD).
 * Product/AggregateOffer/AggregateRating на разделе не выводим: Google допускает Product
 * только для страницы одного товара, не для категории или фильтра.
 * Если в описании раздела/фильтра уже есть своя разметка CollectionPage, общую не выводим, чтобы не задваивать.
 * Товары для ItemList записывает @app/views/products/product-list — только те, что реально выведены
 * (в режиме «Коллекции» товары не выводятся, и ItemList не будет).
 */
$sxIsCollectionLd = $total && strpos((string)$model->description_short . (string)$model->description_full, 'CollectionPage') === false;
if ($sxIsCollectionLd) {
    $this->params['sxCatalogLdItems'] = [];
}

echo $this->render("@app/views/modules/cms/tree/catalogs/".\Yii::$app->view->theme->product_list_view_file, [
    'model'                => $model,
    'description_short'    => $model->description_short,
    'description'          => $model->description_full,
    'dataProvider'         => $dataProvider,
    'filtersWidget'        => $filtersWidget,
    'savedFilter'          => @$savedFilter,
    'agregateCategoryData' => $data,
]);

if ($sxIsCollectionLd) {
    $sxLdUrl = $savedFilter ? $savedFilter->getAbsoluteUrl() : $model->getAbsoluteUrl();
    $sxLd = [
        '@context' => 'https://schema.org',
        '@type'    => 'CollectionPage',
        '@id'      => $sxLdUrl.'#webpage',
        'url'      => $sxLdUrl,
        'name'     => (string)$model->seoName,
    ];

    //Описание то же, что в meta description страницы: шаблонное (для фильтра без своего описания), иначе из модели
    $sxLdDescription = trim(strip_tags((string)(isset($metaDescription) ? $metaDescription : $model->meta_description)));
    if ($sxLdDescription !== '') {
        $sxLd['description'] = $sxLdDescription;
    }

    $sxLdItems = (array)\yii\helpers\ArrayHelper::getValue($this->params, 'sxCatalogLdItems', []);
    if ($sxLdItems) {
        $sxLdPosition = (int)$dataProvider->pagination->offset;
        $sxLdList = [];
        foreach ($sxLdItems as $sxLdItem) {
            $sxLdPosition++;
            $sxLdList[] = [
                '@type'    => 'ListItem',
                'position' => $sxLdPosition,
                'url'      => $sxLdItem['url'],
                'name'     => $sxLdItem['name'],
            ];
        }

        $sxLd['mainEntity'] = [
            '@type'           => 'ItemList',
            'numberOfItems'   => (int)$total,
            'itemListElement' => $sxLdList,
        ];
    }

    echo \yii\helpers\Html::script(
        \yii\helpers\Json::encode($sxLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG),
        ['type' => 'application/ld+json']
    );
}
unset($this->params['sxCatalogLdItems']);
?>