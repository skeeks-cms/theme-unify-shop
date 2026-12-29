<?php
/**
 * Штатная карточка товара — только вёрстка: цену, скидку, остаток и кнопку решает skeeks\cms\shop\helpers\ProductCard.
 *
 * - в шаблоне нет ни одного правила магазина, прежнего расчёта «на случай старого cms-shop» нет;
 * - composer.json требует выпуск магазина, в котором ProductCard есть;
 * - шаблон зовёт только открытые методы ProductCard;
 * - списки, слайдер и сравнение загружают данные карточек разом и передают их карточке.
 *
 * php -d short_open_tag=1 tests/product-list-item.php [путь к пакету cms-shop]
 */
$check = static function ($ok, $message) {
    if (!$ok) {
        throw new RuntimeException('FAIL: '.$message);
    }
};
$theme = dirname(__DIR__);
$code = '';
foreach (token_get_all(file_get_contents($theme.'/src/views/products/product-list-item.php')) as $token) {
    if (!is_array($token) || !in_array($token[0], [T_COMMENT, T_DOC_COMMENT, T_INLINE_HTML], true)) {
        $code .= is_array($token) ? $token[1] : $token;
    }
}
foreach (['shopSite', 'priceHelper', 'minMoney', 'basePrice', 'percent *', 'quantity', 'StoreProducts', 'allStores', 'main_cce_id', 'isOffersProduct', 'isOfferProduct', 'getProductPriceHelper', 'getShopFavoriteProducts', 'getCmsCompareElements', 'class_exists'] as $rule) {
    $check(stripos($code, $rule) === false, "в карточке осталось правило магазина: $rule");
}
$check(substr_count($code, 'new \skeeks\cms\shop\helpers\ProductCard($model, $cardData ?? null)') === 1, 'карточка считается один раз и получает данные списка');

$require = json_decode(file_get_contents($theme.'/composer.json'), true)['require']['skeeks/cms-shop'];
$check(preg_match('~^\^3\.2\.7\.(\d+) \|\| dev-master$~', $require, $m) && $m[1] >= 58, "требование к магазину: $require");

$class = file_get_contents(($argv[1] ?? $theme.'/../cms-shop').'/src/helpers/ProductCard.php');
preg_match_all('~\$card->(\w+)\(~', $code, $calls);
$check(count($calls[1]) > 10, 'шаблон берёт ответы у ProductCard');
foreach (array_unique($calls[1]) as $method) {
    $check(strpos($class, "public function $method(") !== false, "у ProductCard нет метода $method");
}
foreach (['products/product-list', 'widgets/ContentElementsCmsWidget/products-stick', 'modules/shop/compare/index'] as $view) {
    $list = file_get_contents("$theme/src/views/$view.php");
    $check(substr_count($list, 'ProductCardData::load(') === 1 && strpos($list, "'cardData' => \$cardData") !== false, "$view: данные карточек не загружаются разом");
    $check(strpos($list, 'class_exists') === false, "$view: осталась ветка для старого cms-shop");
}
$check(strpos(file_get_contents($theme.'/src/views/modules/shop/favorite/index.php'), "with(['image', 'images'])") !== false, 'избранное: фотографии читаются у каждого товара');
echo 'OK: правил магазина в карточке нет, методов ProductCard '.count(array_unique($calls[1])).", требование $require\n";
