<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Data\PhotoGalleryData;
use App\Enums\AdminPage;
use App\Http\Controllers\Admin\Concerns\RedirectsAfterSave;
use App\Http\Controllers\Controller;
use App\Http\Requests\PhotoGallery\StoreRequest;
use App\Http\Requests\PhotoGallery\UpdateRequest;
use App\Http\Requests\SearchRequest;
use App\Http\Requests\UpdatePublishRequest;
use App\Managers\IntegrateManagerPhotoGallery;
use App\Models\PhotoGallery;
use App\Services\PhotoGallery\PhotoGalleryServiceInterface;
use Illuminate\Http\Response;

class PhotoGalleryController extends Controller
{
    use RedirectsAfterSave;

    public function __construct(
        public PhotoGalleryServiceInterface $photoGalleryService,
        public IntegrateManagerPhotoGallery $integrateManagerPhotoGallery
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(SearchRequest $request)
    {
        $breadcrumbs = $this->integrateManagerPhotoGallery->getBreadcrumbs(AdminPage::Index);
        $trashed = $request->boolean('trashed');
        $gallery = $this->photoGalleryService->index($request->validated('query'), onlyTrashed: $trashed);
        $tableConfig = $this->integrateManagerPhotoGallery->getTableConfig($trashed);

        return view('admin.pages.gallery.index', compact('gallery', 'tableConfig', 'breadcrumbs'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $breadcrumbs = $this->integrateManagerPhotoGallery->getBreadcrumbs(AdminPage::Create);

        $formConfig = $this->integrateManagerPhotoGallery->getFormConfig();

        return view('admin.pages.gallery.create', compact('breadcrumbs', 'formConfig'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreRequest $request)
    {
        $gallery = $this->photoGalleryService->create(
            PhotoGalleryData::from($request->safe()->except(['images', 'images_uploads'])),
            $request->validated('images', []),
            $request->validated('images_uploads', []),
        );

        return $this->redirectAfterSave($request->input('redirect_after'), 'admin.gallery', $gallery->id)
            ->with('success', 'Галерею успішно створено!');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(PhotoGallery $gallery)
    {
        $gallery = $this->photoGalleryService->show($gallery);
        $breadcrumbs = $this->integrateManagerPhotoGallery->getBreadcrumbs(AdminPage::Edit, $gallery);

        $formConfig = $this->integrateManagerPhotoGallery->getFormConfig(AdminPage::Edit, $gallery);

        return view('admin.pages.gallery.edit', compact('gallery', 'breadcrumbs', 'formConfig'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateRequest $request, PhotoGallery $gallery)
    {
        $gallery = $this->photoGalleryService->update(
            $gallery,
            PhotoGalleryData::from($request->safe()->except(['images', 'images_uploads', 'loaded_images'])),
            $request->validated('images', []),
            $request->validated('images_uploads', []),
            $request->loadedIds('loaded_images'),
        );

        return $this->redirectAfterSave($request->input('redirect_after'), 'admin.gallery', $gallery->id)
            ->with('success', 'Галерею успішно оновлено!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(PhotoGallery $gallery)
    {
        $this->photoGalleryService->delete($gallery);

        return redirect()->route('admin.gallery.index')
            ->with('success', 'Галерею успішно видалено!');
    }

    /**
     * Перемикач публікації в таблиці: AJAX-запит (public/js/admin.js), сторінка не перезавантажується.
     */
    public function updatePublish(UpdatePublishRequest $request, PhotoGallery $gallery): Response
    {
        $this->photoGalleryService->setPublished($gallery, $request->boolean('publish'));

        return response()->noContent();
    }

    public function restore(PhotoGallery $gallery)
    {
        $this->photoGalleryService->restore($gallery);

        return redirect()->route('admin.gallery.index')
            ->with('success', 'Галерею успішно відновлено!');
    }
}
