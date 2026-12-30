<?php

namespace skeeks\cms\themes\unifyshop\helpers;

use skeeks\assets\unify\base\UnifyIconSimpleLineAsset;
use yii\web\View;

/**
 * Значок «Сравнить» в карточке и на странице товара. Его шрифт подключала только штатная шапка: со своей шапкой значок пропадал.
 */
class CompareIcon
{
    /** В конце страницы: штатная шапка к этому времени шрифт уже подключила, и порядок стилей у прежних страниц не меняется. */
    public static function register(View $view)
    {
        if (isset($view->params[self::class]) || \Yii::$app->request->isAjax) {
            return;
        }
        $view->params[self::class] = true;
        $view->on(View::EVENT_END_BODY, static function () use ($view) {
            UnifyIconSimpleLineAsset::register($view);
        });
    }
}
