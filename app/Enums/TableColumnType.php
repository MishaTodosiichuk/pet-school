<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Тип колонки таблиці адмінки (admin/includes/table.blade.php); без типу значення виводиться як є.
 */
enum TableColumnType: string
{
    case Id = 'id';

    case Html = 'html';

    case Switch = 'switch';

    case MenuItem = 'menu_item';
}
