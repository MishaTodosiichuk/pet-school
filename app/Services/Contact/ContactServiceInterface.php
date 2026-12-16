<?php

declare(strict_types=1);

namespace App\Services\Contact;

use App\Data\ContactData;
use App\Models\Contact;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ContactServiceInterface
{
    /**
     * @return LengthAwarePaginator<int, ContactData>
     */
    public function index(?string $search = null, int $perPage = 10): LengthAwarePaginator;

    public function show(Contact $contact): ContactData;

    public function update(Contact $contact, ContactData $data): ContactData;

    /**
     * Контактна картка закладу для публічного сайту (у закладу один запис контактів).
     */
    public function getInstitutionContact(): ?ContactData;
}
