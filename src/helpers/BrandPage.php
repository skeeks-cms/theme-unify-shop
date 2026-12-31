<?php
/**
 * @link https://cms.skeeks.com/
 * @copyright Copyright (c) 2010 SkeekS
 * @license https://cms.skeeks.com/license/
 */

namespace skeeks\cms\themes\unifyshop\helpers;

use skeeks\cms\models\CmsContentElement;
use skeeks\cms\models\CmsContentProperty;
use skeeks\cms\models\CmsTree;
use skeeks\cms\shop\models\ShopCmsContentElement;
use skeeks\cms\shop\queryFilter\PriceFiltersHandler;
use skeeks\cms\shop\queryFilter\ShopDataFiltersHandler;
use skeeks\cms\shop\queryFilter\ShopEavQueryFilterHandler;
use skeeks\cms\themes\unifyshop\filters\StandartShopFiltersWidget;
use yii\data\ActiveDataProvider;
use yii\db\ActiveRecord;
use yii\helpers\ArrayHelper;
use yii\web\View;

/**
 * The page of a brand: sections with its products, the list and its filters.
 *
 * @property \skeeks\cms\shop\models\ShopBrand $model
 */
class BrandPage extends RecordPage
{
    /** @var CmsTree[] sections where the brand has products */
    public $cmsTrees = [];
    /** @var bool there is a section with collections among them: the visitor chooses between collections and products */
    public $hasCollections = false;
    /** @var string collection or product */
    public $viewMode = 'product';
    /** @var ActiveDataProvider */
    public $dataProvider;
    /** @var StandartShopFiltersWidget */
    public $filtersWidget;
    /** @var array filters chosen by the visitor */
    public $appliedValues = [];
    /** @var int */
    public $totalOffers = 0;

    /** Styles of links to sections and of chosen filters. */
    public $listsCss = <<<CSS
.sx-saved-filters-list .list-inline-item a {
    display: inline-flex;
    min-height: 100%;
    min-width: 20rem;
    overflow: hidden;
    text-align: left;
}
.sx-saved-filters-list .list-inline-item .sx-img-wrapper {
    margin-right: 0.5rem;
}

.sx-img-wrapper img {
    border-radius: var(--base-radius);
}
CSS;

    public $catalogCss = <<<CSS
.sx-brand-catalog {
    margin-top: 1.5rem;
}
.sx-brand-catalog .sx-catalog-h1-wrapper {
    margin-bottom: 1rem;
}
.sx-brand-catalog .sx-btn-view-mode {
    margin-bottom: 20px;
}
CSS;

    public function __construct(ActiveRecord $model, View $view)
    {
        parent::__construct($model, $view);

        $brandProductsTreeIdsQuery = ShopCmsContentElement::find()
            ->cmsSite()
            ->active()
            ->innerJoinWith("shopProduct as shopProduct")
            ->andWhere(["shopProduct.brand_id" => $this->model->id])
            ->select([ShopCmsContentElement::tableName().".tree_id"])
            ->groupBy([ShopCmsContentElement::tableName().".tree_id"]);

        $this->cmsTrees = CmsTree::find()
            ->cmsSite()
            ->andWhere(['id' => $brandProductsTreeIdsQuery])
            ->all();
        foreach ($this->cmsTrees as $cmsTree) {
            if ($cmsTree->shop_has_collections) {
                $this->hasCollections = true;
                break;
            }
        }

        $this->initProducts();

        if ($this->hasCollections) {
            $this->viewMode = \Yii::$app->request->post("sx-catalog-view") ?: \Yii::$app->request->get("sx-catalog-view", "collection");
        }
    }

