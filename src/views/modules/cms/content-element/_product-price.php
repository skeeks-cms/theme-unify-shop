<?php
/**
 * @link https://cms.skeeks.com/
 * @copyright Copyright (c) 2010 SkeekS
 * @license https://cms.skeeks.com/license/
 * @author Semenov Alexander <semenov@skeeks.com>
 */
/* @var $this yii\web\View */
/* @var $model \skeeks\cms\shop\models\ShopCmsContentElement */
/* @var $shopOfferChooseHelper \skeeks\cms\shop\helpers\ShopOfferChooseHelper */
/* @var $shopProduct \skeeks\cms\shop\models\ShopProduct */
/* @var $priceHelper \skeeks\cms\shop\helpers\ProductPriceHelper */
\skeeks\cms\admin\assets\JqueryMaskInputAsset::register($this);
$this->registerJs(<<<JS
$("body").on("click", ".sx-not-select-offer", function() {
    var hasError = false;
    $("#sx-select-offer input").each(function() {
        if (!$(this).val()) {
            hasError = true;
            $(this).closest(".sx-choose-property-group").addClass("sx-need-select");
        }
    });
    if (hasError) {
        $(".sx-not-select-offer-message").show();
    } else {
        $(".sx-not-select-offer-message").hide();
    }
    return false;
});
JS
);
?>

<?= $this->render("@app/views/modules/cms/content-element/_product-rating", [
    'shopProduct' => $shopProduct,
]); ?>

