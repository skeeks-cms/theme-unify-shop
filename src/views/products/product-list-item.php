<?php
/**
 * @author Semenov Alexander <semenov@skeeks.com>
 * @link http://skeeks.com/
 * @copyright 2010 SkeekS (СкикС)
 * @date 06.03.2015
 *
 * @var $this yii\web\View
 * @var $model \skeeks\cms\shop\models\ShopCmsContentElement
 * @var $cardData \skeeks\cms\shop\helpers\ProductCardData|null данные списка
 */
\skeeks\cms\themes\unifyshop\assets\components\ShopUnifyProductCardAsset::register($this);
\skeeks\cms\themes\unify\assets\FontAwesomeAsset::register($this);
\skeeks\cms\themes\unify\assets\VanillaLazyLoadAsset::register($this);

// Цена, скидка, наличие, кнопка, чьи название и фото — всё решает ProductCard, здесь только вёрстка.
$card = new \skeeks\cms\shop\helpers\ProductCard($model, $cardData ?? null);
$shopProduct = $card->shopProduct;

?>
<? echo \yii\helpers\Html::beginTag("div", [
    'class' => 'sx-product-card h-100 to-cart-fly-wrapper '.\Yii::$app->adult->renderCssClass($model),
    'data'  => [
        'id' => $shopProduct->id,
    ],
]); ?>

<?

$isAdded = $card->isFavorite();
$isCompireAdded = $card->isCompared();
?>


