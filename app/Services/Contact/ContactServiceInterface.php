<?php

declare(strict_types=1);

namespace App\Services\Contact;

use App\Data\ContactData;
use App\Models\Contact;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Spatie\LaravelData\Data;

interface ContactServiceInterface
{
    /**
     * @return LengthAwarePaginator<int, ContactData>
     */
    public function index(?string $search = null, int $perPage = 10): LengthAwarePaginator;

    /**
     * @return ContactData
     */
    public function show(Contact $contact): Data;

    /**
     * @return ContactData
     */
    public function update(Contact $contact, ContactData $data): Data;

    /**
     * Контактна картка закладу для публічного сайту (у закладу один запис контактів).
     */
    public function getInstitutionContact(): ?ContactData;
}
