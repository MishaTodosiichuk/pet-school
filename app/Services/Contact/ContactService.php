<?php

declare(strict_types=1);

namespace App\Services\Contact;

use App\Data\ContactData;
use App\Repositories\ContactRepository;
use App\Services\BaseService;

class ContactService extends BaseService implements ContactServiceInterface
{
    public function __construct(private readonly ContactRepository $contactRepository)
    {
        parent::__construct($contactRepository);
    }

    protected function dataClass(): string
    {
        return ContactData::class;
    }

    public function getInstitutionContact(): ?ContactData
    {
        $contact = $this->contactRepository->first();

        return $contact ? ContactData::from($contact) : null;
    }
}
