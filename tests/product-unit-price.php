<?php
// php -d short_open_tag=1 tests/product-unit-price.php
// Единица цены в Offer: код берётся из справочника единиц (symbol_letter_intl), без кода и для штуки — не размечается;
// шаблон цены подключает блок единицы в обоих Offer (простой товар и выбранный вариант) со своей единицей товара.
namespace yii\helpers {
    if (!class_exists(Html::class, false)) {
        class Html
        {
            public static function encode($s)
            {
                return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            }
        }
    }
}

namespace {
    require dirname(__DIR__).'/src/helpers/ProductUnitPrice.php';

    use skeeks\cms\themes\unifyshop\helpers\ProductUnitPrice;

    $m = static function ($code, $symbol, $letter) {
        return (object)['code' => $code, 'symbol' => $symbol, 'symbol_letter_intl' => $letter];
    };
    $cases = [
        [$m('055', 'м2', 'MTK'), ['unitCode' => 'MTK', 'unitText' => 'м2']],
        [$m('006', 'м', ' mtr '), ['unitCode' => 'MTR', 'unitText' => 'м']],
        [$m('166', 'кг', 'KGM'), ['unitCode' => 'KGM', 'unitText' => 'кг']],
        [$m('796', 'шт', 'PCE'), null],
        [$m('778', 'упак', ''), null],
        [$m('778', 'упак', null), null],
        [$m('999', 'x', 'м2'), null],
        [null, null],
    ];
    foreach ($cases as $i => [$measure, $expected]) {
        $got = ProductUnitPrice::forMeasure($measure);
        if ($got !== $expected) {
            throw new RuntimeException("Случай {$i}: ".var_export($got, true).' вместо '.var_export($expected, true));
        }
    }

    // Блок единицы
    $render = static function ($unit) {
        $price = '3690.00';
        $currency = 'RUB';
        ob_start();
        include dirname(__DIR__).'/src/views/modules/cms/content-element/_product-unit-price.php';
        return ob_get_clean();
    };
    if (trim($render(null)) !== '') {
        throw new RuntimeException('Без единицы блок не должен выводиться');
    }
    $html = $render(['unitCode' => 'MTK', 'unitText' => 'м2']);
    foreach ([
        'itemprop="priceSpecification" itemscope itemtype="https://schema.org/UnitPriceSpecification"',
        '<meta itemprop="price" content="3690.00">',
        '<meta itemprop="priceCurrency" content="RUB">',
        'itemprop="referenceQuantity" itemscope itemtype="https://schema.org/QuantitativeValue"',
        '<meta itemprop="value" content="1">',
        '<meta itemprop="unitCode" content="MTK">',
        '<meta itemprop="unitText" content="м2">',
    ] as $needle) {
        if (strpos($html, $needle) === false) {
            throw new RuntimeException("Нет в блоке единицы: {$needle}");
        }
    }

    // Подключение в шаблоне цены: в обоих Offer, внутри условия разметки, со своей единицей товара
    $source = file_get_contents(dirname(__DIR__).'/src/views/modules/cms/content-element/_product-price.php');
    preg_match_all('/<\? if \(\$isOfferMarkup\) : \?>(.*?)<\? endif; \?>/s', $source, $offers);
    $measures = [];
    foreach ($offers[1] as $block) {
        if (preg_match('/_product-unit-price.*?ProductUnitPrice::forMeasure\((\$\w+)->measure\)/s', $block, $mm)) {
            $measures[] = $mm[1];
        }
    }
    if ($measures !== ['$shopProduct', '$offerShopProduct']) {
        throw new RuntimeException('Блок единицы должен быть в обоих Offer: '.implode(', ', $measures));
    }

    echo "OK: единица цены из справочника (MTK для м²), без кода и для штуки не размечается, блок в обоих Offer.\n";
}
