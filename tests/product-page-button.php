<?php
// php -d short_open_tag=1 tests/product-page-button.php [template]
// Кнопку страницы товара — простого и выбранного варианта — решает карточка магазина (ProductCard::getAction()), своего расчёта цены у кнопки нет.
namespace skeeks\cms\shop\helpers {
    class ProductCard
    {
        const ACTION_CART = 'cart';
        const ACTION_MORE = 'more';
        public static $action;
        public static $asked = [];

        public function __construct($model)
        {
            self::$asked[] = $model;
        }

        public function getAction()
        {
            return self::$action;
        }
    }
}

namespace yii\web {
    class JsExpression
    {
        public $expression;

        public function __construct($expression)
        {
            $this->expression = $expression;
        }
    }
}

namespace yii\helpers {
    class Html
    {
        public static function tag($name, $content, $options)
        {
            return $options['onclick']->expression;
        }
    }
}

namespace {
    use skeeks\cms\shop\helpers\ProductCard;

    class Yii
    {
        public static function t($category, $message)
        {
            return $message;
        }
    }

    $source = str_replace("\r\n", "\n", file_get_contents($argv[1] ?? dirname(__DIR__).'/src/views/modules/cms/content-element/_product-price.php'));
    $check = static function ($condition, $message) {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    };
    preg_match_all('~<\? if \(\(new \\\\skeeks\\\\cms\\\\shop\\\\helpers\\\\ProductCard\(.*?<\? endif; \?>~s', $source, $found);
    $check(count($found[0]) === 2, 'Карточка магазина решает кнопку и у простого товара, и у варианта');
    $check(substr_count($source, 'sx.Shop.addProduct(') === 2, 'Кнопок «в корзину» две, и обе внутри решения карточки');
    $check(strpos($source, 'is_show_button_no_price') === false && strpos($source, 'minProductPrice->price == 0') === false, 'Своего расчёта цены у кнопки нет');

    $model = (object)['id' => 10];
    $offer = (object)['id' => 20];
    $shopProduct = (object)['id' => 10];
    $offerShopProduct = (object)['id' => 20];
    $shopOfferChooseHelper = (object)['offerCmsContentElement' => $offer];
    foreach ([[$found[0][0], $model, 10], [$found[0][1], $offer, 20]] as [$template, $asked, $id]) {
        foreach ([ProductCard::ACTION_CART, ProductCard::ACTION_MORE] as $action) {
            ProductCard::$action = $action;
            ProductCard::$asked = [];
            ob_start();
            eval('?>'.$template);
            $html = ob_get_clean();
            $isCart = strpos($html, "sx.Shop.addProduct({$id},") !== false;
            $isRequest = strpos($html, 'href="#sx-order"') !== false;
            $check(ProductCard::$asked === [$asked], "Товар {$id}: решение спрошено не о том товаре");
            $check($isCart === ($action === ProductCard::ACTION_CART) && $isRequest !== $isCart, "Товар {$id}, решение {$action}: кнопка не та");
        }
    }
    echo "OK: кнопку страницы товара и варианта решает карточка магазина.\n";
}
