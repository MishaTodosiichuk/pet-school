<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

class ContactData extends Data
{
    /**
     * Поля, крім коду ЄДРПОУ, у базі можуть бути порожніми (NULL); форма адмінки вимагає заповнити їх усі.
     */
    public function __construct(
        public int|Optional $id,
        public string $code_edrpou,
        public ?string $zip_code,
        public ?string $address,
        public ?string $schedule,
        public ?string $email,
        public ?string $phone_number,
        public ?string $head_institution,
    ) {}
}
