<?php
/**
 * @link https://cms.skeeks.com/
 * @copyright Copyright (c) 2010 SkeekS
 * @license https://cms.skeeks.com/license/
 * @author Semenov Alexander <semenov@skeeks.com>
 */
/* @var $this yii\web\View */

if (@$isShowMainImage !== false) {
    $isShowMainImage = true;
}
$page = new \skeeks\cms\themes\unifyshop\helpers\BrandPage($model, $this);
$page->head();
$image = $model->logo;
$description = $model->description_full;

$this->registerCss(<<<CSS
{$page->listsCss}

/*.sx-brand-page {
    min-height: 80vh;
    padding: 1.5rem 0;
}*/

.sx-brand-page .sx-container {
    padding-top: 1.5rem;
    background: white;
    padding-bottom: 1.5rem;
    min-height: 80vh;
}

    


.sx-brand-page .sx-brand-img {
    border-radius: var(--base-radius);
    background: var(--second-bg-color);
    padding: 0.5rem;
}
.sx-brand-page .sx-brand-img img {
    border-radius: var(--base-radius);
}

.sx-properties {
    margin-top: 1.5rem;
    border-radius: var(--base-radius);
    background: var(--second-bg-color);
    padding: 1rem;
}

.sx-properties p:last-child {
    margin-bottom: 0;
}
.sx-properties p {
    margin-bottom: 0.5rem;
}

.sx-categories {
    margin-top: 1.5rem;
}
.sx-description {
    margin-top: 1.5rem;
    
    border-radius: var(--base-radius);
    background: var(--second-bg-color);
    padding: 1rem;
}
{$page->catalogCss}

CSS
);
?>


<section class="sx-brand-page">
    <div class="container sx-container">
        <div class="row">
            <div class="col-md-12">

                <? /* if (!$this->theme->is_image_body_begin) : */ ?>

                <? /* endif; */ ?>
                <div class="sx-content">
                    <div class="d-flex">

                        <? if ($image) : ?>
                            <div class="sx-brand-img my-auto">
                                <img src="<?= \Yii::$app->imaging->thumbnailUrlOnRequest($image ? $image->src : null,
                                    new \skeeks\cms\components\imaging\filters\Thumbnail([
                                        'w' => 100,
                                        'h' => 100,
                                    ]), $model->code
                                ) ?>" title="<?= $model->seoName; ?>" alt="<?= $model->seoName; ?>" class="img-responsive"/>
                            </div>
                        <? endif; ?>
                        <div class="col my-auto">

                            <?= $this->render('@app/views/breadcrumbs', [
                                'model' => $model,
                            ]) ?>

                        </div>
                    </div>


                    <?/*
                    $infoModel = $model;

                    $widget = \skeeks\cms\rpViewWidget\RpViewWidget::beginWidget('brand-properties', [
                        'model'                   => $infoModel,
                        'visible_only_has_values' => true,
                    ]);
                    */?><!--
                    <?/* if ($widget->rpAttributes) : */?>
                        <div class="row">
                            <div class="col-md-6 col-12">
                                <div class="sx-properties">

                                    <?/* $widget::end(); */?>
                                </div>
                            </div>
                        </div>
                    --><?/* endif; */?>


                    <!--Товары и категории-->
                    <?php if ($page->cmsTrees) : ?>
                        <div class="sx-categories">
                                <div class="sx-saved-filters-list">
                                    <!--<h3>Категории:</h3>-->
                                    <ul class="list-unstyled list-inline" style="margin-bottom: 10px;">
                                        <? foreach ($page->cmsTrees as $cmsTree) : ?>
                                            <?php
                                            $sf = \skeeks\cms\models\CmsSavedFilter::find()->cmsSite()
                                                ->andWhere(['cms_tree_id' => $cmsTree->id])
                                                ->andWhere(['shop_brand_id' => $model->id])
                                                ->one();

                                            if (!$sf) {
                                                $sf = new \skeeks\cms\models\CmsSavedFilter();
                                                $sf->cms_tree_id = $cmsTree->id;
                                                $sf->shop_brand_id = $model->id;

                                                //Без одной ссылки страница полезнее, чем оборванная
                                                try {
                                                    $isSaved = $sf->save();
                                                    $sfError = $isSaved ? '' : \yii\helpers\Json::encode($sf->errors);
                                                } catch (\yii\db\Exception $e) {
                                                    $isSaved = false;
                                                    $sfError = $e->getMessage();
                                                }
                                                if (!$isSaved) {
                                                    \Yii::error("Фильтр «бренд {$model->id} + раздел {$cmsTree->id}» не сохранён: ".$sfError, 'skeeks/shop/brand');
                                                    continue;
                                                }
                                            }
                                            echo $this->render("@app/views/modules/cms/tree/catalogs/_category", [
                                                'isActive'     => 0,
                                                'image'        => $sf->image,
                                                'seoName'      => $sf->seoName,
                                                'displayName'  => $sf->cmsTree->name,
                                                'code'         => $sf->cmsTree->code,
                                                'url'          => $sf->url,
                                                'description'  => $sf->propertyValueName,
                                                'image_width'  => 100,
                                                'image_height' => 100,
                                            ]); ?>
                                        <? endforeach; ?>
                                    </ul>
                                </div>
                        </div>
                    <?php endif; ?>

<?= $page->catalog(); ?>

                    <?php if ($description) : ?>
                        <div class="sx-description">
                            <?php /* Блоки с данными сайта в описании работают так же, как в тексте раздела. Прежнее ядро выводит текст как есть. */ ?>
                            <?= method_exists(\Yii::$app->skeeks, 'trustedHtml') ? \Yii::$app->skeeks->trustedHtml($description) : $description; ?>
                        </div>

                    <?php endif; ?>


                </div>
            </div>
        </div>
    </div>

</section>
<?php
echo $page->schema();
?>

