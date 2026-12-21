<?php
/**
 * @link https://cms.skeeks.com/
 * @copyright Copyright (c) 2010 SkeekS
 * @license https://cms.skeeks.com/license/
 * @author Semenov Alexander <semenov@skeeks.com>
 */

namespace skeeks\cms\themes\unifyshop\helpers;

/**
 * Единица, за которую указана цена товара, для разметки schema.org/Offer
 * (priceSpecification → UnitPriceSpecification → referenceQuantity).
 *
 * Цена в карточке всегда указана за одну основную единицу товара (shopProduct->measure):
 * так её считает ProductPriceHelper и так её подписывает карточка («… / м2»). Кратность
 * продажи (measure_ratio, measure_ratio_min) и пересчёт в упаковки на цену за единицу не влияют.
 *
 * Код единицы берётся из справочника единиц (CmsMeasure::symbol_letter_intl — буквенный
 * код ОКЕИ по UN/CEFACT, у м² это MTK). Своей таблицы соответствий нет: если код в справочнике
 * не заполнен или не похож на код UN/CEFACT, единица не размечается, а не угадывается.
 * Штуку (ОКЕИ 796) не размечаем: цена за одну штуку — обычное значение Offer.price.
 */
class ProductUnitPrice
{
    /** Код ОКЕИ штуки */
    const PIECE_CODE = '796';

    /**
     * @param object|null $measure единица товара (CmsMeasure или объект с code, symbol, symbol_letter_intl)
     * @return array|null ['unitCode' => 'MTK', 'unitText' => 'м2'] или null, если единицу не размечаем
     */
    public static function forMeasure($measure)
    {
        if (!$measure) {
            return null;
        }
        if ((string)($measure->code ?? '') === self::PIECE_CODE) {
            return null;
        }

        $unitCode = strtoupper(trim((string)($measure->symbol_letter_intl ?? '')));
        if (!preg_match('/^[A-Z0-9]{2,3}$/', $unitCode)) {
            return null;
        }

        return [
            'unitCode' => $unitCode,
            'unitText' => trim((string)($measure->symbol ?? '')),
        ];
    }
}