<div class="sx-product-card--photo">
    <?php echo \Yii::$app->adult->renderBlocked($model); ?>

    <a href="<?= $card->getUrl(); ?>" data-pjax="0">
        <? if ($card->getImage()) : ?>
            <?php if (\Yii::$app->mobileDetect->isDesktop) : ?>

                <?php if ($this->theme->product_list_images == 1) : ?>
                    <?
                    \skeeks\cms\themes\unifyshop\assets\ProductListImagesAsset::register($this);
                    ?>
                    <div class="sx-list-images">
                        <?
                        $counter = 0;
                        foreach ($card->getImages() as $image) : ?>
                            <? $counter++;

                            $preview = \Yii::$app->imaging->getPreview($image,
                                new \skeeks\cms\components\imaging\filters\Thumbnail([
                                    'w'          => $this->theme->catalog_img_preview_width,
                                    'h'          => $this->theme->catalog_img_preview_height,
                                    'm'          => \Yii::$app->view->theme->catalog_img_preview_crop ? \Yii::$app->view->theme->catalog_img_preview_crop : \Imagine\Image\ManipulatorInterface::THUMBNAIL_INSET,
                                    'sx_preview' => \skeeks\cms\components\storage\SkeeksSuppliersCluster::IMAGE_PREVIEW_MEDIUM,
                                ]), $model->code
                            );
                            ?>
                            <? if ($counter < 6) : ?>
                                <img class="sx-list-image lazy"
                                     style="aspect-ratio: <?= $preview->cssAspectRatio; ?>;"
                                     src="<?php echo \Yii::$app->cms->image1px; ?>"
                                     data-src="<?= $preview->src; ?>"

                                     title="<?= \yii\helpers\Html::encode($card->getName()); ?>"
                                     alt="<?= \yii\helpers\Html::encode($card->getName()); ?>"/>
                            <? endif; ?>
                        <? endforeach; ?>
                    </div>


                <?php elseif ($this->theme->product_list_images == 2) : ?>

                    <?
                    \skeeks\cms\themes\unifyshop\assets\ProductListImagesV2Asset::register($this);

                    $preview = \Yii::$app->imaging->getPreview($card->getImage(),
                        new \skeeks\cms\components\imaging\filters\Thumbnail([
                            'w'          => $this->theme->catalog_img_preview_width,
                            'h'          => $this->theme->catalog_img_preview_height,
                            'm'          => \Yii::$app->view->theme->catalog_img_preview_crop ? \Yii::$app->view->theme->catalog_img_preview_crop : \Imagine\Image\ManipulatorInterface::THUMBNAIL_INSET,
                            'sx_preview' => \skeeks\cms\components\storage\SkeeksSuppliersCluster::IMAGE_PREVIEW_MEDIUM,
                        ]), $model->code
                    );

                    $secondImage = $card->getImages()[1] ?? null;


                    ?>
                    <img class="sx-product-image to-cart-fly-img lazy"
                         style="aspect-ratio: <?php echo $preview->cssAspectRatio; ?>;"
                         src="<?php echo \Yii::$app->cms->image1px; ?>"
                         data-src="<?= $preview->src; ?>"
                        <? if ($secondImage) : ?>

                            <?
                            $preview = \Yii::$app->imaging->getPreview($secondImage,
                                new \skeeks\cms\components\imaging\filters\Thumbnail([
                                    'w'          => $this->theme->catalog_img_preview_width,
                                    'h'          => $this->theme->catalog_img_preview_height,
                                    'm'          => \Yii::$app->view->theme->catalog_img_preview_crop ? \Yii::$app->view->theme->catalog_img_preview_crop : \Imagine\Image\ManipulatorInterface::THUMBNAIL_INSET,
                                    'sx_preview' => \skeeks\cms\components\storage\SkeeksSuppliersCluster::IMAGE_PREVIEW_MEDIUM,
                                ]), $model->code
                            );
                            ?>
                            data-second-src="<?php echo $preview->src; ?>"
                        <? endif; ?>
                         title="<?= \yii\helpers\Html::encode($card->getName()); ?>" alt="<?= \yii\helpers\Html::encode($card->getName()); ?>"/>

                <?php endif; ?>


            <?php else : ?>

                <?
                $preview = \Yii::$app->imaging->getPreview($card->getImage(),
                    new \skeeks\cms\components\imaging\filters\Thumbnail([
                        'w'          => $this->theme->catalog_img_preview_width,
                        'h'          => $this->theme->catalog_img_preview_height,
                        'm'          => \Yii::$app->view->theme->catalog_img_preview_crop ? \Yii::$app->view->theme->catalog_img_preview_crop : \Imagine\Image\ManipulatorInterface::THUMBNAIL_INSET,
                        'sx_preview' => \skeeks\cms\components\storage\SkeeksSuppliersCluster::IMAGE_PREVIEW_SMALL,
                    ]), $model->code
                );
                ?>
                <img class="sx-product-image to-cart-fly-img lazy"
                     style="aspect-ratio: <?php echo $preview->cssAspectRatio; ?>;"
                     src="<?php echo \Yii::$app->cms->image1px; ?>"
                     data-src="<?= $preview->src; ?>"
                     title="<?= \yii\helpers\Html::encode($card->getName()); ?>" alt="<?= \yii\helpers\Html::encode($card->getName()); ?>"/>
            <?php endif; ?>


        <? else : ?>
            <img class="img-fluid to-cart-fly-img" src="<?= \skeeks\cms\helpers\Image::getCapSrc(); ?>" alt="<?= $card->getName(); ?>">
        <? endif; ?>
    </a>
    <? if ($card->hasDiscount()) : ?>
        <? $percent = $card->getDiscountPercent(); ?>
        <? if ($percent) : ?>
            <div class="sx-product-card--sale">
                <div><span class="number">-<?= $percent; ?></span><span class="percent">%</span></div>
                <div class="caption">скидка</div>
            </div>
        <? endif; ?>

    <? endif; ?>

    <? if (\Yii::$app->shop->cmsContentPropertyStiker) : ?>
        <?
        /**
         * @var \skeeks\cms\models\CmsContentPropertyEnum[] $enumLabels
         */
        $enumLabels = $card->getLabels();
        if ($enumLabels) :
        ?>

            <div class="sx-labels">
                <? foreach ($enumLabels as $enum) : ?>
                    <div style="background: <?php echo $enum->color ? $enum->color : "green"; ?>" class="sx-product-label sx-product-label-<?php echo $enum->code; ?>"><?php echo $enum->value; ?></div>
                <? endforeach; ?>
            </div>
        <? endif; ?>
    <? endif; ?>

</div>


