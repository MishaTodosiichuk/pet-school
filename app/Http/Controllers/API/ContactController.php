<?php

declare(strict_types=1);

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\ContactResource;
use App\Services\Contact\ContactServiceInterface;
use Illuminate\Http\JsonResponse;

class ContactController extends Controller
{
    public function getContact(ContactServiceInterface $contactService): ContactResource|JsonResponse
    {
        $contact = $contactService->getInstitutionContact();

        // Контакти ще не заповнено в адмінці: порожня відповідь замість 500 з ресурсу без моделі
        return $contact ? new ContactResource($contact) : response()->json(['data' => null]);
    }
}
