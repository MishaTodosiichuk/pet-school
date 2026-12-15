<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Contact;

class ContactRepository extends BaseRepository
{
    protected function modelClass(): string
    {
        return Contact::class;
    }

    protected function searchableColumns(): array
    {
        return ['id', 'code_edrpou', 'zip_code'];
    }

    public function first(): ?Contact
    {
        return $this->query()->first();
    }
}
