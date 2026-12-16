<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;

/**
 * Опція select у формах адмінки: значення та підпис (admin/includes/form/fields/select.blade.php).
 */
class OptionData extends Data
{
    public function __construct(
        public int $id,
        public string $display_name,
    ) {}
}
