<?php
/**
 * @link https://cms.skeeks.com/
 * @copyright Copyright (c) 2010 SkeekS
 * @license https://cms.skeeks.com/license/
 */

namespace skeeks\cms\themes\unifyshop\helpers;

use yii\web\View;

/**
 * Lists with a card from a template of the site (ListCards): products, brands, collections, sections. The grid of the theme has no gaps: the standard card keeps them inside
 * itself, and an own card, made for a block, does not. So the gap and the equal height are given here, and only to own cards.
 *
 * `--sx-card-gap` (16px by default) may be set in the common styles of the site. The class is repeated to win over the columns of `no-gutters`.
 */
class OwnCards
{
    /** Class of the wrapper around an own card. */
    const CSS_CLASS = 'sx-own-card';

    /**
     * Own cards in the grid of the theme, where the list is not a ListView.
     *
     * @param string[] $cards
     * @param string $columns classes of one column
     */
    public static function row(array $cards, string $columns): string
    {
        $html = '';
        foreach ($cards as $card) {
            $html .= '<div class="'.$columns.' '.self::CSS_CLASS.'">'.$card."</div>\n";
        }

        return '<div class="row no-gutters sx-own-list">'.$html.'</div>';
    }

    public static function register(View $view): void
    {
        $view->registerCss(<<<CSS
.sx-own-card.sx-own-card.sx-own-card { box-sizing: border-box; padding: calc(var(--sx-card-gap, 16px) / 2); }
.sx-own-card > [data-sx-item] { box-sizing: border-box; height: 100%; list-style: none; }
.sx-product-list:has(> .sx-own-card), .sx-brand-list:has(> .sx-own-card), .sx-own-list { margin: 0 calc(var(--sx-card-gap, 16px) / -2); }
.sx-brand-item-wrapper.sx-own-card { margin-bottom: 0; text-align: start; }
.sx-collection-list:has(> .sx-own-card) { margin: 0 calc(var(--sx-card-gap, 16px) / -2) !important; }
.sx-collection-list .sx-collection-list-item-wrapper.sx-own-card { margin: 0; padding: calc(var(--sx-card-gap, 16px) / 2) !important; }
CSS
            , [], 'sx-own-cards');
        // The next page brings the cards alone: the script of an own card hears about them from the same event as in blocks.
        $view->registerJs(<<<JS
jQuery(document).off('scrollAndPagerRendered.sxCards').on('scrollAndPagerRendered.sxCards', function () {
    document.querySelectorAll('.sx-product-list, .sx-brand-list, .sx-collection-list').forEach(function (list) {
        var shown = Array.from(list.querySelectorAll('[data-sx-item]'), function (card) { return Number(card.getAttribute('data-sx-item').split(':').pop()); });
        list.dispatchEvent(new CustomEvent('sx:block:update', {bubbles: true, detail: {shown: shown}}));
    });
});
JS
            , View::POS_READY, 'sx-own-cards');
    }
}
