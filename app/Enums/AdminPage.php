<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Сторінка модуля адмінки: від неї залежать хлібні крихти й підказки.
 */
enum AdminPage: string
{
    case Index = 'index';

    case Create = 'create';

    case Edit = 'edit';

    case Show = 'show';
}
