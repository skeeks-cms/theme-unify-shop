Theme unify shop for skeeks cms project
=====================

[![Latest Stable Version](https://poser.pugx.org/skeeks/theme-unify-shop/v/stable.png)](https://packagist.org/packages/skeeks/theme-unify-shop)
[![Total Downloads](https://poser.pugx.org/skeeks/theme-unify-shop/downloads.png)](https://packagist.org/packages/skeeks/theme-unify-shop)

Installation
------------

The preferred way to install this extension is through [composer](http://getcomposer.org/download/).

Either run

```
php composer.phar require --prefer-dist skeeks/theme-unify-shop "^0.0.1"
```

or add

```
"skeeks/theme-unify-shop": "^0.0.1"
```


How to use
----------

How to use for SkeekS CMS
----------

### Страница бренда и коллекции

Каталог бренда и коллекции — отдельные файлы: `views/modules/shop/brand/_catalog.php` и `views/modules/shop/collection/_catalog.php`. Их выводит и штатная страница (`view.php`), и своя страница из `skeeks/cms-site-blocks`.

- Крошки, заголовок окна, `noindex` и разметку для поисковиков дают `helpers\BrandPage` и `helpers\CollectionPage` (общее — `helpers\RecordPage`). В своём виде проекта не повторяйте эти правила, зовите помощника.
- Проект, который переписал `view.php`, продолжает выводить свой файл, пока бренду или коллекции не назначен шаблон.
- Фильтр приходит вторым запросом, а параметр адреса `f` называет только он. Поэтому каталог, который строится при первом показе, сам объявляет `f` значимым (`canUrl`), иначе адрес с отбором переводит на адрес без него.
- Контейнер каталога на своей странице всегда `sx-own-catalog`, номера виджетов в нём начинаются с 3000: по ним первый показ и запрос фильтров находят друг друга.

Собрать магазин через API: [порядок работы](https://github.com/skeeks-cms/cms-site-blocks/blob/main/docs/shop-by-api.md) в `skeeks/cms-site-blocks`.

Links
----------
* [Github](https://github.com/skeeks-cms/theme-unify-shop)
* [Changelog](https://github.com/skeeks-cms/theme-unify-shop/blob/master/CHANGELOG.md)
* [Issues](https://github.com/skeeks-cms/theme-unify-shop/issues)
* [Packagist](https://packagist.org/packages/skeeks/theme-unify-shop)

___

> [![skeeks!](https://skeeks.com/img/logo/logo-no-title-80px.png)](https://skeeks.com)  
<i>SkeekS CMS (Yii2) — fast, simple, effective!</i>  
[skeeks.com](https://skeeks.com) | [cms.skeeks.com](https://cms.skeeks.com)

