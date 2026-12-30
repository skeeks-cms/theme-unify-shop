<?php
/**
 * Шрифт значка «Сравнить» есть на странице с карточкой товара и без штатной шапки; на странице он один, в ответе на запрос из скрипта его нет.
 *   php tests/compare-icon.php /путь/vendor/autoload.php
 */
$autoload = $argv[1] ?? '/app/vendor/autoload.php';
require $autoload;
require dirname($autoload).'/yiisoft/yii2/Yii.php';
require_once dirname(__DIR__).'/src/helpers/CompareIcon.php';

use skeeks\assets\unify\base\UnifyIconSimpleLineAsset;
use skeeks\cms\themes\unifyshop\helpers\CompareIcon;

$assets = sys_get_temp_dir().'/compare-icon-'.uniqid();
mkdir($assets);
new yii\web\Application(['id' => 'compare-icon', 'basePath' => __DIR__, 'components' => [
    'request'      => ['cookieValidationKey' => 'test', 'scriptUrl' => '/index.php'],
    'assetManager' => ['basePath' => $assets, 'baseUrl' => '/assets', 'bundles' => [UnifyIconSimpleLineAsset::class => ['class' => UnifyIconSimpleLineAsset::class, 'sourcePath' => null, 'basePath' => $assets, 'baseUrl' => '/icons']]],
]]);
$bad = 0;
$check = static function (string $what, bool $is) use (&$bad): void {
    $bad += !$is;
    echo $is ? 'OK   ' : 'FAIL ', $what, "\n";
};
$page = static function (int $cards, bool $header = false): string {
    $view = new yii\web\View();
    Yii::$app->set('view', $view);
    ob_start();
    $view->beginPage();
    $view->head();
    $view->beginBody();
    $header && UnifyIconSimpleLineAsset::register($view);
    for ($i = 0; $i < $cards; $i++) {
        CompareIcon::register($view);
    }
    $view->endBody();
    $view->endPage();

    return ob_get_clean();
};
$count = static fn(string $html): int => substr_count($html, 'simple-line-icons.css');
$check('три карточки без штатной шапки: стиль один', $count($page(3)) === 1);
$check('с ней — тоже один', $count($page(3, true)) === 1);
$check('с ней страница прежняя до байта', $page(3, true) === $page(0, true));
$check('товаров нет — стиля нет', $count($page(0)) === 0);
Yii::$app->request->headers->set('X-Requested-With', 'XMLHttpRequest');
$check('ответ на запрос из скрипта — без стиля', $count($page(2)) === 0);

$views = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__).'/src/views', FilesystemIterator::SKIP_DOTS));
foreach ($views as $file) {
    $text = file_get_contents($file);
    if (str_contains($text, 'icon-equalizer')) {
        $check('подключает шрифт: '.basename($file), str_contains($text, 'CompareIcon::register($this)') || str_contains($text, 'UnifyIconSimpleLineAsset::register($this)'));
    }
}
rmdir($assets);
exit((int) (bool) $bad);
