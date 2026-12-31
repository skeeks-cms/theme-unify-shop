<?php
/**
 * @author Semenov Alexander <semenov@skeeks.com>
 * @link http://skeeks.com/
 * @copyright 2010 SkeekS (СкикС)
 * @date 27.08.2015
 */
return [
    //Крошки, заголовок, разметка и каталог страниц бренда и коллекции: одни и те же у штатной страницы и у своей, по шаблону сайта (cms-shop, helpers\OwnPages)
    'params'     => [
        'siteBlocks' => [
            'shopPages' => [
                'brand'      => \skeeks\cms\themes\unifyshop\helpers\BrandPage::class,
                'collection' => \skeeks\cms\themes\unifyshop\helpers\CollectionPage::class,
            ],
        ],
    ],
    'components' => [
        'i18n' => [
            'translations' => [
                'skeeks/unify-shop' => [
                    'class'    => 'yii\i18n\PhpMessageSource',
                    'basePath' => '@skeeks/cms/themes/unifyshop/messages',
                    'fileMap'  => [
                        'skeeks/unify-shop' => 'main.php',
                    ],
                ],
            ],
        ],

        /*'unifyShopTheme'   =>  [
            'class' => 'skeeks\cms\themes\unifyshop\components\UnifyShopThemeSettingsComponent',
        ],*/
    ],
];