<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Managers\DashboardManager;

class AdminController extends Controller
{
    public function __construct(private readonly DashboardManager $dashboardManager) {}

    public function index()
    {
        $breadcrumbs = $this->dashboardManager->getBreadcrumbs();
        $help = $this->dashboardManager->getHelp();

        return view('admin.pages.index', compact('breadcrumbs', 'help'));
    }
}
