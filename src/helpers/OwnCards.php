<?php
/**
 * @link https://cms.skeeks.com/
 * @copyright Copyright (c) 2010 SkeekS
 * @license https://cms.skeeks.com/license/
 */

namespace skeeks\cms\themes\unifyshop\helpers;

use yii\web\View;

/**
 * Lists with a product card from a template of the site (ProductListCards). The grid of the theme has no gaps: the standard card keeps them inside
 * itself, and an own card, made for a block, does not. So the gap and the equal height are given here, and only to own cards.
 *
 * `--sx-card-gap` (16px by default) may be set in the common styles of the site. The class is repeated to win over the columns of `no-gutters`.
 */
class OwnCards
{
    /** Class of the wrapper around an own card. */
    const CSS_CLASS = 'sx-own-card';

    public static function register(View $view): void
    {
        $view->registerCss(<<<CSS
.sx-own-card.sx-own-card.sx-own-card { box-sizing: border-box; padding: calc(var(--sx-card-gap, 16px) / 2); }
.sx-own-card > [data-sx-item] { box-sizing: border-box; height: 100%; }
.sx-product-list:has(> .sx-own-card) { margin: 0 calc(var(--sx-card-gap, 16px) / -2); }
CSS
            , [], 'sx-own-cards');
        // The next page brings the cards alone: the script of an own card hears about them from the same event as in blocks.
        $view->registerJs(<<<JS
jQuery(document).off('scrollAndPagerRendered.sxCards').on('scrollAndPagerRendered.sxCards', function () {
    document.querySelectorAll('.sx-product-list').forEach(function (list) {
        var shown = Array.from(list.querySelectorAll('[data-sx-item]'), function (card) { return Number(card.getAttribute('data-sx-item').split(':').pop()); });
        list.dispatchEvent(new CustomEvent('sx:block:update', {bubbles: true, detail: {shown: shown}}));
    });
});
JS
            , View::POS_READY, 'sx-own-cards');
    }
}