<div class="sx-product-card--info">
    <div>
    <? if (isset($shopProduct)) : ?>
        <div class="">
            <? if ($card->isPriceVisible()) : ?>
                <?
                $prefix = "";
                if ($card->isPriceFrom()) {
                    $prefix = \Yii::t('skeeks/unify-shop', 'from')." ";
                }
                ?>
                <? if ($card->hasOldPrice()) : ?>
                    <span class="new sx-new-price sx-list-new-price g-color-primary" data-amount="<?= $card->getPriceMoney()->getAmount(); ?>"><?= $prefix; ?><?= $card->getPriceMoney(); ?></span>
                    <span class="old sx-old-price sx-list-old-price" data-amount="<?= $card->getPriceMoney()->getAmount(); ?>"><?= $prefix; ?><?= $card->getOldPriceMoney(); ?></span>
                <? else : ?>
                    <? if ($card->hasPrice()) : ?>
                        <div class="new sx-new-price sx-list-new-price g-color-primary" data-amount="<?= $card->getPriceMoney()->getAmount(); ?>"><?= $prefix; ?><?= $card->getPriceMoney(); ?>
                            <? if ($this->theme->catalog_is_show_measure == 1) : ?>
                                <span class="sx-measure">/ <?= $card->getMeasureSymbol(); ?></span>
                            <? endif; ?>
                        </div>
                    <? endif; ?>

                    <?/* if ($shopProduct->measure_ratio_min != 1) : */?><!--
                        <?/*


                        $pr = clone $priceHelper->minMoney;
                        $pr->mul($shopProduct->measure_ratio_min);
                        */?>
                        <div class="new sx-new-price sx-list-new-price g-color-primary" data-toggle="tooltip" data-original-title="Минимальное количество для покупки" title="Минимальное количество для покупки"><?/*= $prefix; */?><?/*= $pr; */?>
                            <span class="sx-measure">/ <?/* echo $shopProduct->measure_ratio_min; */?> <?/*= $shopProduct->measure->symbol; */?></span>
                        </div>
                    --><?/* endif; */?>

                <? endif; ?>
            <? else : ?>
                <div class="new sx-new-price sx-list-new-price g-color-primary">&nbsp;</div>
            <? endif; ?>
        </div>
    <? endif; ?>
    <div class="sx-product-card--title">
        <a href="<?= $card->getUrl(); ?>" title="<?= $card->getOwnName(); ?>" data-pjax="0" class="sx-product-card--title-a sx-main-text-color g-text-underline--none--hover"><?= $card->getName(); ?></a>
    </div>
    </div>
    <? if (isset($shopProduct)) : ?>
        <div class="sx-product-card--actions">
            <? /* Ветки отличаются только пробелами: вывод прежний до байта. */ if ($card->isFreeCartAction()) : ?>

                <? if ($card->getAction() === $card::ACTION_CART) : ?>


                    <?= \yii\helpers\Html::tag('button', "<i class=\"icon cart\"></i>".\Yii::t('skeeks/unify-shop', 'To cart'), [
                        'class'   => 'btn btn-primary js-to-cart to-cart-fly-btn',
                        'type'    => 'button',
                        'onclick' => new \yii\web\JsExpression("sx.Shop.addProduct({$shopProduct->id}, 1); return false;"),
                    ]); ?>

                <? else : ?>
                    <?= \yii\helpers\Html::tag('a', "Подробнее", [
                        'class' => 'btn btn-primary',
                        'href'  => $card->getUrl(),
                        'data'  => ['pjax' => 0],
                    ]); ?>
                <? endif; ?>

            <? else : ?>
                <? if ($card->getAction() === $card::ACTION_CART) : ?>


                    <?= \yii\helpers\Html::tag('button', "<i class=\"icon cart\"></i>".\Yii::t('skeeks/unify-shop', 'To cart'), [
                        'class'   => 'btn btn-primary js-to-cart to-cart-fly-btn',
                        'type'    => 'button',
                        'onclick' => new \yii\web\JsExpression("sx.Shop.addProduct({$shopProduct->id}, 1); return false;"),
                    ]); ?>
                <? else : ?>
                    <?= \yii\helpers\Html::tag('a', "Подробнее", [
                        'class' => 'btn btn-primary',
                        'href'  => $card->getUrl(),
                        'data'  => ['pjax' => 0],
                    ]); ?>
                <? endif; ?>
            <? endif; ?>


            <div class="sx-product-additional-btns">

                <?php \skeeks\cms\themes\unifyshop\helpers\CompareIcon::register($this); ?><div class="sx-compire-product"
                     data-added-icon-class="icon-equalizer sx-added"
                     data-not-added-icon-class="icon-equalizer"
                     data-is-added="<?= (int)$isCompireAdded ?>"
                     data-product_id="<?= (int)$shopProduct->id ?>"
                >
                    <a href="#" target="Добавить товар к сравнению"  class="sx-compire-product-trigger" data-pjax="0">
                        <? if ($isCompireAdded) : ?>
                            <i class="icon-equalizer sx-added"></i>
                        <? else : ?>
                            <i class="icon-equalizer"></i>
                        <? endif; ?>
                    </a>
                </div>

                <div class="sx-favorite-product"
                     data-added-icon-class="fas fa-heart sx-added"
                     data-not-added-icon-class="far fa-heart"
                     data-is-added="<?= (int)$isAdded ?>"
                     data-product_id="<?= (int)$shopProduct->id ?>"
                >
                    <a href="#" target="Добавить товар в избранное" class="sx-favorite-product-trigger" data-pjax="0">
                        <? if ($isAdded) : ?>
                            <i class="fas fa-heart sx-added"></i>
                        <? else : ?>
                            <i class="far fa-heart"></i>
                        <? endif; ?>
                    </a>
                </div>


            </div>

        </div>
    <? endif; ?>
</div>
<? echo \yii\helpers\Html::endTag("div"); ?>