<? if ($shopProduct->isSimpleProduct) : ?>

    <?

    //TODO: подумать сделать оптимальнее
    $shopStoreProducts = $shopProduct->getShopStoreProducts(\Yii::$app->shop->allStores)->all();
    $quantityAvailable = 0;
    if ($shopStoreProducts) {
        foreach ($shopStoreProducts as $shopStoreProduct) {
            $quantityAvailable = $quantityAvailable + $shopStoreProduct->quantity;
        }
    }


    $isShowPrice = false;
    if ($priceHelper && \Yii::$app->cms->cmsSite->shopSite->is_show_prices) {
        $isShowPrice = true;

        //нужно проверить наличие; если товары не в наличии разрешено класть в корзину, цену показываем всегда
        if (\Yii::$app->cms->cmsSite->shopSite->is_show_prices_only_quantity && !\Yii::$app->cms->cmsSite->shopSite->is_show_product_no_quantity) {

            if ($shopStoreProducts) {
                if ($quantityAvailable > 0) {

                    $isShowPrice = true;
                } else {
                    $isShowPrice = false;
                }
            } else {
                $isShowPrice = true;
            }

        }
    }

    /* Offer — только когда покупатель видит цену больше нуля: скрытую или нулевую цену поисковикам не передаём. */
    $isOfferMarkup = $isShowPrice && (float)$priceHelper->minMoney->amount > 0;

    ?>

    <div class="product-price"<? if ($isOfferMarkup) : ?> itemprop="offers" itemscope="" itemtype="http://schema.org/Offer"<? endif; ?>>


        <?php if ($shopProduct->shop_product_model_id && @$shopChooseJoinedProductsHelper) : ?>
            <?
            /*if (YII_ENV_DEV) {*/
            /*$shopChooseJoinedProductsHelper = new \skeeks\cms\shop\helpers\ShopChooseJoinedProductsHelper([
                'shopProduct'            => $shopProduct,
            ]);*/
            echo $shopChooseJoinedProductsHelper->render();
            /*}*/

            ?>
        <?php endif; ?>

        <? if ($isOfferMarkup) : ?>
        <link itemprop="url" href="<?= $model->absoluteUrl; ?>"/>
        <?php /* Цена в разметке — та же «Ваша цена» со скидками, что видит покупатель и что уходит в товарный фид. */ ?>
        <meta itemprop="price" content="<?= number_format((float)$priceHelper->minMoney->amount, 2, '.', ''); ?>">
        <meta itemprop="priceCurrency" content="<?= $priceHelper->minMoney->currency->code; ?>">
        <meta itemprop="priceValidUntil" content="<?= date('Y-m-d', strtotime('+1 week')); ?>">
        <?= $this->render("@app/views/modules/cms/content-element/_product-unit-price", [
            'unit'     => \skeeks\cms\themes\unifyshop\helpers\ProductUnitPrice::forMeasure($shopProduct->measure),
            'price'    => number_format((float)$priceHelper->minMoney->amount, 2, '.', ''),
            'currency' => $priceHelper->minMoney->currency->code,
        ]); ?>
        <? endif; ?>

        <?= $this->render("@app/views/modules/cms/content-element/_product-availability", [
            'availability' => \skeeks\cms\themes\unifyshop\helpers\ProductAvailability::forSite($shopStoreProducts),
            'markup'       => $isOfferMarkup,
        ]); ?>
        <? if ($isShowPrice) : ?>
            <? if ($priceHelper->hasDiscount) : ?>

                <span class="current ss-price sx-new-price h1 g-color-primary" title="Ваша цена, по которой вы можете купить товар" data-toggle="tooltip">
                    <?= $priceHelper->minMoney; ?>
                    <? if ($shopProduct->measure_ratio != 1) : ?>
                        / <?= $shopProduct->measure->symbol; ?>
                    <? endif; ?>
                </span>
                <span class="current ss-price sx-old-price h3" title="Базовая цена, доступная для всех" data-toggle="tooltip"><?= $priceHelper->basePrice->money; ?></span>
                <?
                $info = [];
                foreach ($priceHelper->applyedDiscounts as $shopDiscount) {
                    $info[] = $shopDiscount->notes;
                }

                if ($canViewTypePrices = \Yii::$app->shop->canViewTypePrices) {
                    foreach ($canViewTypePrices as $canViewTypePrice) {
                        $p = $shopProduct->getShopProductPrices()->andWhere(['type_price_id' => $canViewTypePrice->id])->one();
                        if ($p) {
                            $info[] = $p->money." — ".$canViewTypePrice->name;
                        }

                    }
                }
                $infoDisocount = implode("<br />", $info);
                ?>
                <span class="sx-price-info h4">
                            <i class="far fa-question-circle" title="<?php echo $infoDisocount; ?>" data-toggle="tooltip" data-html="true"></i>
                        </span>
            <? else: ?>
                <? if ((float)$priceHelper->minPrice->money->amount > 0) : ?>
                    <span class="current ss-price sx-new-price h1 g-color-primary" title="Ваша цена, по которой вы можете купить товар" data-toggle="tooltip">
                        <? /*= $priceHelper->minMoney->currency->baseCourse; */ ?><!--
                        --><? /*= $priceHelper->minMoney->amount; */ ?>

                        <?= $priceHelper->minMoney; ?>
                        <? if ($shopProduct->measure_ratio != 1) : ?>
                            / <?= $shopProduct->measure->symbol; ?>
                        <? endif; ?>
                    </span>

                    <?php if ($canViewTypePrices = \Yii::$app->shop->canViewTypePrices) : ?>
                        <?php foreach ($canViewTypePrices as $canViewTypePrice) : ?>
                            <?php
                            $p = $shopProduct->getShopProductPrices()->andWhere(['type_price_id' => $canViewTypePrice->id])->one();
                            ?>
                            <?php if ($p && $canViewTypePrice->id != $priceHelper->minPrice->type_price_id && (float)$p->money->amount > 0) : ?>
                                <div class="current ss-price h3 sx-new-price sx-second-price"><span title="<b><?php echo $canViewTypePrice->name; ?></b><br><?php echo $canViewTypePrice->description; ?>" data-html="true"
                                                                                                    data-toggle="tooltip"><?= $p->money; ?></span>
                                    <span class="sx-price-info h4" title="<b><?php echo $canViewTypePrice->name; ?></b><br><?php echo $canViewTypePrice->description; ?>" data-html="true" data-toggle="tooltip">
                                        <i class="far fa-question-circle"></i>
                                    </span>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                <? endif; ?>
            <? endif; ?>
        <? endif; ?>
    </div>

    <?php if (\Yii::$app->cms->cmsSite->shopSite->is_show_cart) : ?>
        <div class="sx-quantity-wrapper-box">
            <div class="sx-quantity-wrapper">
                <div class="d-flex flex-row">
                    <span class="d-flex flex-row sx-quantity-group sx-main-quantity-group">
                        <div class="my-auto sx-minus">-</div>
                        <div class="my-auto">
                            <input
                                    value="<?= $shopProduct->measure_ratio_min; ?>"
                                    class="form-control sx-quantity-input"
                                    data-measure_ratio="<?= $shopProduct->measure_ratio; ?>"
                                    data-measure_ratio_min="<?= $shopProduct->measure_ratio_min; ?>"
                            />
                        </div>
                        <div class="my-auto sx-plus">+</div>
                    </span>
                    <div class="my-auto sx-measure-symbol">
                        <?= $shopProduct->measure->symbol; ?>
                    </div>
                </div>
    
                <? if ($shopProduct->measure_matches_jsondata) : ?>
                    <?php
                        // Единицы пересчёта загружаем набором только для отображаемого блока.
                        $measureMatches = $shopProduct->measureMatches;
                        $matchedMeasures = $measureMatches
                            ? \skeeks\cms\measure\models\CmsMeasure::find()->where(['code' => array_keys($measureMatches)])->indexBy('code')->all()
                            : [];
                    ?>
                    <? foreach ($measureMatches as $code => $count) : ?>
                        <div class="d-flex flex-row">
                            <? $measure = $matchedMeasures[$code] ?? null; ?>
                            <? if ($shopProduct->measure_ratio >= $count) : ?>
    
                                <!--<div class="my-auto g-ml-10">
                                    =
                                </div>-->
                                <div class="my-auto d-flex flex-row">
                            <span class="d-flex flex-row sx-quantity-group sx-secondary-quantity-group">
                                <div class="my-auto sx-minus">-</div>
                                <div class="my-auto">
                                    <input
                                            value="<?
                                            if ($count / $shopProduct->measure_ratio >= 1) {
                                                echo $count / $shopProduct->measure_ratio;
                                            } else {
                                                echo round($shopProduct->measure_ratio / $count);
                                            }
                                            ?>"
                                            class="form-control sx-quantity-input"
                                            data-measure_ratio="<?
                                            if ($count / $shopProduct->measure_ratio >= 1) {
                                                echo $count / $shopProduct->measure_ratio;
                                            } else {
                                                echo round($shopProduct->measure_ratio / $count);
                                            }
                                            ?>"
                                            data-measure_ratio_min="<?
                                            if ($count / $shopProduct->measure_ratio >= 1) {
                                                echo $count / $shopProduct->measure_ratio;
                                            } else {
                                                echo round($shopProduct->measure_ratio / $count);
                                            }
                                            ?>"
                                    />
                                </div>
                                <div class="my-auto sx-plus">+</div>
                            </span>
                                    <div class="my-auto" style="margin-left: 10px;">
                                        <?= $measure->symbol; ?>
                                    </div>
                                </div>
                            <? else: ?>
                                <div class="my-auto g-ml-10" style="color: gray; font-size: 14px;">
                                    в 1 <?= $measure->symbol; ?> <?= $count; ?> <?= $shopProduct->measure->symbol; ?>
                                </div>
                            <? endif; ?>
                        </div>
    
    
                    <? endforeach; ?>
                <? endif; ?>
            </div>
            <?php if ($isShowPrice && $shopProduct->measure_ratio_min != 1 && $shopProduct->minProductPrice) : ?>
                <?php
                $totalMoney = clone $priceHelper->minMoney;
                $amount = $totalMoney->mul($shopProduct->measure_ratio_min)->amount;
                ?>
                <?
                $this->registerJs(<<<JS
$(".sx-quantity-input").on("change", function() {
    setTimeout(function() {
        
        var jFirst = $(".sx-quantity-input:eq(0)");
        
        var base = Number($(".sx-money-total").data("amount"));
        var qty = Number(jFirst.val());
    
        var total = base * qty;
    
        // округление до 2 знаков
        total = Number(total.toFixed(2));
    
        // форматирование (пример: русская локаль, без валюты)
        // копейки показываем, только если они есть: 16 164 и 6 981,70
        var hasKopecks = Math.round(total * 100) % 100 !== 0;
        var formatted = new Intl.NumberFormat("ru-RU", {
            minimumFractionDigits: hasKopecks ? 2 : 0,
            maximumFractionDigits: hasKopecks ? 2 : 0
        }).format(total);
    
        $(".sx-money-total").text(formatted);
    }, 300);
    
});
JS
);
                ?>
            
                <div class="sx-ravno my-auto h2">
                    =
                </div>
                <div class="sx-total-price my-auto h2">
                    
                     <span class="sx-money-total" data-amount="<?php echo $priceHelper->minMoney->amount ?>"><?php echo \Yii::$app->formatter->asDecimal($amount, round($amount * 100) % 100 ? 2 : 0); ?></span>
                     <span><?php echo \Yii::$app->money->currency_symbol; ?></span>
                </div>
            <?php endif; ?>
            
        </div>

        <?

        if (($quantityAvailable > 0 || !\Yii::$app->shop->allStores) || \Yii::$app->skeeks->site->shopSite->is_show_product_no_quantity) : ?>
            <div class="g-mt-10">
                <div class="control-group group-submit g-mb-15">
                    <div class="buttons-row ">
                        <? if (
                            ($shopProduct->minProductPrice && $shopProduct->minProductPrice->price == 0) || (!$shopProduct->minProductPrice)
                        ) : ?>
                            <? if (\Yii::$app->skeeks->site->shopSite->is_show_button_no_price) : ?>
                                <?= \yii\helpers\Html::tag('button', '<i class="icon-cart"></i> '.\Yii::t('skeeks/unify-shop', 'Add to cart'), [
                                    'class'   => 'btn btn-block btn-xxl btn-primary js-to-cart to-cart-fly-btn g-font-size-18',
                                    'type'    => 'button',
                                    'onclick' => new \yii\web\JsExpression("sx.Shop.addProduct({$shopProduct->id}, $('.sx-quantity-input').val()); return false;"),
                                ]); ?>
                            <? else : ?>
                                <a class="btn btn-block btn-xxl btn-primary g-font-size-18" href="#sx-order" data-toggle="modal">Оставить заявку</a>
                            <? endif; ?>
                        <? else : ?>
                            <?= \yii\helpers\Html::tag('button', '<i class="icon-cart"></i> '.\Yii::t('skeeks/unify-shop', 'Add to cart'), [
                                'class'   => 'btn btn-xxl btn-block btn-primary js-to-cart to-cart-fly-btn g-font-size-18',
                                'type'    => 'button',
                                'onclick' => new \yii\web\JsExpression("sx.Shop.addProduct({$shopProduct->id}, $('.sx-quantity-input').val()); return false;"),
                            ]); ?>
                        <? endif; ?>
                        <?= \yii\helpers\Html::button('Купить в 1 клик', [
                            'class'           => 'btn btn-xxl btn-block btn-secondary sx-buy-one-click-btn g-font-size-18 g-mt-10',
                            'type'            => 'button',
                            'data-product_id' => $shopProduct->id,
                        ]); ?>
                    </div>

                    <?
                    echo $this->render("@app/views/modules/cms/content-element/_product-quantity", [
                        'shopProduct'       => $shopProduct,
                        'shopStoreProducts' => $shopStoreProducts,
                    ]); ?>
                </div>
            </div>
        <? else : ?>
            <div class="g-mt-10">
                <div class="control-group group-submit g-mb-15">
                    <div class="buttons-row ">
                        <?= \skeeks\cms\shop\widgets\notice\NotifyProductEmailModalWidget::widget([
                            'view_file'        => '@app/views/widgets/NotifyProductEmailModalWidget/modalForm',
                            'product_id'       => $model->id,
                            'size'             => "modal-dialog-350",
                            'success_modal_id' => 'readySubscribeModal',
                            'id'               => 'modalWait',
                            'class'            => 'b-modal b-modal-wait',
                            //'header' => '<div class="b-modal__title h2">Жду товар</div>',
                            /*'closeButton' => [
                                    'tag'   => 'button',
                                    'class' => 'close',
                                    'label' => '1111111',
                                ],*/
                            'toggleButton'     => [
                                'label' => 'Уведомить о поступлении',
                                'style' => '',
                                'class' => 'btn btn-primary btn-block btn-grey-white btn-52 js-out-click-btn btn-xxl g-font-size-18',
                            ],
                        ]); ?>
                    </div>
                </div>
            </div>
        <? endif; ?>
    <?php else : ?>

        <a class="btn btn-block btn-xxl btn-primary g-font-size-18" href="#sx-order-1" data-toggle="modal">
            <? \skeeks\cms\cmsWidgets\text\TextCmsWidget::beginWidget('unify_order_text'); ?>
            Оставить заявку
            <? \skeeks\cms\cmsWidgets\text\TextCmsWidget::end(); ?>
        </a>


        <?
        $modal = \yii\bootstrap\Modal::begin([
            'header'       => 'Оставить заявку',
            'id'           => 'sx-order-1',
            'toggleButton' => false,
            'size'         => \yii\bootstrap\Modal::SIZE_DEFAULT,
        ]);
        ?>
        <?= \skeeks\modules\cms\form2\cmsWidgets\form2\FormWidget::widget([
            'form_code' => 'callback',
            'namespace' => 'product-callback',
            'viewFile'  => 'with-messages'
            //'viewFile' => '@app/views/widgets/FormWidget/fiz-connect'
        ]); ?>

        <?
        $modal::end();
        ?>
    <?php endif; ?>


