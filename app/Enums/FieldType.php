<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Тип поля форми адмінки: назва Blade-партіалу в admin/includes/form/fields.
 */
enum FieldType: string
{
    case String = 'string';

    case Text = 'text';

    case Switch = 'switch';

    case Select = 'select';

    case Images = 'images';

    case Documents = 'documents';
}
