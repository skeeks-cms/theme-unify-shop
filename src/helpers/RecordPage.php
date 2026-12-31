<?php
/**
 * @link https://cms.skeeks.com/
 * @copyright Copyright (c) 2010 SkeekS
 * @license https://cms.skeeks.com/license/
 */

namespace skeeks\cms\themes\unifyshop\helpers;

use yii\base\Widget;
use yii\db\ActiveRecord;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\web\View;

/**
 * What the page of a brand or of a collection tells besides its look: breadcrumbs, title, robots, structured data and the catalog. The standard view of the theme and an own
 * page made of a template of the site (cms-shop, blocks\RecordPages) take it from here, so the two never tell search engines different things.
 */
abstract class RecordPage
{
    /** Marks an own page: the id is the same in the first show and in the request for the filters, whatever widgets stand above. */
    const OWN_PJAX = 'sx-own-catalog';

    /** @var ActiveRecord */
    public $model;
    /** @var View */
    public $view;
    /** @var bool the catalog stands on an own page: there it brings its styles itself */
    public $isOwn = false;

    public function __construct(ActiveRecord $model, View $view)
    {
        $this->model = $model;
        $this->view = $view;
    }

    /** Breadcrumbs alone: they do not need the theme, so a preview of the API may ask for them. */
    abstract public static function breadcrumbs(ActiveRecord $model);

    /** Breadcrumbs, title and robots, everything the standard page changes in the page around it. */
    abstract public function head();

    /** File of the catalog: filter, order, number, list, loading of the next pages, empty answer. */
    abstract protected function catalogView(): string;

    /** How many products the list has: with the filters chosen by the visitor. */
    abstract protected function total(): int;

    /** @return \yii\data\ActiveDataProvider|null products of this page of the list */
    abstract protected function products();

    /** What the page is about, for schema.org; empty — nothing to add. */
    abstract protected function about(): array;

    /** Finished HTML of the catalog. In the request for the filters it answers itself and ends the request, as any Pjax does. */
    public function catalog(): string
    {
        if (!$this->isOwn) {
            return $this->view->render($this->catalogView(), ['page' => $this]);
        }
        if (\Yii::$app->request->isPjax) {
            Widget::$counter += 1000; //The page itself is not built in this request: ids of its widgets must not come again
        }

        return $this->ownCatalog($this->view->render($this->catalogView(), ['page' => $this]));
    }

    /** On an own page there is no view of the theme around the catalog: its styles and its container are given here. */
    abstract protected function ownCatalog(string $html): string;

    /** Parameters of the container the filters come to. */
    public function pjax(): array
    {
        return $this->isOwn ? ['id' => self::OWN_PJAX] : [];
    }

    /** The list writes down the products it has shown (products/product-list). */
    public function collectItems()
    {
        $this->view->params['sxCatalogLdItems'] = [];
    }

    /** The text of the record already has a CollectionPage of its own: a second one is not needed. */
    public function hasOwnSchema(): bool
    {
        return strpos((string)$this->model->description_short.(string)$this->model->description_full, 'CollectionPage') !== false;
    }

    /** CollectionPage with the products of the list, JSON-LD. Call it after the catalog: it takes the products the list has shown. */
    public function schema(): string
    {
        $items = (array)ArrayHelper::getValue($this->view->params, 'sxCatalogLdItems', []);
        unset($this->view->params['sxCatalogLdItems']);
        if (!$this->total() || $this->hasOwnSchema()) {
            return '';
        }

        $url = $this->model->getUrl(true);
        $data = [
            '@context' => 'https://schema.org',
            '@type'    => 'CollectionPage',
            '@id'      => $url.'#webpage',
            'url'      => $url,
            'name'     => (string)$this->model->seoName,
        ];

        //Описание то же, что в meta description страницы (его задаёт контроллер)
        $description = '';
        if (isset($this->view->metaTags['description']) && preg_match('/content="([^"]*)"/', $this->view->metaTags['description'], $match)) {
            $description = trim(Html::decode($match[1]));
        }
        if ($description !== '') {
            $data['description'] = $description;
        }
        if ($about = $this->about()) {
            $data['about'] = $about;
        }

        if ($items) {
            $position = (int)$this->products()->pagination->offset;
            $list = [];
            foreach ($items as $item) {
                $position++;
                $list[] = [
                    '@type'    => 'ListItem',
                    'position' => $position,
                    'url'      => $item['url'],
                    'name'     => $item['name'],
                ];
            }

            $data['mainEntity'] = [
                '@type'           => 'ItemList',
                'numberOfItems'   => $this->total(),
                'itemListElement' => $list,
            ];
        }

        return Html::script(
            Json::encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG),
            ['type' => 'application/ld+json']
        );
    }

    /** @param \skeeks\cms\shop\models\ShopBrand $brand */
    protected static function brandLd($brand): array
    {
        $data = [
            '@type' => 'Brand',
            'name'  => (string)$brand->name,
        ];
        if ($brand->logo) {
            $data['logo'] = $brand->logo->absoluteSrc;
        }

        return $data;
    }
}
