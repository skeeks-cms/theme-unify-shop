# Одинаковые товары и числа в каталоге, 2.2.1.40

Тему обновляют вместе с `skeeks/cms-shop` 3.2.7.64, Composer поставит его сам. Файлы проекта, которые
заменяют шаблоны темы, продолжают работать как прежде и сами не исправятся. Что перенести в свою копию:

- `modules/cms/tree/catalog.php`, `modules/shop/brand/view.php`, `modules/cmsSearch/result/index.php`,
  `modules/shop/collection/view.php`: сразу после копии запроса для фильтров —
  `\Yii::$app->shop->filterByPriceContentElementQuery($dataProvider->query);`. Без неё товары без цены видны,
  даже если магазин их не показывает. В `catalog.php` ещё и проверка, что обработчик фильтра есть.
- `modules/cms/tree/catalogs/left-col.php` и `no-col.php`: число в заголовке — `$dataProvider->totalCount`,
  а не `offerCount` из `$agregateCategoryData`. Смысл `offerCount` прежний: простые товары и варианты.
- `modules/cms/tree/brands.php`: какие бренды показать и сколько у них товаров, отвечает
  `\skeeks\cms\shop\helpers\CatalogProducts::counts()->brands()` — номер бренда => число.
  Карточка `brands/brand-item.php` по-прежнему берёт его из `$model->raw_row['total_products']`.
- `modules/shop/collection/view.php`: чьи товары показать —
  `\skeeks\cms\shop\helpers\CatalogProducts::ofCollection($query);`. Без неё видны товары других сайтов
  установки, а их карточки отвечают 404.
- «Всего товаров» и «Цена товара от» коллекции считает `\skeeks\cms\shop\helpers\ListSummary`.

# Своя карточка из шаблона сайта, 2.2.1.39

Тему обновляют вместе с `skeeks/cms-shop` 3.2.7.63, Composer поставит его сам. Пока карточка
не назначена в «Блоках сайта», HTML списков прежний.

`products/product-list` и `ContentElementsCmsWidget/products-stick` сначала спрашивают
`\skeeks\cms\shop\helpers\ListCards::of('product', $models, $cardFile)`: ответ — номер товара => HTML
или `null`, и тогда карточку выводит тема. Последний параметр — файл штатной карточки темы: если
проект заменил `products/product-list-item` своим файлом, работает файл проекта.

Свой список или слайдер проекта с карточкой темы продолжает работать как прежде. Чтобы и в нём
действовала назначенная карточка, повторите те же две строки из `products-stick.php`.

То же у страницы всех брендов (`brand`), `collections/collection-list` (`collection`), страниц
`_sub-catalog` и `_main-catalog`, плиток главной (`section`) и сравнения. Если ваш файл держит список
в `beginCache()`, спросите `ListCards::has()` до него: готовый HTML о шаблонах не знает.
`collections/collection-list-no-page` получает готовые карточки параметром `cards`.

В сравнении со своей карточкой закрепляется полоса из `modules/shop/compare/_bar.php`, а не сами
карточки. Без назначения страница прежняя.

Тексты разделов, выведенные через `\skeeks\cms\themes\unifyshop\helpers\SiteText::html()`,
показывают живые блоки. В своей копии `catalogs/left-col.php` добавьте вызов сами.

# Карточка товара, 2.2.1.36

Обновляйте тему вместе с `skeeks/cms-shop` 3.2.7.58 или новее, Composer поставит его сам.
Штатная карточка `products/product-list-item` берёт цену, скидку, наличие, кнопку, название
и фото у `skeeks\cms\shop\helpers\ProductCard`; её HTML, классы, `data-*` и параметры прежние.
Своя карточка проекта продолжает работать без правок. Чтобы не повторять в ней правила
магазина: `$card = new ProductCard($model, $cardData ?? null)`, готовые к выводу значения —
`$card->getVisitorData()`, отметки посетителя — `$card->getVisitorMarks()`.
Экранируйте значения при выводе в HTML и не храните их в общем кеше.

Страница сравнения загружает данные карточек разом. Если в проекте своя копия
`modules/shop/compare/index.php`, она работает как прежде, но читает каждый товар
отдельно. Чтобы ускорить её, загрузите товары с `images` и `relatedElementProperties`,
получите `$cardData = ProductCardData::load($elements, \Yii::$app->shop)` и передайте
его в `product-list-item`.

# Обновление оформления заказа до 2.2.1.20

Обновляйте тему вместе с `skeeks/cms-shop` версии 3.2.7.42 или новее.
Зависимость в composer.json обеспечивает совместимую версию магазина.

Если проект менял только CSS, стандартный шаблон обновится вместе с темой.
Если проект скопировал PHP-шаблон корзины, изменения нужно перенести в копию:

- У гостя и вошедшего покупателя поля имени, фамилии, телефона и почты должны
  иметь `sx-save-after-change` и `data-field` со значением соответствующего
  `contact_first_name`, `contact_last_name`, `contact_phone`, `contact_email`.
- Сохраните контейнер `#sx-client-block`. Общий скрипт отправляет его поля
  в `contacts` при финальном запросе оформления, не полагаясь на автосохранение.
- Если проект использует собственный JavaScript, передайте эти четыре строки
  в объекте `contacts` финального POST `/shop/cart/order-checkout`.
- Для начальных значений подготовьте копию заказа через `applyCheckoutContacts()`
  и экранируйте значения перед выводом в HTML. Не меняйте профиль покупателя
  и не заменяйте введённые контакты пустыми значениями профиля.

Проверьте гостя, вошедшего покупателя с полным и неполным профилем, обязательные
поля, неверную почту и нажатие «Оформить» без выхода из последнего поля.
Письмо проверяйте на специально выбранном тестовом адресе.
