<?php
/**
 * @link https://cms.skeeks.com/
 * @copyright Copyright (c) 2010 SkeekS
 * @license https://cms.skeeks.com/license/
 */

namespace skeeks\cms\themes\unifyshop\helpers;

use skeeks\cms\shop\helpers\CatalogProducts;
use skeeks\cms\shop\helpers\ListSummary;
use skeeks\cms\shop\models\ShopCmsContentElement;
use skeeks\cms\shop\queryFilter\AvailabilityFiltersHandler;
use yii\db\ActiveRecord;
use yii\web\View;

/**
 * The page of a collection: its products, breadcrumbs by the section of the first of them, title.
 *
 * @property \skeeks\cms\shop\models\ShopCollection $model
 */
class CollectionPage extends RecordPage
{
    /** @var \yii\db\ActiveQuery products of the collection on this site */
    public $query;
    /** @var \yii\db\ActiveQuery those of them the shop shows to the visitor */
    public $shownQuery;
    /** @var int */
    public $count = 0;
    /** @var \yii\data\ActiveDataProvider|null set by the catalog */
    public $dataProvider;

    private $_mainTree = '';
    private $_summary;
    private $_total;

    public function __construct(ActiveRecord $model, View $view)
    {
        parent::__construct($model, $view);

        $this->query = ShopCmsContentElement::find()
            ->active()
            ->joinWith([
                'shopProduct' => function ($q) {
                    $q->alias('sp')
                        ->joinWith(['collections collections'], false);
                },
            ], false)
            ->andWhere([
                'collections.id' => $this->model->id //Товары
            ]);

        //Товары этого сайта; других сайтов — только если это разрешено виду содержимого
        CatalogProducts::ofCollection($this->query);

        $this->count = (int)$this->query->count();

        //Что из этого магазин показывает покупателю: те же отборы, что у списка
        $this->shownQuery = clone $this->query;
        $this->shownQuery->joinWith('shopProduct as shopProduct', false);
        \Yii::$app->shop->filterBaseContentElementQuery($this->shownQuery);
        (new AvailabilityFiltersHandler())->applyToQuery($this->shownQuery);
        $this->shownQuery->groupBy([ShopCmsContentElement::tableName().'.id']);
    }

    /** Number of the shown products and the lowest price; null — there is nothing to tell. */
    public function summary(): ?ListSummary
    {
        //Список догружается отдельным запросом, и сводка над ним там не выводится
        if ($this->_summary === null && $this->count && !\Yii::$app->request->isPjax) {
            $this->_summary = new ListSummary($this->shownQuery);
        }

        return $this->_summary;
    }

    public function head()
    {
        $this->path();
        $this->title();
    }

    public static function breadcrumbs(ActiveRecord $model)
    {
        (new static($model, \Yii::$app->view))->path();
    }

    /** Breadcrumbs by the section of the first product. */
    public function path()
    {
        if (!$this->count) {
            return;
        }
        $firstProductQuery = clone $this->query;
        $firstProduct = $firstProductQuery->limit(1)->one();

        /**
         * @var $firstProduct ShopCmsContentElement
         */
        if ($firstProduct && $firstProduct->cmsTree) {
            \Yii::$app->breadcrumbs->setPartsByTree($firstProduct->cmsTree);
            \Yii::$app->breadcrumbs->append($this->model->name);

            $this->_mainTree = $firstProduct->cmsTree->name;
        }
    }

    /** Final title; call it after path(), the section is a part of it. */
    public function title()
    {
        $title = [];

        $title[] = 'Коллекция';
        $title[] = $this->model->name;

        if ($this->model->brand) {
            $title[] = $this->model->brand->name;
        }

        if ($this->_mainTree) {
            $title[] = " / ".$this->_mainTree;
        }

        $title[] = "в магазине ".\Yii::$app->cms->cmsSite->name;

        $this->view->title = $this->model->meta_title ?: implode(' ', $title);

        $this->view->registerMetaTag([
            'property' => 'og:title',
            'content'  => $this->view->title,
        ], 'og:title');
    }

    public function catalog(): string
    {
        return $this->count ? parent::catalog() : '';
    }

    protected function catalogView(): string
    {
        return '@app/views/modules/shop/collection/_catalog';
    }

    protected function ownCatalog(string $html): string
    {
        $this->view->registerCss(<<<CSS
.products-section { padding-top: 1.5rem; padding-bottom: 1.5rem; }
.products-section .sx-filters-block-header, .products-section .sx-js-pagination { display: none; }
CSS
            , [], 'sx-own-catalog');

        return $html;
    }

    protected function total(): int
    {
        if ($this->_total === null) {
            $this->_total = $this->dataProvider ? (int)$this->dataProvider->getTotalCount() : ($this->count ? (int)(clone $this->shownQuery)->count() : 0);
        }

        return $this->_total;
    }

    protected function products()
    {
        return $this->dataProvider;
    }

    protected function about(): array
    {
        return $this->model->brand ? self::brandLd($this->model->brand) : [];
    }
}
