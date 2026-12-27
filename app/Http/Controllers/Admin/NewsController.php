<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Data\NewsData;
use App\Enums\AdminPage;
use App\Http\Controllers\Admin\Concerns\RedirectsAfterSave;
use App\Http\Controllers\Controller;
use App\Http\Requests\News\StoreRequest;
use App\Http\Requests\News\UpdateRequest;
use App\Http\Requests\SearchRequest;
use App\Http\Requests\UpdatePublishRequest;
use App\Managers\IntegrateManagerNews;
use App\Models\News;
use App\Services\News\NewsServiceInterface;
use Illuminate\Http\Response;

class NewsController extends Controller
{
    use RedirectsAfterSave;

    public function __construct(
        public NewsServiceInterface $newsService,
        public IntegrateManagerNews $integrateManagerNews
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(SearchRequest $request)
    {
        $breadcrumbs = $this->integrateManagerNews->getBreadcrumbs(AdminPage::Index);
        $trashed = $request->boolean('trashed');
        $news = $this->newsService->index($request->validated('query'), onlyTrashed: $trashed);
        $tableConfig = $this->integrateManagerNews->getTableConfig($trashed);

        return view('admin.pages.news.index', compact('news', 'tableConfig', 'breadcrumbs'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $breadcrumbs = $this->integrateManagerNews->getBreadcrumbs(AdminPage::Create);

        $formConfig = $this->integrateManagerNews->getFormConfig();

        return view('admin.pages.news.create', compact('breadcrumbs', 'formConfig'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreRequest $request)
    {
        $news = $this->newsService->create(
            NewsData::from($request->safe()->except(['images', 'images_uploads'])),
            $request->validated('images', []),
            $request->validated('images_uploads', []),
        );

        return $this->redirectAfterSave($request->input('redirect_after'), 'admin.news', $news->id)
            ->with('success', 'Новину успішно створено!');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(News $news)
    {
        $news = $this->newsService->show($news);
        $breadcrumbs = $this->integrateManagerNews->getBreadcrumbs(AdminPage::Edit, $news);

        $formConfig = $this->integrateManagerNews->getFormConfig(AdminPage::Edit, $news);

        return view('admin.pages.news.edit', compact('news', 'breadcrumbs', 'formConfig'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateRequest $request, News $news)
    {
        $news = $this->newsService->update(
            $news,
            NewsData::from($request->safe()->except(['images', 'images_uploads', 'loaded_images'])),
            $request->validated('images', []),
            $request->validated('images_uploads', []),
            $request->loadedIds('loaded_images'),
        );

        return $this->redirectAfterSave($request->input('redirect_after'), 'admin.news', $news->id)
            ->with('success', 'Новину успішно оновлено!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(News $news)
    {
        $this->newsService->delete($news);

        return redirect()->route('admin.news.index')
            ->with('success', 'Новину успішно видалено!');
    }

    /**
     * Перемикач публікації в таблиці: AJAX-запит (public/js/admin.js), сторінка не перезавантажується.
     */
    public function updatePublish(UpdatePublishRequest $request, News $news): Response
    {
        $this->newsService->setPublished($news, $request->boolean('publish'));

        return response()->noContent();
    }

    public function restore(News $news)
    {
        $this->newsService->restore($news);

        return redirect()->route('admin.news.index')
            ->with('success', 'Новину успішно відновлено!');
    }
}