<? elseif ($shopProduct->isOffersProduct || $shopProduct->isOfferProduct) : ?>

    <? if ($shopOfferChooseHelper->offerCmsContentElement) : ?>

        <?
        $offerShopProduct = $shopOfferChooseHelper->offerCmsContentElement->shopProduct;
        $priceHelper = \Yii::$app->shop->cart->getProductPriceHelper($shopOfferChooseHelper->offerCmsContentElement);


        //TODO: подумать сделать оптимальнее
        $shopStoreProducts = $offerShopProduct->getShopStoreProducts(\Yii::$app->shop->allStores)->all();
        $quantityAvailable = 0;
        if ($shopStoreProducts) {
            foreach ($shopStoreProducts as $shopStoreProduct) {
                $quantityAvailable = $quantityAvailable + $shopStoreProduct->quantity;
            }
        }

        $isShowPrice = false;
        if ($priceHelper && \Yii::$app->cms->cmsSite->shopSite->is_show_prices) {
            $isShowPrice = true;

            //нужно проверить наличие; если товары не в наличии разрешено класть в корзину, цену показываем всегда
            if (\Yii::$app->cms->cmsSite->shopSite->is_show_prices_only_quantity && !\Yii::$app->cms->cmsSite->shopSite->is_show_product_no_quantity) {

                if ($shopStoreProducts) {
                    if ($quantityAvailable > 0) {
                        $isShowPrice = true;
                    } else {
                        $isShowPrice = false;
                    }
                } else {
                    $isShowPrice = true;
                }

            }
        }

        /* Offer — только когда покупатель видит цену больше нуля: скрытую или нулевую цену поисковикам не передаём. */
        $isOfferMarkup = $isShowPrice && (float)$priceHelper->minMoney->amount > 0;

        ?>


        <div class="product-price"<? if ($isOfferMarkup) : ?> itemprop="offers" itemscope="" itemtype="http://schema.org/Offer"<? endif; ?>>
            <? if ($isOfferMarkup) : ?>
            <link itemprop="url" href="<?= $model->absoluteUrl; ?>"/>
            <?php /* Цена в разметке — та же «Ваша цена» со скидками, что видит покупатель и что уходит в товарный фид. */ ?>
            <meta itemprop="price" content="<?= number_format((float)$priceHelper->minMoney->amount, 2, '.', ''); ?>">
            <meta itemprop="priceCurrency" content="<?= $priceHelper->minMoney->currency->code; ?>">
            <meta itemprop="priceValidUntil" content="<?= date('Y-m-d', strtotime('+1 week')); ?>">
            <?= $this->render("@app/views/modules/cms/content-element/_product-unit-price", [
                'unit'     => \skeeks\cms\themes\unifyshop\helpers\ProductUnitPrice::forMeasure($offerShopProduct->measure),
                'price'    => number_format((float)$priceHelper->minMoney->amount, 2, '.', ''),
                'currency' => $priceHelper->minMoney->currency->code,
            ]); ?>
            <? endif; ?>
            <?= $this->render("@app/views/modules/cms/content-element/_product-availability", [
                'availability' => \skeeks\cms\themes\unifyshop\helpers\ProductAvailability::forSite($shopStoreProducts),
                'markup'       => $isOfferMarkup,
            ]); ?>
            <? if ($isShowPrice) : ?>
                <? if ($priceHelper->hasDiscount) : ?>
                    <span class="current ss-price sx-new-price h1 g-color-primary" title="Ваша цена, по которой вы можете купить товар" data-toggle="tooltip"><?= $priceHelper->minMoney; ?></span>
                    <span class="current ss-price sx-old-price h3" title="Базовая цена, доступная для всех" data-toggle="tooltip"><?= $priceHelper->basePrice->money; ?></span>
                    <?
                    $info = [];
                    foreach ($priceHelper->applyedDiscounts as $shopDiscount) {
                        $info[] = $shopDiscount->notes;
                    }

                    if ($canViewTypePrices = \Yii::$app->shop->canViewTypePrices) {
                        foreach ($canViewTypePrices as $canViewTypePrice) {
                            $p = $shopProduct->getShopProductPrices()->andWhere(['type_price_id' => $canViewTypePrice->id])->one();
                            if ($p) {
                                $info[] = $p->money." — ".$canViewTypePrice->name;
                            }

                        }
                    }
                    $infoDisocount = implode("<br />", $info);
                    ?>
                    <span class="sx-price-info h4">
                            <i class="far fa-question-circle" title="<?php echo $infoDisocount; ?>" data-toggle="tooltip" data-html="true"></i>
                        </span>
                <? else: ?>
                    <? if ((float)$priceHelper->minPrice->money->amount > 0) : ?>
                        <span class="current ss-price sx-new-price h1 g-color-primary" title="Ваша цена, по которой вы можете купить товар" data-toggle="tooltip"><?= $priceHelper->minMoney; ?></span>

                        <?php if ($canViewTypePrices = \Yii::$app->shop->canViewTypePrices) : ?>
                            <?php foreach ($canViewTypePrices as $canViewTypePrice) : ?>
                                <?php
                                $p = $offerShopProduct->getShopProductPrices()->andWhere(['type_price_id' => $canViewTypePrice->id])->one();
                                ?>
                                <?php if ($p && $canViewTypePrice->id != $priceHelper->minPrice->type_price_id) : ?>
                                    <div class="current ss-price h3 sx-new-price sx-second-price"><span title="<b><?php echo $canViewTypePrice->name; ?></b><br><?php echo $canViewTypePrice->description; ?>"
                                                                                                        data-html="true" data-toggle="tooltip"><?= $p->money; ?></span>
                                        <span class="sx-price-info h4" title="<b><?php echo $canViewTypePrice->name; ?></b><br><?php echo $canViewTypePrice->description; ?>" data-html="true" data-toggle="tooltip">
                                            <i class="far fa-question-circle"></i>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>

                    <? endif; ?>
                <? endif; ?>
            <? endif; ?>
        </div>

        <?= $shopOfferChooseHelper->render(); ?>


        <?php if (\Yii::$app->cms->cmsSite->shopSite->is_show_cart) : ?>
            <?


            if (($quantityAvailable > 0 || !\Yii::$app->shop->allStores) || \Yii::$app->skeeks->site->shopSite->is_show_product_no_quantity) : ?>


                <div class="sx-quantity-wrapper">
                    <div class="d-flex flex-row">
                <span class="d-flex flex-row sx-quantity-group">
                    <div class="my-auto sx-minus">-</div>
                    <div class="my-auto">
                        <input
                                value="<?= $offerShopProduct->measure_ratio_min; ?>"
                                class="form-control sx-quantity-input"
                                data-measure_ratio="<?= $offerShopProduct->measure_ratio; ?>"
                                data-measure_ratio_min="<?= $offerShopProduct->measure_ratio_min; ?>"
                        />
                    </div>
                    <div class="my-auto sx-plus">+</div>
                </span>
                        <div class="my-auto sx-measure-symbol">
                            <?= $offerShopProduct->measure->symbol; ?>
                        </div>
                    </div>

                    <? if ($shopProduct->measure_matches_jsondata) : ?>
                        <?php
                        // Единицы пересчёта загружаем набором только для отображаемого блока.
                        $measureMatches = $shopProduct->measureMatches;
                        $matchedMeasures = $measureMatches
                            ? \skeeks\cms\measure\models\CmsMeasure::find()->where(['code' => array_keys($measureMatches)])->indexBy('code')->all()
                            : [];
                    ?>
                    <? foreach ($measureMatches as $code => $count) : ?>
                            <? $measure = $matchedMeasures[$code] ?? null; ?>
                            <? if ($shopProduct->measure_ratio >= $count) : ?>
                                <div class="my-auto g-ml-10">
                                    =
                                </div>
                                <div class="my-auto g-ml-10 d-flex flex-row">
                        <span class="d-flex flex-row sx-quantity-group sx-secondary-quantity-group">
                            <div class="my-auto sx-minus">-</div>
                            <div class="my-auto">
                                <input
                                        value="<?
                                        if ($count / $shopProduct->measure_ratio >= 1) {
                                            echo $count / $shopProduct->measure_ratio;
                                        } else {
                                            echo round($shopProduct->measure_ratio / $count);
                                        }
                                        ?>"
                                        class="form-control sx-quantity-input"
                                        data-measure_ratio="<?
                                        if ($count / $shopProduct->measure_ratio >= 1) {
                                            echo $count / $shopProduct->measure_ratio;
                                        } else {
                                            echo round($shopProduct->measure_ratio / $count);
                                        }
                                        ?>"
                                        data-measure_ratio_min="<?
                                        if ($count / $shopProduct->measure_ratio >= 1) {
                                            echo $count / $shopProduct->measure_ratio;
                                        } else {
                                            echo round($shopProduct->measure_ratio / $count);
                                        }
                                        ?>"
                                />
                            </div>
                            <div class="my-auto sx-plus">+</div>
                        </span>
                                    <div class="my-auto g-ml-10">
                                        <?= $measure->symbol; ?>
                                    </div>
                                </div>
                            <? else: ?>
                                <div class="my-auto g-ml-10" style="color: gray; font-size: 12px;">
                                    в 1 <?= $measure->symbol; ?> <?= $count; ?> <?= $shopProduct->measure->symbol; ?>
                                </div>
                            <? endif; ?>
                        <? endforeach; ?>
                    <? endif; ?>
                </div>


                <div class="g-mt-10">
                    <div class="control-group group-submit g-mb-15">
                        <div class="buttons-row ">
                            <? if ($offerShopProduct->minProductPrice && $offerShopProduct->minProductPrice->price == 0) : ?>
                                <? if (\Yii::$app->skeeks->site->shopSite->is_show_button_no_price) : ?>
                                    <?= \yii\helpers\Html::tag('button', '<i class="icon-cart"></i> '.\Yii::t('skeeks/unify-shop', 'Add to cart'), [
                                        'class'   => 'btn btn-xxl btn-block btn-primary js-to-cart to-cart-fly-btn g-font-size-18',
                                        'type'    => 'button',
                                        'onclick' => new \yii\web\JsExpression("sx.Shop.addProduct({$offerShopProduct->id}, $('.sx-quantity-input').val()); return false;"),
                                    ]); ?>
                                <? else : ?>
                                    <a class="btn btn-xxl btn-block btn-block btn-primary g-font-size-18" href="#sx-order" data-toggle="modal">Оставить заявку</a>
                                <? endif; ?>
                            <? else : ?>
                                <?= \yii\helpers\Html::tag('button', '<i class="icon-cart"></i> '.\Yii::t('skeeks/unify-shop', 'Add to cart'), [
                                    'class'   => 'btn btn-xxl btn-block btn-primary js-to-cart to-cart-fly-btn g-font-size-18',
                                    'type'    => 'button',
                                    'onclick' => new \yii\web\JsExpression("sx.Shop.addProduct({$offerShopProduct->id}, $('.sx-quantity-input').val()); return false;"),
                                ]); ?>
                            <? endif; ?>
                            <?= \yii\helpers\Html::button('Купить в 1 клик', [
                                'class'           => 'btn btn-xxl btn-block btn-secondary sx-buy-one-click-btn g-font-size-18 g-mt-10',
                                'type'            => 'button',
                                'data-product_id' => $offerShopProduct->id,
                            ]); ?>
                        </div>

                        <?
                        echo $this->render("@app/views/modules/cms/content-element/_product-quantity", [
                            'shopProduct'       => $offerShopProduct,
                            'shopStoreProducts' => $shopStoreProducts,
                        ]); ?>
                    </div>
                </div>


            <? else : ?>
                <div class="g-mt-10">
                    <div class="control-group group-submit g-mb-15">
                        <div class="buttons-row ">
                            <?= \skeeks\cms\shop\widgets\notice\NotifyProductEmailModalWidget::widget([
                                'view_file'        => '@app/views/widgets/NotifyProductEmailModalWidget/modalForm',
                                'product_id'       => $offerShopProduct->id,
                                'size'             => "modal-dialog-350",
                                'success_modal_id' => 'readySubscribeModal',
                                'id'               => 'modalWait',
                                'class'            => 'b-modal b-modal-wait',
                                'toggleButton'     => [
                                    'label' => 'Уведомить о поступлении',
                                    'style' => '',
                                    'class' => 'btn btn-primary btn-block btn-xxl btn-grey-white btn-52 js-out-click-btn g-font-size-18',
                                ],
                            ]); ?>
                        </div>


                    </div>
                </div>
