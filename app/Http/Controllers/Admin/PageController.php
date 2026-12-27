<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Data\PageData;
use App\Enums\AdminPage;
use App\Http\Controllers\Admin\Concerns\RedirectsAfterSave;
use App\Http\Controllers\Controller;
use App\Http\Requests\Page\StoreImageRequest;
use App\Http\Requests\Page\StoreRequest;
use App\Http\Requests\Page\UpdateRequest;
use App\Http\Requests\SearchRequest;
use App\Http\Resources\EditorImageResource;
use App\Managers\IntegrateManagerPage;
use App\Models\Page;
use App\Services\Image\ImageServiceInterface;
use App\Services\Page\PageServiceInterface;

class PageController extends Controller
{
    use RedirectsAfterSave;

    public function __construct(
        public PageServiceInterface $pageService,
        public IntegrateManagerPage $integrateManagerPage
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(SearchRequest $request)
    {
        $breadcrumbs = $this->integrateManagerPage->getBreadcrumbs(AdminPage::Index);
        $trashed = $request->boolean('trashed');
        $pages = $this->pageService->index($request->validated('query'), onlyTrashed: $trashed);
        $tableConfig = $this->integrateManagerPage->getTableConfig($trashed);

        return view('admin.pages.page.index', compact('pages', 'tableConfig', 'breadcrumbs'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $breadcrumbs = $this->integrateManagerPage->getBreadcrumbs(AdminPage::Create);

        $formConfig = $this->integrateManagerPage->getFormConfig();

        return view('admin.pages.page.create', compact('breadcrumbs', 'formConfig'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreRequest $request)
    {
        $page = $this->pageService->create(
            PageData::from($request->safe()->except('blocks')),
            $request->validated('blocks', []),
        );

        return $this->redirectAfterSave($request->input('redirect_after'), 'admin.page', $page->id)
            ->with('success', 'Сторінку успішно створено!');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Page $page)
    {
        $page = $this->pageService->show($page);
        $breadcrumbs = $this->integrateManagerPage->getBreadcrumbs(AdminPage::Edit, $page);

        $formConfig = $this->integrateManagerPage->getFormConfig(AdminPage::Edit, $page);

        return view('admin.pages.page.edit', compact('page', 'breadcrumbs', 'formConfig'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateRequest $request, Page $page)
    {
        $page = $this->pageService->update(
            $page,
            PageData::from($request->safe()->except(['blocks', 'loaded_blocks'])),
            $request->validated('blocks', []),
            $request->loadedIds('loaded_blocks'),
        );

        return $this->redirectAfterSave($request->input('redirect_after'), 'admin.page', $page->id)
            ->with('success', 'Сторінку успішно оновлено!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Page $page)
    {
        $this->pageService->delete($page);

        return redirect()->route('admin.page.index')
            ->with('success', 'Сторінку успішно видалено!');
    }

    /**
     * Фото для тексту блоку: AJAX-запит редактора (public/js/admin.js), у відповіді адреса й розміри для <img>.
     */
    public function storeImage(StoreImageRequest $request, ImageServiceInterface $imageService): EditorImageResource
    {
        return new EditorImageResource($imageService->storeEditorImage($request->file('image')));
    }

    public function restore(Page $page)
    {
        $this->pageService->restore($page);

        return redirect()->route('admin.page.index')
            ->with('success', 'Сторінку успішно відновлено!');
    }
}
