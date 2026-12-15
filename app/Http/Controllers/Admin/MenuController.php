<?php

namespace App\Http\Controllers\Admin;

use App\Data\MenuData;
use App\Http\Controllers\Admin\Concerns\RedirectsAfterSave;
use App\Http\Controllers\Controller;
use App\Http\Requests\Menu\StoreRequest;
use App\Http\Requests\Menu\UpdateRequest;
use App\Http\Requests\SearchRequest;
use App\Http\Requests\UpdatePublishRequest;
use App\Managers\IntegrateManagerMenu;
use App\Models\Menu;
use App\Services\Menu\MenuServiceInterface;

class MenuController extends Controller
{
    use RedirectsAfterSave;

    public function __construct(
        public MenuServiceInterface $menuService,
        public IntegrateManagerMenu $integrateManagerMenu
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(SearchRequest $request)
    {
        $breadcrumbs = $this->integrateManagerMenu->getBreadcrumbs('index');
        $menus = $this->menuService->index($request->validated('query'));
        $tableConfig = $this->integrateManagerMenu->getTableConfig();

        return view('admin.pages.menu.index', compact('menus', 'tableConfig', 'breadcrumbs'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $breadcrumbs = $this->integrateManagerMenu->getBreadcrumbs('create');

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
        $pageId = $this->menuService->findLinkedPageId($menu);
        $menu = $this->menuService->show($menu);
        $breadcrumbs = $this->integrateManagerMenu->getBreadcrumbs('edit', $menu);

        $formConfig = $this->integrateManagerMenu->getFormConfig('patch', $menu);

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

    public function updatePublish(UpdatePublishRequest $request, Menu $menu)
    {
        $this->menuService->setPublished($menu, $request->boolean('publish'));

        return redirect()->route('admin.menus.index')
            ->with('success', 'Пункт меню успішно оновлено!');
    }
}