<? endif; ?>

        <?php else : ?>

            <a class="btn btn-block btn-xxl btn-primary g-font-size-18" href="#sx-order-1" data-toggle="modal">
                <? \skeeks\cms\cmsWidgets\text\TextCmsWidget::beginWidget('unify_order_text'); ?>
                Оставить заявку
                <? \skeeks\cms\cmsWidgets\text\TextCmsWidget::end(); ?>
            </a>


            <?
            $modal = \yii\bootstrap\Modal::begin([
                'header'       => 'Оставить заявку',
                'id'           => 'sx-order-1',
                'toggleButton' => false,
                'size'         => \yii\bootstrap\Modal::SIZE_DEFAULT,
            ]);
            ?>
            <?= \skeeks\modules\cms\form2\cmsWidgets\form2\FormWidget::widget([
                'form_code' => 'callback',
                'namespace' => 'product-callback',
                'viewFile'  => 'with-messages'
                //'viewFile' => '@app/views/widgets/FormWidget/fiz-connect'
            ]); ?>

            <?
            $modal::end();
            ?>
        <?php endif; ?>

    <? else : ?>
        <?php /* Модификация не выбрана: цены и наличия конкретного предложения нет — Offer не размечаем. */ ?>
        <div class="product-price g-mb-10">
            <? if ($priceHelper && \Yii::$app->cms->cmsSite->shopSite->is_show_prices) : ?>
                <div class="">
                    <? if ($priceHelper->hasDiscount) : ?>
                        <span class="current ss-price h1 sx-new-price g-color-primary" title="Ваша цена, по которой вы можете купить товар" data-toggle="tooltip"><?= \Yii::t('skeeks/unify-shop',
                                'from'); ?> <?= $priceHelper->minMoney; ?></span>
                        <span class="current ss-price h3 sx-old-price" title="Базовая цена, доступная для всех" data-toggle="tooltip"><?= \Yii::t('skeeks/unify-shop',
                                'from'); ?> <?= $priceHelper->basePrice->money; ?></span>
                        <?
                        $info = [];
                        foreach ($priceHelper->applyedDiscounts as $shopDiscount) {
                            $info[] = $shopDiscount->notes;
                        }

                        if ($canViewTypePrices = \Yii::$app->shop->canViewTypePrices) {
                            foreach ($canViewTypePrices as $canViewTypePrice) {
                                $p = $shopProduct->getShopProductPrices()->andWhere(['type_price_id' => $canViewTypePrice->id])->one();
                                if ($p) {
                                    $info[] = $p->money." — ".$canViewTypePrice->name;
                                }
                            }
                        }
                        $infoDisocount = implode("<br />", $info);
                        ?>
                        <span class="sx-price-info h4">
                            <i class="far fa-question-circle" title="<?php echo $infoDisocount; ?>" data-toggle="tooltip" data-html="true"></i>
                        </span>
                    <? else: ?>
                        <? if ((float)$priceHelper->minPrice->money->amount > 0) : ?>
                            <span class="current ss-price h1 sx-new-price g-color-primary" title="Ваша цена, по которой вы можете купить товар" data-toggle="tooltip"><?= \Yii::t('skeeks/unify-shop',
                                    'from'); ?> <?= $priceHelper->minMoney; ?></span>

                            <?php if ($canViewTypePrices = \Yii::$app->shop->canViewTypePrices) : ?>
                                <?php foreach ($canViewTypePrices as $canViewTypePrice) : ?>
                                    <?php
                                    $p = $shopProduct->getShopProductPrices()->andWhere(['type_price_id' => $canViewTypePrice->id])->one();
                                    ?>
                                    <?php if ($p && $canViewTypePrice->id != $priceHelper->minPrice->type_price_id) : ?>
                                        <div class="current ss-price h3 sx-new-price sx-second-price"><span title="<b><?php echo $canViewTypePrice->name; ?></b><br><?php echo $canViewTypePrice->description; ?>"
                                                                                                            data-html="true" data-toggle="tooltip"><?= \Yii::t('skeeks/unify-shop', 'from'); ?> <?= $p->money; ?></span>
                                            <span class="sx-price-info h4" title="<b><?php echo $canViewTypePrice->name; ?></b><br><?php echo $canViewTypePrice->description; ?>" data-html="true" data-toggle="tooltip">
                                                <i class="far fa-question-circle"></i>
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            <?php endif; ?>

                        <? endif; ?>
                    <? endif; ?>
                </div>
            <? endif; ?>
        </div>
        <?= $shopOfferChooseHelper->render(); ?>

        <div class="g-mt-10">
            <div class="sx-not-select-offer-message" style="display: none; color: red; text-align: center; padding-bottom: 5px;">Уточните ваш выбор</div>
            <div class="control-group group-submit g-mb-15">
                <div class="buttons-row ">
                    <?= \yii\helpers\Html::tag('button', '<i class="icon-cart"></i> '.\Yii::t('skeeks/unify-shop', 'Add to cart'), [
                        'class' => 'btn btn-xxl btn-block btn-primary g-font-size-18 disabled sx-not-select-offer',
                        'type'  => 'button',
                    ]); ?>
                </div>
            </div>
        </div>
    <? endif; ?>


