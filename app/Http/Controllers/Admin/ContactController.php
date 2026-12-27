<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Data\ContactData;
use App\Enums\AdminPage;
use App\Http\Controllers\Admin\Concerns\RedirectsAfterSave;
use App\Http\Controllers\Controller;
use App\Http\Requests\Contact\UpdateRequest;
use App\Http\Requests\SearchRequest;
use App\Managers\IntegrateManagerContacts;
use App\Models\Contact;
use App\Services\Contact\ContactServiceInterface;

class ContactController extends Controller
{
    use RedirectsAfterSave;

    public function __construct(
        public ContactServiceInterface $contactService,
        public IntegrateManagerContacts $integrateManagerContacts
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(SearchRequest $request)
    {
        $breadcrumbs = $this->integrateManagerContacts->getBreadcrumbs(AdminPage::Index);
        $contacts = $this->contactService->index($request->validated('query'));
        $tableConfig = $this->integrateManagerContacts->getTableConfig();

        return view('admin.pages.contact.index', compact('contacts', 'tableConfig', 'breadcrumbs'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Contact $contact)
    {
        $contact = $this->contactService->show($contact);
        $breadcrumbs = $this->integrateManagerContacts->getBreadcrumbs(AdminPage::Edit, $contact);

        $formConfig = $this->integrateManagerContacts->getFormConfig(AdminPage::Edit, $contact);

        return view('admin.pages.contact.edit', compact('contact', 'breadcrumbs', 'formConfig'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateRequest $request, Contact $contact)
    {
        $contact = $this->contactService->update($contact, ContactData::from($request->validated()));

        return $this->redirectAfterSave($request->input('redirect_after'), 'admin.contact', $contact->id)
            ->with('success', 'Контакти успішно оновлено!');
    }
}
