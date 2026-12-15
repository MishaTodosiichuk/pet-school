<?php

declare(strict_types=1);

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\ContactResource;
use App\Services\Contact\ContactServiceInterface;

class ContactController extends Controller
{
    public function getContact(ContactServiceInterface $contactService): ContactResource
    {
        return new ContactResource($contactService->getInstitutionContact());
    }
}
