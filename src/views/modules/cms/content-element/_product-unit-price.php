<?php
/**
 * Единица цены внутри schema.org/Offer: «цена указана за 1 м²» и т.п.
 * Решение — helpers\ProductUnitPrice::forMeasure(); без надёжного кода единицы ничего не выводится.
 *
 * @link https://cms.skeeks.com/
 * @copyright Copyright (c) 2010 SkeekS
 * @license https://cms.skeeks.com/license/
 * @author Semenov Alexander <semenov@skeeks.com>
 */
/* @var $this yii\web\View */
/* @var $unit array|null ['unitCode' => string, 'unitText' => string] */
/* @var $price string цена за единицу, как в Offer.price */
/* @var $currency string */

use yii\helpers\Html;

if (!$unit) {
    return;
}
?>
<div itemprop="priceSpecification" itemscope itemtype="https://schema.org/UnitPriceSpecification" hidden>
    <meta itemprop="price" content="<?= Html::encode($price); ?>">
    <meta itemprop="priceCurrency" content="<?= Html::encode($currency); ?>">
    <div itemprop="referenceQuantity" itemscope itemtype="https://schema.org/QuantitativeValue">
        <meta itemprop="value" content="1">
        <meta itemprop="unitCode" content="<?= Html::encode($unit['unitCode']); ?>">
        <?php if ($unit['unitText'] !== '') : ?>
            <meta itemprop="unitText" content="<?= Html::encode($unit['unitText']); ?>">
        <?php endif; ?>
    </div>
</div>
