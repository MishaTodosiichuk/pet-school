<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Колонка форми адмінки, у якій стоїть поле (admin/includes/form/sections/columns.blade.php).
 */
enum FieldColumn: string
{
    case Full = 'full';

    case Main = 'main';

    case Side = 'side';
}
