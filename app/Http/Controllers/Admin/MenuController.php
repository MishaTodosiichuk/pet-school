<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Data\MenuData;
use App\Enums\AdminPage;
use App\Http\Controllers\Admin\Concerns\RedirectsAfterSave;
use App\Http\Controllers\Controller;
use App\Http\Requests\Menu\RestoreRequest;
use App\Http\Requests\Menu\StoreRequest;
use App\Http\Requests\Menu\UpdateRequest;
use App\Http\Requests\SearchRequest;
use App\Http\Requests\UpdatePublishRequest;
use App\Managers\IntegrateManagerMenu;
use App\Models\Menu;
use App\Services\Menu\MenuServiceInterface;
use App\Services\Page\PageServiceInterface;
use Illuminate\Http\Response;

class MenuController extends Controller
{
    use RedirectsAfterSave;

    public function __construct(
        public MenuServiceInterface $menuService,
        public PageServiceInterface $pageService,
        public IntegrateManagerMenu $integrateManagerMenu
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(SearchRequest $request)
    {
        $breadcrumbs = $this->integrateManagerMenu->getBreadcrumbs(AdminPage::Index);
        $trashed = $request->boolean('trashed');
        $menus = $this->menuService->index($request->validated('query'), onlyTrashed: $trashed);
        $tableConfig = $this->integrateManagerMenu->getTableConfig($trashed);

        return view('admin.pages.menu.index', compact('menus', 'tableConfig', 'breadcrumbs'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $breadcrumbs = $this->integrateManagerMenu->getBreadcrumbs(AdminPage::Create);

        $formConfig = $this->integrateManagerMenu->getFormConfig();

        return view('admin.pages.menu.create', compact('breadcrumbs', 'formConfig'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreRequest $request)
    {
        $menu = $this->menuService->create(MenuData::from($request->validated()));

        return $this->redirectAfterSave($request->input('redirect_after'), 'admin.menus', $menu->id)
            ->with('success', 'Пункт меню успішно створено!');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Menu $menu)
    {
        $menu = $this->menuService->show($menu);
        $pageId = $this->pageService->findExistingId($menu->page_id);
        $breadcrumbs = $this->integrateManagerMenu->getBreadcrumbs(AdminPage::Edit, $menu);

        $formConfig = $this->integrateManagerMenu->getFormConfig(AdminPage::Edit, $menu);

        $redirect = $pageId === null ? [] : [
            'label' => 'Перейти на інформаційну сторінку',
            'link' => route('admin.page.edit', $pageId),
        ];

        return view('admin.pages.menu.edit', compact('menu', 'breadcrumbs', 'formConfig', 'redirect'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateRequest $request, Menu $menu)
    {
        $menu = $this->menuService->update($menu, MenuData::from($request->validated()));

        return $this->redirectAfterSave($request->input('redirect_after'), 'admin.menus', $menu->id)
            ->with('success', 'Пункт меню успішно оновлено!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Menu $menu)
    {
        $this->menuService->delete($menu);

        return redirect()->route('admin.menus.index')
            ->with('success', 'Пункт меню успішно видалено!');
    }

    /**
     * Перемикач публікації в таблиці: AJAX-запит (public/js/admin.js), сторінка не перезавантажується.
     */
    public function updatePublish(UpdatePublishRequest $request, Menu $menu): Response
    {
        $this->menuService->setPublished($menu, $request->boolean('publish'));

        return response()->noContent();
    }

    public function restore(RestoreRequest $request, Menu $menu)
    {
        $this->menuService->restore($menu);

        return redirect()->route('admin.menus.index')
            ->with('success', 'Пункт меню успішно відновлено!');
    }
}
