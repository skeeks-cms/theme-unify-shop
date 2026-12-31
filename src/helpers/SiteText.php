<?php
/**
 * @link https://cms.skeeks.com/
 * @copyright Copyright (c) 2010 SkeekS
 * @license https://cms.skeeks.com/license/
 */

namespace skeeks\cms\themes\unifyshop\helpers;

/**
 * Text of a section or a collection, written by those who may edit the site: live blocks work in it as on ordinary pages.
 * A text without blocks is returned as it is, byte for byte.
 */
class SiteText
{
    /**
     * @param string|null $text
     */
    public static function html($text): string
    {
        $text = (string)$text;
        $request = \Yii::$app->request;
        // "Show more" takes only the cards from the next page: blocks of the text around them would be counted for nothing.
        $isNextPage = $request->isAjax && !$request->isPjax;

        return $isNextPage || !method_exists(\Yii::$app->skeeks, 'trustedHtml') ? $text : \Yii::$app->skeeks->trustedHtml($text);
    }
}
