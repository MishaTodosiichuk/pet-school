<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

class FeedbackData extends Data
{
    public function __construct(
        public int|Optional $id,
        public string $name,
        public string $email,
        public ?string $phone,
        public string $message,
    ) {}
}