<? endif; ?>

<div class="modal fade" id="sx-buy-one-click-modal" tabindex="-1" role="dialog" aria-labelledby="sx-buy-one-click-title" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="sx-buy-one-click-form" class="modal-content">
            <input type="hidden" id="sx-buy-one-click-product-id" name="product_id" value="">
            <input type="hidden" id="sx-buy-one-click-quantity" name="quantity" value="">
            <div class="modal-header">
                <h5 class="modal-title" id="sx-buy-one-click-title">Купить в 1 клик</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Закрыть">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="sx-buy-one-click-phone">Телефон</label>
                    <input type="text" id="sx-buy-one-click-phone" class="form-control" name="phone" placeholder="+7 ___ ___-__-__" autocomplete="tel" required>
                    <div class="invalid-feedback sx-buy-one-click-error"></div>
                </div>
                <div class="form-group form-check">
                    <input type="checkbox" id="sx-buy-one-click-personal-data" class="form-check-input" name="personal_data" value="1" required>
                    <label class="form-check-label" for="sx-buy-one-click-personal-data">
                        <?php if (method_exists(\Yii::$app->legal, 'getConsentCheckboxText')) : ?>
                            <?php echo \Yii::$app->legal->consentCheckboxText; ?> *
                        <?php else : ?>
                            Я принимаю <a href="<?php echo \yii\helpers\Url::to(['/cms/legal/personal-data']); ?>" target="_blank" rel="noopener" data-pjax="0">условия обработки персональных данных</a> *
                        <?php endif; ?>
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Отмена</button>
                <button type="submit" class="btn btn-primary sx-buy-one-click-submit">Отправить</button>
            </div>
        </form>
    </div>