    private function initProducts()
    {
        $this->dataProvider = new ActiveDataProvider([
            'query' => ShopCmsContentElement::find()->cmsSite()->active()->select([ShopCmsContentElement::tableName().".*"]),
        ]);
        $query = $this->dataProvider->query;
        $this->dataProvider->pagination->defaultPageSize = \Yii::$app->view->theme->productListPerPageSize;
        $query->with('shopProduct');
        $query->with('shopProduct.baseProductPrice');
        $query->with('image');
        $query->with('images');
        $query->innerJoinWith('shopProduct as shopProduct');
        $query->andWhere(["shopProduct.brand_id" => $this->model->id]);
        $query->groupBy(ShopCmsContentElement::tableName().".id");

        $this->filtersWidget = new StandartShopFiltersWidget([
            'activeFormConfig' => [
                'action' => $this->model->url,
            ],
        ]);
        $baseQuery = clone $query;
        //Товары без цены, если магазин их не показывает: список и все его подсчёты. Варианты фильтров собираются без этого, как и без наличия: так вдвое дешевле
        \Yii::$app->shop->filterByPriceContentElementQuery($query);

        $handlers = \Yii::$app->view->theme->is_allow_filters ? $this->filters($baseQuery) : [];
        foreach ($handlers as $code => $handler) {
            $this->filtersWidget->registerHandler($handler, $code);
        }
        $this->filtersWidget->loadFromRequest();
        $this->filtersWidget->applyToQuery($query);
        \Yii::$app->shop->filterByTypeContentElementQuery($query);

        foreach ($handlers as $handler) {
            if ($applied = $handler->getApplied()) {
                $this->appliedValues = ArrayHelper::merge($this->appliedValues, $applied);
            }
        }

        $q = clone $query;
        $select = [CmsContentElement::tableName().".id"];
        if ($q->having && isset($q->select['realPrice'])) {
            $select['realPrice'] = $q->select['realPrice'];
        }
        $this->totalOffers = (int)$q->select($select)->limit(-1)->offset(-1)->orderBy([])->count('*');
        $this->dataProvider->setTotalCount($this->totalOffers);
    }

    /** @return array code => handler, in the order the visitor sees them */
    private function filters($baseQuery): array
    {
        $shopDataFiltersHandler = new ShopDataFiltersHandler([
            'baseQuery' => $baseQuery,
        ]);

        $eavFiltersHandler = new ShopEavQueryFilterHandler([
            'baseQuery' => $baseQuery,
        ]);
        $shopSite = \Yii::$app->skeeks->site->shopSite;
        $eavFiltersHandler->openedPropertyIds = $shopSite->open_filter_property_ids;
        $eavFiltersHandler->viewFile = '@app/views/filters/eav-filters';
        $rpQuery = $eavFiltersHandler->getRPQuery();

        if ($show_filter_property_ids = $shopSite->show_filter_property_ids) {
            $rpQuery->andWhere([CmsContentProperty::tableName().'.id' => $show_filter_property_ids]);
        }

        if ($treeIds = ArrayHelper::getColumn($this->cmsTrees, 'id')) {
            $rpQuery->andWhere([
                'or',
                ['map.cms_tree_id' => $treeIds],
                ['map.cms_tree_id' => null],
            ]);
        }
        $eavFiltersHandler->initRPByQuery($rpQuery);

        $priceFiltersHandler = new PriceFiltersHandler([
            'baseQuery' => $baseQuery,
            'viewFile'  => '@app/views/filters/price-filter',
        ]);

        return ['price' => $priceFiltersHandler, 'data' => $shopDataFiltersHandler, 'eav' => $eavFiltersHandler];
    }

    /** The page of all brands, then this brand. */
    public static function breadcrumbs(ActiveRecord $model)
    {
        $brandTree = CmsTree::find()->cmsSite()->andWhere(['view_file' => 'brands'])->one();
        if ($brandTree) {
            \Yii::$app->breadcrumbs->parts = [];
            \Yii::$app->breadcrumbs->setPartsByTree($brandTree)->append([
                'name' => $model->name,
                'url'  => $model->url,
            ]);
        }
    }

    public function head()
    {
        $this->view->theme->element_content_layout = 'no-col';

        self::breadcrumbs($this->model);

        //Пустую страницу бренда не индексируем, но ссылки с неё обходим
        if (!$this->totalOffers) {
            $this->view->registerMetaTag([
                'name'    => 'robots',
                'content' => 'noindex, follow',
            ], 'robots');
        }

        if ($this->hasCollections) {
            \Yii::$app->seo->canUrl->ADDimportant_pnames(['sx-catalog-view']);
        }
    }

    protected function catalogView(): string
    {
        return '@app/views/modules/shop/brand/_catalog';
    }

    protected function ownCatalog(string $html): string
    {
        $this->view->registerCss($this->listsCss."\n".$this->catalogCss, [], 'sx-own-catalog');

        return '<div class="container sx-container">'.$html.'</div>';
    }

    protected function total(): int
    {
        return $this->totalOffers;
    }

    protected function products()
    {
        return $this->dataProvider;
    }

    protected function about(): array
    {
        return self::brandLd($this->model);
    }
}
