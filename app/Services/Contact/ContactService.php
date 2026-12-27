<?php

declare(strict_types=1);

namespace App\Services\Contact;

use App\Data\ContactData;
use App\Repositories\ContactRepository;
use App\Services\BaseService;
use App\Services\Cache\PublicContentCacheInterface;
use App\Services\Concerns\ClearsPublicContentCache;
use Illuminate\Database\Eloquent\Model;
use Spatie\LaravelData\Data;

class ContactService extends BaseService implements ContactServiceInterface
{
    use ClearsPublicContentCache;

    public function __construct(
        private readonly ContactRepository $contactRepository,
        private readonly PublicContentCacheInterface $contentCache,
    ) {
        parent::__construct($contactRepository);
    }

    protected function dataClass(): string
    {
        return ContactData::class;
    }

    // Базові CRUD-методи перевизначено лише заради конкретного типу повернення: PHP перевіряє, що віддається ContactData.
    public function show(Model $model): ContactData
    {
        return parent::show($model);
    }

    public function update(Model $model, Data $data): ContactData
    {
        return parent::update($model, $data);
    }

    public function getInstitutionContact(): ?ContactData
    {
        $contact = $this->contentCache->remember('contact', function (): ?array {
            $contact = $this->contactRepository->first();

            return $contact ? ContactData::from($contact)->toArray() : null;
        });

        return $contact ? ContactData::from($contact) : null;
    }

    protected function contentCache(): PublicContentCacheInterface
    {
        return $this->contentCache;
    }
}
