<?php
/**
 * Узкая закреплённая полоса сравнения «фото и название»: только со своей карточкой товара. Колонки — те же, что у характеристик, и сдвигает их тот же
 * скрипт страницы: он двигает всё с классом sx-prop-values.
 *
 * @var $this yii\web\View
 * @var $elements \skeeks\cms\shop\models\ShopCmsContentElement[]
 * @var $cardData \skeeks\cms\shop\helpers\ProductCardData
 */
?>
<div class="sx-compare-bar" aria-hidden="true">
    <div class="sx-compare-bar--in">
        <div class="sx-prop-values">
            <?php foreach ($elements as $element) : ?>
                <?php
                $card = new \skeeks\cms\shop\helpers\ProductCard($element, $cardData);
                // Закрытый товар 18+ и в полосе остаётся без фото.
                $image = \Yii::$app->adult->isBlocked($element) ? null : $card->getImage();
                ?>
                <div class="sx-product-property-value">
                    <a href="<?= $card->getUrl(); ?>" tabindex="-1" data-pjax="0">
                        <?php if ($image) : ?>
                            <img src="<?= \Yii::$app->imaging->thumbnailUrlOnRequest($image->src, new \skeeks\cms\components\imaging\filters\Thumbnail([
                                'w' => 96,
                                'h' => 96,
                                'm' => \Imagine\Image\ManipulatorInterface::THUMBNAIL_INSET,
                            ]), $element->code); ?>" alt="" width="48" height="48">
                        <?php endif; ?>
                        <span><?= \yii\helpers\Html::encode($card->getName()); ?></span>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php
$this->registerCss(<<<CSS
/* Карточки — вровень с характеристиками и полосой: штатные сдвинуты на 7 пикселей. */
.sx-compare-own .sx-elements {
    margin-left: 0 !important;
    margin-right: 0 !important;
}
.sx-compare-bar {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    z-index: 9999;
    visibility: hidden;
    transform: translateY(-100%);
    transition: transform 0.2s ease, visibility 0.2s;
    background: var(--bg-color, #fff);
    box-shadow: 0 5px 10px -6px rgba(0, 0, 0, 0.3);
}
.sx-compare-bar.sx-shown {
    visibility: visible;
    transform: none;
}
.sx-compare-bar--in {
    overflow: hidden;
    padding: 6px 0;
}
.sx-compare-bar a {
    display: flex;
    align-items: center;
    gap: 8px;
    height: 48px;
    color: inherit;
    font-size: 0.8rem;
    line-height: 1.2;
    text-decoration: none;
}
.sx-compare-bar img {
    flex: none;
    width: 48px;
    height: 48px;
    object-fit: contain;
}
.sx-compare-bar span {
    display: -webkit-box;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 3;
    overflow: hidden;
    overflow-wrap: anywhere;
}
CSS
);
$this->registerJs(<<<JS
(function () {
    var bar = document.querySelector('.sx-compare-bar');
    var inner = bar.querySelector('.sx-compare-bar--in');
    var manager = document.querySelector('.sx-compare-manager');
    var cards = manager.querySelector('.sx-elements');
    var props = manager.querySelector('.sx-props');
    // Полоса сменяет карточки, когда их уже не видно, и уходит вместе с последней характеристикой.
    var update = function () {
        var box = props.getBoundingClientRect();
        inner.style.marginLeft = box.left + 'px';
        inner.style.width = box.width + 'px';
        var isShown = cards.getBoundingClientRect().bottom < bar.offsetHeight && box.bottom > bar.offsetHeight;
        bar.classList.toggle('sx-shown', isShown);
        bar.setAttribute('aria-hidden', isShown ? 'false' : 'true');
    };
    window.addEventListener('scroll', update, {passive: true});
    window.addEventListener('resize', update);
    update();
})();
JS
);
