<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Кнопки форми адмінки: значення поля redirect_after — куди повернути адміна після збереження.
 */
enum FormAction: string
{
    case Save = 'save';

    case SaveAndNew = 'save-and-new';

    case SaveAndClose = 'save-and-close';

    case Close = 'close';
}