</div>

<?php
$this->registerJs(<<<JS
sx.onReady(function() {
    var jModal = $("#sx-buy-one-click-modal");
    var jForm = $("#sx-buy-one-click-form");
    var jPhone = $("#sx-buy-one-click-phone");
    var jSubmit = $(".sx-buy-one-click-submit", jForm);
    var jError = $(".sx-buy-one-click-error", jForm);

    if (jPhone.mask) {
        jPhone.mask("+7 999 999-99-99");
    }

    $("body").on("click", ".sx-buy-one-click-btn", function() {
        var productId = $(this).data("product_id");
        var quantity = $(".sx-main-quantity-group .sx-quantity-input:eq(0)").val() || $(".sx-quantity-input:eq(0)").val() || 1;

        $("#sx-buy-one-click-product-id").val(productId);
        $("#sx-buy-one-click-quantity").val(quantity);
        jError.text("").hide();
        jPhone.removeClass("is-invalid");
        jModal.modal("show");
    });

    jForm.on("submit", function(e) {
        e.preventDefault();

        if (this.checkValidity && !this.checkValidity()) {
            if (this.reportValidity) {
                this.reportValidity();
            }
            return;
        }

        var phone = jPhone.val();
        var ajax = sx.Shop.createAjaxBuyOneClick(
            $("#sx-buy-one-click-product-id").val(),
            $("#sx-buy-one-click-quantity").val(),
            phone
        );

        jSubmit.prop("disabled", true);
        jError.text("").hide();
        jPhone.removeClass("is-invalid");

        ajax.onSuccess(function(e, data) {
            if (!data.response.success) {
                var message = data.response.message ? data.response.message : "Не удалось создать заказ";
                jError.text(message).show();
                jPhone.addClass("is-invalid");
                jSubmit.prop("disabled", false);
                return;
            }

            if (data.response.redirect) {
                window.location.href = data.response.redirect;
            } else {
                jModal.modal("hide");
            }
        });

        ajax.onError(function(e, data) {
            var message = data.response && data.response.message ? data.response.message : "Не удалось создать заказ";
            jError.text(message).show();
            jPhone.addClass("is-invalid");
            jSubmit.prop("disabled", false);
        });

        ajax.execute();
    });

    jModal.on("hidden.bs.modal", function() {
        jSubmit.prop("disabled", false);
    });
});
JS
);
?>
